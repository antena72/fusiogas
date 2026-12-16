<?session_start();?>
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
#box1{
	height: auto;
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

#listado input{
	border: solid 2px gray;
	font-size: 14px;
	margin: 10px 10px 10px 30px;
	padding: 10px;
	text-transform: uppercase;
}
#listado input:hover{
	border:solid 2px yellow;
	cursor:pointer;
}
@font-face {
	font-family: 'icomoon';
	src:url('../admin/fonts/icomoon.eot');
	src:url('../admin/fonts/icomoon.eot?#iefix') format('embedded-opentype'),
		url('../admin/fonts/icomoon.woff') format('woff'),
		url('../admin/fonts/icomoon.ttf') format('truetype'),
		url('../admin/fonts/icomoon.svg#icomoon') format('svg');
	font-weight: normal;
	font-style: normal;
}

#icon-excel:after{
	font-family: 'icomoon',
	content:'\e007',
}
-->
</style>
<script src="//ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>

</head>

<body>

<section>
	<div id='box1'>

		<img src="../img/fondo_heading_video.png">

		<div id='box2'>
	<br class='clearit'>		


<table border='0' cellpadding='0' cellspacing='0' width='70%' align='center'>
					
<?
include('inc_usuario.php'); 
// $fecha_curso = $_POST[ano_fecha_curso].'-'.$_POST[mes_fecha_curso].'-'.$_POST[dia_fecha_curso]; 
// $fecha_curso_print = $_POST[dia_fecha_curso].'-'.$_POST[mes_fecha_curso].'-'.$_POST[ano_fecha_curso];
// $provincia_titulo = str_replace("-", " ",$_POST[selectp]);

$fecha_curso = '2014-03-26';

echo "<tr><td>BETA</td></tr>"
//." en ".$_POST[provincia]
?>
<tr><td height='10px'></td></tr>
<tr>
<td>
	<table width='100%' border='0' align='center'>
<form id='asistencia' method='post' action='promotor_asistencia_bajar_planilla.php'>
		<input type='hidden' name='fecha_curso' value='<?= $fecha_curso ?>'>
		<input type='hidden' name='provincia_titulo' value='<?= $provincia ?>'>
<tr>
	<td>
		<div id='listado'><INPUT type='submit' value='Bajar listado de inscriptos FS-02'><span id="icon-excel"></span></div>
		</td>
</tr>		
	</form>
</table>
<?
// $provincia = str_replace(" ", "-", $_POST[selectp]);
$provincia = 'rio negro';
include('../admin/datos.php');

conectar();
$i=0;
$i2=0;
//AND provincia = '$_POST[provincia]'
// $rs = mysql_query("SELECT id, nombre, UPPER(apellido), dni, asistio, contacto_credencial  FROM fusiogas_capacitacion WHERE fecha_curso = '$fecha_curso' AND provincia = '$provincia' ORDER BY apellido"); 
// $total_inscriptos = mysql_num_rows($rs);

?>
	<table id='listado1' align='center' border='0' cellpadding='0' cellspacing='0' width='90%'>
		<!-- <tr>
			<td><a href="../archivos/FS-02_Calificacion_Actividad%20Hoja1.pdf">bajar FS 01</a></td>
		</tr> -->
	<form id='formulario' method='post' action='promotor_asistencia_insert2.php' > <!--  -->
	<input type='hidden' name="total_inscriptos" value='<?=$total_inscriptos?>'> 
		<tr id='titulos'>
			<!-- <td>Apellido</td>
			<td>Nombre</td>
			<td>DNI</td>
			<td align='center'>Asistencia</td>
			<td align='center'>Credencial<br>entregada</td> -->
		</tr>
		<tr>
			<td height='10'></td>
			
	
		
<?
while (list($id, $nombre, $apellido, $dni, $asistio, $contacto_credencial) = mysql_fetch_row($rs)) {

	$i++;
	$i2++;
?>
	</tr>
		<input type='hidden' name='id[<?=$i?>]' value='<?= $id ?>'>
		
<?
echo "<td>".$i." ".$apellido."</td><td> ".$nombre."</td><td>".$dni."</td>";
echo "<input type='hidden' name='asistio[".$i."]' value='off'/>";
echo "<input type='hidden' name='contacto_credencial[".$i."]' value='off'/>";
?>
<td align='center'><input type='checkbox' name='asistio[<?=$i?>]'  <?if($asistio == "on"){ echo "checked";}?>
/></td>
<td align='center'>
	<input type='checkbox' name='contacto_credencial[<?=$i?>]'  <?if($contacto_credencial == "on"){ echo "checked";}?>
/>
</td>
	</tr>

<?
}
?>

<tr><td height='30px'></td></tr>
<tr>
<!-- 	<td><INPUT type='submit' value='cargar asistencia' ></td> -->
</tr>

			</form>	

</table></td></tr>
		</table>

			<br class='clearit'></div>

		<br class="clearit" />
	</div>

</section>
<? desconectar(); ?>

</body>
</html>