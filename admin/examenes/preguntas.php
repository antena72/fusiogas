<?php
include('../inc_login_tope.php');
include_once("../datos.php");
require __DIR__ . '/assets/php/error_handler.php';

// 1. Procesar cambio de estado a 'no' (desactivar)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['desactivar_id'])) {
    $pregunta_id = (int)$_POST['desactivar_id'];
    if ($pregunta_id > 0) {
        $stmt_upd = $conn->prepare("UPDATE maygas_examen_preguntas SET pregunta_activo = 'no' WHERE pregunta_id = ?");
        $stmt_upd->bind_param("i", $pregunta_id);
        $stmt_upd->execute();
        $stmt_upd->close();
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 2. Procesar eliminación definitiva (solo si no pertenece a ningún examen)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['eliminar_id'])) {
    $pregunta_id = (int)$_POST['eliminar_id'];
    if ($pregunta_id > 0) {
        // Verificar del lado del servidor que realmente no esté en ningún examen
        $stmt_chk = $conn->prepare("SELECT COUNT(*) AS total FROM maygas_examenes_modelo WHERE modelo_pregunta_id = ?");
        $stmt_chk->bind_param("i", $pregunta_id);
        $stmt_chk->execute();
        $total_examenes = (int)($stmt_chk->get_result()->fetch_assoc()['total'] ?? 0);
        $stmt_chk->close();

        if ($total_examenes === 0) {
            $conn->begin_transaction();
            try {
                // Primero eliminar las respuestas asociadas para no dejar registros huérfanos
                $stmt_del_r = $conn->prepare("DELETE FROM maygas_examen_respuestas WHERE respuesta_pregunta_id = ?");
                $stmt_del_r->bind_param("i", $pregunta_id);
                $stmt_del_r->execute();
                $stmt_del_r->close();

                // Luego eliminar la pregunta
                $stmt_del_p = $conn->prepare("DELETE FROM maygas_examen_preguntas WHERE pregunta_id = ?");
                $stmt_del_p->bind_param("i", $pregunta_id);
                $stmt_del_p->execute();
                $stmt_del_p->close();

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollback();
            }
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Listado de preguntas activas</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>

<body>
    <?php include('../inc_header.php'); ?>
    <div class="container">
        <section class="p-2 row">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0">Preguntas Activas</h3>
                <div>
                    <a href="pregunta_nueva.php" class="btn btn-sm btn-primary">Nueva pregunta</a>
                    <a href="preguntas_desactivadas.php" class="btn btn-sm btn-outline-secondary">Ver preguntas desactivadas</a>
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
                    WHERE p.pregunta_activo = 'si'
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
                    echo "<th class='text-center'>Acciones</th>";
                    echo "</tr>";

                    while ($row = $result_rs->fetch_assoc()) {
                        $sin_asignar = empty($row["examenes_info"]);

                        if (!$sin_asignar) {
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
                        echo "<td class='text-center no-wrap'>";

                        // Botón Desactivar (siempre visible)
                        echo "<form method='POST' action='' class='d-inline' onsubmit=\"return confirm('¿Desactivar esta pregunta?');\">";
                        echo "<input type='hidden' name='desactivar_id' value='" . $pid . "'>";
                        echo "<button type='submit' class='btn btn-sm btn-outline-warning'>Desactivar</button>";
                        echo "</form>";

                        // Botón Eliminar (solo si no forma parte de ningún examen)
                        if ($sin_asignar) {
                            echo " <form method='POST' action='' class='d-inline' onsubmit=\"return confirm('¿Eliminar definitivamente esta pregunta y sus respuestas? Esta acción no se puede deshacer.');\">";
                            echo "<input type='hidden' name='eliminar_id' value='" . $pid . "'>";
                            echo "<button type='submit' class='btn btn-sm btn-danger'>Eliminar</button>";
                            echo "</form>";
                        }

                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='text-center'>No hay preguntas activas cargadas.</td></tr>";
                }

                $stmt->close();
                ?>
            </table>
        </section>
    </div>
</body>

</html>