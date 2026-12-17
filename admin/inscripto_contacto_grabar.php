<?php
ob_start();
require_once __DIR__ . '/inc_login_tope.php';
ob_end_clean();

require_once __DIR__ . '/datos.php';
require_once __DIR__ . '/php/maygas.php';

$mostrarError = static function (int $status, string $message): void {
    http_response_code($status);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Error al actualizar</title>';
    echo '<main class="container p-4"><p class="alert alert-danger">'
        . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</p><button class="btn btn-secondary" type="button" onclick="history.back()">Volver al formulario</button></main></html>';
};

$transactionStarted = false;

try {
    $marca = (string) ($_POST['marca'] ?? '');
    $instaladorId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $dni = filter_var($_POST['dni'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (!in_array($marca, ['fusiogas', 'maygas'], true) || $instaladorId === false || $dni === false) {
        throw new InvalidArgumentException('Los datos del instalador no son válidos.');
    }

    $fechaCurso = (string) ($_POST['fecha_curso'] ?? '');
    $contactoFecha = (string) ($_POST['contacto_fecha'] ?? '');
    $contactoForma = (string) ($_POST['contacto_forma'] ?? '');
    $contactoEstado = (string) ($_POST['contacto_estado'] ?? '');
    $asistio = (string) ($_POST['asistio'] ?? '');
    $contactoCredencial = (string) ($_POST['contacto_credencial'] ?? '');
    $cupon = (string) ($_POST['cupon'] ?? '');
    $cuponComercio = (string) ($_POST['cupon_comercio'] ?? '');
    $cursoCalificacion = (string) ($_POST['curso_calificacion'] ?? '');
    $courseCode = trim((string) ($_POST['nombre_curso'] ?? ''));

    if (!$conn->begin_transaction()) {
        throw new RuntimeException('No se pudo iniciar la transacción.');
    }
    $transactionStarted = true;

    $stmt = $conn->prepare(
        'SELECT dni
         FROM fusiogas_capacitacion
         WHERE id = ?
         LIMIT 1
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la validación del instalador: ' . $conn->error);
    }
    $stmt->bind_param('i', $instaladorId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo validar el instalador: ' . $message);
    }
    $result = $stmt->get_result();
    $installer = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$installer || (int) $installer['dni'] !== (int) $dni) {
        throw new InvalidArgumentException('El instalador seleccionado no coincide con el DNI del formulario.');
    }

    if ($marca === 'fusiogas') {
        $sql = "UPDATE fusiogas_capacitacion SET
                    fecha_curso = ?,
                    contacto_forma = ?,
                    contacto_fecha = ?,
                    contacto_estado = ?,
                    contacto_modificado = 'usuario administrador',
                    asistio = ?,
                    contacto_credencial = ?,
                    cupon = ?,
                    cupon_comercio = ?,
                    curso_calificacion = ?,
                    curso = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la actualización FUSIOGAS: ' . $conn->error);
        }
        $stmt->bind_param(
            'ssssssssssi',
            $fechaCurso,
            $contactoForma,
            $contactoFecha,
            $contactoEstado,
            $asistio,
            $contactoCredencial,
            $cupon,
            $cuponComercio,
            $cursoCalificacion,
            $courseCode,
            $instaladorId
        );
    } else {
        $courseIdInput = trim((string) ($_POST['id_curso'] ?? ''));
        $courseId = $courseIdInput === '' || $courseIdInput === '0'
            ? 0
            : filter_var($courseIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $slotIdInput = trim((string) ($_POST['horario_id'] ?? ''));
        $slotId = $slotIdInput === ''
            ? null
            : filter_var($slotIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($courseId === false || $slotId === false) {
            throw new InvalidArgumentException('El curso o el horario seleccionado no son válidos.');
        }

        $stmt = $conn->prepare(
            'SELECT maygas_instalador_id
             FROM maygas_capacitacion
             WHERE maygas_instalador_id = ?
             LIMIT 1
             FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la consulta de la inscripción MAYGAS: ' . $conn->error);
        }
        $stmt->bind_param('i', $instaladorId);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar la inscripción MAYGAS: ' . $message);
        }
        $result = $stmt->get_result();
        $existingMaygasRecord = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        maygas_sincronizar_reserva(
            $conn,
            $instaladorId,
            $dni,
            $courseId,
            $courseCode,
            $slotId,
            null,
            null,
            is_string($_POST['confirmar_cambio_reserva'] ?? null) ? $_POST['confirmar_cambio_reserva'] : null
        );

        if ($existingMaygasRecord) {
            $sql = "UPDATE maygas_capacitacion SET
                        maygas_fecha_curso = ?,
                        maygas_contacto_fecha = ?,
                        maygas_contacto_forma = ?,
                        maygas_contacto_estado = ?,
                        maygas_contacto_alta = 'alta administrador',
                        maygas_asistio = ?,
                        maygas_contacto_modificado = 'usuario administrador',
                        maygas_cupon = ?,
                        maygas_cupon_comercio = ?,
                        maygas_curso_calificacion = ?,
                        maygas_curso = ?
                    WHERE maygas_instalador_id = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la actualización MAYGAS: ' . $conn->error);
            }
            $stmt->bind_param(
                'sssssssssi',
                $fechaCurso,
                $contactoFecha,
                $contactoForma,
                $contactoEstado,
                $asistio,
                $cupon,
                $cuponComercio,
                $cursoCalificacion,
                $courseCode,
                $instaladorId
            );
        } else {
            $sql = "INSERT INTO maygas_capacitacion SET
                        maygas_instalador_id = ?,
                        maygas_instalador_dni = ?,
                        maygas_fecha_curso = ?,
                        maygas_contacto_fecha = ?,
                        maygas_contacto_forma = ?,
                        maygas_contacto_estado = ?,
                        maygas_contacto_alta = 'alta administrador',
                        maygas_asistio = ?,
                        maygas_contacto_modificado = 'usuario administrador',
                        maygas_cupon = ?,
                        maygas_cupon_comercio = ?,
                        maygas_curso_calificacion = ?,
                        maygas_curso = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar el alta MAYGAS: ' . $conn->error);
            }
            $stmt->bind_param(
                'iisssssssss',
                $instaladorId,
                $dni,
                $fechaCurso,
                $contactoFecha,
                $contactoForma,
                $contactoEstado,
                $asistio,
                $cupon,
                $cuponComercio,
                $cursoCalificacion,
                $courseCode
            );
        }
    }

    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudieron guardar los datos: ' . $message);
    }
    $stmt->close();

    if (!$conn->commit()) {
        throw new RuntimeException('No se pudieron confirmar los cambios.');
    }
    $transactionStarted = false;
    $conn->close();
    header('Location: inscripto_ficha.php?id=' . (int) $instaladorId);
    exit;
} catch (InvalidArgumentException $exception) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    $conn->close();
    $mostrarError(409, $exception->getMessage());
} catch (Throwable $exception) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    error_log('Error al guardar la ficha del instalador: ' . $exception->getMessage());
    $conn->close();
    $mostrarError(500, 'No se pudieron guardar los datos. Intentá nuevamente.');
}
