<?php
ob_start();
require_once __DIR__ . '/inc_login_tope.php';
require_once __DIR__ . '/datos.php';
require_once __DIR__ . '/php/maygas.php';
require_once __DIR__ . '/php/maygas_examen.php';

$courseId = maygas_leer_id_curso();
$course = null;
$recipients = [];
$invalidRecipients = [];
$message = '';
$ready = false;
$result = null;
$url = trim((string) getenv('MAYGAS_EXAM_PORTAL_URL'));
$urlConfigured = avisoExamenUrlConfigurada($url);

try {
    if ($courseId === null) {
        http_response_code(400);
        throw new InvalidArgumentException('El curso indicado no es válido.');
    }
    $courses = avisoExamenConsultar(
        $conn,
        "SELECT c.id_curso, c.nombre_curso_maygas, c.curso_marca, c.curso_formato,
                e.examen_id, e.examen_nombre, e.examen_activo
         FROM fusiogas_cursos c
         LEFT JOIN maygas_examen_curso ec ON ec.curso_id = c.id_curso
         LEFT JOIN maygas_examenes e ON e.examen_id = ec.examen_id
         WHERE c.id_curso = ?",
        'i',
        $courseId
    );
    $course = $courses[0] ?? null;
    if (!$course) {
        http_response_code(404);
        throw new InvalidArgumentException('No se encontró el curso indicado.');
    }
    if ($course['curso_marca'] !== 'maygas' || $course['curso_formato'] !== 'teorico') {
        http_response_code(403);
        throw new InvalidArgumentException('El aviso solo está disponible para cursos MAYGAS teóricos.');
    }
    if (empty($course['examen_id']) || $course['examen_activo'] !== 'si') {
        throw new InvalidArgumentException('Vinculá un examen activo al curso antes de enviar el aviso.');
    }
    $courseCode = trim((string) $course['nombre_curso_maygas']);
    if ($courseCode === '' || $courseCode === '0') {
        throw new InvalidArgumentException('El curso no tiene un código MAYGAS válido.');
    }
    $matches = avisoExamenConsultar(
        $conn,
        "SELECT COUNT(*) AS total FROM fusiogas_cursos
         WHERE curso_marca = 'maygas' AND nombre_curso_maygas = ?",
        's',
        $courseCode
    );
    if ((int) $matches[0]['total'] !== 1) {
        throw new InvalidArgumentException('El código MAYGAS no identifica un único curso; revisá los cursos antes de enviar.');
    }

    $enrollments = avisoExamenConsultar(
        $conn,
        AVISO_EXAMEN_CONSULTA_DESTINATARIOS,
        's',
        $courseCode
    );
    [$recipients, $invalidRecipients] = avisoExamenPrepararDestinatarios($enrollments);
    $ready = true;
    $fingerprint = hash('sha256', json_encode([
        'course' => $courseId,
        'code' => $courseCode,
        'exam' => (int) $course['examen_id'],
        'url' => $url,
        'recipients' => $recipients,
        'invalid' => $invalidRecipients,
    ], JSON_THROW_ON_ERROR));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $result = avisoExamenConfirmarYEnviar(
            $_SESSION,
            $_POST['envio_token'] ?? null,
            $_POST['confirmar'] ?? '',
            $fingerprint,
            $recipients,
            $courseCode,
            $courseId,
            $url,
            'mail'
        );
        $ready = false;
    }
} catch (InvalidArgumentException $exception) {
    $message = $exception->getMessage();
    $ready = false;
} catch (mysqli_sql_exception | RuntimeException | JsonException $exception) {
    maygas_log('Error al preparar el aviso de examen MAYGAS: ' . $exception->getMessage());
    http_response_code(500);
    $message = 'No se pudo preparar el aviso. Intentá nuevamente.';
    $ready = false;
}

if ($ready && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['aviso_examen_token'] = [
        'token' => bin2hex(random_bytes(32)),
        'fingerprint' => $fingerprint,
    ];
}
$token = $_SESSION['aviso_examen_token']['token'] ?? '';
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Aviso de examen MAYGAS</title>
    <meta charset="UTF-8">
    <?php include __DIR__ . '/inc_head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/inc_header.php'; ?>
    <div class="container">
        <div class="row bg-white justify-content-center">
            <div class="col-12 col-md-8 p-4">
                <h3>Avisar examen por correo</h3>
                <?php if ($course): ?>
                    <p>Curso MAYGAS: <?= htmlspecialchars((string) $course['nombre_curso_maygas'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($message !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($result !== null): ?>
                    <div class="alert alert-<?= $result['failed'] ? 'warning' : 'success' ?>" role="status">
                        El servidor de correo aceptó <?= (int) $result['sent'] ?> aviso(s). Esto no confirma su entrega.
                        <?php if ($result['failed']): ?>
                            No se pudieron enviar a: <?= htmlspecialchars(implode(', ', $result['failed']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.
                        <?php endif; ?>
                    </div>
                    <p>Si volvés a enviar, todas las personas aprobadas recibirán otro aviso.</p>
                <?php elseif ($ready): ?>
                    <p>Examen: #<?= (int) $course['examen_id'] ?> — <?= htmlspecialchars((string) $course['examen_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p>Se enviará a <?= count($recipients) ?> inscripto(s) con calificación Aprobado y correo válido.</p>
                    <?php if ($invalidRecipients): ?>
                        <div class="alert alert-warning" role="alert">
                            <?= count($invalidRecipients) ?> inscripto(s) aprobado(s) no tienen datos de contacto válidos y no recibirán el aviso.
                            DNI: <?= htmlspecialchars(implode(', ', $invalidRecipients), ENT_QUOTES, 'UTF-8') ?>.
                        </div>
                    <?php endif; ?>
                    <p>El mensaje informará que pueden rendir el examen en línea desde el lugar donde descargan sus certificados y que las instrucciones se comunicarán próximamente.</p>
                    <?php if (!$urlConfigured): ?>
                        <div class="alert alert-warning" role="alert">Envío bloqueado: falta configurar la URL HTTPS real del examen.</div>
                    <?php elseif (!$recipients): ?>
                        <div class="alert alert-warning" role="alert">No hay destinatarios con correo válido.</div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="id_curso" value="<?= (int) $courseId ?>">
                        <input type="hidden" name="envio_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirmar" name="confirmar" value="1" required <?= !$urlConfigured || !$recipients ? 'disabled' : '' ?>>
                            <label class="form-check-label" for="confirmar">Confirmo el envío a todos los aprobados con correo válido. Un nuevo envío repetirá el aviso.</label>
                        </div>
                        <button class="btn btn-primary" type="submit" <?= !$urlConfigured || !$recipients ? 'disabled' : '' ?>>Enviar avisos</button>
                    </form>
                <?php endif; ?>
                <?php if ($courseId !== null): ?>
                    <p class="mt-3"><a href="curso.php?id_curso=<?= (int) $courseId ?>">Volver al curso</a></p>
                    <?php if (!$ready): ?>
                        <p><a href="curso_aviso_examen.php?id_curso=<?= (int) $courseId ?>">Revisar otro envío</a></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
