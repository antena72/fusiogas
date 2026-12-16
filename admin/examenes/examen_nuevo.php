<?php
include('../inc_login_tope.php');
include_once("../datos.php");
require __DIR__ . '/assets/php/error_handler.php';

$mensaje = "";
$tipo_alerta = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $examen_nombre     = trim($_POST['examen_nombre'] ?? '');
    $examen_aprobacion = (int)($_POST['examen_aprobacion'] ?? 0);
    $examen_activo     = isset($_POST['examen_activo']) ? 'si' : 'no';
    // Uses the logged-in user from session if available, fallback to POST or 'admin'
    $examen_usuario    = $_SESSION['s_username'] ?? trim($_POST['examen_usuario'] ?? 'admin');
    $examen_fecha      = date('Y-m-d H:i:s');

    if ($examen_nombre === '') {
        $mensaje = "El nombre del examen es obligatorio.";
        $tipo_alerta = "danger";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO maygas_examenes (
                examen_nombre, 
                examen_aprobacion, 
                examen_usuario, 
                examen_fecha, 
                examen_activo
            ) VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sisss",
            $examen_nombre,
            $examen_aprobacion,
            $examen_usuario,
            $examen_fecha,
            $examen_activo
        );

        if ($stmt->execute()) {
            $nuevo_id = $conn->insert_id;
            $stmt->close();
            // Redirect to the newly created exam's detail/edit page (or back to the list)
            header("Location: examen.php?examen_id=" . $nuevo_id);
            exit;
        } else {
            $mensaje = "Error al guardar el examen: " . htmlspecialchars($stmt->error);
            $tipo_alerta = "danger";
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Nuevo examen</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>

<body>
    <?php include('../inc_header.php'); ?>
    <div class="container pb-5">
        <section class="p-2 row">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3>Nuevo Examen</h3>
                <a href="examenes.php" class="btn btn-sm btn-secondary">Volver al listado</a>
            </div>

            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-<?= $tipo_alerta ?>" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>
            <div class="row justify-content-center mb-5">
                <div class="col-12 col-md-6 p-4 border border-black rounded-3 bg-white">
                    <h4>Completar los datos del nuevo examen</h4>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <input
                                type="hidden"
                                class="form-control"
                                id="examen_usuario"
                                name="examen_usuario"
                                value="<?= htmlspecialchars($_SESSION['s_username'] ?? ($_POST['examen_usuario'] ?? '')) ?>"
                                <?= isset($_SESSION['s_username']) ? 'readonly' : 'required' ?> />
                            <label for="examen_nombre" class="form-label">Nombre del examen</label>
                            <input
                                type="text"
                                class="form-control"
                                id="examen_nombre"
                                name="examen_nombre"
                                value="<?= htmlspecialchars($_POST['examen_nombre'] ?? '') ?>"
                                required />
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="examen_aprobacion" class="form-label">Porcentaje / Nota de aprobación</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="examen_aprobacion"
                                    name="examen_aprobacion"
                                    min="0"
                                    max="100"
                                    value="<?= htmlspecialchars($_POST['examen_aprobacion'] ?? '70') ?>"
                                    required />
                            </div>





                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="examen_activo"
                                        name="examen_activo"
                                        value="si"
                                        <?= (!isset($_POST['examen_nombre']) || isset($_POST['examen_activo'])) ? 'checked' : '' ?> />
                                    <label class="form-check-label" for="examen_activo">
                                        Examen activo
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Guardar examen</button>
                            <a href="examenes.php" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</body>

</html>