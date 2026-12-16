<?php
session_start();
session_write_close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>FUSIOGAS :: no hay cursos asignados</title>
<meta charset="utf-8" />
<link rel="stylesheet" type="text/css" href="../css/normalize.css">
<link href="../css/general.css" rel="stylesheet" type="text/css" />
<style type="text/css">
<!--
#box2 {
  height: 750px;
  margin-bottom: 50px;
}
#box2 h3{
  display: block;
  font-size: 14px;
  margin: 10px;
  padding: 0;
  width: 90%;
}
.alta{
  background-color: #CCC;
  border: solid 1px gray;
  float: left;
  margin: 30px 80px;
  vertical-align: top;
  width: 90%;
}
.alta p{
  margin: 30px;
  padding: 0;
}
-->
</style>

</head>


<body>

<section>
<div id='box1'>

<img src="../img/fondo_heading_video.png">

<div id='box2'>
<?php
include('inc_usuario.php');
?>
<br class='clearit'>
<div class='alta'>
  <h3>CURSOS</h3>
  <p>Asegúrese de seleccionar algún curso para esa fecha</p>
  </div>

</div>

<br class="clearit" />
</div>

</section>

</body>
</html>
