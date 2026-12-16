<?php 
include_once '../inc_login_tope.php';
require __DIR__ . '/assets/php/error_handler.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Listado de exámenes</title>
    <meta charset="UTF-8" />
    <?php
    include('../inc_head.php');
    ?>
</head>

<body>
    <?php
    include('../inc_header.php');
    ?>
    <div class="container">
        <section class="p-2 row">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0">Exámenes</h3>
               <!-- <a href="rendir_examen.php" class="btn btn-primary">Rendir examen</a> -->
                <form method="post" action="rendir_examen.php" class="d-inline">
    <input type="hidden" name="examen_id" value="<?= (int)($fila['id'] ?? 0) ?>">
    <button type="submit" name="iniciar_examen" value="1" class="btn btn-primary btn-sm">
        Rendir examen
    </button>
</form>
            </div>

            <table class="table">
                <?php
                include_once "../datos.php";

                $stmt = $conn->prepare("
                    SELECT 
                        examen_id, 
                        examen_nombre, 
                        examen_aprobacion, 
                        examen_usuario, 
                        examen_fecha, 
                        examen_activo 
                    FROM maygas_examenes
                    ORDER BY (examen_activo = 'si') DESC, examen_fecha DESC
                ");

                $stmt->execute();
                $result_rs = $stmt->get_result();

                if ($result_rs && $result_rs->num_rows > 0) {
                    echo "<tr>";
                    echo "<th class='text-center'>Id</th>";
                    echo "<th class='text-center' width='50%'>Nombre</th>";
                    echo "<th class='text-center'>Aprobación</th>";
                    echo "<th class='text-center'>Alta</th>";
                    echo "<th class='text-center'>usuario</th>";
                    echo "<th class='text-center'>activo</th>";
                    echo "<th></th>";
                    echo "</tr>";

                    while ($row = $result_rs->fetch_assoc()) {
                        $esta_desactivado = ($row["examen_activo"] === "no");
                        echo "<tr class='" . ($esta_desactivado ? "table-danger" : "table-light") . "'>";
                        echo "<td class='text-end'><p>" . htmlspecialchars($row["examen_id"]) . "</p></td>";
                        echo "<td class='text-start'><p>" . htmlspecialchars($row["examen_nombre"]) . "</p></td>";
                        echo "<td class='text-center'><p>" . htmlspecialchars($row["examen_aprobacion"]) . "</p></td>";
                        echo "<td class='text-center no-wrap'><p>" . formatSqlDate($row["examen_fecha"]) . "</p></td>";
                        echo "<td class='text-center'><p>" . htmlspecialchars($row["examen_usuario"]) . "</p></td>";
                        echo "<td class='text-center'><p>" . htmlspecialchars($row["examen_activo"]) . "</p></td>";
                        echo "<td><a class='btn btn-sm btn-secondary text-white' href='examen.php?examen_id=" . htmlspecialchars($row['examen_id']) . "'>ver</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' class='text-center'>No hay exámenes cargados.</td></tr>";
                }

                $stmt->close();
                ?>
            </table>
        </section>
    </div>
</body>

</html>