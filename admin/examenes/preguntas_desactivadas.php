<?php
include('../inc_login_tope.php');
include_once("../datos.php");

// Procesar cambio de estado a 'si' (reactivar)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['activar_id'])) {
    $pregunta_id = (int)$_POST['activar_id'];
    if ($pregunta_id > 0) {
        $stmt_upd = $conn->prepare("UPDATE maygas_examen_preguntas SET pregunta_activo = 'si' WHERE pregunta_id = ?");
        $stmt_upd->bind_param("i", $pregunta_id);
        $stmt_upd->execute();
        $stmt_upd->close();
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Listado de preguntas desactivadas</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>

<body>
    <?php include('../inc_header.php'); ?>
    <div class="container">
        <section class="p-2 row">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0">Preguntas Desactivadas</h3>
                <div>
                    <a href="preguntas.php" class="btn btn-sm btn-secondary">Volver a preguntas activas</a>
                </div>
            </div>

            <table class="table">
                <?php
                $stmt = $conn->prepare("
                    SELECT 
                        p.pregunta_id, 
                        p.pregunta_texto, 
                        p.pregunta_alta, 
                        p.pregunta_usuario, 
                        p.pregunta_activo,
                        GROUP_CONCAT(
                            CONCAT(e.examen_id, ' - ', e.examen_nombre) 
                            ORDER BY e.examen_id ASC 
                            SEPARATOR '||'
                        ) AS examenes_info,
                        GROUP_CONCAT(
                            m.modelo_pregunta_orden 
                            ORDER BY e.examen_id ASC 
                            SEPARATOR '||'
                        ) AS ordenes_info
                    FROM maygas_examen_preguntas p
                    LEFT JOIN maygas_examenes_modelo m 
                        ON p.pregunta_id = m.modelo_pregunta_id
                    LEFT JOIN maygas_examenes e 
                        ON m.modelo_examen_id = e.examen_id
                    WHERE p.pregunta_activo = 'no'
                    GROUP BY 
                        p.pregunta_id, 
                        p.pregunta_texto, 
                        p.pregunta_alta, 
                        p.pregunta_usuario, 
                        p.pregunta_activo
                    ORDER BY p.pregunta_id ASC
                ");

                $stmt->execute();
                $result_rs = $stmt->get_result();

                if ($result_rs && $result_rs->num_rows > 0) {
                    echo "<tr>";
                    echo "<th class='text-center'>Id pregunta</th>";
                    echo "<th class='text-center' width='40%'>Pregunta</th>";
                    echo "<th class='text-center'>Exámenes</th>";
                    echo "<th class='text-center'>Orden</th>";
                    echo "<th class='text-center'>alta</th>";
                    echo "<th class='text-center'>usuario</th>";
                    echo "<th class='text-center'>activo</th>";
                    echo "<th class='text-center'>Acción</th>";
                    echo "</tr>";

                    while ($row = $result_rs->fetch_assoc()) {
                        if (!empty($row["examenes_info"])) {
                            $examenes_lista = array_map('htmlspecialchars', explode('||', $row["examenes_info"]));
                            $examenes = implode('<br>', $examenes_lista);
                        } else {
                            $examenes = "<span class='text-muted'>Sin asignar</span>";
                        }

                        if (!empty($row["ordenes_info"])) {
                            $ordenes_lista = array_map('htmlspecialchars', explode('||', $row["ordenes_info"]));
                            $ordenes = implode('<br>', $ordenes_lista);
                        } else {
                            $ordenes = "<span class='text-muted'>-</span>";
                        }

                        $pid = (int)$row["pregunta_id"];

                        echo "<tr>";
                        echo "<td class='text-center'><p>" . $pid . "</p></td>";
                        echo "<td class='text-start'><p>" . htmlspecialchars($row["pregunta_texto"]) . "</p></td>";
                        echo "<td class='text-start'><p>" . $examenes . "</p></td>";
                        echo "<td class='text-center'><p>" . $ordenes . "</p></td>";
                        echo "<td class='text-center no-wrap'><p>" . formatSqlDate($row["pregunta_alta"]) . "</p></td>";
                        echo "<td class='text-center'><p>" . htmlspecialchars($row["pregunta_usuario"]) . "</p></td>";
                        echo "<td class='text-center'><p>" . htmlspecialchars($row["pregunta_activo"]) . "</p></td>";
                        echo "<td class='text-center'>";
                        echo "<form method='POST' action='' class='d-inline' onsubmit=\"return confirm('¿Reactivar esta pregunta?');\">";
                        echo "<input type='hidden' name='activar_id' value='" . $pid . "'>";
                        echo "<button type='submit' class='btn btn-sm btn-outline-success'>Activar</button>";
                        echo "</form>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='text-center'>No hay preguntas desactivadas.</td></tr>";
                }

                $stmt->close();
                ?>
            </table>
        </section>
    </div>
</body>

</html>