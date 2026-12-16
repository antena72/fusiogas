<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>FUSIOGAS :: inscripción a cursos</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- estilos -->

    <link href="../css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <!-- fontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" integrity="sha512-+4zCK9k+qNFUR5X+cKL9EIR+ZOhtIloNl9GIKS57V1MyNsYpYcUrUeQc9vNfzsWfV28IaLL3i96P9sdNyeRssA==" crossorigin="anonymous" />
    <!-- recaptcha v3 -->
    <script src="https://www.google.com/recaptcha/enterprise.js?render=6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"></script>

</head>

<body class="bg-black">
    <div class="container">

        <div class="row justify-content-center">
            <div class="col">
                <img class="img-flow" src="../img/fondo_heading_formulario.png" width="100%" />
            </div>
        </div>

        <!-- encabezado -->
        <div class="row bg-white mx-2 mx-md-3 p-4 rounded">
            <div class="col-4 col-md-2 text-end">
                <h4 class="p-2 p-md-5 "><?= $_SESSION['exito'] ?>
                </h4>
            </div>
            <div class="col-6 col-md-10">
                <h4 class="p-2 p-md-5 mt-2">
                    <?php
                    echo $_SESSION['mensaje'];
                    ?>
                </h4>
            </div>
            <?php
             if ($marca == "fusiogas") {
               ?>
               <div class="row justify-content-end my-3">
                <div class="col-4 col-md-3">
                    <img class="img-fluid" src="../img/logo_fusiosgas.png" />
                </div>
            </div>
               <?php # code...
             }else{
                ?>
                <div class="row justify-content-end my-3">
                <div class="col-4 col-md-3">
                    <img class="img-fluid" src="../img/logo_maygas.png" />
                </div>
            </div>
                <?php
             }
             ?>
            
        </div>
    </div>

</body>

<script src="/fusiogas/admin/js/jquery-3.7.1.js"></script>

<script>
    $(document).ready(function() {
        //oculta todo hasta saber tipo de usuario
    });
</script>

</html>
<?php
session_destroy();
session_unset();
?>