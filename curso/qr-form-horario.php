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

require_once __DIR__ . '/../admin/datos.php';
require_once __DIR__ . '/../admin/php/maygas.php';
require_once __DIR__ . '/../admin/php/maygas_qr.php';

$course = null;
$slots = [];
$otherReservations = [];
$availabilityLoaded = false;
$errorMessage = trim((string) ($_SESSION['qr_practico_error'] ?? ''));
unset($_SESSION['qr_practico_error']);

try {
    $course = maygas_qr_cargar_curso_practico($conn, (int) $pending['course_id']);
    if (!$course || (string) $course['nombre_curso_maygas'] !== (string) $pending['course_code']) {
        throw new InvalidArgumentException('El curso práctico seleccionado ya no está disponible.');
    }

    $slots = maygas_listar_horarios_disponibles(
        $conn,
        (int) $course['id_curso'],
        (int) $pending['dni']
    );
    $otherReservations = maygas_reservas_otros_practicos($conn, (int) $pending['dni'], (int) $course['id_curso']);
    $availabilityLoaded = true;
} catch (InvalidArgumentException $exception) {
    $errorMessage = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('Error al cargar horarios para inscripción QR MAYGAS: ' . $exception->getMessage());
    $errorMessage = 'No se pudieron cargar las bandas horarias. Intentá nuevamente.';
}

$availableSlots = maygas_qr_horarios_seleccionables($slots);
$currentReservations = array_values(array_filter($slots, static function (array $slot): bool {
    return (int) ($slot['reservado_por_instalador'] ?? 0) === 1;
}));

$csrfToken = maygas_qr_obtener_token();
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$courseDate = $course
    ? date('d/m/Y', strtotime((string) $course['fecha_curso']))
    : '';
$courseCode = (string) ($pending['course_code'] ?? '');
$returnUrl = 'qr-form.php?' . http_build_query(['c' => $courseCode, 'm' => 'm']);
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Elegí tu horario | MAYGAS</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="../css/general.css" rel="stylesheet" type="text/css">
</head>
<body class="qr-form-horario">
<main class="container">
    <header class="row justify-content-center bg-warning p-3 p-md-5 border-0 rounded">
        <div class="col-6 col-md-8">
            <h2>CURSOS DE CAPACITACION</h2>
        </div>
        <div class="col-6 col-md-4 text-end">
            <img class="img-fluid" src="../img/logo_maygas.png" alt="MAYGAS">
        </div>
    </header>

    <section class="row schedule-form rounded-bottom">
        <div class="col-12 p-0">
            <div class="p-3 p-md-5">
                <?php if ($course): ?>
                    <p class="mb-4">
                        <strong>Fecha:</strong> <?= $escape($courseDate) ?>.
                        Seleccioná un horario con cupos disponibles para confirmar tu inscripción.
                    </p>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>

                <?php if ($otherReservations !== []): ?>
                    <div class="alert alert-warning" role="status">
                        <p>Ya tenés una reserva confirmada en otro curso práctico:</p>
                        <ul>
                            <?php foreach ($otherReservations as $reservation): ?>
                                <li>Curso <?= $escape($reservation['nombre_curso_maygas']) ?>,
                                    <?= $escape($reservation['fecha_curso']) ?>,
                                    <?= $escape($reservation['maygas_espacio_nombre']) ?>,
                                    <?= $escape($reservation['maygas_espacio_direccion']) ?>,
                                    <?= $escape(substr((string) $reservation['horario_inicio'], 0, 5)) ?>
                                    a <?= $escape(substr((string) $reservation['horario_fin'], 0, 5)) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="mb-0">Si confirmás otro curso, se cancelará la reserva anterior.</p>
                    </div>
                <?php endif; ?>

                <?php if ($currentReservations !== []): ?>
                    <div class="alert alert-info" role="status">
                        <p class="mb-1">Ya tenés una reserva confirmada en este curso:</p>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($currentReservations as $reservation): ?>
                                <li>
                                    <?= $escape($reservation['maygas_espacio_nombre']) ?>,
                                    <?= $escape(substr((string) $reservation['horario_inicio'], 0, 5)) ?>
                                    a <?= $escape(substr((string) $reservation['horario_fin'], 0, 5)) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($availableSlots !== []): ?>
                            <p class="mt-2 mb-0">Si querés cambiar de horario, elegí otra banda disponible.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!$availabilityLoaded): ?>
                    <?php if ($course): ?>
                        <p><a class="btn btn-dark" href="qr-form-horario.php">Reintentar</a></p>
                    <?php endif; ?>
                <?php elseif ($availableSlots !== []): ?>
                    <form action="qr-form-practico-confirmar.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="horario_inicio_esperado" value="">
                        <input type="hidden" name="horario_fin_esperado" value="">
                        <?php if ($otherReservations !== []): ?>
                            <label class="d-block mb-3">
                                <input type="checkbox" name="confirmar_cambio_reserva"
                                       value="<?= $escape(maygas_token_cambio_reserva($otherReservations, (int) $course['id_curso'])) ?>" required>
                                Confirmo el cambio y la cancelación de mi reserva anterior.
                            </label>
                        <?php endif; ?>
                        <fieldset>
                            <legend class="h5 mb-3">Bandas disponibles</legend>
                            <p class="text-body-secondary">Los cupos se vuelven a verificar al confirmar.</p>
                            <div class="mb-4">
                                <?php foreach ($availableSlots as $slot): ?>
                                    <?php
                                    $start = substr((string) $slot['horario_inicio'], 0, 5);
                                    $end = substr((string) $slot['horario_fin'], 0, 5);
                                    $available = (int) $slot['cupos_disponibles'];
                                    $availableLabel = $available === 1 ? '1 cupo disponible' : $available . ' cupos disponibles';
                                    $address = trim((string) ($slot['maygas_espacio_direccion'] ?? ''));
                                    ?>
                                    <label class="schedule-option d-flex align-items-start gap-3 border-bottom py-3">
                                        <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="horario_id"
                                               value="<?= (int) $slot['horario_id'] ?>"
                                               data-horario-inicio="<?= $escape($start) ?>"
                                               data-horario-fin="<?= $escape($end) ?>" required>
                                        <span>
                                            <strong><?= $escape($slot['maygas_espacio_nombre']) ?></strong><br>
                                            <span><?= $escape($start) ?> a <?= $escape($end) ?></span>
                                            <?php if ($address !== ''): ?>
                                                <span class="d-block text-body-secondary"><?= $escape($address) ?></span>
                                            <?php endif; ?>
                                            <span class="d-block text-body-secondary"><?= $escape($availableLabel) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <button class="btn btn-success btn-lg" type="submit">Confirmar horario</button>
                        </fieldset>
                    </form>
                <?php elseif ($currentReservations !== []): ?>
                    <p>No hay otras bandas con cupos disponibles para cambiar el horario reservado.</p>
                <?php else: ?>
                    <div class="alert alert-warning" role="status">
                        <h2 class="h5">No quedan cupos disponibles</h2>
                        <p class="mb-0">Podés anotarte en la lista de espera para este curso.</p>
                    </div>
                    <form action="qr-form-practico-confirmar.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="lista_espera" value="1">
                        <button class="btn btn-dark btn-lg" type="submit">Anotarme en la lista de espera</button>
                    </form>
                <?php endif; ?>

                <p class="mt-4 mb-0"><a href="<?= $escape($returnUrl) ?>">Volver al formulario</a></p>
            </div>
        </div>
    </section>
</main>
<script>
    const scheduleRadio = document.querySelector('input[name="horario_id"]');
    if (scheduleRadio) {
        const scheduleForm = scheduleRadio.form;
        const expectedStart = scheduleForm.elements.namedItem('horario_inicio_esperado');
        const expectedEnd = scheduleForm.elements.namedItem('horario_fin_esperado');

        scheduleForm.addEventListener('change', (event) => {
            const selectedRadio = event.target.closest('input[name="horario_id"]');
            if (selectedRadio) {
                expectedStart.value = selectedRadio.dataset.horarioInicio;
                expectedEnd.value = selectedRadio.dataset.horarioFin;
            }
        });
    }
</script>
</body>
</html>
