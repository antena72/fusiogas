<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Actualizar herramienta</title>
    <meta charset="UTF-8" />
    <?php
    include('../inc_head.php');
    ?>

</head>

<body>
    <?php
    include('../inc_header.php');
    include('../datos.php');

    $id = $_REQUEST['herramienta_id'];

    $rs = "SELECT herramienta_id, 
    herramienta_marca, 
    herramienta_codigo, 
    herramienta_nombre, 
    herramienta_descripcion,
    herramienta_stock,
	herramienta_prestamo,
	herramienta_reparacion 
    FROM fusiogas_herramientas
    WHERE herramienta_id = $id
    ";

        $result_rs = $conn->query($rs);

        if ($result_rs->num_rows > 0) {

            $row = $result_rs->fetch_assoc();

    ?>
    <section>
        <h3>Herramientas: actualizar</h3>

        <div class="d-flex justify-content-center">
            <form id="form" action="herramienta_grabar.php" method="post" class="form-control-md col-6">
                <input type="hidden" name="herramienta_id" value="<?= $row['herramienta_id'] ?>">
                <div class="form-row border p-2 bg-secondary text-white">

                    <div class="col-12 mb-3">
                        <label class="col-auto">Marca</label>
                        <select class="col-auto form-select" name="herramienta_marca">
                            <option value="<?= $row['herramienta_marca']; ?>" selected><?= $row['herramienta_marca'] ?></option>
                            <option value="hidro3">hidro3</option>
                            <option value="fusiogas">fusiogas</option>
                            <option value="awaduct">awaduct</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="col-auto">Artículo</label>
                        <input class="col-auto form-control" type="number" name="herramienta_codigo" value="<?= $row['herramienta_codigo']; ?>">
                    </div>

                    <div class="col-12 mb-3">
                        <label class="col-auto">Nombre</label>
                        <input class="col-auto form-control" type="text" name="herramienta_nombre" value="<?= $row['herramienta_nombre']; ?>">
                    </div>

                    <div class="col-auto mb-3">
                    <label class="col-auto">Stock</label>
                    <input class="col-auto form-control" type="number" name="herramienta_stock" value="<?= $row['herramienta_stock']; ?>">
                    </div>

                    <!-- prestamo -->
                    <p>Disponible para préstamos</p>
                    <div class="form-check form-check-inline col-2">
                       <?php radio_checked($row['herramienta_prestamo'],'si','herramienta_prestamo');?>
                        </div>
                        <div class="form-check form-check-inline">
                        <?php radio_checked($row['herramienta_prestamo'],'no','herramienta_prestamo');?>
                        </div>
                    <hr>
                    <!-- reparacion -->
                    <p>Disponible para reparación</p>
                        <div class="form-check form-check-inline col-2">
                        <?php radio_checked($row['herramienta_reparacion'],'si','herramienta_reparacion');?>
                        </div>
                        <div class="form-check form-check-inline">
                        <?php radio_checked($row['herramienta_reparacion'],'no','herramienta_reparacion');?>
                        </div>
                <hr>

                    <button class="g-recaptcha btn btn-primary"
                        data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
                        data-callback='onSubmit'
                        data-action='submit'>
                        Enviar
                </button>

                    <div class="row">

                    </div>

                    <div class="row">

                    </div>
<?php 
             
            }
?>
            </form>
        </div>


    </section>

</body>
<script>
        function onSubmit(token) {
                document.getElementById("form").submit();
        }
</script>
</html>