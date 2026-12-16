<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title></title>
    <meta charset="UTF-8" />
    <?php
    include('../inc_head.php');
    ?>

</head>

<body>

    <?php
    include('../inc_header.php');
    include('../datos.php');
    ?>
    <div class="container">
    <section>
        <h3>Herramientas</h3>

        <div class="row justify-content-end m-5 pr-5">
            <div class="col-8 p-3 bg-light">
                <h5><i class="fas fa-exclamation-circle"></i> A prueba. Ya se pueden agregar, borrar y editar las herramientas que podrán ser prestadas o reparadas</h5>
            </div>

            <div class="col-1">
                <a class="btn btn-secondary" href="herramienta_nueva.php">Agregar nueva</a>
            </div>
        </div>


        <div class="row m-3">

            <table class="table table-striped">
                <?php
                $rs = "SELECT herramienta_id, 
    herramienta_marca, 
    herramienta_codigo, 
    herramienta_nombre, 
    herramienta_descripcion,
    herramienta_stock,
    herramienta_prestamo,
    herramienta_reparacion 
    FROM fusiogas_herramientas
    ORDER BY (CASE WHEN herramienta_marca = 'hidro3' THEN 1
              WHEN herramienta_marca = 'fusiogas' THEN 2
              WHEN herramienta_marca = 'awaduct' THEN 3
              ELSE 4 END), herramienta_codigo
    ";

                $result_rs = $conn->query($rs);

                if ($result_rs->num_rows > 0) {
                ?>
                    <tr>
                        <th>MARCA</th>
                        <th>ART</th>
                        <th>NOMBRE</th>
                        <th>CANT</th>
                        <th>PRESTAMO</th>
                        <th>REPARACION</th>
                    </tr>
                <?php
                    while ($row = $result_rs->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td><p>" . $row['herramienta_marca'] . "</p></td>";
                        echo "<td><p>" . $row['herramienta_codigo'] . "</p></td>";
                        echo "<td><p>" . $row['herramienta_nombre'] . "</p></td>";
                        echo "<td align='center'><p>" . $row['herramienta_stock'] . "</p></td>";
                        echo "<td align='center'><p>" . $row['herramienta_prestamo'] . "</p></td>";
                        echo "<td align='center'><p>" . $row['herramienta_reparacion'] . "</p></td>";

                        echo "<td><a class='btn btn-primary btn-sm' href='herramienta_ficha.php?herramienta_id=" . $row['herramienta_id'] . "'>ver</a></td>";
                        echo "<td><a class='btn btn-warning btn-sm' href='herramienta_actualizar.php?herramienta_id=" . $row['herramienta_id'] . "'>editar</a></td>";
                        echo "<td><a class='btn btn-danger btn-sm' href='herramienta_eliminar.php?herramienta_id=" . $row['herramienta_id'] . "'>borrar</a></td>";

                        echo "</tr>";
                    }
                }

                ?>
            </table>
        </div>
    </section>
    </div>
</body>

</html>