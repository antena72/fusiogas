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
            <h3>Taller: ficha</h3>

            <div class="row m-3">

                <div class="col-8">
                    <table class="table">
                        <?php
                        $rs = "SELECT taller_id, 
                    taller_nombre, 
                    taller_direccion,
                    taller_mail,
                    taller_telefono,
                    taller_observaciones
                    FROM fusiogas_herramientas_talleres
                    WHERE taller_id = '$_REQUEST[taller_id]'
                    ";

                        $result_rs = $conn->query($rs);

                        if ($result_rs->num_rows > 0) {
                            while ($row = $result_rs->fetch_assoc()) {
                        ?>
                                <thead>
                                    <tr class="bg-secondary">
                                        <th><i class="fas fa-user"></i> NOMBRE</th>
                                        <th><?= $row['taller_nombre'] ?></th>
                                        <th class="text-center"><a class="btn btn-sm btn-secondary" href="taller_actualizar.php?taller_id=<?= $_REQUEST['taller_id']?>">Editar</a></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <tbody class="table-group-divider">
                                    <tr>
                                        <th><i class="fas fa-phone-alt"></i> Teléfono</td>
                                        <td> <?= $row['taller_telefono'] ?></td>
                                    </tr>
                                    <tr>
                                        <th><i class="fas fa-at"></i> Mail</td>
                                        <td> <?= $row['taller_mail'] ?></td>
                                    </tr>
                                    <tr>
                                        <th><i class="fas fa-map-marker-alt"></i> Dirección</td>
                                        <td> <?= $row['taller_direccion'] ?></td>
                                    </tr>
                                    <tr>
                                        <th><i class="far fa-eye"></i> Observaciones</td>
                                        <td> <?= $row['taller_observaciones'] ?></td>
                                    </tr>
                                </tbody>
                    </table>
            <?php

                            }
                        } else {
                            echo ($conn->error);
                            echo "Error: " . $rs . "<br>" . $conn->error;
                        }
                        $conn->close();
            ?>

                </div>
            </div>
        </section>
    </div>
</body>

</html>