<!DOCTYPE html>
<html lang="es">
<head>
  <title>Acceso para promotores</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- <bootsprap CSS  -->
  <link href="/fusiogas/admin/css/bootstrap.min 2.css" rel="stylesheet" type="text/css" />
</head>
<body>
<body class="bg-black">
  <div class="container">
    
    <div class="row justify-content-center align-items-center vh-20 rounded-3 border border-2 border-secondary mt-5">
      <div class="col-12 col-md-3 m-0 p-3">
        <img class="img-fluid"
          src="http://www.industriassaladillo.com.ar/fusiogas/img/logo_fusiosgas.png"
          width="185"
          height="64">
          <h3 class="text-white">Por favor, vuelva a ingresar los datos</h3>
      </div>
      <div class="col-12 col-md-4 p-5 m-0">
        <form class="form-control p-4 m-4 border border-2 border-secondary rounded-3 bg-light"
          name="form1"
          method="post"
          action="entrar.php">

          <p>Usuario
            <input class="form-control" maxLength="25"
              size="15"
              name="username">
          </p>
          <p>Clave
            <input class="form-control" type="password"
              maxLength="25"
              size="15"
              name="password" placeholder="clave" id="loginPassword">
              <input  class="text-small" type="checkbox" onclick="mostrarPassword()"> mostrar clave
          </p>
          <input class="form-control bg-black text-warning text-uppercase p-2 btn btn-lg" name="submit"
            type="submit"
            value="Login">

        </form>
      </div>
    </div>
  </div>

</body>
<script src="/fusiogas/js/functions.js"></script>
</html>
