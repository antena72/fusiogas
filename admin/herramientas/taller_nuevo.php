<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Alta Taller</title>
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
    <section>
        <h3>Taller: Alta</h3>

        <div class="d-flex justify-content-center">
            <form action="taller_insert.php" method="post" class="form-control-md col-6">

                <div class="form-row border p-2 bg-secondary text-white">

                    <div class="col-12 mb-3">
                        <label class="col-auto">Nombre</label>
                        <input class="col-auto form-control" type="text" name="taller_nombre" value="">
                    </div>

                    <div class="col-12 mb-3">
                        <label class="col-auto">Teléfono</label>
                        <input class="col-auto form-control" type="text" name="taller_telefono" value="">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="col-auto">Mail</label>
                        <input class="col-auto form-control" type="text" name="taller_mail" value="">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="col-auto">Direccion</label>
                        <input class="col-auto form-control" type="text" name="taller_direccion" value="">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="col-auto align-top">Observaciones</label>
                        <textarea name="taller_observaciones" id="" cols="30" rows="10"></textarea>
                    </div>

                    <hr>

                    <button class="btn btn-primary" type="submit" name="submit">Enviar</button>

            </form>
        </div>


    </section>

</body>

</html>