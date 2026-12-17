<?php
ob_start();
require_once __DIR__ . '/inc_login_tope.php';
require_once __DIR__ . '/php/maygas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    exit('El identificador de inscripción no es válido.');
}

$tipo = 'warning';
try {
    if (!maygas_csrf_valido($_POST['csrf_token'] ?? null)) {
        throw new InvalidArgumentException('La sesión del formulario venció. Volvé a abrir la ficha.');
    }

    require_once __DIR__ . '/datos.php';
    $stmt = $conn->prepare('SELECT dni FROM fusiogas_capacitacion WHERE id = ?');
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la búsqueda del instalador: ' . $conn->error);
    }
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo consultar el instalador: ' . $stmt->error);
    }
    $resultado = $stmt->get_result();
    if (!$resultado) {
        throw new RuntimeException('No se pudo leer el instalador: ' . $stmt->error);
    }
    $instalador = $resultado->fetch_assoc();
    $stmt->close();
    if (!$instalador) {
        throw new InvalidArgumentException('No se encontró la ficha del instalador.');
    }

    $dniTexto = trim((string) $instalador['dni']);
    $dniNormalizado = ltrim($dniTexto, '0');
    $dni = ctype_digit($dniTexto)
        ? filter_var($dniNormalizado, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
        : false;
    if ($dni === false) {
        throw new InvalidArgumentException('La ficha debe tener un DNI numérico válido para ingresar a la lista de espera.');
    }

    if (maygas_agregar_espera_general($conn, $id, $dni)) {
        $tipo = 'success';
        $mensaje = 'El instalador fue agregado a la lista de espera general para cursos prácticos MAYGAS.';
    } else {
        $mensaje = 'El DNI ya está registrado en la lista de espera general.';
    }
} catch (InvalidArgumentException $exception) {
    $mensaje = $exception->getMessage();
} catch (mysqli_sql_exception | RuntimeException $exception) {
    error_log('No se pudo registrar la lista de espera general: ' . $exception->getMessage());
    $tipo = 'danger';
    $mensaje = 'No se pudo agregar al instalador a la lista de espera. Intentá nuevamente.';
}

if (isset($conn)) {
    $conn->close();
}
$_SESSION['espera_general_flash'] = ['id' => $id, 'tipo' => $tipo, 'mensaje' => $mensaje];
ob_end_clean();
header('Location: inscripto_ficha.php?id=' . $id);
exit;
