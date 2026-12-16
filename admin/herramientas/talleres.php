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
        <h3>Talleres</h3>

        <div class="row justify-content-end m-5 pr-5">

            <div class="col-1">
                <a class="btn btn-secondary" href="taller_nuevo.php">Agregar nuevo</a>
            </div>
        </div>


        <div class="row m-3">

            <table class="table table-striped">
                <?php
                $rs = "SELECT taller_id, 
                taller_nombre, 
                taller_direccion,
                taller_mail,
                taller_telefono,
                taller_observaciones
                FROM fusiogas_herramientas_talleres
                ";

                $result_rs = $conn->query($rs);

                if ($result_rs->num_rows > 0) {
                ?>
                    <tr>
                        <th>NOMBRE</th>
                        <th>TELEFONO</th>
                        <th>MAIL</th>
                    </tr>
                <?php
                    while ($row = $result_rs->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td><p>" . $row['taller_nombre'] . "</p></td>";
                        echo "<td><p>" . $row['taller_telefono'] . "</p></td>";
                        echo "<td><p>" . $row['taller_mail'] . "</p></td>";
                        

                        echo "<td><a class='btn btn-primary btn-sm' href='taller_ficha.php?taller_id=" . $row['taller_id'] . "'>ver</a></td>";
                        echo "<td><a class='btn btn-warning btn-sm' href='taller_actualizar.php?taller_id=" . $row['taller_id'] . "'>editar</a></td>";
                        echo "<td><a class='btn btn-danger btn-sm' href='taller_eliminar.php?taller_id=" . $row['taller_id'] . "'>borrar</a></td>";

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