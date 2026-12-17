<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pending = $_SESSION['qr_practico_pendiente'] ?? null;
if (!is_array($pending) || empty($pending['course_id']) || empty($pending['dni'])) {
    $_SESSION['qr_practico_resultado'] = [
        'estado' => 'error',
        'mensaje' => 'La inscripción venció. Volvé a completar el formulario.',
    ];
    header('Location: qr-form-practico-resultado.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

require_once __DIR__ . '/../admin/datos.php';
require_once __DIR__ . '/../admin/php/maygas.php';
require_once __DIR__ . '/../admin/php/maygas_qr.php';

$redirectToSchedule = static function (string $message): void {
    $_SESSION['qr_practico_error'] = $message;
    header('Location: qr-form-horario.php');
    exit;
};

if (!maygas_qr_token_valido($_POST['csrf_token'] ?? null)) {
    $conn->close();
    $redirectToSchedule('La sesión del formulario venció. Revisá las bandas y volvé a intentar.');
}

try {
    $course = maygas_qr_cargar_curso_practico($conn, (int) $pending['course_id']);
    if (!$course || (string) $course['nombre_curso_maygas'] !== (string) $pending['course_code']) {
        throw new InvalidArgumentException('El curso práctico seleccionado ya no está disponible.');
    }

    if (($_POST['lista_espera'] ?? '') === '1') {
        $slots = maygas_listar_horarios_disponibles(
            $conn,
            (int) $course['id_curso'],
            (int) $pending['dni']
        );
        $availableSlots = maygas_qr_horarios_seleccionables($slots);
        if ($availableSlots !== []) {
            $conn->close();
            $redirectToSchedule('Se liberó un horario. Elegí una banda disponible para confirmar tu inscripción.');
        }
        if ($slots !== []) {
            $conn->close();
            $redirectToSchedule('Ya tenés un horario reservado para este curso.');
        }

        $emailSent = maygas_qr_registrar_lista_espera($conn, $pending, $course);
        $_SESSION['qr_practico_resultado'] = [
            'estado' => 'espera',
            'curso' => (string) $course['nombre_curso_maygas'],
            'fecha' => date('d/m/Y', strtotime((string) $course['fecha_curso'])),
            'marca' => 'MAYGAS',
            'lugar' => trim((string) $course['auditorio_curso']),
            'provincia' => trim((string) $course['provincia_curso']),
            'email_enviado' => $emailSent,
        ];
        unset($_SESSION['qr_practico_pendiente']);
        $conn->close();
        header('Location: qr-form-practico-resultado.php');
        exit;
    }

    $slotId = filter_var($_POST['horario_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($slotId === false) {
        $conn->close();
        $redirectToSchedule('Seleccioná una banda horaria disponible.');
    }

    $expectedStart = $_POST['horario_inicio_esperado'] ?? null;
    $expectedEnd = $_POST['horario_fin_esperado'] ?? null;
    if (
        !is_string($expectedStart)
        || !is_string($expectedEnd)
        || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $expectedStart) !== 1
        || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $expectedEnd) !== 1
    ) {
        $conn->close();
        $redirectToSchedule('El horario cambió. Actualizá la página y volvé a elegir una banda.');
    }

    try {
        $summary = maygas_qr_confirmar_reserva(
            $conn,
            $pending,
            $course,
            (int) $slotId,
            $expectedStart,
            $expectedEnd,
            is_string($_POST['confirmar_cambio_reserva'] ?? null) ? $_POST['confirmar_cambio_reserva'] : null
        );
        $_SESSION['qr_practico_resultado'] = [
            'estado' => 'confirmada',
            'curso' => (string) $summary['nombre_curso_maygas'],
            'fecha' => (string) $summary['fecha_curso'],
            'marca' => strtoupper((string) $summary['curso_marca']),
            'lugar' => trim((string) $summary['maygas_espacio_nombre']),
            'direccion' => trim((string) $summary['maygas_espacio_direccion']),
            'hora_inicio' => substr((string) $summary['horario_inicio'], 0, 5),
            'hora_fin' => substr((string) $summary['horario_fin'], 0, 5),
        ];
        unset($_SESSION['qr_practico_pendiente']);
        $conn->close();
        header('Location: qr-form-practico-resultado.php');
        exit;
    } catch (MaygasConfirmacionCambioReserva $exception) {
        $conn->close();
        $redirectToSchedule($exception->getMessage());
    } catch (InvalidArgumentException $exception) {
        $slots = maygas_listar_horarios_disponibles(
            $conn,
            (int) $course['id_curso'],
            (int) $pending['dni']
        );
        $availableSlots = maygas_qr_horarios_seleccionables($slots);
        if ($slots === []) {
            $emailSent = maygas_qr_registrar_lista_espera($conn, $pending, $course);
            $_SESSION['qr_practico_resultado'] = [
                'estado' => 'espera',
                'curso' => (string) $course['nombre_curso_maygas'],
                'fecha' => date('d/m/Y', strtotime((string) $course['fecha_curso'])),
                'marca' => 'MAYGAS',
                'lugar' => trim((string) $course['auditorio_curso']),
                'provincia' => trim((string) $course['provincia_curso']),
                'email_enviado' => $emailSent,
            ];
            unset($_SESSION['qr_practico_pendiente']);
            $conn->close();
            header('Location: qr-form-practico-resultado.php');
            exit;
        }

        $conn->close();
        $redirectToSchedule(
            $availableSlots === []
                ? 'Ya tenés un horario reservado para este curso.'
                : $exception->getMessage()
        );
    }
} catch (InvalidArgumentException $exception) {
    $conn->close();
    $_SESSION['qr_practico_resultado'] = [
        'estado' => 'error',
        'mensaje' => $exception->getMessage(),
        'curso' => (string) ($pending['course_code'] ?? ''),
    ];
    header('Location: qr-form-practico-resultado.php');
    exit;
} catch (Throwable $exception) {
    error_log('Error al confirmar inscripción práctica MAYGAS: ' . $exception->getMessage());
    $conn->close();
    $redirectToSchedule('No se pudo completar la inscripción. Intentá nuevamente.');
}
