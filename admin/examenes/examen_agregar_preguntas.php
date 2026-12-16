<?php
include('../inc_login_tope.php');
include_once("../datos.php");
require __DIR__ . '/assets/php/error_handler.php';

$examen_id = (int)($_REQUEST['examen_id'] ?? 0);
$mensaje = "";
$tipo_alerta = "";

if ($examen_id <= 0) {
    die("ID de examen no válido.");
}

// 1. Procesar el guardado del formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $preguntas_seleccionadas = $_POST['preguntas'] ?? []; // Array de pregunta_id tildados
    $ordenes                 = $_POST['orden'] ?? [];     // Array [pregunta_id => orden]

    $conn->begin_transaction();

    try {
        // Eliminar las asignaciones previas de este examen para evitar duplicados o huérfanos
        $stmt_del = $conn->prepare("DELETE FROM maygas_examenes_modelo WHERE modelo_examen_id = ?");
        $stmt_del->bind_param("i", $examen_id);
        $stmt_del->execute();
        $stmt_del->close();

        // Insertar las preguntas tildadas con su respectivo orden
        if (!empty($preguntas_seleccionadas)) {
            $stmt_ins = $conn->prepare("
                INSERT INTO maygas_examenes_modelo (
                    modelo_examen_id, 
                    modelo_pregunta_id, 
                    modelo_pregunta_orden
                ) VALUES (?, ?, ?)
            ");

            // ── NEW: find the highest order number sent by the form ──
            $max_orden = 0;
            foreach ($preguntas_seleccionadas as $pid) {
                $o = (int)($ordenes[(int)$pid] ?? 0);
                if ($o > $max_orden) {
                    $max_orden = $o;
                }
            }

            foreach ($preguntas_seleccionadas as $pid) {
                $pregunta_id = (int)$pid;
                $orden = (int)($ordenes[$pregunta_id] ?? 0);

                if ($orden < 1) {
                    $orden = ++$max_orden;
                }
                $stmt_ins->bind_param("iii", $examen_id, $pregunta_id, $orden);
                $stmt_ins->execute();
            }
            $stmt_ins->close();
        }

        $conn->commit();
        header("Location: examen.php?examen_id=" . $examen_id);
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error al guardar las preguntas del examen: " . htmlspecialchars($e->getMessage());
        $tipo_alerta = "danger";
    }
}

// 2. Obtener datos básicos del examen para mostrar el título
$stmt_ex = $conn->prepare("SELECT examen_id, examen_nombre FROM maygas_examenes WHERE examen_id = ?");
$stmt_ex->bind_param("i", $examen_id);
$stmt_ex->execute();
$examen = $stmt_ex->get_result()->fetch_assoc();
$stmt_ex->close();

if (!$examen) {
    die("Examen no encontrado.");
}

// 3. Traer todas las preguntas y hacer LEFT JOIN con las ya asignadas a este examen
$stmt_preg = $conn->prepare("
    SELECT 
        p.pregunta_id,
        p.pregunta_texto,
        p.pregunta_activo,
        m.modelo_pregunta_id AS asignada,
        m.modelo_pregunta_orden
    FROM maygas_examen_preguntas p
    LEFT JOIN maygas_examenes_modelo m 
        ON p.pregunta_id = m.modelo_pregunta_id 
        AND m.modelo_examen_id = ?
    ORDER BY 
        CASE WHEN m.modelo_pregunta_orden IS NULL THEN 1 ELSE 0 END,
        m.modelo_pregunta_orden ASC,
        p.pregunta_id ASC
");
$stmt_preg->bind_param("i", $examen_id);
$stmt_preg->execute();
$preguntas = $stmt_preg->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_preg->close();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Asignar preguntas al examen</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>

<body>
    <?php include('../inc_header.php'); ?>
    <div class="container">
        <section class="row p-2">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h3 class="mb-0">Asignar Preguntas al Examen</h3>
                    <small class="text-muted">
                        Examen #<?= htmlspecialchars($examen['examen_id']) ?>:
                        <strong><?= htmlspecialchars($examen['examen_nombre']) ?></strong>
                    </small>
                </div>
                <a href="examen.php?examen_id=<?= $examen_id ?>" class="btn btn-sm btn-secondary">Volver al examen</a>
            </div>

            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-<?= $tipo_alerta ?>" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="examen_id" value="<?= $examen_id ?>">

                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="text-center" width="8%">Incluir</th>
                            <th class="text-center" width="12%">Orden</th>
                            <th class="text-center" width="10%">ID Preg.</th>
                            <th class="text-start">Pregunta</th>
                            <th class="text-center" width="10%">Activa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($preguntas)): ?>
                            <?php foreach ($preguntas as $p):
                                $pid = (int)$p['pregunta_id'];
                                $esta_asignada = !is_null($p['asignada']);
                                $valor_orden = $esta_asignada ? (int)$p['modelo_pregunta_orden'] : '';
                            ?>
                                <tr class="<?= $esta_asignada ? 'table-light' : '' ?>">
                                    <td class="text-center">
                                        <input
                                            class="form-check-input check-pregunta"
                                            type="checkbox"
                                            name="preguntas[]"
                                            value="<?= $pid ?>"
                                            id="preg_<?= $pid ?>"
                                            <?= $esta_asignada ? 'checked' : '' ?> />
                                    </td>
                                    <td class="text-center">
                                        <input
                                            type="number"
                                            class="form-control form-control-sm text-center input-orden"
                                            name="orden[<?= $pid ?>]"
                                            value="<?= htmlspecialchars((string)$valor_orden) ?>"
                                            min="1"
                                            placeholder="-"
                                            <?= $esta_asignada ? '' : 'disabled' ?> />
                                    </td>
                                    <td class="text-center"><?= $pid ?></td>
                                    <td class="text-start">
                                        <label class="form-check-label d-block" for="preg_<?= $pid ?>" style="cursor: pointer;">
                                            <?= htmlspecialchars($p['pregunta_texto']) ?>
                                        </label>
                                    </td>
                                    <td class="text-center"><?= htmlspecialchars($p['pregunta_activo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No hay preguntas disponibles en la base de datos.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Guardar selección y orden</button>
                    <a href="examen.php?examen_id=<?= $examen_id ?>" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </section>
    </div>
    <script src="assets/js/orden-pregunta.js"></script>
    <!-- <script>
        // Habilita/deshabilita el campo de orden automáticamente al tildar o destildar cada pregunta
        document.querySelectorAll('.check-pregunta').forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                const fila = this.closest('tr');
                const inputOrden = fila.querySelector('.input-orden');
                inputOrden.disabled = !this.checked;
                if (this.checked && inputOrden.value === '') {
                    // Sugiere automáticamente el siguiente número de orden disponible
                    const ordenesActuales = Array.from(document.querySelectorAll('.input-orden:not(:disabled)'))
                        .map(inp => parseInt(inp.value, 10) || 0);
                    const maxOrden = ordenesActuales.length ? Math.max(...ordenesActuales) : 0;
                    inputOrden.value = maxOrden + 1;
                    inputOrden.focus();
                }
            });
        });
    </script> -->
</body>

</html>