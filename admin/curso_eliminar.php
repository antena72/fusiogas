<?php
ob_start();
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/inc_login_tope.php';
require_once __DIR__ . '/datos.php';
require_once __DIR__ . '/php/maygas.php';
require_once __DIR__ . '/php/autorizacion.php';

try {
	if (!usuario_es_administrador($conn, $_SESSION)) {
		http_response_code(403);
		exit('Solo los administradores pueden eliminar cursos.');
	}
} catch (mysqli_sql_exception | RuntimeException $exception) {
	maygas_log($exception->getMessage());
	http_response_code(500);
	exit('No se pudieron verificar los permisos de administrador.');
}

function curso_eliminar_detalle_error(Throwable $exception): string
{
	maygas_log($exception->getMessage());
	return get_class($exception) . ': ' . $exception->getMessage()
		. ' (' . basename($exception->getFile()) . ':' . $exception->getLine() . ')';
}

set_exception_handler(static function (Throwable $exception): void {
	$detalle = curso_eliminar_detalle_error($exception);
	if (ob_get_level() > 0) {
		ob_clean();
	}
	http_response_code(500);
	echo '<p>No se pudo completar la operación. Verificá si el curso fue borrado antes de reintentar.</p>';
	echo '<p>Detalle técnico: ' . htmlspecialchars($detalle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
});

foreach (['curso_eliminar_confirmado', 'curso_contar_inscriptos', 'curso_crear_confirmacion_eliminar', 'curso_consumir_confirmacion_eliminar', 'maygas_csrf_valido', 'maygas_csrf_token'] as $funcion) {
	if (!function_exists($funcion)) {
		error_log('No está disponible ' . $funcion . ' en admin/php/maygas.php.');
		http_response_code(500);
		exit('La versión de admin/php/maygas.php del servidor está desactualizada. Actualizala antes de intentar borrar el curso.');
	}
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
	http_response_code(405);
	exit('Método no permitido.');
}
$courseId = filter_var(
	$method === 'POST' ? ($_POST['id_curso'] ?? '') : ($_GET['id_curso'] ?? ''),
	FILTER_VALIDATE_INT,
	['options' => ['min_range' => 1]]
);
if ($courseId === false) {
	http_response_code(400);
	exit('El curso indicado no es válido.');
}

$error = '';
if ($method === 'POST') {
	try {
		if (!maygas_csrf_valido($_POST['csrf_token'] ?? null)) {
			throw new InvalidArgumentException('La sesión del formulario venció. Actualizá la página e intentá nuevamente.');
		}
		$confirmedCount = filter_var(
			$_POST['inscriptos_confirmados'] ?? '',
			FILTER_VALIDATE_INT,
			['options' => ['min_range' => 0]]
		);
		if ($confirmedCount === false) {
			throw new InvalidArgumentException('La confirmación no es válida. Revisá la advertencia e intentá nuevamente.');
		}
		$token = $_POST['confirmacion_token'] ?? null;
		if (!curso_consumir_confirmacion_eliminar($token, $courseId, $confirmedCount)) {
			throw new InvalidArgumentException('La confirmación venció. Volvé a la ficha del curso e intentá nuevamente.');
		}
		$marca = curso_eliminar_confirmado($conn, (int) $courseId, (int) $confirmedCount);
		$_SESSION['curso_eliminado_flash'] = 'El curso se eliminó.';
		ob_end_clean();
		header('Location: cursos_listado.php?tipo=' . rawurlencode($marca));
		exit;
	} catch (InvalidArgumentException $exception) {
		$error = $exception->getMessage();
	} catch (mysqli_sql_exception | RuntimeException $exception) {
		$error = 'No se pudo eliminar el curso. Detalle técnico: ' . curso_eliminar_detalle_error($exception);
	}
}

$course = null;
$inscriptos = null;
if ($method === 'GET') {
	try {
		$stmt = $conn->prepare(
			'SELECT id_curso, nombre_curso, nombre_curso_maygas, curso_marca, curso_formato
			 FROM fusiogas_cursos WHERE id_curso = ?'
		);
		if (!$stmt) {
			throw new RuntimeException('No se pudo preparar la consulta del curso: ' . $conn->error);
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
			http_response_code(404);
			throw new InvalidArgumentException('No se encontró el curso indicado.');
		}
		$inscriptos = curso_contar_inscriptos($conn, $course);
	} catch (InvalidArgumentException $exception) {
		$error = $exception->getMessage();
	} catch (mysqli_sql_exception | RuntimeException $exception) {
		$error = 'No se pudo verificar el curso y sus inscriptos. No se habilitó la eliminación. Detalle técnico: ' . curso_eliminar_detalle_error($exception);
	}
}
$confirmationToken = '';
if ($error === '' && $course && $inscriptos !== null) {
	$confirmationToken = curso_crear_confirmacion_eliminar($courseId, $inscriptos);
}
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<title>Eliminar curso</title>
	<meta charset="UTF-8">
	<?php include 'inc_head.php'; ?>
</head>
<body>
	<?php include 'inc_header.php'; ?>
	<main class="container bg-white p-3 mt-3">
		<h3>Eliminar curso</h3>
		<?php if ($error !== ''): ?>
			<div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
			<a class="btn btn-secondary" href="curso.php?id_curso=<?= (int) $courseId ?>">Volver al curso</a>
		<?php endif; ?>
		<?php if ($error === '' && $course && $inscriptos !== null): ?>
			<p>Curso <?= htmlspecialchars((string) ($course['curso_marca'] === 'maygas' ? $course['nombre_curso_maygas'] : $course['nombre_curso']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
				(<?= htmlspecialchars((string) $course['curso_marca'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>).</p>
			<div class="alert alert-warning" role="alert">
				Este curso tiene <?= (int) $inscriptos ?> <?= $inscriptos === 1 ? 'persona inscripta' : 'personas inscriptas' ?>.
				<?php if ($inscriptos > 0): ?>
					Al borrarlo, las inscripciones y otros registros relacionados no se eliminan y quedarán sin el curso asociado.
				<?php endif; ?>
			</div>
			<p>Esta acción elimina el curso y no se puede deshacer.</p>
			<p>¿Confirmás que querés borrar este curso?</p>
			<form method="post" action="curso_eliminar.php">
				<input type="hidden" name="id_curso" value="<?= (int) $courseId ?>">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(maygas_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="confirmacion_token" value="<?= htmlspecialchars($confirmationToken, ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="inscriptos_confirmados" value="<?= (int) $inscriptos ?>">
				<button class="btn btn-danger" type="submit">Sí, borrar curso</button>
				<a class="btn btn-secondary" href="curso.php?id_curso=<?= (int) $courseId ?>">Cancelar</a>
			</form>
		<?php elseif ($error === ''): ?>
			<a class="btn btn-secondary" href="cursos_listado.php">Volver al listado</a>
		<?php endif; ?>
	</main>
</body>
</html>
