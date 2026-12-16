<?php
session_start();
?>

<!DOCTYPE html public>
<html lang="es">

<head>
    <title>FUSIOGAS :: cargar foto</title>
    <meta charset="utf-8" />
    <?php
    include_once 'partials/head.html';
    ?>

</head>

<body class="bg-black">

    <div class="container mb-5">

        <div class="row justify-content-center p-0 m-0">
            <div class="col text-center m-0 p-0">
                <img class="img-fluid" src="../img/fondo_heading_formulario.png" />
            </div>
        </div>

        <div class="row bg-white rounded-3 justify-content-center" style="max-width: 1060px; margin: 0 auto;">
            <?php
            include('partials/usuario.php');
            ?>
            <div class="col-12 col-md-6 p-3">
                <!-- formulario -->
                <form id="MyUploadForm" class="form-control  p-4 mt-4 border" action="inscripto_cargar_foto_insert.php" method="post" enctype="multipart/form-data">
                    <h3 class="text-dark">Cargar foto para credencial</h3>
                    <input type="hidden" name="dni" value="<?php echo $_REQUEST['dni']; ?>" />
                    <input type="hidden" name="id" value="<?php echo $_REQUEST['id']; ?>" />
                    <div class="row m-3 justify-content-center">
                        <div class="col-12 col-md-8">

                            <input class="form-control form-control-md-lg" name="imageFile" id="imageInput" type="file" />
                            <label for="">Seleccione la foto</label>

                            <input cid="submit-btn" type="submit" class="form-control btn btn-dark btn-md mt-4 mx-3 text-uppercase" value="Enviar foto" name="cargar-foto" />


                        </div>
                    </div>
                    <div class="row justify-content-center">
                        <div id="loading" class="col-6">

                            <img class="img-fluid" src="/fusiogas/img/loading_icon.gif" alt="" width="100%" />


                        </div>
                    </div>

                </form>
            </div>

        </div>

    </div>

    </div>


</body>
<script src="/fusiogas/js/jquery.form.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#loading').hide();

        $('#MyUploadForm').submit(function() {
            $('#loading').show('slow');
            $('#output').html('');

        });
    });
</script>

</html>