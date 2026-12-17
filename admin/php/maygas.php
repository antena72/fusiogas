<?php
/**
 * Funciones para la gestión de espacios y franjas horarias de cursos prácticos Maygas.
 * Archivo: php/maygas.php
 *
 * Convenciones:
 * - Las funciones de consulta lanzan excepciones si falla la base de datos.
 * - Las funciones de validación devuelven un string con el error ('' si todo está bien).
 * - La página decide qué mensaje mostrar y qué código HTTP devolver.
 */

const MAYGAS_MAX_FRANJAS = 20;

/* ---------------------------------------------------------------------
 * Utilidades
 * ------------------------------------------------------------------- */

/** Escapa texto para mostrarlo en HTML. */
function escaparCursoPractico($value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Usa logError() si existe (el de error_logs.txt); si no, error_log() de PHP. */
function maygas_log(string $message): void
{
    if (function_exists('logError')) {
        logError($message);
    } else {
        error_log($message);
    }
}

/* ---------------------------------------------------------------------
 * CSRF
 * ------------------------------------------------------------------- */

function maygas_csrf_token(): string
{
    if (empty($_SESSION['curso_practico_csrf'])) {
        $_SESSION['curso_practico_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['curso_practico_csrf'];
}

function maygas_csrf_valido($token): bool
{
    return is_string($token)
        && !empty($_SESSION['curso_practico_csrf'])
        && hash_equals($_SESSION['curso_practico_csrf'], $token);
}

function maygas_agregar_espera_general(mysqli $conn, int $installerId, int $dni): bool
{
    if ($installerId < 1 || $dni < 1 || $dni > 2147483647) {
        throw new InvalidArgumentException('El instalador o su DNI no son válidos.');
    }

    $stmt = $conn->prepare(
        'INSERT INTO maygas_lista_espera_general (lista_espera_instalador_id, lista_espera_instalador_dni)
         VALUES (?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el ingreso a la lista de espera: ' . $conn->error);
    }
    try {
        $stmt->bind_param('ii', $installerId, $dni);
        if (!$stmt->execute()) {
            if ($stmt->errno === 1062) {
                return false;
            }
            throw new RuntimeException('No se pudo registrar la lista de espera: ' . $stmt->error);
        }
        return true;
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() === 1062) {
            return false;
        }
        throw $exception;
    } finally {
        $stmt->close();
    }
}

function curso_crear_confirmacion_eliminar(int $courseId, int $inscriptos): string
{
    if ($courseId < 1 || $inscriptos < 0) {
        throw new InvalidArgumentException('Los datos de confirmación no son válidos.');
    }
    if (!isset($_SESSION['curso_eliminar_confirmaciones'])) {
        $_SESSION['curso_eliminar_confirmaciones'] = [];
    }
    if (!is_array($_SESSION['curso_eliminar_confirmaciones'])) {
        throw new RuntimeException('No se pudieron guardar las confirmaciones de eliminación.');
    }
    $confirmaciones = &$_SESSION['curso_eliminar_confirmaciones'];
    if (count($confirmaciones) >= 20) {
        $confirmaciones = array_slice($confirmaciones, -19, null, true);
    }
    $token = bin2hex(random_bytes(32));
    $confirmaciones[$token] = ['curso_id' => $courseId, 'inscriptos' => $inscriptos];
    return $token;
}

function curso_consumir_confirmacion_eliminar($token, int $courseId, int $inscriptos): bool
{
    if (!is_string($token) || !is_array($_SESSION['curso_eliminar_confirmaciones'] ?? null)) {
        return false;
    }
    $confirmacion = $_SESSION['curso_eliminar_confirmaciones'][$token] ?? null;
    if (!is_array($confirmacion)
        || ($confirmacion['curso_id'] ?? null) !== $courseId
        || ($confirmacion['inscriptos'] ?? null) !== $inscriptos) {
        return false;
    }
    unset($_SESSION['curso_eliminar_confirmaciones'][$token]);
    return true;
}

/* ---------------------------------------------------------------------
 * Lectura de datos
 * ------------------------------------------------------------------- */

/** Lee id_curso de POST o GET. Devuelve null si no es un entero >= 1. */
function maygas_leer_id_curso(): ?int
{
    $input = $_SERVER['REQUEST_METHOD'] === 'POST'
        ? ($_POST['id_curso'] ?? '')
        : ($_GET['id_curso'] ?? '');

    $id = filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/** Devuelve el curso Maygas práctico o null si no existe. Lanza excepción si falla la consulta. */
function maygas_obtener_curso_practico(mysqli $conn, int $courseId): ?array
{
    $stmt = $conn->prepare(
        "SELECT id_curso, nombre_curso_maygas, fecha_curso
         FROM fusiogas_cursos
         WHERE id_curso = ? AND curso_marca = 'maygas' AND curso_formato = 'practico'
         LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta del curso: ' . $conn->error);
    }

    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        $msg = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el curso: ' . $msg);
    }

    $result = $stmt->get_result();
    $course = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $course ?: null;
}

/** Bloquea el curso durante una operación transaccional sobre sus horarios. */
function maygas_bloquear_curso_practico(mysqli $conn, int $courseId, ?string $courseCode = null): array
{
    $stmt = $conn->prepare(
        "SELECT id_curso, nombre_curso_maygas
         FROM fusiogas_cursos
         WHERE id_curso = ? AND curso_marca = 'maygas' AND curso_formato = 'practico'
         LIMIT 1
         FOR UPDATE"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo bloquear el curso práctico: ' . $conn->error);
    }

    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo bloquear el curso práctico: ' . $message);
    }

    $result = $stmt->get_result();
    $course = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$course || ($courseCode !== null && (string) $course['nombre_curso_maygas'] !== $courseCode)) {
        throw new InvalidArgumentException('El curso práctico indicado ya no está disponible.');
    }

    return $course;
}

/** Devuelve las franjas activas del curso con sus espacios. */
function maygas_listar_horarios_curso(mysqli $conn, int $courseId): array
{
    $stmt = $conn->prepare(
        "SELECT h.horario_id, h.horario_espacio_id, e.maygas_espacio_nombre,
                h.horario_inicio, h.horario_fin, h.horario_cupo,
                COUNT(CASE WHEN r.resrva_estado = 'confirmada' THEN 1 END) AS reservas_confirmadas,
                GREATEST(CAST(h.horario_cupo AS SIGNED) - COUNT(CASE WHEN r.resrva_estado = 'confirmada' THEN 1 END), 0) AS cupos_disponibles
         FROM maygas_horarios h
         INNER JOIN maygas_espacios e ON e.maygas_espacio_id = h.horario_espacio_id
         LEFT JOIN maygas_reservas_practico r ON r.reserva_horario_id = h.horario_id
         WHERE h.horario_curso_id = ? AND h.activo = 1
         GROUP BY h.horario_id, h.horario_espacio_id, e.maygas_espacio_nombre,
                  h.horario_inicio, h.horario_fin, h.horario_cupo
         ORDER BY e.maygas_espacio_nombre, h.horario_inicio, h.horario_id"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudieron preparar las franjas del curso: ' . $conn->error);
    }

    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron consultar las franjas del curso: ' . $message);
    }

    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron leer las franjas del curso: ' . $message);
    }

    $slots = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $slots;
}

/** Agrega una banda o reactiva una banda previamente desactivada. */
function maygas_guardar_nueva_franja_curso_practico(mysqli $conn, int $courseId, int $spaceId, array $slot): void
{
    $lookup = $conn->prepare(
        "SELECT h.horario_id, h.activo,
                EXISTS (SELECT 1 FROM maygas_reservas_practico r
                        WHERE r.reserva_horario_id = h.horario_id AND r.resrva_estado = 'confirmada') AS tiene_reservas
         FROM maygas_horarios h
         WHERE h.horario_curso_id = ? AND h.horario_espacio_id = ? AND h.horario_inicio = ?
         LIMIT 1
         FOR UPDATE"
    );
    if (!$lookup) {
        throw new RuntimeException('No se pudieron verificar las bandas existentes: ' . $conn->error);
    }

    $lookup->bind_param('iis', $courseId, $spaceId, $slot['inicio']);
    if (!$lookup->execute()) {
        $message = $lookup->error;
        $lookup->close();
        throw new RuntimeException('No se pudo verificar una banda existente: ' . $message);
    }
    $result = $lookup->get_result();
    if (!$result) {
        $message = $lookup->error;
        $lookup->close();
        throw new RuntimeException('No se pudo leer la banda existente: ' . $message);
    }
    $existing = $result->fetch_assoc();
    $lookup->close();

    if ($existing && (int) $existing['activo'] === 1) {
        throw new InvalidArgumentException('Ya existe una banda con ese espacio y hora de inicio.');
    }

    if ($existing) {
        if ((int) $existing['tiene_reservas'] > 0) {
            throw new InvalidArgumentException('No se puede reactivar una banda con reservas confirmadas.');
        }

        $restore = $conn->prepare(
            'UPDATE maygas_horarios
             SET horario_fin = ?, horario_cupo = ?, activo = 1
             WHERE horario_id = ? AND horario_curso_id = ? AND activo = 0'
        );
        if (!$restore) {
            throw new RuntimeException('No se pudo preparar la reactivación de la banda: ' . $conn->error);
        }
        $capacity = (int) $slot['cupo'];
        $slotId = (int) $existing['horario_id'];
        $restore->bind_param('siii', $slot['fin'], $capacity, $slotId, $courseId);
        if (!$restore->execute() || $restore->affected_rows !== 1) {
            $message = $restore->error;
            $restore->close();
            throw new RuntimeException('No se pudo reactivar la banda: ' . $message);
        }
        $restore->close();
        return;
    }

    $insert = $conn->prepare(
        'INSERT INTO maygas_horarios
         (horario_curso_id, horario_espacio_id, horario_inicio, horario_fin, horario_cupo)
         VALUES (?, ?, ?, ?, ?)'
    );
    if (!$insert) {
        throw new RuntimeException('No se pudieron preparar las bandas nuevas: ' . $conn->error);
    }
    $capacity = (int) $slot['cupo'];
    $insert->bind_param('iissi', $courseId, $spaceId, $slot['inicio'], $slot['fin'], $capacity);
    if (!$insert->execute()) {
        $message = $insert->error;
        $insert->close();
        throw new RuntimeException('No se pudo agregar una banda: ' . $message);
    }
    $insert->close();
}

/** Si $transaccionPropia es false, el llamador debe confirmar o revertir la transacción. */
function maygas_agregar_franjas_curso_practico(mysqli $conn, int $courseId, int $spaceId, array $slots, bool $transaccionPropia = true): void
{
    $starts = [];
    $ends = [];
    $capacities = [];
    foreach ($slots as $slot) {
        if (!is_array($slot)) {
            throw new InvalidArgumentException('Las bandas indicadas no son válidas.');
        }
        $starts[] = $slot['inicio'] ?? null;
        $ends[] = $slot['fin'] ?? null;
        $capacity = $slot['cupo'] ?? null;
        $capacities[] = is_int($capacity) ? (string) $capacity : $capacity;
    }

    [$validatedSlots, $error] = maygas_validar_franjas($starts, $ends, $capacities);
    if ($error !== '') {
        throw new InvalidArgumentException($error);
    }

    $seenStarts = [];
    foreach ($validatedSlots as $slot) {
        if (isset($seenStarts[$slot['inicio']])) {
            throw new InvalidArgumentException('No puede haber dos bandas con la misma hora de inicio.');
        }
        $seenStarts[$slot['inicio']] = true;
    }

    if ($transaccionPropia && !$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar el guardado de las bandas.');
    }

    try {
        maygas_bloquear_curso_practico($conn, $courseId);

        $stmt = $conn->prepare(
            'SELECT maygas_espacio_id
             FROM maygas_espacios
             WHERE maygas_espacio_id = ? AND maygas_espacio_activo = 1
             LIMIT 1
             FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo verificar el espacio seleccionado: ' . $conn->error);
        }
        $stmt->bind_param('i', $spaceId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo verificar el espacio seleccionado: ' . $message);
        }
        $spaceResult = $stmt->get_result();
        if (!$spaceResult) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo leer el espacio seleccionado: ' . $message);
        }
        $space = $spaceResult->fetch_assoc();
        $stmt->close();
        if (!$space) {
            throw new InvalidArgumentException('El espacio seleccionado ya no está disponible.');
        }

        foreach ($validatedSlots as $slot) {
            maygas_guardar_nueva_franja_curso_practico($conn, $courseId, $spaceId, $slot);
        }

        if ($transaccionPropia && !$conn->commit()) {
            throw new RuntimeException('No se pudieron confirmar las nuevas bandas.');
        }
    } catch (Throwable $e) {
        if ($transaccionPropia) {
            $conn->rollback();
        }
        throw $e;
    }
}

/** Desactiva una banda activa solo mientras el curso no tenga inscriptos. */
function maygas_eliminar_franja_curso_practico(mysqli $conn, int $courseId, int $slotId): void
{
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar la eliminación de la banda.');
    }

    try {
        maygas_bloquear_curso_practico($conn, $courseId);

        if (maygas_contar_inscriptos_curso_practico($conn, $courseId) > 0) {
            throw new InvalidArgumentException('El curso ya tiene inscriptos o personas en lista de espera. No se pueden eliminar bandas.');
        }

        $stmt = $conn->prepare(
            'UPDATE maygas_horarios
             SET activo = 0
             WHERE horario_id = ? AND horario_curso_id = ? AND activo = 1'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la eliminación de la banda: ' . $conn->error);
        }
        $stmt->bind_param('ii', $slotId, $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo eliminar la banda: ' . $message);
        }
        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        if ($affectedRows !== 1) {
            throw new InvalidArgumentException('La banda indicada ya no está activa para este curso.');
        }

        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar la eliminación de la banda.');
        }
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/** Cuenta personas inscriptas, con reserva confirmada o en lista de espera. */
function maygas_contar_inscriptos_curso_practico(mysqli $conn, int $courseId): int
{
    $course = maygas_obtener_curso_practico($conn, $courseId);
    if ($course === null) {
        throw new InvalidArgumentException('El curso práctico indicado ya no está disponible.');
    }

    $courseCode = (string) $course['nombre_curso_maygas'];
    $stmt = $conn->prepare(
        "SELECT COUNT(DISTINCT inscriptos.dni) AS total
         FROM (
             SELECT maygas_instalador_dni AS dni
             FROM maygas_capacitacion
             WHERE maygas_curso = ?
             UNION
             SELECT r.reserva_instalador_dni AS dni
             FROM maygas_reservas_practico r
             INNER JOIN maygas_horarios h ON h.horario_id = r.reserva_horario_id
             WHERE h.horario_curso_id = ? AND r.resrva_estado = 'confirmada'
             UNION
             SELECT lista_espera_instalador_dni AS dni
             FROM maygas_lista_espera_practico
             WHERE lista_espera_curso_id = ?
         ) AS inscriptos"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el recuento de inscriptos: ' . $conn->error);
    }

    $stmt->bind_param('sii', $courseCode, $courseId, $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo contar los inscriptos del curso: ' . $message);
    }

    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$row) {
        throw new RuntimeException('No se pudo leer el recuento de inscriptos del curso.');
    }

    return (int) $row['total'];
}

/** Cuenta inscriptos asociados a un curso cualquiera, con las fuentes propias de cada marca. */
function curso_contar_inscriptos(mysqli $conn, array $course): int
{
    $isMaygas = ($course['curso_marca'] ?? '') === 'maygas';
    if ($isMaygas && ($course['curso_formato'] ?? '') === 'practico') {
        return maygas_contar_inscriptos_curso_practico($conn, (int) $course['id_curso']);
    }

    $courseCode = (string) ($isMaygas
        ? ($course['nombre_curso_maygas'] ?? '')
        : ($course['nombre_curso'] ?? ''));
    if ($courseCode === '') {
        throw new InvalidArgumentException('No se pudo determinar el curso para contar sus inscriptos.');
    }

    $sql = $isMaygas
        ? 'SELECT COUNT(DISTINCT maygas_instalador_dni) AS total FROM maygas_capacitacion WHERE maygas_curso = ?'
        : 'SELECT COUNT(DISTINCT dni) AS total FROM fusiogas_capacitacion WHERE curso = ?';
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el recuento de inscriptos: ' . $conn->error);
    }

    $stmt->bind_param('s', $courseCode);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo contar los inscriptos del curso: ' . $message);
    }

    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$row) {
        throw new RuntimeException('No se pudo leer el recuento de inscriptos del curso.');
    }

    return (int) $row['total'];
}

function curso_obtener_estado(mysqli $conn, int $courseId): int
{
    $stmt = $conn->prepare('SELECT curso_activo FROM fusiogas_cursos WHERE id_curso = ?');
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta del estado del curso: ' . $conn->error);
    }
    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el estado del curso: ' . $message);
    }
    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo leer el estado del curso: ' . $message);
    }
    $course = $result->fetch_assoc();
    $stmt->close();
    if (!$course) {
        throw new InvalidArgumentException('No se encontró el curso indicado.');
    }
    if (!in_array($course['curso_activo'], [0, 1, '0', '1'], true)) {
        throw new RuntimeException('El estado del curso no es válido.');
    }
    return (int) $course['curso_activo'];
}

function curso_establecer_estado(mysqli $conn, int $courseId, int $estado): void
{
    if ($courseId < 1 || !in_array($estado, [0, 1], true)) {
        throw new InvalidArgumentException('El curso o el estado indicado no es válido.');
    }
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar el cambio de estado del curso.');
    }
    try {
        $stmt = $conn->prepare('SELECT id_curso FROM fusiogas_cursos WHERE id_curso = ? FOR UPDATE');
        if (!$stmt) {
            throw new RuntimeException('No se pudo consultar el curso: ' . $conn->error);
        }
        $stmt->bind_param('i', $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar el curso: ' . $message);
        }
        $result = $stmt->get_result();
        if (!$result) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo leer el curso: ' . $message);
        }
        $course = $result->fetch_assoc();
        $stmt->close();
        if (!$course) {
            throw new InvalidArgumentException('No se encontró el curso indicado.');
        }

        $stmt = $conn->prepare('UPDATE fusiogas_cursos SET curso_activo = ? WHERE id_curso = ?');
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar el cambio de estado: ' . $conn->error);
        }
        $stmt->bind_param('ii', $estado, $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo cambiar el estado del curso: ' . $message);
        }
        $stmt->close();
        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar el cambio de estado del curso.');
        }
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }
}

function curso_eliminar_confirmado(mysqli $conn, int $courseId, int $inscriptosConfirmados): string
{
    if ($courseId < 1 || $inscriptosConfirmados < 0) {
        throw new InvalidArgumentException('Los datos de confirmación no son válidos.');
    }
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar la eliminación del curso.');
    }

    try {
        $stmt = $conn->prepare(
            'SELECT id_curso, nombre_curso, nombre_curso_maygas, curso_marca, curso_formato
             FROM fusiogas_cursos WHERE id_curso = ? FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo consultar el curso: ' . $conn->error);
        }
        $stmt->bind_param('i', $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar el curso: ' . $message);
        }
        $result = $stmt->get_result();
        if (!$result) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo leer el curso: ' . $message);
        }
        $course = $result->fetch_assoc();
        $stmt->close();
        if (!$course) {
            throw new InvalidArgumentException('No se encontró el curso indicado.');
        }
        if (curso_contar_inscriptos($conn, $course) !== $inscriptosConfirmados) {
            throw new InvalidArgumentException('La cantidad de inscriptos cambió. Revisá la advertencia y confirmá nuevamente.');
        }

        $stmt = $conn->prepare(
            "SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS
             WHERE UNIQUE_CONSTRAINT_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_NAME = 'fusiogas_cursos'
               AND DELETE_RULE = 'CASCADE'
             LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudieron verificar las relaciones del curso: ' . $conn->error);
        }
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudieron verificar las relaciones del curso: ' . $message);
        }
        $result = $stmt->get_result();
        if (!$result) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudieron leer las relaciones del curso: ' . $message);
        }
        $cascade = $result->fetch_assoc();
        $stmt->close();
        if ($cascade) {
            throw new InvalidArgumentException('No se puede borrar el curso porque hay relaciones que eliminarían registros asociados.');
        }

        $stmt = $conn->prepare('DELETE FROM fusiogas_cursos WHERE id_curso = ?');
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la eliminación del curso: ' . $conn->error);
        }
        $stmt->bind_param('i', $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo eliminar el curso: ' . $message);
        }
        $deleted = $stmt->affected_rows;
        $stmt->close();
        if ($deleted !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación del curso.');
        }
        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar la eliminación del curso.');
        }
        return (string) $course['curso_marca'];
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }
}

function curso_guardar_cambios(mysqli $conn, int $courseId, array $data): string
{
    $promotor = $data['promotor_curso'] ?? null;
    $provincia = $data['provincia_curso'] ?? null;
    $fechaCurso = $data['fecha_curso'] ?? null;
    $auditorio = $data['auditorio_curso'] ?? null;
    $tipoCurso = $data['curso_tipo'] ?? null;
    $formatoCurso = $data['curso_formato'] ?? null;
    $hayDatosGenerales = array_key_exists('promotor_curso', $data)
        || array_key_exists('provincia_curso', $data)
        || array_key_exists('auditorio_curso', $data)
        || array_key_exists('curso_tipo', $data)
        || array_key_exists('curso_formato', $data);

    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar la actualización del curso.');
    }

    try {
        $stmt = $conn->prepare(
            "SELECT id_curso, nombre_curso, nombre_curso_maygas, curso_marca, curso_formato,
                    promotor_curso, provincia_curso, auditorio_curso, curso_tipo,
                    DATE_FORMAT(fecha_curso, '%d-%m-%Y') AS fecha_curso
             FROM fusiogas_cursos
             WHERE id_curso = ?
             LIMIT 1
             FOR UPDATE"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo consultar el curso: ' . $conn->error);
        }
        $stmt->bind_param('i', $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar el curso: ' . $message);
        }
        $result = $stmt->get_result();
        $course = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$course) {
            throw new InvalidArgumentException('No se encontró el curso indicado.');
        }

        if (curso_contar_inscriptos($conn, $course) > 0 && $hayDatosGenerales) {
            throw new InvalidArgumentException('No se modificó el curso: los datos generales solo se pueden actualizar cuando no hay inscriptos.');
        }

        if ($hayDatosGenerales) {
            if (
                !is_string($promotor)
                || !is_string($provincia)
                || !is_string($fechaCurso)
                || !is_string($auditorio)
                || !is_string($tipoCurso)
                || ($formatoCurso !== null && !is_string($formatoCurso))
            ) {
                throw new InvalidArgumentException('Revisá los datos del curso e intentá nuevamente.');
            }

            $fechaCurso = trim($fechaCurso);
            $date = DateTimeImmutable::createFromFormat('!d-m-Y', $fechaCurso);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $date === false
                || $date->format('d-m-Y') !== $fechaCurso
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                throw new InvalidArgumentException('Ingresá una fecha válida con formato día-mes-año.');
            }

            $hayCambios = $promotor !== (string) $course['promotor_curso']
                || $provincia !== (string) $course['provincia_curso']
                || $fechaCurso !== (string) $course['fecha_curso']
                || $auditorio !== (string) $course['auditorio_curso']
                || $tipoCurso !== (string) $course['curso_tipo']
                || ($formatoCurso !== null && $formatoCurso !== (string) $course['curso_formato']);
            if ($hayCambios) {
                $sql = 'UPDATE fusiogas_cursos
                        SET promotor_curso = ?, provincia_curso = ?,
                            fecha_curso = STR_TO_DATE(?, \'%d-%m-%Y\'),
                            auditorio_curso = ?, curso_tipo = ?';
                if ($formatoCurso !== null) {
                    $sql .= ', curso_formato = ?';
                }
                $sql .= ' WHERE id_curso = ?';
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new RuntimeException('No se pudo preparar la actualización del curso: ' . $conn->error);
                }

                if ($formatoCurso !== null) {
                    $stmt->bind_param('ssssssi', $promotor, $provincia, $fechaCurso, $auditorio, $tipoCurso, $formatoCurso, $courseId);
                } else {
                    $stmt->bind_param('sssssi', $promotor, $provincia, $fechaCurso, $auditorio, $tipoCurso, $courseId);
                }
                if (!$stmt->execute()) {
                    $message = $stmt->error;
                    $stmt->close();
                    throw new RuntimeException('No se pudo actualizar el curso: ' . $message);
                }
                $stmt->close();
            }
        }

        if (isset($data['agregar_bandas'])) {
            if ($data['agregar_bandas'] !== '1' || !maygas_csrf_valido($data['csrf_bandas'] ?? null)) {
                throw new InvalidArgumentException('La sesión del formulario de bandas venció. Actualizá la página e intentá nuevamente.');
            }
            $spaceId = filter_var($data['espacio_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            [$slots, $error] = maygas_validar_franjas(
                $data['horario_inicio'] ?? null,
                $data['horario_fin'] ?? null,
                $data['horario_cupo'] ?? null
            );
            if ($error !== '') {
                throw new InvalidArgumentException($error);
            }
            if ($spaceId === false) {
                throw new InvalidArgumentException('Seleccioná un espacio válido para las nuevas bandas.');
            }
            maygas_agregar_franjas_curso_practico($conn, $courseId, (int) $spaceId, $slots, false);
        }

        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar la actualización del curso.');
        }
        return (string) $course['curso_marca'];
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }
}

/** Devuelve horarios activos con cupo disponible, incluyendo la reserva actual del instalador. */
function maygas_listar_horarios_disponibles(mysqli $conn, int $courseId, int $dni): array
{
    if (maygas_obtener_curso_practico($conn, $courseId) === null) {
        throw new InvalidArgumentException('El curso seleccionado no es un práctico MAYGAS válido.');
    }

    $stmt = $conn->prepare(
        "SELECT h.horario_id, h.horario_inicio, h.horario_fin, h.horario_cupo,
                e.maygas_espacio_nombre, e.maygas_espacio_direccion,
                COUNT(CASE WHEN r.resrva_estado = 'confirmada' THEN 1 END) AS reservas_confirmadas,
                h.horario_cupo - COUNT(CASE WHEN r.resrva_estado = 'confirmada' THEN 1 END) AS cupos_disponibles,
                MAX(CASE WHEN r.reserva_instalador_dni = ? AND r.resrva_estado = 'confirmada' THEN 1 ELSE 0 END) AS reservado_por_instalador
         FROM maygas_horarios h
         INNER JOIN maygas_espacios e ON e.maygas_espacio_id = h.horario_espacio_id
         LEFT JOIN maygas_reservas_practico r ON r.reserva_horario_id = h.horario_id
         WHERE h.horario_curso_id = ? AND h.activo = 1
         GROUP BY h.horario_id, h.horario_inicio, h.horario_fin, h.horario_cupo,
                  e.maygas_espacio_nombre, e.maygas_espacio_direccion
         HAVING reservas_confirmadas < h.horario_cupo OR reservado_por_instalador = 1
         ORDER BY h.horario_inicio, e.maygas_espacio_nombre"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudieron preparar los horarios disponibles: ' . $conn->error);
    }

    $stmt->bind_param('ii', $dni, $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron consultar los horarios disponibles: ' . $message);
    }

    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron leer los horarios disponibles: ' . $message);
    }

    $slots = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $slots;
}

/** Devuelve el historial de reservas prácticas de un instalador, opcionalmente filtrado por curso. */
function maygas_listar_reservas_instalador(mysqli $conn, int $dni, ?int $courseId = null): array
{
    $sql = "SELECT r.reserva_id,
                   DATE_FORMAT(r.reserva_alta, '%d/%m/%Y %H:%i') AS reserva_alta,
                   r.resrva_estado,
                   h.horario_curso_id,
                   h.horario_inicio,
                   h.horario_fin,
                   e.maygas_espacio_nombre,
                   c.nombre_curso_maygas,
                   DATE_FORMAT(c.fecha_curso, '%d/%m/%Y') AS fecha_curso
            FROM maygas_reservas_practico r
            INNER JOIN maygas_horarios h ON h.horario_id = r.reserva_horario_id
            INNER JOIN maygas_espacios e ON e.maygas_espacio_id = h.horario_espacio_id
            LEFT JOIN fusiogas_cursos c ON c.id_curso = h.horario_curso_id
            WHERE r.reserva_instalador_dni = ?";
    if ($courseId !== null) {
        $sql .= ' AND h.horario_curso_id = ?';
    }
    $sql .= " ORDER BY CASE r.resrva_estado
                            WHEN 'confirmada' THEN 0
                            WHEN 'cancelada' THEN 1
                            ELSE 2
                        END,
                        c.fecha_curso DESC,
                        h.horario_inicio,
                        r.reserva_id";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudieron preparar las reservas prácticas: ' . $conn->error);
    }

    if ($courseId === null) {
        $stmt->bind_param('i', $dni);
    } else {
        $stmt->bind_param('ii', $dni, $courseId);
    }
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron consultar las reservas prácticas: ' . $message);
    }

    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron leer las reservas prácticas: ' . $message);
    }

    $reservations = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $reservations;
}

function maygas_bloquear_inscripciones_instalador(mysqli $conn, int $dni): void
{
    // El bloqueo se mantiene hasta cerrar la conexión, después del commit o rollback.
    $stmt = $conn->prepare(
        "SELECT CASE
             WHEN IS_USED_LOCK(CONCAT('maygas_practico:', LEFT(SHA2(DATABASE(), 256), 20), ':', ?)) = CONNECTION_ID()
             THEN 1
             ELSE GET_LOCK(CONCAT('maygas_practico:', LEFT(SHA2(DATABASE(), 256), 20), ':', ?), 5)
         END AS obtenido"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el bloqueo de la inscripción: ' . $conn->error);
    }
    $stmt->bind_param('ii', $dni, $dni);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo bloquear la inscripción: ' . $message);
    }
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$row || (int) $row['obtenido'] !== 1) {
        throw new RuntimeException('No se pudo obtener el bloqueo de la inscripción. Intentá nuevamente.');
    }
}

function maygas_reservas_otros_practicos(mysqli $conn, int $dni, int $courseId, bool $bloquear = false, bool $exigirDestinoPendiente = true): array
{
    $sql = "SELECT r.reserva_id, h.horario_curso_id, c.nombre_curso_maygas,
                   DATE_FORMAT(c.fecha_curso, '%d/%m/%Y') AS fecha_curso,
                   h.horario_inicio, h.horario_fin,
                   e.maygas_espacio_nombre, e.maygas_espacio_direccion
            FROM maygas_reservas_practico r
            INNER JOIN maygas_horarios h ON h.horario_id = r.reserva_horario_id
            INNER JOIN fusiogas_cursos c ON c.id_curso = h.horario_curso_id
            INNER JOIN maygas_espacios e ON e.maygas_espacio_id = h.horario_espacio_id
            WHERE r.reserva_instalador_dni = ? AND r.resrva_estado = 'confirmada'
              AND c.curso_marca = 'maygas' AND c.curso_formato = 'practico'
              AND c.fecha_curso >= CURDATE() AND h.horario_curso_id <> ?";
    if ($exigirDestinoPendiente) {
        $sql .= " AND EXISTS (SELECT 1 FROM fusiogas_cursos destino
                              WHERE destino.id_curso = ? AND destino.fecha_curso >= CURDATE())";
    }
    $sql .= ' ORDER BY r.reserva_id';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta de reservas existentes: ' . $conn->error);
    }
    if ($exigirDestinoPendiente) {
        $stmt->bind_param('iii', $dni, $courseId, $courseId);
    } else {
        $stmt->bind_param('ii', $dni, $courseId);
    }
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron consultar las reservas existentes: ' . $message);
    }
    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron leer las reservas existentes: ' . $message);
    }
    $reservations = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $reservations;
}

function maygas_token_cambio_reserva(array $reservations, int $courseId): string
{
    usort($reservations, static function (array $a, array $b): int {
        return (int) $a['reserva_id'] <=> (int) $b['reserva_id'];
    });
    $snapshot = json_encode($reservations, JSON_INVALID_UTF8_SUBSTITUTE);
    if ($snapshot === false) {
        throw new RuntimeException('No se pudo preparar la confirmación de las reservas.');
    }
    return hash('sha256', $courseId . ':' . $snapshot);
}

class MaygasConfirmacionCambioReserva extends InvalidArgumentException
{
}

function maygas_comprobar_cambio_reserva(mysqli $conn, int $dni, int $courseId, ?string $confirmacion): array
{
    $reservations = maygas_reservas_otros_practicos($conn, $dni, $courseId, true);
    if ($reservations !== [] && (!is_string($confirmacion)
        || !hash_equals(maygas_token_cambio_reserva($reservations, $courseId), $confirmacion))) {
        throw new MaygasConfirmacionCambioReserva('Ya hay una reserva en otro curso práctico. Revisá sus datos y confirmá el cambio.');
    }
    return $reservations;
}

/**
 * Sincroniza el curso MAYGAS y su reserva dentro de la transacción del llamador.
 * La fila del horario se bloquea para que dos cambios simultáneos no excedan el cupo.
 */
function maygas_sincronizar_reserva(
    mysqli $conn,
    int $instaladorId,
    int $dni,
    int $courseId,
    string $courseCode,
    ?int $slotId,
    ?string $expectedStart = null,
    ?string $expectedEnd = null,
    ?string $confirmacionCambio = null
): void {
    $stmt = $conn->prepare(
        'SELECT maygas_curso, maygas_fecha_curso
         FROM maygas_capacitacion
         WHERE maygas_instalador_id = ?
         LIMIT 1
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo bloquear la asignación MAYGAS: ' . $conn->error);
    }
    $stmt->bind_param('i', $instaladorId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo leer la asignación MAYGAS: ' . $message);
    }
    $result = $stmt->get_result();
    $currentAssignment = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    $previousCourseIds = [];
    if (!empty($currentAssignment['maygas_curso'])) {
        $previousCourseCode = (string) $currentAssignment['maygas_curso'];
        $stmt = $conn->prepare(
            "SELECT DISTINCT h.horario_curso_id
             FROM maygas_reservas_practico r
             INNER JOIN maygas_horarios h ON h.horario_id = r.reserva_horario_id
             INNER JOIN fusiogas_cursos c ON c.id_curso = h.horario_curso_id
             WHERE r.reserva_instalador_dni = ?
               AND r.resrva_estado = 'confirmada'
               AND c.curso_marca = 'maygas'
               AND c.nombre_curso_maygas = ?"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la búsqueda del curso anterior: ' . $conn->error);
        }
        $stmt->bind_param('is', $dni, $previousCourseCode);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar el curso anterior: ' . $message);
        }
        $result = $stmt->get_result();
        if ($result) {
            while ($previousCourse = $result->fetch_assoc()) {
                $previousCourseIds[] = (int) $previousCourse['horario_curso_id'];
            }
        }
        $stmt->close();
    }

    $isPractical = false;
    if ($courseCode !== '') {
        $stmt = $conn->prepare(
            "SELECT nombre_curso_maygas, curso_formato
             FROM fusiogas_cursos
             WHERE id_curso = ? AND curso_marca = 'maygas'
             LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la validación del curso: ' . $conn->error);
        }
        $stmt->bind_param('i', $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo validar el curso seleccionado: ' . $message);
        }
        $result = $stmt->get_result();
        $course = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$course || (string) $course['nombre_curso_maygas'] !== $courseCode) {
            throw new InvalidArgumentException('El curso MAYGAS seleccionado ya no es válido.');
        }
        $isPractical = $course['curso_formato'] === 'practico';
    } elseif ($courseId !== 0) {
        throw new InvalidArgumentException('El curso MAYGAS seleccionado no es válido.');
    }

    if ($isPractical) {
        if ($slotId === null) {
            throw new InvalidArgumentException('Seleccioná un horario para el curso práctico MAYGAS.');
        }

        maygas_bloquear_inscripciones_instalador($conn, $dni);
        $otherReservations = maygas_comprobar_cambio_reserva($conn, $dni, $courseId, $confirmacionCambio);
        $previousCourseIds = array_map(static function (array $reservation): int {
            return (int) $reservation['horario_curso_id'];
        }, $otherReservations);

        $stmt = $conn->prepare(
            'SELECT horario_cupo, horario_inicio, horario_fin
             FROM maygas_horarios
             WHERE horario_id = ? AND horario_curso_id = ? AND activo = 1
             LIMIT 1
             FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la validación del horario: ' . $conn->error);
        }
        $stmt->bind_param('ii', $slotId, $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo validar el horario seleccionado: ' . $message);
        }
        $result = $stmt->get_result();
        $slot = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$slot) {
            throw new InvalidArgumentException('El horario seleccionado no está activo para este curso.');
        }
        if (
            $expectedStart !== null
            && $expectedEnd !== null
            && (
                substr((string) $slot['horario_inicio'], 0, 5) !== $expectedStart
                || substr((string) $slot['horario_fin'], 0, 5) !== $expectedEnd
            )
        ) {
            throw new InvalidArgumentException('La banda horaria cambió. Actualizá la página y volvé a elegir un horario.');
        }

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS reservas_confirmadas
             FROM maygas_reservas_practico
             WHERE reserva_horario_id = ?
               AND resrva_estado = 'confirmada'
               AND reserva_instalador_dni <> ?"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la validación del cupo: ' . $conn->error);
        }
        $stmt->bind_param('ii', $slotId, $dni);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar el cupo del horario: ' . $message);
        }
        $result = $stmt->get_result();
        $capacity = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$capacity || (int) $capacity['reservas_confirmadas'] >= (int) $slot['horario_cupo']) {
            throw new InvalidArgumentException('Ese horario ya no tiene cupos disponibles. Elegí otro horario.');
        }
    } elseif ($slotId !== null) {
        throw new InvalidArgumentException('Solo se puede asignar un horario a un curso práctico MAYGAS.');
    }

    $courseIdsToCancel = array_unique(array_filter(array_merge($previousCourseIds, [$courseId])));
    foreach ($courseIdsToCancel as $reservationCourseId) {
        $sql = "UPDATE maygas_reservas_practico r
                INNER JOIN maygas_horarios h ON h.horario_id = r.reserva_horario_id
                SET r.resrva_estado = 'cancelada'
                WHERE r.reserva_instalador_dni = ?
                  AND r.resrva_estado = 'confirmada'
                  AND h.horario_curso_id = ?";
        if ($isPractical && (int) $reservationCourseId === $courseId) {
            $sql .= ' AND r.reserva_horario_id <> ?';
        }
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la cancelación de la reserva anterior: ' . $conn->error);
        }
        if ($isPractical && (int) $reservationCourseId === $courseId) {
            $stmt->bind_param('iii', $dni, $reservationCourseId, $slotId);
        } else {
            $stmt->bind_param('ii', $dni, $reservationCourseId);
        }
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo cancelar la reserva anterior: ' . $message);
        }
        $stmt->close();
    }

    if ($isPractical) {
        $stmt = $conn->prepare(
            "SELECT reserva_id
             FROM maygas_reservas_practico
             WHERE reserva_horario_id = ?
               AND reserva_instalador_dni = ?
               AND resrva_estado = 'confirmada'
             LIMIT 1
             FOR UPDATE"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la consulta de la reserva actual: ' . $conn->error);
        }
        $stmt->bind_param('ii', $slotId, $dni);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar la reserva actual: ' . $message);
        }
        $result = $stmt->get_result();
        $existingReservation = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$existingReservation) {
            $stmt = $conn->prepare(
                "INSERT INTO maygas_reservas_practico
                    (reserva_horario_id, reserva_instalador_dni, resrva_estado)
                 VALUES (?, ?, 'confirmada')"
            );
            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la nueva reserva: ' . $conn->error);
            }
            $stmt->bind_param('ii', $slotId, $dni);
            if (!$stmt->execute()) {
                $message = $stmt->error;
                $stmt->close();
                throw new RuntimeException('No se pudo guardar la nueva reserva: ' . $message);
            }
            $stmt->close();
        }
    }
}

/** Devuelve los espacios activos ordenados por nombre. */
function maygas_listar_espacios(mysqli $conn): array
{
    $result = $conn->query(
        "SELECT maygas_espacio_id, maygas_espacio_nombre, maygas_espacio_direccion, maygas_espacio_maps_url
         FROM maygas_espacios
         WHERE maygas_espacio_activo = 1
         ORDER BY maygas_espacio_nombre"
    );
    if (!$result) {
        throw new RuntimeException('No se pudieron cargar los espacios: ' . $conn->error);
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}

/** true si el espacio existe y está activo. */
function maygas_espacio_activo_existe(mysqli $conn, int $spaceId): bool
{
    $stmt = $conn->prepare(
        "SELECT maygas_espacio_id
         FROM maygas_espacios
         WHERE maygas_espacio_id = ? AND maygas_espacio_activo = 1
         LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta del espacio: ' . $conn->error);
    }

    $stmt->bind_param('i', $spaceId);
    if (!$stmt->execute()) {
        $msg = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el espacio: ' . $msg);
    }

    $result = $stmt->get_result();
    $exists = $result && $result->fetch_assoc() !== null;
    $stmt->close();

    return $exists;
}

/* ---------------------------------------------------------------------
 * Validaciones
 * ------------------------------------------------------------------- */

/** true si es un enlace HTTPS de Google Maps. */
function maygas_es_url_google_maps(string $url): bool
{
    if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $parts = parse_url($url);
    if (!is_array($parts)) {
        return false;
    }

    $scheme = strtolower($parts['scheme'] ?? '');
    $host   = strtolower($parts['host'] ?? '');
    $path   = $parts['path'] ?? '';

    return $scheme === 'https' && (
        in_array($host, ['maps.app.goo.gl', 'maps.google.com'], true)
        || (
            in_array($host, ['google.com', 'www.google.com', 'goo.gl', 'g.co'], true)
            && strpos($path, '/maps') === 0
        )
    );
}

/** Valida los datos de un espacio nuevo. Devuelve '' si está todo bien. */
function maygas_validar_espacio_nuevo(string $nombre, string $direccion, string $mapsUrl): string
{
    if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 100) {
        return 'Ingresá el nombre del espacio (hasta 100 caracteres).';
    }
    if (mb_strlen($direccion, 'UTF-8') > 255) {
        return 'La dirección no puede superar los 255 caracteres.';
    }
    if (mb_strlen($mapsUrl, 'UTF-8') > 500) {
        return 'El enlace de Google Maps no puede superar los 500 caracteres.';
    }
    if ($mapsUrl !== '' && !maygas_es_url_google_maps($mapsUrl)) {
        return 'Ingresá un enlace HTTPS válido de Google Maps.';
    }
    return '';
}

/**
 * Valida las franjas horarias.
 * Devuelve [array $franjas, string $error]. Si hay error, $franjas queda vacío.
 */
function maygas_validar_franjas($starts, $ends, $capacities): array
{
    if (
        !is_array($starts) || !is_array($ends) || !is_array($capacities)
        || count($starts) < 1 || count($starts) > MAYGAS_MAX_FRANJAS
    ) {
        return [[], 'Agregá entre 1 y ' . MAYGAS_MAX_FRANJAS . ' franjas horarias.'];
    }

    $slots = [];

    foreach ($starts as $index => $start) {
        $end = $ends[$index] ?? '';
        $capacityInput = $capacities[$index] ?? '';

        $startTime = is_string($start) ? DateTimeImmutable::createFromFormat('!H:i', $start) : false;
        $endTime   = is_string($end) ? DateTimeImmutable::createFromFormat('!H:i', $end) : false;
        $capacity  = is_string($capacityInput)
            ? filter_var($capacityInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        if (
            !$startTime || $startTime->format('H:i') !== $start
            || !$endTime || $endTime->format('H:i') !== $end
            || $end <= $start
            || $capacity === false
        ) {
            return [[], 'Revisá el horario y el cupo de cada franja. El fin debe ser posterior al inicio y el cupo mayor a cero.'];
        }

        $slots[] = ['inicio' => $start, 'fin' => $end, 'cupo' => $capacity];
    }

    return [$slots, ''];
}

/* ---------------------------------------------------------------------
 * Guardado
 * ------------------------------------------------------------------- */

/**
 * Guarda (en una transacción) el espacio nuevo, si corresponde, y todas las franjas.
 *
 * @param int|null   $spaceId  id de un espacio existente, o null si se crea uno nuevo
 * @param array|null $newSpace ['nombre' => string, 'direccion' => ?string, 'maps_url' => ?string]
 * @param array      $slots    resultado de maygas_validar_franjas()
 * @throws mysqli_sql_exception|RuntimeException si algo falla (se hace rollback)
 */
function maygas_guardar_espacio_y_franjas(mysqli $conn, int $courseId, ?int $spaceId, ?array $newSpace, array $slots): void
{
    $conn->begin_transaction();

    try {
        maygas_bloquear_curso_practico($conn, $courseId);

        $stmt = $conn->prepare(
            "SELECT horario_id, horario_espacio_id, horario_inicio, horario_fin
             FROM maygas_horarios
             WHERE horario_curso_id = ? AND activo = 1
             ORDER BY horario_id
             FOR UPDATE"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudieron bloquear las franjas existentes: ' . $conn->error);
        }
        $stmt->bind_param('i', $courseId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudieron bloquear las franjas existentes: ' . $message);
        }
        $result = $stmt->get_result();
        $existingSlots = [];
        if ($result) {
            while ($existing = $result->fetch_assoc()) {
                $existingSlots[(int) $existing['horario_id']] = $existing;
            }
        }
        $stmt->close();

        if (maygas_contar_inscriptos_curso_practico($conn, $courseId) > 0) {
            throw new InvalidArgumentException('Ya hay inscriptos, reservas o personas en lista de espera. No se pueden modificar las bandas.');
        }

        $submittedIds = [];
        $updatedSlots = [];
        $newSlots = [];
        foreach ($slots as $slot) {
            if ($slot['id'] === null) {
                $newSlots[] = $slot;
                continue;
            }

            $slotId = (int) $slot['id'];
            if (!isset($existingSlots[$slotId])) {
                throw new InvalidArgumentException('Una de las bandas ya no pertenece al curso. Actualizá la página e intentá nuevamente.');
            }
            if (isset($submittedIds[$slotId])) {
                throw new InvalidArgumentException('La misma banda no puede aparecer más de una vez.');
            }
            $submittedIds[$slotId] = true;

            $current = $existingSlots[$slotId];
            if (
                substr((string) $current['horario_inicio'], 0, 5) !== $slot['original_inicio']
                || substr((string) $current['horario_fin'], 0, 5) !== $slot['original_fin']
            ) {
                throw new InvalidArgumentException('Una banda fue modificada en otra sesión. Actualizá la página e intentá nuevamente.');
            }
            $updatedSlots[] = $slot;
        }

        if (count($submittedIds) !== count($existingSlots)) {
            throw new InvalidArgumentException('Actualizá todas las bandas existentes. No se eliminó ninguna.');
        }

        if ($newSlots !== [] && $spaceId === null) {
            if ($newSpace === null) {
                throw new InvalidArgumentException('Completá los datos del nuevo espacio.');
            }
            $stmt = $conn->prepare(
                "INSERT INTO maygas_espacios
                 (maygas_espacio_nombre, maygas_espacio_direccion, maygas_espacio_maps_url)
                 VALUES (?, ?, ?)"
            );
            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $stmt->bind_param('sss', $newSpace['nombre'], $newSpace['direccion'], $newSpace['maps_url']);
            if (!$stmt->execute()) {
                $msg = $stmt->error;
                $code = $stmt->errno;
                $stmt->close();
                throw new RuntimeException($msg, $code);
            }
            $spaceId = (int) $conn->insert_id;
            $stmt->close();
        }

        if ($updatedSlots !== []) {
            $stmt = $conn->prepare(
                'UPDATE maygas_horarios
                 SET horario_inicio = ?, horario_fin = ?, horario_cupo = ?
                 WHERE horario_id = ? AND horario_curso_id = ? AND activo = 1'
            );
            if (!$stmt) {
                throw new RuntimeException('No se pudieron actualizar las bandas: ' . $conn->error);
            }
            foreach ($updatedSlots as $slot) {
                $start = $slot['inicio'];
                $end = $slot['fin'];
                $capacity = (int) $slot['cupo'];
                $slotId = (int) $slot['id'];
                $stmt->bind_param('ssiii', $start, $end, $capacity, $slotId, $courseId);
                if (!$stmt->execute()) {
                    $message = $stmt->error;
                    $code = $stmt->errno;
                    $stmt->close();
                    throw new RuntimeException($message, $code);
                }
            }
            $stmt->close();
        }

        if ($newSlots !== []) {
            foreach ($newSlots as $slot) {
                maygas_guardar_nueva_franja_curso_practico($conn, $courseId, (int) $spaceId, $slot);
            }
        }

        if (!$conn->commit()) {
            throw new RuntimeException('No se pudieron confirmar los cambios de horario.');
        }
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/* ---------------------------------------------------------------------
 * Orquestador del POST
 * ------------------------------------------------------------------- */

/**
 * Procesa el formulario completo: CSRF, validaciones y guardado.
 * Devuelve '' si se guardó bien, o el mensaje de error a mostrar.
 */
function maygas_procesar_formulario(mysqli $conn, int $courseId): string
{
    if (!maygas_csrf_valido($_POST['csrf_token'] ?? '')) {
        return 'La sesión del formulario venció. Actualizá la página e intentá nuevamente.';
    }

    try {
        if (maygas_contar_inscriptos_curso_practico($conn, $courseId) > 0) {
            return 'Ya hay inscriptos, reservas o personas en lista de espera. No se pueden modificar las bandas.';
        }
    } catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
        maygas_log($e->getMessage());
        return 'No se pudo verificar si el curso tiene inscriptos. Intentá nuevamente.';
    }

    // Franjas
    [$slots, $error] = maygas_validar_franjas(
        $_POST['horario_inicio'] ?? [],
        $_POST['horario_fin'] ?? [],
        $_POST['horario_cupo'] ?? []
    );
    if ($error !== '') {
        return $error;
    }

    $slotIds = $_POST['horario_id'] ?? null;
    $originalStarts = $_POST['horario_inicio_original'] ?? null;
    $originalEnds = $_POST['horario_fin_original'] ?? null;
    if (
        !is_array($slotIds) || count($slotIds) !== count($slots)
        || !is_array($originalStarts) || count($originalStarts) !== count($slots)
        || !is_array($originalEnds) || count($originalEnds) !== count($slots)
    ) {
        return 'Actualizá la página y volvé a cargar las bandas del curso.';
    }

    $seenIds = [];
    $seenNewStarts = [];
    foreach ($slots as $index => &$slot) {
        $rawId = $slotIds[$index] ?? null;
        if ($rawId === '' || $rawId === null) {
            if (isset($seenNewStarts[$slot['inicio']])) {
                return 'No puede haber dos bandas nuevas con la misma hora de inicio en el mismo espacio.';
            }
            $seenNewStarts[$slot['inicio']] = true;
            $slot['id'] = null;
            continue;
        }

        if ((!is_string($rawId) && !is_int($rawId)) || !ctype_digit((string) $rawId)) {
            return 'Una de las bandas indicadas no es válida.';
        }
        $slotId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($slotId === false || isset($seenIds[$slotId])) {
            return 'Una de las bandas indicadas no es válida.';
        }
        $seenIds[$slotId] = true;
        $slot['id'] = (int) $slotId;

        $originalStart = $originalStarts[$index] ?? null;
        $originalEnd = $originalEnds[$index] ?? null;
        if (
            !is_string($originalStart)
            || !is_string($originalEnd)
            || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $originalStart) !== 1
            || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $originalEnd) !== 1
        ) {
            return 'Una banda fue modificada. Actualizá la página e intentá nuevamente.';
        }
        $slot['original_inicio'] = $originalStart;
        $slot['original_fin'] = $originalEnd;
    }
    unset($slot);

    $hasNewSlots = false;
    foreach ($slots as $slot) {
        if ($slot['id'] === null) {
            $hasNewSlots = true;
            break;
        }
    }

    $spaceId = null;
    $newSpace = null;
    if ($hasNewSlots) {
        $choice = $_POST['espacio_id'] ?? '';
        $esNuevo = $choice === 'nuevo';
        if (!$esNuevo && (!is_string($choice) || !ctype_digit($choice))) {
            return 'Seleccioná un espacio válido para las nuevas bandas.';
        }

        if ($esNuevo) {
            $nombre    = is_string($_POST['maygas_espacio_nombre'] ?? null) ? trim($_POST['maygas_espacio_nombre']) : '';
            $direccion = is_string($_POST['maygas_espacio_direccion'] ?? null) ? trim($_POST['maygas_espacio_direccion']) : '';
            $mapsUrl   = is_string($_POST['maygas_espacio_maps_url'] ?? null) ? trim($_POST['maygas_espacio_maps_url']) : '';

            $error = maygas_validar_espacio_nuevo($nombre, $direccion, $mapsUrl);
            if ($error !== '') {
                return $error;
            }

            $newSpace = [
                'nombre'    => $nombre,
                'direccion' => $direccion === '' ? null : $direccion,
                'maps_url'  => $mapsUrl === '' ? null : $mapsUrl,
            ];
        } else {
            $spaceId = (int) $choice;
            try {
                if (!maygas_espacio_activo_existe($conn, $spaceId)) {
                    return 'El espacio seleccionado ya no está disponible. Actualizá la página.';
                }
            } catch (mysqli_sql_exception | RuntimeException $e) {
                maygas_log($e->getMessage());
                return 'No se pudo verificar el espacio. Intentá nuevamente.';
            }
        }
    }

    // Guardar
    try {
        maygas_guardar_espacio_y_franjas($conn, $courseId, $spaceId, $newSpace, $slots);
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    } catch (mysqli_sql_exception | RuntimeException $e) {
        maygas_log(sprintf(
            'No se pudieron guardar las franjas prácticas Maygas (código %d): %s',
            $e->getCode(),
            $e->getMessage()
        ));
        return (int) $e->getCode() === 1062
            ? 'Ya existe una franja con esa hora de inicio en el espacio seleccionado para este curso.'
            : 'No se pudieron guardar el espacio y los horarios. Revisá los datos e intentá nuevamente.';
    }

    unset($_SESSION['curso_practico_csrf']);
    return '';
}