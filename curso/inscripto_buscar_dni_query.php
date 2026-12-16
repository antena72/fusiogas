<?php session_start();?>
<!DOCTYPE html>
<html lang="es">
<head>
	<title>buscar por dni</title>
	<meta charset="utf-8" />
	<link rel="../css/normalize.css" type="text/css">
	<link href="../css/general.css" rel="stylesheet" type="text/css" />
<style type="text/css">
<!--
.promotor{
	display: block;
	float: right;
	margin: 10px;
	text-transform: uppercase;
}
#box2 h3{
  font-size: 14px;
  margin: 2em 2em 2em 5em;
  width: 300px;
}
#login{
  margin: 50px 100px;
  vertical-align: top;
  width: 400px;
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
<h3>RESULTADO</h3>
<br class='clearit'><br>
<table id='listado1' align='center' border='0' cellpadding='2' cellspacing='0' width='90%'>
	<tr id='titulos'>

<?php
include('../admin/datos.php');

$rs = "SELECT id, nombre, apellido, dni, matriculado, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), asistio, DATE_FORMAT(fecha_curso,'%d-%m-%Y'), provincia
FROM fusiogas_capacitacion
WHERE dni ='$_POST[dni]' ";

$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {
 $row = $result_rs->fetch_assoc();

if (empty($row['id'])){
	echo "<h6>No hay resultados</h6>";
}else{
	header("Location: promotor_inscripto_ficha.php?id=".$row['id']);
	}
	
}
?>

				</tr>
			</table>

			<br class='clearit'></div>

		<br class="clearit" />
	</div>

</section>
<?php
$conn->close();
?>
</body>
</html>
