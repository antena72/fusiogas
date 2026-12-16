<?php include('../inc_login_tope.php'); ?>
<?php
include_once("../datos.php");

$examen_id = (int)($_GET['examen_id'] ?? $_POST['examen_id'] ?? 0);
$mensaje = "";
$tipo_alerta = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cambiar_estado'])) {
    if ($examen_id > 0) {
        $stmt_upd = $conn->prepare("
            UPDATE maygas_examenes
            SET examen_activo = CASE
                WHEN examen_activo = 'si' THEN 'no'
                WHEN examen_activo = 'no' THEN 'si'
            END
            WHERE examen_id = ? AND examen_activo IN ('si', 'no')
        ");
        $stmt_upd->bind_param("i", $examen_id);

        if ($stmt_upd->execute() && $stmt_upd->affected_rows === 1) {
            $stmt_upd->close();
            header("Location: examen.php?examen_id=" . $examen_id);
            exit;
        }

        $mensaje = $stmt_upd->error !== ""
            ? "Error al actualizar el estado del examen: " . $stmt_upd->error
            : "No se pudo actualizar el estado del examen.";
        $tipo_alerta = "danger";
        $stmt_upd->close();
    } else {
        $mensaje = "El examen seleccionado no es válido.";
        $tipo_alerta = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Listado de exámenes</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>

<body>
    <?php include('../inc_header.php'); ?>
    <div class="container">
        <section class="p-2 row">
            <h3>Examen</h3>
            <?php
            $stmt = $conn->prepare("
                SELECT 
                    e.examen_id, 
                    e.examen_nombre, 
                    e.examen_aprobacion, 
                    e.examen_usuario, 
                    e.examen_fecha, 
                    e.examen_activo,

                    m.modelo_pregunta_id,
                    m.modelo_pregunta_orden,

                    p.pregunta_texto,
                    p.pregunta_activo,

                    r.respuesta_id,
                    r.respuesta_pregunta_id,
                    r.respuesta_texto,
                    r.respuesta_correcta
                FROM maygas_examenes e
                LEFT JOIN maygas_examenes_modelo m 
                    ON e.examen_id = m.modelo_examen_id
                LEFT JOIN maygas_examen_preguntas p 
                    ON m.modelo_pregunta_id = p.pregunta_id
                LEFT JOIN maygas_examen_respuestas r
                    ON m.modelo_pregunta_id = r.respuesta_pregunta_id
                WHERE e.examen_id = ?
                ORDER BY m.modelo_pregunta_orden ASC, r.respuesta_id ASC
            ");

            $stmt->bind_param("i", $examen_id);
            $stmt->execute();
            $result_rs = $stmt->get_result();
            $rows = $result_rs->fetch_all(MYSQLI_ASSOC);

            // Group flat SQL rows into: Question -> [Answers]
            $preguntas = [];
            foreach ($rows as $row) {
                $pid = $row['modelo_pregunta_id'];
                if (!empty($pid)) {
                    if (!isset($preguntas[$pid])) {
                        $preguntas[$pid] = [
                            'id'         => $pid,
                            'orden'      => $row['modelo_pregunta_orden'],
                            'texto'      => $row['pregunta_texto'],
                            'activo'     => $row['pregunta_activo'],
                            'respuestas' => []
                        ];
                    }
                    if (!empty($row['respuesta_id'])) {
                        $preguntas[$pid]['respuestas'][] = [
                            'id'       => $row['respuesta_id'],
                            'texto'    => $row['respuesta_texto'],
                            'correcta' => $row['respuesta_correcta']
                        ];
                    }
                }
            }
            ?>

            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-<?= htmlspecialchars($tipo_alerta) ?>" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <table class="table">
                <?php if (!empty($rows)):
                    $examen = $rows[0];
                ?>
                    <tr>
                        <th class='text-center'>Id examen</th>
                        <th class='text-center' width='50%'>Nombre</th>
                        <th class='text-center'>Aprobación</th>
                        <th class='text-center'>Alta</th>
                        <th class='text-center'>usuario</th>
                        <th class='text-center'>activo</th>
                    </tr>
                    <tr>
                        <td class='text-end'>
                            <p><?= htmlspecialchars($examen["examen_id"]) ?></p>
                        </td>
                        <td class='text-start'>
                            <p><?= htmlspecialchars($examen["examen_nombre"]) ?></p>
                        </td>
                        <td class='text-center'>
                            <p><?= htmlspecialchars($examen["examen_aprobacion"]) ?></p>
                        </td>
                        <td class='text-center no-wrap'>
                            <p><?= formatSqlDate($examen["examen_fecha"]) ?></p>
                        </td>
                        <td class='text-center'>
                            <p><?= htmlspecialchars($examen["examen_usuario"]) ?></p>
                        </td>
                        <td class='text-center'>
                            <p><?= htmlspecialchars($examen["examen_activo"]) ?></p>
                            <?php if ($examen["examen_activo"] === 'si' || $examen["examen_activo"] === 'no'): ?>
                                <form method="post" action="" class="d-inline">
                                    <input type="hidden" name="examen_id" value="<?= (int)$examen["examen_id"] ?>">
                                    <button type="submit" name="cambiar_estado" value="1" class="btn btn-sm btn-outline-<?= $examen["examen_activo"] === 'si' ? 'warning' : 'success' ?>">
                                        <?= $examen["examen_activo"] === 'si' ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">Examen no encontrado.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </section>

        <section class="p-2 row">
            <table class="table">
                <thead>
                    <tr>
                        <th class="text-end" colspan="3">
                            <a class='btn btn-sm btn-warning' href="examen_agregar_preguntas.php?examen_id=<?= htmlspecialchars($_REQUEST['examen_id']) ?>">Seleccionar preguntas existentes</a>
                     
                            <a class='btn btn-sm btn-warning' href="pregunta_nueva.php?examen_id=<?= htmlspecialchars($_REQUEST['examen_id']) ?>">Agregar nueva</a>
                        </th>
                    </tr>
                    <tr>
                        <th width="10%">ID pregunta</th>
                        <th>PREGUNTAS</th>
                        <th class="text-center" width="12%">Activa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($preguntas)): ?>
                        <?php foreach ($preguntas as $pregunta): 
                            $esta_desactivada = ($pregunta['activo'] === 'no');
                        ?>
                            <!-- Question Row -->
                            <tr class="<?= $esta_desactivada ? 'table-danger' : 'table-light' ?>">
                                <td><strong><?= htmlspecialchars($pregunta['id']) ?></strong></td>
                                <td>
                                    <strong class="<?= $esta_desactivada ? 'text-muted text-decoration-line-through' : '' ?>">
                                        <?= htmlspecialchars($pregunta['texto'] ?? 'Sin texto') ?>
                                    </strong>
                                    <?php if ($esta_desactivada): ?>
                                        <span class="badge bg-danger ms-2">Pregunta desactivada</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($esta_desactivada): ?>
                                        <span class="text-danger fw-bold">no</span>
                                    <?php else: ?>
                                        <span class="text-success fw-bold"><?= htmlspecialchars($pregunta['activo'] ?? 'si') ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Answer Rows for this Question -->
                            <?php if (!empty($pregunta['respuestas'])): ?>
                                <?php foreach ($pregunta['respuestas'] as $resp): ?>
                                    <tr class="<?= $esta_desactivada ? 'text-muted' : '' ?>">
                                        <td></td>
                                        <td colspan="2"><?= htmlspecialchars($resp['texto'] ?? 'Sin texto') ?>
                                            | Correcta: <?php
                                            echo htmlspecialchars($resp['correcta']);

                                            if ($resp['correcta'] == 'si') {
                                                echo " <i class=\"fas fa-check text-success\"></i>";
                                            } else {
                                                echo " <i class=\"fas fa-times text-danger\"></i>";
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td></td>
                                    <td colspan="2" class="text-muted"><em>Sin respuestas asignadas.</em></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">No hay preguntas asignadas a este examen.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </div>
</body>

</html>