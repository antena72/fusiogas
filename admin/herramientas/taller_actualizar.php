<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Actualizar Taller</title>
    <meta charset="UTF-8" />
    <?php
    include('../inc_head.php');
    ?>

</head>

<body>
    <?php
    include('../inc_header.php');
    include('../datos.php');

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

        $row = $result_rs->fetch_assoc();

    ?>
        <section>
            <h3>Taller: actualizar</h3>

            <div class="d-flex justify-content-center">
                <form action="taller_grabar.php" method="post" class="form-control-md col-6">
                    <input type="hidden" name="taller_id" value="<?= $row['taller_id'] ?>">
                    <div class="form-row border p-2 bg-secondary text-white">

                        <div class="col-12 mb-3">
                            <label class="col-auto">Nombre</label>
                            <input class="col-auto form-control" type="text" name="taller_nombre" value="<?= $row['taller_nombre']; ?>">
                        </div>

                        <div class="col-12 mb-3">
                            <label class="col-auto">Teléfono</label>
                            <input class="col-auto form-control" type="text" name="taller_telefono" value="<?= $row['taller_telefono']; ?>">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="col-auto">Mail</label>
                            <input class="col-auto form-control" type="text" name="taller_mail" value="<?= $row['taller_mail']; ?>">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="col-auto">Direccion</label>
                            <input class="col-auto form-control" type="text" name="taller_direccion" value="<?= $row['taller_direccion']; ?>">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="col-auto align-top">Observaciones</label>
                            <textarea name="taller_observaciones" id="" cols="30" rows="10"><?= $row['taller_observaciones'] ?></textarea>
                        </div>

                        <hr>

                        <button class="btn btn-primary" type="submit" name="submit">Enviar</button>


                    <?php

                }
                    ?>
                </form>
            </div>


        </section>

</body>

</html>