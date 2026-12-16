<?php
 session_start();
 ?>
 
<!DOCTYPE html public>
<html lang="es">

<head>
  <title>FUSIOGAS :: inscripto ya registrado</title>
  <meta charset="utf-8" />
  <link rel="stylesheet" type="text/css" href="css/normalize.css">
  <link href="../css/general.css" rel="stylesheet" type="text/css" />
  <style type="text/css">
    #box2 {
      height: 550px;
    }

    #box2 h3 {
      font-size: 20px;
      font-style: italic;
      font-weight: normal;
      line-height: 30px;
      margin: 100px 10%;
      padding: 0px;
      text-align: center;
      width: 80%;
    }

    #box2 h4 {
      color: #000;
      font-size: 40px;
      font-style: italic;
      line-height: 30px;
      margin: 80px auto 0;
      padding: 0;

      text-align: center;

      width: 80%;
    }

    #cerrar {
      height: 62px;
      margin: 20px auto;
      padding: 0;
      width: 130px;
    }

    #exito a {
      color: #000;
    }
    -->
  </style>

</head>

<body>
  <div id='box1'>
    <img src="../img/fondo_heading_formulario.png" />
    <div id='box2'>
      <br class='clearit'>
      <!-- <h4>Preinscripci&oacute;n <strong>exitosa!!!</strong></h4> -->
      <h3 id='exito'>
        Sus datos <strong>ya se encuentran registrados para los cursos de capacitación</strong>.<br> Por cualquier consulta, escríbanos a <a href='mailto:contacto@industriassaladillo.com.ar'>contacto@industriassaladillo.com.ar</a>
      </h3>
      <br class='clearit'>
      <div id='cerrar'>
        <a href="index.php">
          <img src="../img/bot_cerrar.png" height="62" border='0' /></a>
      </div>
      <br class='clearit'>
      <!-- <br class='clearit'>
<figure id='logofusio'>
<img src="img/logo_fusiosgas.png" />
</figure> -->

      <br class="clearit" />
    </div>
    <br class="clearit" />
  </div>

</body>

</html>