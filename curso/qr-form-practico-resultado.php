<?php
ob_start();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$showServerDiagnostics = !empty($_SESSION['s_username']);

register_shutdown_function(static function () use ($showServerDiagnostics): void {
    $error = error_get_last();
    $fatalErrorTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

    if (!is_array($error) || !in_array($error['type'], $fatalErrorTypes, true)) {
        return;
    }

    $diagnostic = sprintf(
        'PHP %s | tipo %d | %s | %s:%d',
        PHP_VERSION,
        $error['type'],
        $error['message'],
        $error['file'],
        $error['line']
    );
    error_log('Error temporal en qr-form-practico-resultado.php: ' . $diagnostic);

    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code(500);

    if (!$showServerDiagnostics) {
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error</title></head>'
            . '<body><main><h1>No se pudo mostrar el resultado</h1>'
            . '<p>Se registró el error para su revisión.</p></main></body></html>';
        return;
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Diagnóstico temporal</title></head>'
        . '<body><main><h1>Diagnóstico temporal del resultado MAYGAS</h1><pre>'
        . htmlspecialchars($diagnostic, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</pre></main></body></html>';
});

$result = $_SESSION['qr_practico_resultado'] ?? null;
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

if (!is_array($result)) {
    $result = [
        'estado' => 'error',
        'mensaje' => 'No encontramos los datos de esta operación. Volvé a iniciar la inscripción.',
    ];
}

$courseCode = (string) ($result['curso'] ?? '');
$returnUrl = $courseCode !== ''
    ? 'qr-form.php?' . http_build_query(['c' => $courseCode, 'm' => 'm'])
    : 'index.php';
$waitlistPlace = implode(', ', array_filter([
    trim((string) ($result['lugar'] ?? '')),
    trim((string) ($result['provincia'] ?? '')),
], static function (string $value): bool {
    return $value !== '';
}));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscripción práctica MAYGAS</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="../css/general.css" rel="stylesheet" type="text/css">
</head>
<body class="qr-form-practico-resultado">
<main class="container">
    <header class="row justify-content-center bg-warning p-3 p-md-5 border-0 rounded">
        <div class="col-6 col-md-8">
            <h2>CURSOS DE CAPACITACION</h2>
        </div>
        <div class="col-6 col-md-4 text-end">
            <img class="img-fluid" src="../img/logo_maygas.png" alt="MAYGAS">
        </div>
    </header>

    <section class="row result-panel rounded-bottom" aria-live="polite">
        <div class="col-12 p-0">
            <div class="p-3 p-md-5">
                <?php if (($result['estado'] ?? '') === 'confirmada'): ?>
                    <h2 class="h4">Tu inscripción está confirmada</h2>
                    <p>Guardá los detalles de tu curso:</p>
                    <dl class="row mb-4">
                        <dt class="col-sm-4">Curso</dt>
                        <dd class="col-sm-8"><?= $escape($result['curso'] ?? '') ?></dd>
                        <dt class="col-sm-4">Fecha</dt>
                        <dd class="col-sm-8"><?= $escape($result['fecha'] ?? '') ?></dd>
                        <dt class="col-sm-4">Marca</dt>
                        <dd class="col-sm-8"><?= $escape($result['marca'] ?? 'MAYGAS') ?></dd>
                        <dt class="col-sm-4">Lugar</dt>
                        <dd class="col-sm-8">
                            <?= $escape($result['lugar'] ?? '') ?>
                            <?php if (!empty($result['direccion'])): ?>
                                <br><?= $escape($result['direccion']) ?>
                            <?php endif; ?>
                        </dd>
                        <dt class="col-sm-4">Horario</dt>
                        <dd class="col-sm-8">
                            <?= $escape($result['hora_inicio'] ?? '') ?> a <?= $escape($result['hora_fin'] ?? '') ?>
                        </dd>
                    </dl>
                <?php elseif (($result['estado'] ?? '') === 'espera'): ?>
                    <h2 class="h4">Quedaste en lista de espera</h2>
                    <p>
                        No hay cupos disponibles para este curso. Registramos tus datos en la lista de espera
                        para MAYGAS <?= $escape($result['curso'] ?? '') ?>.
                    </p>
                    <dl class="row mb-4">
                        <dt class="col-sm-4">Fecha del curso</dt>
                        <dd class="col-sm-8"><?= $escape($result['fecha'] ?? '') ?></dd>
                        <dt class="col-sm-4">Lugar</dt>
                        <dd class="col-sm-8"><?= $escape($waitlistPlace) ?></dd>
                    </dl>
                    <?php if (!empty($result['email_enviado'])): ?>
                        <p class="alert alert-success" role="status">Se envió un aviso al equipo de cursos.</p>
                    <?php else: ?>
                        <p class="alert alert-warning" role="status">
                            Tu solicitud quedó registrada, pero no se pudo enviar el aviso al equipo de cursos.
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <h2 class="h4">No se pudo completar la operación</h2>
                    <p class="alert alert-danger" role="alert">
                        <?= $escape($result['mensaje'] ?? 'Intentá nuevamente.') ?>
                    </p>
                <?php endif; ?>

                <a class="btn btn-dark" href="<?= $escape($returnUrl) ?>">Volver</a>
            </div>
        </div>
    </section>
</main>
</body>
</html>
