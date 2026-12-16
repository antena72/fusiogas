<?php
include('../inc_login_tope.php');
session_start();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Comprobante de salida a Taller</title>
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
        <section class="p-5 text-center">
        
        <a class=" btn btn-secondary" href="herramientas_proceso_taller_salida_pdf.php"><i class="far fa-file-pdf fa-2x"></i> Descargar PDF con detalle de salida</a>

        </section>
    </div>
    

</body>

</html>
