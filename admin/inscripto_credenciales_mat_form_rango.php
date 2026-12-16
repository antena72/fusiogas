<?php
include('inc_login_tope.php'); ?>

<!DOCTYPE html>
<html lang="es">
<head>
  <title>FUSIOGAS :: busqueda por numero de orden</title>
  <meta charset="utf-8" />
  <link rel="stylesheet" type="text/css" href="../css/normalize.css">
  <link rel="stylesheet" type="text/css" href="css/estilo.css">

  <style type="text/css">/*formularios*/
#actualiza td{
  font-size: 12px;
}
  </style>
</head>

<body>
<body>
  <?php
include('inc_header.php');
?>
  <section>
    <h3><span id='icon-matriculados'></span> CREDENCIALES MATRICULADOS: ARCHIVO POR RANGO <span id='icon-matriculados'></span></h3>

    <table width='80%' align='center'>
      <form action="inscripto_credenciales_matriculados_rango.php" method="post" >
        <input type="hidden" name="matriculado" value="si" >
        <tr>
          <td width='200px'>Indicar el número de orden para generar el archivo</td>
          <td>
            <input type="text" name="orden_pedido" size="5" /></td>
        </tr>

        <tr>
          <td height='30px'></td>
        </tr>
        <tr>
          <td colspn='2' align='center'>
           <span id='icon-excel'></span>  <INPUT type='submit' value='descargar archivo' id='enviar'></td>
        </tr>
      </table>

    </form>

  </section>
</body>
</html>
