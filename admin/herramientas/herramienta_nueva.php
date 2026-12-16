<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Alta herramienta</title>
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
        <h3>Herramientas: agregar nueva</h3>

        <div class="d-flex justify-content-center mt-5">
            <form id="form" action="herramienta_insert.php" method="post" class="form-control-md col-6">

                <div class="form-row border p-2 bg-secondary text-white">

                    <div class="col-12 mb-3">
                        <label class="col-auto">Marca</label>
                        <select class="col-auto form-select" name="herramienta_marca">
                            <option selected>Seleccionar marca</option>
                            <option value="hidro3">hidro3</option>
                            <option value="fusiogas">fusiogas</option>
                            <option value="awaduct">awaduct</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="col-auto">Artículo</label>
                        <input class="col-auto form-control" type="number" name="herramienta_codigo">
                    </div>

                    <div class="col-12 mb-3">
                        <label class="col-auto">Nombre</label>
                        <input class="col-auto form-control" type="text" name="herramienta_nombre">
                    </div>

                    <div class="col-auto mb-3">
                        <label class="col-auto">Stock</label>
                        <input class="col-auto form-control" type="number" name="herramienta_stock">
                    </div>

                    <!-- prestamo -->
                    <p>Disponible para préstamos</p>
                    <div class="form-check form-check-inline col-2">
                        <input class="form-check-input" type="radio" name="herramienta_prestamo" value="si" checked>
                        <label class="form-check-label">SI</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="herramienta_prestamo" id="herramienta_prestamo2" value="no">
                        <label class="form-check-label" for="herramienta_prestamo2">
                            NO
                        </label>
                    </div>
                    <hr>
                    <!-- reparacion -->
                    <p>Disponible para reparación</p>
                    <div class="form-check form-check-inline col-2">
                        <input class="form-check-input" type="radio" name="herramienta_reparacion" value="si" id="herramienta_reparacion1">
                        <label class="form-check-label" for="herramienta_reparacion1"> SI</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="herramienta_reparacion" id="herramienta_reparacion2" value="no" checked>
                        <label class="form-check-label" for="herramienta_reparacion2"> NO</label>
                    </div>
                    <hr>

                    <button class="g-recaptcha btn btn-primary"
                        data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
                        data-callback='onSubmit'
                        data-action='submit'>
                        Submit
                    </button>
                    <div class="row">

                    </div>

                    <div class="row">

                    </div>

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