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
$fecha_curso = $_POST[ano_fecha_curso].'-'.$_POST[mes_fecha_curso].'-'.$_POST[dia_fecha_curso]; 
$fecha_curso_print = $_POST[dia_fecha_curso].'-'.$_POST[mes_fecha_curso].'-'.$_POST[ano_fecha_curso];
$curso_titulo = str_replace("-", " ",$_POST[selectcurso]);

echo "<tr><td>CURSOS ".$fecha_curso_print."</td></tr>";
?>
<form name="form2" method="post" action="promotor_asistencia_iram.php">
	<tr>
<td align='right'>
<?

include('../admin/datos.php');
conectar();


$consulta_curso = ("SELECT id_curso, nombre_curso, promotor_curso, provincia_curso, fecha_curso, auditorio_curso
FROM fusiogas_cursos WHERE fecha_curso = '$fecha_curso' ORDER BY provincia_curso");
$query_curso = mysql_query($consulta_curso);

echo "<input type='hidden' name='fecha_curso' value='".$fecha_curso_print."'>";
while ($fila_curso = mysql_fetch_array($query_curso)) {
	//si la opcion no es igual, lista la siguiente
$fecha = explode("-", $fila_curso['fecha_curso']);
	if ($nombre_curso!= "0") {

		echo '<p><input type="radio" value="'.$fila_curso['nombre_curso'].'" name="nombre_curso">'.date("y").'-00'.$fila_curso['nombre_curso']."-".$fila_curso['provincia_curso']."-".$fila_curso['promotor_curso']."-".$fecha[2]."/".$fecha[1]."/".$fecha[0]."-".$fila_curso['auditorio_curso'].'</p><br>';
	}

    

};


desconectar();
//." en ".$_POST[provincia]
?>
</td></tr>
<tr height='50px' valign='top'>
      <td align="middle" align='center'>
        <INPUT name="submit" type="submit" value="obterner lista">
      </td>
    </tr>
  </table>
</form> 
 <br class="clearit" />

</section>
<? desconectar(); ?>

</body>
</html>