<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['s_username'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Iniciá sesión para consultar los horarios.']);
    exit;
}

require_once __DIR__ . '/../admin/datos.php';
require_once __DIR__ . '/../admin/php/maygas.php';

$courseId = filter_var($_GET['id_curso'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$dni = filter_var($_GET['dni'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($courseId === false || $dni === false) {
    http_response_code(400);
    echo json_encode(['error' => 'El curso o el DNI no son válidos.']);
    $conn->close();
    exit;
}

try {
    $slots = maygas_listar_horarios_disponibles($conn, $courseId, $dni);
    $reservations = maygas_reservas_otros_practicos($conn, $dni, $courseId);
    echo json_encode([
        'slots' => $slots,
        'otras_reservas' => $reservations,
        'confirmacion_cambio' => $reservations === [] ? '' : maygas_token_cambio_reserva($reservations, $courseId),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo json_encode(['error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('Error al consultar horarios prácticos MAYGAS desde promotores: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudieron cargar los horarios. Intentá nuevamente.'], JSON_UNESCAPED_UNICODE);
}

$conn->close();
