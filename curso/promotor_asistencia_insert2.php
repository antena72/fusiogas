<?php
session_start();

require_once __DIR__ . '/../admin/datos.php';
require_once __DIR__ . '/../admin/php/maygas.php';
require_once __DIR__ . '/../admin/php/maygas_examen.php';

$attendanceSaved = false;
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['cargarAsistencia'])) {
        throw new InvalidArgumentException('No se recibieron datos para actualizar la asistencia.');
    }

    $marca = (string) ($_POST['marca'] ?? '');
    $courseCode = trim((string) ($_POST['nombre_curso'] ?? ''));
    $ids = $_POST['id'] ?? null;
    $attendance = $_POST['asistio'] ?? null;
    $credentials = $_POST['contacto_credencial'] ?? null;
    $grades = $_POST['curso_calificacion'] ?? null;
    if (!in_array($marca, ['fusiogas', 'maygas'], true)
        || !is_array($ids) || $ids === []
        || !is_array($attendance) || !is_array($credentials) || !is_array($grades)) {
        throw new InvalidArgumentException('Los datos de asistencia no son válidos.');
    }

    $rows = [];
    foreach ($ids as $key => $value) {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $asistio = $attendance[$key] ?? null;
        $credencial = $credentials[$key] ?? null;
        $calificacion = $grades[$key] ?? null;
        if ($id === false || !in_array($asistio, ['on', 'off'], true)
            || !in_array($credencial, ['on', 'off'], true) || !is_string($calificacion)) {
            throw new InvalidArgumentException('Los datos de asistencia no son válidos.');
        }
        $rows[] = [$id, $asistio, $credencial, $calificacion];
    }

    $theoreticalMaygas = false;
    $courseId = 0;
    if ($marca === 'maygas') {
        if ($courseCode === '') {
            throw new InvalidArgumentException('No se indicó el curso MAYGAS.');
        }
        $postedCourseId = filter_var($_POST['id_curso'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($postedCourseId === false) {
            throw new InvalidArgumentException('El curso indicado no es válido.');
        }
        $courses = $postedCourseId > 0
            ? avisoExamenConsultar(
                $conn,
                "SELECT id_curso, curso_formato, nombre_curso_maygas FROM fusiogas_cursos
                 WHERE curso_marca = 'maygas' AND id_curso = ?",
                'i',
                $postedCourseId
            )
            : avisoExamenConsultar(
                $conn,
                "SELECT id_curso, curso_formato, nombre_curso_maygas FROM fusiogas_cursos
                 WHERE curso_marca = 'maygas' AND nombre_curso_maygas = ?",
                's',
                $courseCode
            );
        if (count($courses) !== 1 || (string) $courses[0]['nombre_curso_maygas'] !== $courseCode) {
            throw new InvalidArgumentException('El curso indicado no coincide con la lista de asistencia.');
        }
        $courseId = (int) $courses[0]['id_curso'];
        $theoreticalMaygas = $courses[0]['curso_formato'] === 'teorico';
        if ($theoreticalMaygas) {
            if (empty($_SESSION['s_username'])) {
                throw new InvalidArgumentException('Iniciá sesión para cargar la asistencia y enviar avisos.');
            }
            if (!maygas_csrf_valido($_POST['csrf_token'] ?? null)) {
                throw new InvalidArgumentException('La sesión del formulario venció. Volvé a abrir la lista de asistencia.');
            }
        }
    }

    if ($marca === 'fusiogas') {
        $sql = 'UPDATE fusiogas_capacitacion SET asistio = ?, contacto_credencial = ?, curso_calificacion = ? WHERE id = ?';
    } else {
        $sql = 'UPDATE maygas_capacitacion SET maygas_asistio = ?, maygas_curso_calificacion = ? WHERE maygas_instalador_id = ?';
        if ($theoreticalMaygas) {
            $sql .= ' AND maygas_curso = ?';
        }
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la actualización de asistencia: ' . $conn->error);
    }
    foreach ($rows as [$id, $asistio, $credencial, $calificacion]) {
        if ($marca === 'fusiogas') {
            $stmt->bind_param('sssi', $asistio, $credencial, $calificacion, $id);
        } elseif ($theoreticalMaygas) {
            $stmt->bind_param('ssis', $asistio, $calificacion, $id, $courseCode);
        } else {
            $stmt->bind_param('ssi', $asistio, $calificacion, $id);
        }
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo actualizar toda la asistencia: ' . $message);
        }
    }
    $stmt->close();
    $attendanceSaved = true;
    $_SESSION['mensaje'] = 'La asistencia de ' . $marca . ' fue modificada.';
    $_SESSION['mensaje_color'] = 'success';

    if ($theoreticalMaygas) {
        $result = avisoExamenEnviarPorAsistencia($conn, $courseId, 'mail');
        $_SESSION['mensaje'] .= ' El servidor de correo aceptó ' . $result['sent'] . ' aviso(s).';
        if ($result['failed'] || $result['invalid'] || $result['skipped'] || $result['pending']) {
            $_SESSION['mensaje'] .= ' Fallaron: ' . $result['failed']
                . '; sin correo válido: ' . $result['invalid']
                . '; ya enviados: ' . $result['skipped']
                . '; en proceso o pendientes de revisión: ' . $result['pending'] . '.';
        }
        if ($result['failed'] || $result['invalid'] || $result['pending']) {
            $_SESSION['mensaje_color'] = 'warning';
        }
    }
} catch (InvalidArgumentException $exception) {
    $_SESSION['mensaje'] = ($attendanceSaved ? 'La asistencia se guardó, pero no se enviaron avisos: ' : 'No se pudo cargar la asistencia: ')
        . $exception->getMessage();
    $_SESSION['mensaje_color'] = 'warning';
} catch (mysqli_sql_exception | RuntimeException $exception) {
    error_log('Error al guardar asistencia o avisar examen: ' . $exception->getMessage());
    $_SESSION['mensaje'] = $attendanceSaved
        ? 'La asistencia se guardó, pero no se pudo completar el envío. Algunos avisos podrían haberse enviado; revisá el historial antes de reintentar.'
        : 'No se pudo guardar toda la asistencia. Algunos cambios podrían haberse guardado; no se enviaron avisos.';
    $_SESSION['mensaje_color'] = 'danger';
}

$conn->close();
header('Location: index.php');
exit;
