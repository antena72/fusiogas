<?php
include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
  <title>FUSIOGAS :: busqueda por DNI</title>
  <meta charset="utf-8" />
  <?php
  include('inc_head.php');
  ?>

</head>

<body>

  <?php
  include('inc_header.php');
  ?>
  <div class="container">
    <section class="row p-2">
    <div class="row m-4">
      <div class="col">
        <h3>BUSQUEDA POR DNI</h3>


          <form class="form-control" action="inscripto_buscar_dni_query.php" method="post">

            <label for="">Indicar el número de DNI sin puntos ni espacios</label>
              
                <input type="text" name="dni" size="15" />
              
           
                <input type='submit' value='buscar' id='enviar'>
              
     


        </form>
      </div>
    </div>
</section>

  </div>
</body>

</html>