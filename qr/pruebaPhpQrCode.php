<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="descripcion de la pagina">
    <meta name="author" content="Ximena May">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title></title>
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/css/bootstrap.min.css" integrity="sha384-TX8t27EcRE3e/ihU7zmQxVncDAy5uIKz4rEkgIXeMed4M0jlfIDPvg6uqKI2xXr2" crossorigin="anonymous">
    <!-- fontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" integrity="sha512-+4zCK9k+qNFUR5X+cKL9EIR+ZOhtIloNl9GIKS57V1MyNsYpYcUrUeQc9vNfzsWfV28IaLL3i96P9sdNyeRssA==" crossorigin="anonymous" />
</head>

<body>
    <div class="container">
        <div class="row">
        <?php
        require_once 'phpqrcode/qrlib.php';

        $logopath = 'img/logo.png';
        $codeContents = "Industrias Saladillo";
        $file_path = 'temp/formulario_logo.png';

        $curso = 2648;

        $url = 'https://industriassaladillo.com.ar/fusiogas/admin/curso_actualizar.php?id_curso=' . $curso;

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $logo = 'img/logo.png';

        QRcode::png($url, $file_path, QR_ECLEVEL_H, 20);

        $QR = imagecreatefrompng($file_path);
        // //START TO DRAW LOGO IN THE CENTER OF QR CODE
        $logo = imagecreatefromstring(file_get_contents($logopath));
        $QR_width = imagesx($QR);
        $QR_height = imagesy($QR);

        $logo_width = imagesx($logo);
        $logo_height = imagesy($logo);
        // //Scale logo to fit in the QR Code
        $logo_qr_width = $QR_width / 3;
        $scale = $logo_width / $logo_qr_width;
        $logo_qr_height = $logo_height / $scale;

        imagecopyresampled($QR, $logo, $QR_width / 3, $QR_height / 3, 0, 0, $logo_qr_width, $logo_qr_height, $logo_width, $logo_height);
        // //save QR again with logo
        imagepng($QR, 'temp/formulario_' . $curso . '.png');
        // //read image path, convert to base64 encoding
        $imgData = base64_encode(file_get_contents('temp/formulario_' . $curso . '.png'));
        // //Format the image SRC:  data:{mime};base64,{data};
        $src = 'data: ' . mime_content_type('temp/formulario_' . $curso . '.png') . ';base64,' . $imgData;
        // //Output the image in the browser
        echo '<div class="col"><img class="img-fluid" src="' . $src . '" style="width:300px;" >';
        echo '<a class="btn btn-primary mt-3" href="temp/formulario_' . $curso . '.png" download="formulario_' . $curso . '.png" >Descargar QR del curso</a>';
        echo '</div>';
        // //delete inmage in the cache folder
        // //unlink($file_path);
        ?>
</div>
    </div>
</body>

</html>