<?php session_start();?>
<!DOCTYPE html>
<html lang="es">
<head>
	<title>buscar por apellido</title>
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
.letra{
  color: #454545;
}
.ficha{
  color:#454545;
  background-color: #fee132;
}
table a{
	color:#454545;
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
<table id='listado1' align='center' border='1' bdcolor='#bcbcbc' cellpadding='2' cellspacing='0' width='90%'>
	<tr id='titulos' bgcolor='#fee132'>
<td>Apellido</td>
<td>Nombre</td>
<td>DNI</td>
<td>Nro de orden</td>
<td>Fecha de inscripción</td>
<td></td>
</tr>
<?php
include ('../admin/datos.php');

 $apellido_query = $_REQUEST['apellido'];

$rs = "SELECT
id,
LOWER(nombre) AS nombre,
UPPER(apellido) AS apellido,
dni,
matriculado,
DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
asistio,
DATE_FORMAT(fecha_curso,'%d-%m-%Y') AS fecha_curso,
provincia,
orden
FROM fusiogas_capacitacion
WHERE apellido LIKE '%$apellido_query%'
ORDER BY apellido ";

$result = $conn->query($rs);

if ($result->num_rows > 0) {
     // output data of each row
     while($row = $result->fetch_assoc()) {
     //Muestra solo primer mensaje

?>
<tr>
		<td><?= $row['apellido'] ?></td>
		<td><?= ucwords($row['nombre']) ?></td>
		<td><?= $row['dni'] ?></td>
		<td><?= $row['orden'] ?></td>
		<td align='center'><?= $row['fecha_inscripcion']?></td>
		<td bgcolor='#fee132'><a href="promotor_inscripto_ficha.php?id=<?=$row['id']?>">ver ficha</a></td></tr>

<?php
		}
	}
$conn->close();
print_r(error_get_last());
?>

				</tr>
			</table>

			<br class='clearit'></div>

		<br class="clearit" />
	</div>

</section>

</body>
</html>
