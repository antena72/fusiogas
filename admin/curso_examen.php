<?php
ob_start();
require_once __DIR__ . '/inc_login_tope.php';
require_once __DIR__ . '/datos.php';
require_once __DIR__ . '/php/maygas.php';

$courseId = maygas_leer_id_curso();
$message = '';
$messageType = 'danger';
$course = null;
$linkedExam = null;
$canEdit = false;
$transactionStarted = false;

try {
    if ($courseId === null) {
        http_response_code(400);
        throw new InvalidArgumentException('El curso indicado no es válido.');
    }

    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($isPost) {
        if (!maygas_csrf_valido($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('La sesión del formulario venció. Actualizá la página e intentá nuevamente.');
        }
        if (!$conn->begin_transaction()) {
            throw new RuntimeException('No se pudo iniciar la operación: ' . $conn->error);
        }
        $transactionStarted = true;
    }

    $sql = 'SELECT id_curso, nombre_curso_maygas, curso_marca, curso_formato
            FROM fusiogas_cursos WHERE id_curso = ?';
    if ($isPost) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta del curso: ' . $conn->error);
    }
    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo consultar el curso: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    if (!$result) {
        throw new RuntimeException('No se pudo leer el curso: ' . $stmt->error);
    }
    $course = $result->fetch_assoc();
    $stmt->close();
    if (!$course) {
        http_response_code(404);
        throw new InvalidArgumentException('No se encontró el curso indicado.');
    }
    if ($course['curso_marca'] !== 'maygas' || $course['curso_formato'] !== 'teorico') {
        http_response_code(403);
        throw new InvalidArgumentException('Solo se pueden vincular exámenes a cursos MAYGAS teóricos.');
    }

    if ($isPost) {
        $action = $_POST['accion'] ?? '';
        if ($action === 'vincular') {
            $examId = filter_var($_POST['examen_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($examId === false) {
                throw new InvalidArgumentException('Ingresá un ID de examen válido.');
            }
            $stmt = $conn->prepare("SELECT examen_id FROM maygas_examenes WHERE examen_id = ? AND examen_activo = 'si' FOR UPDATE");
            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la consulta del examen: ' . $conn->error);
            }
            $stmt->bind_param('i', $examId);
            if (!$stmt->execute()) {
                throw new RuntimeException('No se pudo consultar el examen: ' . $stmt->error);
            }
            $result = $stmt->get_result();
            if (!$result) {
                throw new RuntimeException('No se pudo leer el examen: ' . $stmt->error);
            }
            $exam = $result->fetch_assoc();
            $stmt->close();
            if (!$exam) {
                throw new InvalidArgumentException('No se encontró un examen activo con ese ID.');
            }

            $stmt = $conn->prepare(
                'INSERT INTO maygas_examen_curso (curso_id, examen_id) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE examen_id = VALUES(examen_id)'
            );
            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la vinculación: ' . $conn->error);
            }
            $stmt->bind_param('ii', $courseId, $examId);
            if (!$stmt->execute()) {
                throw new RuntimeException('No se pudo vincular el examen: ' . $stmt->error);
            }
            $stmt->close();
            $successMessage = 'El examen quedó vinculado al curso.';
        } elseif ($action === 'quitar') {
            $stmt = $conn->prepare('DELETE FROM maygas_examen_curso WHERE curso_id = ?');
            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la desvinculación: ' . $conn->error);
            }
            $stmt->bind_param('i', $courseId);
            if (!$stmt->execute()) {
                throw new RuntimeException('No se pudo desvincular el examen: ' . $stmt->error);
            }
            $removed = $stmt->affected_rows;
            $stmt->close();
            $successMessage = $removed > 0 ? 'Se quitó el examen vinculado.' : 'El curso no tenía un examen vinculado.';
        } else {
            throw new InvalidArgumentException('La operación solicitada no es válida.');
        }
        if (!$conn->commit()) {
            throw new RuntimeException('No se pudo confirmar la operación: ' . $conn->error);
        }
        $transactionStarted = false;
        $_SESSION['curso_examen_flash'] = $successMessage;
        ob_end_clean();
        header('Location: curso_examen.php?id_curso=' . $courseId);
        exit;
    }

    $stmt = $conn->prepare(
        'SELECT ec.examen_id, e.examen_nombre, e.examen_activo
         FROM maygas_examen_curso ec
         LEFT JOIN maygas_examenes e ON e.examen_id = ec.examen_id
         WHERE ec.curso_id = ?'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta de vinculación: ' . $conn->error);
    }
    $stmt->bind_param('i', $courseId);
    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo consultar la vinculación: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    if (!$result) {
        throw new RuntimeException('No se pudo leer la vinculación: ' . $stmt->error);
    }
    $linkedExam = $result->fetch_assoc();
    $stmt->close();
    $canEdit = true;
    if (isset($_SESSION['curso_examen_flash'])) {
        $message = $_SESSION['curso_examen_flash'];
        $messageType = 'success';
        unset($_SESSION['curso_examen_flash']);
    }
} catch (InvalidArgumentException $exception) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    $message = $exception->getMessage();
} catch (mysqli_sql_exception | RuntimeException $exception) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    maygas_log('Error al gestionar el examen del curso: ' . $exception->getMessage());
    http_response_code(500);
    $message = 'No se pudo gestionar el examen del curso. Intentá nuevamente.';
}

$csrfToken = maygas_csrf_token();
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Examen del curso</title>
    <meta charset="UTF-8">
    <?php include __DIR__ . '/inc_head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/inc_header.php'; ?>
    <div class="container">
        <div class="row bg-white justify-content-center">
            <div class="col-12 col-md-8 p-4">
                <h3>Examen del curso MAYGAS</h3>
                <?php if ($course): ?>
                    <p>Curso: <?= htmlspecialchars((string) $course['nombre_curso_maygas'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($message !== ''): ?>
                    <div class="alert alert-<?= $messageType ?>" role="<?= $messageType === 'danger' ? 'alert' : 'status' ?>">
                        <?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <?php if ($linkedExam): ?>
                        <p>
                            Examen vinculado: #<?= (int) $linkedExam['examen_id'] ?>
                            <?php if ($linkedExam['examen_nombre'] !== null): ?>
                                — <?= htmlspecialchars($linkedExam['examen_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                (<?= $linkedExam['examen_activo'] === 'si' ? 'activo' : 'desactivado' ?>)
                            <?php else: ?>
                                (examen no encontrado)
                            <?php endif; ?>
                        </p>
                        <form method="post" class="mb-3">
                            <input type="hidden" name="id_curso" value="<?= (int) $courseId ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="accion" value="quitar">
                            <button class="btn btn-outline-danger" type="submit">Quitar vínculo</button>
                        </form>
                    <?php else: ?>
                        <p>Este curso todavía no tiene un examen vinculado.</p>
                    <?php endif; ?>
                    <form method="post" class="mb-3">
                        <input type="hidden" name="id_curso" value="<?= (int) $courseId ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="accion" value="vincular">
                        <label class="form-label" for="examen_id">ID de un examen activo</label>
                        <input class="form-control mb-2" type="number" id="examen_id" name="examen_id" min="1" step="1" required>
                        <button class="btn btn-primary" type="submit"><?= $linkedExam ? 'Reemplazar examen' : 'Vincular examen' ?></button>
                        <a class="btn btn-outline-secondary" href="examenes/examenes.php" target="_blank" rel="noopener noreferrer">Ver exámenes e IDs</a>
                    </form>
                <?php elseif ($course && $messageType === 'danger'): ?>
                    <p><a href="curso_examen.php?id_curso=<?= (int) $courseId ?>">Volver a intentar</a></p>
                <?php endif; ?>
                <?php if ($courseId !== null): ?>
                    <a href="curso.php?id_curso=<?= (int) $courseId ?>">Volver al curso</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
