<?php

function maygas_qr_cargar_curso_por_codigo(mysqli $conn, string $courseCode): ?array
{
    $stmt = $conn->prepare(
        'SELECT id_curso, nombre_curso_maygas, curso_marca, curso_formato, fecha_curso,
                auditorio_curso, provincia_curso
         FROM fusiogas_cursos
         WHERE nombre_curso_maygas = ? AND curso_marca = \'maygas\'
         LIMIT 1'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la búsqueda del curso: ' . $conn->error);
    }

    $stmt->bind_param('s', $courseCode);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el curso: ' . $message);
    }

    $result = $stmt->get_result();
    $course = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $course ?: null;
}

function maygas_qr_cargar_curso_practico(mysqli $conn, int $courseId): ?array
{
    $stmt = $conn->prepare(
        "SELECT id_curso, nombre_curso_maygas, curso_marca, curso_formato, fecha_curso,
                auditorio_curso, provincia_curso
         FROM fusiogas_cursos
         WHERE id_curso = ? AND curso_marca = 'maygas' AND curso_formato = 'practico'
         LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la validación del curso: ' . $conn->error);
    }

    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo validar el curso: ' . $message);
    }

    $result = $stmt->get_result();
    $course = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $course ?: null;
}

function maygas_qr_horarios_seleccionables(array $slots): array
{
    return array_values(array_filter($slots, static function (array $slot): bool {
        return (int) ($slot['cupos_disponibles'] ?? 0) > 0
            && (int) ($slot['reservado_por_instalador'] ?? 0) !== 1;
    }));
}

function maygas_qr_validar_datos_inscripcion(array $input): array
{
    $required = [
        'nombre' => 'Ingresá tu nombre.',
        'apellido' => 'Ingresá tu apellido.',
        'celular' => 'Ingresá tu número de celular.',
        'mail' => 'Ingresá un correo electrónico válido.',
        'selectp' => 'Seleccioná una provincia.',
        'selectlocalidad' => 'Seleccioná una localidad.',
    ];
    $data = [];
    foreach ($required as $field => $message) {
        $value = trim((string) ($input[$field] ?? ''));
        if ($value === '') {
            throw new InvalidArgumentException($message);
        }
        $data[$field] = $value;
    }

    $dni = filter_var($input['dni'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($dni === false) {
        throw new InvalidArgumentException('El DNI ingresado no es válido.');
    }
    $data['dni'] = (int) $dni;

    $email = filter_var($data['mail'], FILTER_VALIDATE_EMAIL);
    if ($email === false) {
        throw new InvalidArgumentException('Ingresá un correo electrónico válido.');
    }
    if (strcasecmp($data['mail'], trim((string) ($input['confirmail'] ?? ''))) !== 0) {
        throw new InvalidArgumentException('Los correos electrónicos no coinciden.');
    }

    $matriculado = (string) ($input['matriculado'] ?? '');
    if (!in_array($matriculado, ['si', 'no'], true)) {
        throw new InvalidArgumentException('Indicá si sos gasista matriculado.');
    }
    $data['matriculado'] = $matriculado;

    $day = trim((string) ($input['dia'] ?? ''));
    $month = trim((string) ($input['mes'] ?? ''));
    $year = trim((string) ($input['ano'] ?? ''));
    if ($day === '' && $month === '' && $year === '') {
        $data['nacimiento'] = null;
    } else {
        if (
            !preg_match('/^\d{1,2}$/D', $day)
            || !preg_match('/^\d{1,2}$/D', $month)
            || !preg_match('/^\d{1,5}$/D', $year)
        ) {
            throw new InvalidArgumentException('Ingresá una fecha de nacimiento válida.');
        }

        $dayNumber = (int) $day;
        $monthNumber = (int) $month;
        $yearNumber = (int) $year;
        if (!checkdate($monthNumber, $dayNumber, $yearNumber)) {
            throw new InvalidArgumentException('Ingresá una fecha de nacimiento válida.');
        }
        $data['nacimiento'] = sprintf('%04d-%02d-%02d', $yearNumber, $monthNumber, $dayNumber);
    }

    $data['prefijo_telefono'] = trim((string) ($input['prefijo_telefono'] ?? ''));
    $data['telefono'] = trim((string) ($input['telefono'] ?? ''));
    $data['prefijo_celular'] = trim((string) ($input['prefijo_celular'] ?? ''));
    foreach (['termofusiona', 'capacitacion'] as $field) {
        $value = trim((string) ($input[$field] ?? ''));
        if ($value !== '' && !in_array($value, ['si', 'no'], true)) {
            throw new InvalidArgumentException('Uno de los datos de capacitación no es válido.');
        }
        $data[$field] = $value;
    }

    if ($matriculado === 'si') {
        $matricula = filter_var($input['matricula'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $category = (string) ($input['categoria'] ?? '');
        $licensor = trim((string) ($input['cat_otorgada'] ?? ''));
        if ($matricula === false || !in_array($category, ['1', '2', '3'], true) || $licensor === '') {
            throw new InvalidArgumentException('Completá los datos de la matrícula.');
        }
        $data['matricula'] = (string) $matricula;
        $data['categoria'] = $category;
        $data['cat_otorgada'] = $licensor;
    } else {
        $data['matricula'] = '';
        $data['categoria'] = '';
        $data['cat_otorgada'] = '';
    }

    return $data;
}

function maygas_qr_obtener_token(): string
{
    if (empty($_SESSION['qr_practico_csrf'])) {
        $_SESSION['qr_practico_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['qr_practico_csrf'];
}

function maygas_qr_token_valido($token): bool
{
    return is_string($token)
        && !empty($_SESSION['qr_practico_csrf'])
        && hash_equals($_SESSION['qr_practico_csrf'], $token);
}

function maygas_qr_guardar_instalador(mysqli $conn, array $data, array $course, bool $preservarCurso = false): int
{
    $dni = (int) $data['dni'];
    $stmt = $conn->prepare(
        'SELECT id, fecha_curso
         FROM fusiogas_capacitacion
         WHERE dni = ?
         ORDER BY id DESC
         LIMIT 1
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la búsqueda del instalador: ' . $conn->error);
    }
    $stmt->bind_param('i', $dni);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el instalador: ' . $message);
    }
    $result = $stmt->get_result();
    $installer = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    $name = $data['nombre'];
    $surname = $data['apellido'];
    $birthDate = $data['nacimiento'];
    $phonePrefix = $data['prefijo_telefono'];
    $phone = $data['telefono'];
    $mobilePrefix = $data['prefijo_celular'];
    $mobile = $data['celular'];
    $email = $data['mail'];
    $locality = $data['selectlocalidad'];
    $province = $data['selectp'];
    $registered = $data['matriculado'];
    $licenseNumber = $data['matricula'];
    $category = $data['categoria'];
    $licensor = $data['cat_otorgada'];
    $fusionTraining = $data['termofusiona'];
    $training = $data['capacitacion'];
    if ($preservarCurso && !$installer) {
        throw new RuntimeException('No se encontró el instalador de la reserva existente.');
    }
    $courseDate = $preservarCurso ? $installer['fecha_curso'] : (string) $course['fecha_curso'];

    if ($installer) {
        $installerId = (int) $installer['id'];
        $stmt = $conn->prepare(
            "UPDATE fusiogas_capacitacion SET
                fecha_inscripcion = CURDATE(),
                nombre = ?,
                apellido = ?,
                nacimiento = COALESCE(?, nacimiento),
                prefijo_telefono = ?,
                telefono = ?,
                prefijo_celular = ?,
                celular = ?,
                mail = ?,
                localidad = ?,
                provincia = ?,
                matriculado = ?,
                matricula = ?,
                categoria = ?,
                cat_otorgada = ?,
                termofusiona = ?,
                capacitacion = ?,
                contacto_alta = 'qr',
                curso = 'maygas',
                fecha_curso = ?
             WHERE id = ?"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la actualización del instalador: ' . $conn->error);
        }
        $stmt->bind_param(
            'sssssssssssssssssi',
            $name,
            $surname,
            $birthDate,
            $phonePrefix,
            $phone,
            $mobilePrefix,
            $mobile,
            $email,
            $locality,
            $province,
            $registered,
            $licenseNumber,
            $category,
            $licensor,
            $fusionTraining,
            $training,
            $courseDate,
            $installerId
        );
    } else {
        $order = null;
        if ($registered === 'si') {
            $result = $conn->query(
                "SELECT orden
                 FROM fusiogas_capacitacion
                 WHERE matriculado = 'si'
                 ORDER BY orden DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            if (!$result) {
                throw new RuntimeException('No se pudo consultar el orden de inscripción: ' . $conn->error);
            }
            $lastOrder = $result->fetch_assoc();
            $order = $lastOrder ? (int) $lastOrder['orden'] + 1 : 1;
        }

        if ($registered === 'si') {
            $stmt = $conn->prepare(
                "INSERT INTO fusiogas_capacitacion SET
                    fecha_inscripcion = CURDATE(),
                    nombre = ?,
                    apellido = ?,
                    nacimiento = ?,
                    dni = ?,
                    prefijo_telefono = ?,
                    telefono = ?,
                    prefijo_celular = ?,
                    celular = ?,
                    mail = ?,
                    localidad = ?,
                    provincia = ?,
                    matriculado = ?,
                    matricula = ?,
                    categoria = ?,
                    cat_otorgada = ?,
                    termofusiona = ?,
                    capacitacion = ?,
                    orden = ?,
                    contacto_alta = 'qr',
                    curso = 'maygas',
                    fecha_curso = ?"
            );
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO fusiogas_capacitacion SET
                    fecha_inscripcion = CURDATE(),
                    nombre = ?,
                    apellido = ?,
                    nacimiento = ?,
                    dni = ?,
                    prefijo_telefono = ?,
                    telefono = ?,
                    prefijo_celular = ?,
                    celular = ?,
                    mail = ?,
                    localidad = ?,
                    provincia = ?,
                    matriculado = ?,
                    termofusiona = ?,
                    capacitacion = ?,
                    contacto_alta = 'qr',
                    curso = 'maygas',
                    fecha_curso = ?"
            );
        }
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar el alta del instalador: ' . $conn->error);
        }
        if ($registered === 'si') {
            $licenseNumberValue = (int) $licenseNumber;
            $categoryValue = (int) $category;
            $stmt->bind_param(
                'sssi' . str_repeat('s', 8) . 'iisssis',
                $name,
                $surname,
                $birthDate,
                $dni,
                $phonePrefix,
                $phone,
                $mobilePrefix,
                $mobile,
                $email,
                $locality,
                $province,
                $registered,
                $licenseNumberValue,
                $categoryValue,
                $licensor,
                $fusionTraining,
                $training,
                $order,
                $courseDate
            );
        } else {
            $stmt->bind_param(
                'sssi' . str_repeat('s', 11),
                $name,
                $surname,
                $birthDate,
                $dni,
                $phonePrefix,
                $phone,
                $mobilePrefix,
                $mobile,
                $email,
                $locality,
                $province,
                $registered,
                $fusionTraining,
                $training,
                $courseDate
            );
        }
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo guardar el instalador: ' . $message);
        }
        $installerId = (int) $stmt->insert_id;
        $stmt->close();
        return $installerId;
    }

    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo actualizar el instalador: ' . $message);
    }
    $stmt->close();

    return $installerId;
}

function maygas_qr_asegurar_registro_maygas(
    mysqli $conn,
    int $installerId,
    int $dni,
    array $course
): void {
    $stmt = $conn->prepare(
        'SELECT maygas_instalador_id
         FROM maygas_capacitacion
         WHERE maygas_instalador_id = ?
         LIMIT 1
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la búsqueda de la inscripción MAYGAS: ' . $conn->error);
    }
    $stmt->bind_param('i', $installerId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar la inscripción MAYGAS: ' . $message);
    }
    $result = $stmt->get_result();
    $record = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($record) {
        return;
    }

    $courseDate = (string) $course['fecha_curso'];
    $courseCode = (string) $course['nombre_curso_maygas'];
    $stmt = $conn->prepare(
        "INSERT INTO maygas_capacitacion
            (maygas_instalador_id, maygas_instalador_dni, maygas_asistio,
             maygas_fecha_curso, maygas_curso, maygas_contacto_alta)
         VALUES (?, ?, 'off', ?, ?, 'formulario qr')"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el alta MAYGAS: ' . $conn->error);
    }
    $stmt->bind_param('iiss', $installerId, $dni, $courseDate, $courseCode);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo guardar la inscripción MAYGAS: ' . $message);
    }
    $stmt->close();
}

function maygas_qr_actualizar_registro_maygas(
    mysqli $conn,
    int $installerId,
    int $dni,
    array $course
): void {
    $courseDate = (string) $course['fecha_curso'];
    $courseCode = (string) $course['nombre_curso_maygas'];
    $stmt = $conn->prepare(
        "UPDATE maygas_capacitacion SET
            maygas_instalador_dni = ?,
            maygas_asistio = 'off',
            maygas_fecha_curso = ?,
            maygas_curso = ?,
            maygas_contacto_alta = 'formulario qr'
         WHERE maygas_instalador_id = ?"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la actualización MAYGAS: ' . $conn->error);
    }
    $stmt->bind_param('issi', $dni, $courseDate, $courseCode, $installerId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo actualizar la inscripción MAYGAS: ' . $message);
    }
    $stmt->close();
}

function maygas_qr_obtener_resumen(mysqli $conn, int $courseId, int $slotId): array
{
    $stmt = $conn->prepare(
        "SELECT c.id_curso, c.nombre_curso_maygas,
                DATE_FORMAT(c.fecha_curso, '%d/%m/%Y') AS fecha_curso,
                c.curso_marca, e.maygas_espacio_nombre, e.maygas_espacio_direccion,
                h.horario_inicio, h.horario_fin
         FROM maygas_horarios h
         INNER JOIN maygas_espacios e ON e.maygas_espacio_id = h.horario_espacio_id
         INNER JOIN fusiogas_cursos c ON c.id_curso = h.horario_curso_id
         WHERE h.horario_id = ? AND c.id_curso = ? AND h.activo = 1
         LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el resumen de la reserva: ' . $conn->error);
    }
    $stmt->bind_param('ii', $slotId, $courseId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el resumen de la reserva: ' . $message);
    }
    $result = $stmt->get_result();
    $summary = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$summary) {
        throw new RuntimeException('No se pudo recuperar el resumen de la reserva confirmada.');
    }

    return $summary;
}

function maygas_qr_confirmar_reserva(
    mysqli $conn,
    array $data,
    array $course,
    int $slotId,
    string $expectedStart,
    string $expectedEnd,
    ?string $confirmacionCambio = null
): array {
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar la confirmación de la inscripción.');
    }

    try {
        $courseId = (int) $course['id_curso'];
        maygas_bloquear_curso_practico($conn, $courseId, (string) $course['nombre_curso_maygas']);

        maygas_bloquear_inscripciones_instalador($conn, (int) $data['dni']);
        maygas_comprobar_cambio_reserva($conn, (int) $data['dni'], $courseId, $confirmacionCambio);
        $installerId = maygas_qr_guardar_instalador($conn, $data, $course);
        $dni = (int) $data['dni'];
        $courseCode = (string) $course['nombre_curso_maygas'];

        maygas_qr_asegurar_registro_maygas($conn, $installerId, $dni, $course);
        maygas_sincronizar_reserva(
            $conn,
            $installerId,
            $dni,
            $courseId,
            $courseCode,
            $slotId,
            $expectedStart,
            $expectedEnd,
            $confirmacionCambio
        );
        maygas_qr_actualizar_registro_maygas($conn, $installerId, $dni, $course);

        $stmt = $conn->prepare(
            'DELETE FROM maygas_lista_espera_practico
             WHERE lista_espera_curso_id = ? AND lista_espera_instalador_dni = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la actualización de la lista de espera: ' . $conn->error);
        }
        $stmt->bind_param('ii', $courseId, $dni);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo actualizar la lista de espera: ' . $message);
        }
        $stmt->close();

        $summary = maygas_qr_obtener_resumen($conn, $courseId, $slotId);

        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar la inscripción y la reserva.');
        }

        return $summary;
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }
}

function maygas_qr_enviar_aviso_lista_espera(array $data, array $course): bool
{
    $to = 'ximenamay@gmail.com';
    $subject = 'instalador para lista de espera';
    $headers = "From: arodriguez@industriassaladillo.com.ar\r\n";
    $headers .= "Reply-To: arodriguez@industriassaladillo.com.ar\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $message = implode("\r\n", [
        'Solicitud para la lista de espera de un curso práctico MAYGAS.',
        '',
        'Instalador: ' . $data['nombre'] . ' ' . $data['apellido'],
        'DNI: ' . $data['dni'],
        'Celular: ' . $data['prefijo_celular'] . ' ' . $data['celular'],
        'Correo: ' . $data['mail'],
        'Curso MAYGAS: ' . $course['nombre_curso_maygas'],
        'Fecha del curso: ' . $course['fecha_curso'],
        'Lugar del curso: ' . $course['auditorio_curso'] . ', ' . $course['provincia_curso'],
    ]);

    $sent = mail($to, $subject, $message, $headers);
    if (!$sent) {
        error_log('No se pudo enviar el aviso de lista de espera MAYGAS al contacto designado.');
    }

    return $sent;
}

function maygas_qr_registrar_lista_espera(mysqli $conn, array $data, array $course): bool
{
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar el registro en lista de espera.');
    }

    try {
        $courseId = (int) $course['id_curso'];
        maygas_bloquear_curso_practico($conn, $courseId, (string) $course['nombre_curso_maygas']);

        $dni = (int) $data['dni'];
        maygas_bloquear_inscripciones_instalador($conn, $dni);
        $otherReservations = maygas_reservas_otros_practicos($conn, $dni, $courseId, true, false);
        $installerId = maygas_qr_guardar_instalador($conn, $data, $course, $otherReservations !== []);
        if ($otherReservations === []) {
            maygas_qr_asegurar_registro_maygas($conn, $installerId, $dni, $course);
            maygas_qr_actualizar_registro_maygas($conn, $installerId, $dni, $course);
        }

        $stmt = $conn->prepare(
            'INSERT INTO maygas_lista_espera_practico
                (lista_espera_curso_id, lista_espera_instalador_id, lista_espera_instalador_dni)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE lista_espera_id = LAST_INSERT_ID(lista_espera_id)'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar el registro en lista de espera: ' . $conn->error);
        }
        $stmt->bind_param('iii', $courseId, $installerId, $dni);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo registrar la lista de espera: ' . $message);
        }
        $stmt->close();

        $stmt = $conn->prepare(
            'SELECT lista_espera_id, lista_espera_aviso_enviado
             FROM maygas_lista_espera_practico
             WHERE lista_espera_curso_id = ? AND lista_espera_instalador_dni = ?
             LIMIT 1
             FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la consulta de lista de espera: ' . $conn->error);
        }
        $stmt->bind_param('ii', $courseId, $dni);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar la lista de espera: ' . $message);
        }
        $result = $stmt->get_result();
        $waitlist = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$waitlist) {
            throw new RuntimeException('No se pudo recuperar el registro de lista de espera.');
        }

        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar el registro en lista de espera.');
        }
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }

    if ((int) $waitlist['lista_espera_aviso_enviado'] === 1) {
        return true;
    }

    $sent = maygas_qr_enviar_aviso_lista_espera($data, $course);
    if (!$sent) {
        return false;
    }

    $waitlistId = (int) $waitlist['lista_espera_id'];
    $stmt = $conn->prepare(
        'UPDATE maygas_lista_espera_practico
         SET lista_espera_aviso_enviado = 1
         WHERE lista_espera_id = ?'
    );
    if (!$stmt) {
        error_log('No se pudo preparar la actualización del aviso de lista de espera: ' . $conn->error);
        return true;
    }
    $stmt->bind_param('i', $waitlistId);
    if (!$stmt->execute()) {
        error_log('No se pudo guardar el estado del aviso de lista de espera: ' . $stmt->error);
    }
    $stmt->close();

    return true;
}
