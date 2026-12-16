<?php require_once __DIR__ . '/inc_canonical_host.php'; ?>
<!DOCTYPE html>
<html lang="es">

<head>
  <title>FUSIOGAS :: bienvenido administrador</title>
  <meta charset="utf-8" />
  <?php
  include('inc_head.php');
  ?>
</head>

<body>
  <div class="container">
    <div class="row d-flex justify-content-center">

      <div class="col-10 col-md-4 mt-4 ">

        <form id="form" name="form1" class="form-control border mt-4 p-4" method="post" action="admin_entrar.php">
        <img  src="https://www.industriassaladillo.com.ar/fusiogas/img/logo_fusiosgas.png" class="img-thumbnail">
        <h2 class="my-5">Cursos Fusiogas</h2>
        <h3 class="text-danger">Por favor vuelva a ingresar los datos</h3>
        <div class="form-group">
								<input class="form-control input-lg" type="text" name="username" placeholder="usuario" required>
				</div>

        <div class="form-group mt-2">
								<input class="form-control input-lg" id="loginPassword" type="password" name="password" placeholder="clave" required>
				</div>
          <input  class="text-small" type="checkbox" onclick="mostrarPassword()"> mostrar clave

          <!-- <input class="btn text-bg-warning p-2 border" name="submit" type="submit" value="Ingresar"> -->
          <button class="g-recaptcha btn text-bg-warning p-2 border mt-3"
            data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
            data-callback='onSubmit'
            data-action='submit'>
            Ingresar
          </button>

      </div>
    </div>
  </div>
</body>

<script>
  function onSubmit(token) {
    document.getElementById("form").submit();
    console.log('click');
  }
</script>

</html>