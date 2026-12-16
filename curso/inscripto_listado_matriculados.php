<? include('login_tope.php'); ?>
<!DOCTYPE html public>
	<html lang="es">
	<head>
	<title> </title>
	<meta charset="utf-8" />
<?
include('inc_head.php');
?>	
<style type="text/css">
<!--
tbody tr:nth-child(odd) {
   background-color: #ccc;
}
section h3{
		font-weight: normal;
		position: relative;
		left:50px;
		margin: 0 0 20px;
		padding: 0 0 20px ;
		top:20px; 

	}
#titulos{
		background: orange;
		text-align: center;
	}
.letra{
	color: peru;
	font-size: 18px;
	margin: 0 5px 20px 5px;
}
	-->
	</style>

	
	</head>
	
	
	<body>
<?
include('inc_header.php');
?>	

<section>
	<h3><span id='icon-nomatriculado'></span> Pre inscriptos Matriculados <span id='icon-nomatriculado'></span></h3>
<table id='listado1' align='center' border='1' cellpadding='2' cellspacing='0' width='90%'>

<tr>
	<td colspan='5' align='center'>
<?php

include('datos.php');

conectar();
//por letra


// make a list of the links (expected values)
//$links = array_merge(array('0-9'),range('a','z'));
$links = range('a','z');

// produce the links
//echo "Seleccionar letra: ";
foreach($links as $value){
    echo "<a class= 'letra' href = '?search=$value'>".strtoupper($value)."</a> ";
}
echo "</td></tr>";

// condition and validate the search value
$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
if(!in_array($search,$links)){
    // supplied search term is not an expected value
    $search = '';
}

// use the search value
if(empty($search)){
    // nothing selected
    //echo "Seleccionar letra.<br>";
    $rs = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM fusiogas_capacitacion WHERE matriculado ='si' ORDER BY apellido"); 
} else {
    // perform the search
    //echo "You searched for $search.<br>";
    if($search == '0-9'){
        // special handling for a 0-9 leading wild-card search
        $query = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM  fusiogas_capacitacion WHERE  apellido REGEXP '^[0-9]' AND matriculado ='si' ORDER BY apellido");
    } else {
        $query = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM  fusiogas_capacitacion WHERE  apellido LIKE  '$search%' AND matriculado ='si' ORDER BY apellido");
    }
?>
<tr id='titulos'>
	<td>Apellido</td>
	<td>Nombre</td>
	<td>DNI</td>
	<td>Nro de orden</td>
	<td>Fecha de inscripci&oacute;n</td>
</tr>
<?php   
    while (list($id, $nombre, $apellido, $dni, $fecha_inscripcion, $orden) = mysql_fetch_row($query)) {


$nombre = strtolower($nombre);
?>

<tr>	
<td> <?= strtoupper($apellido)."</td><td>".ucwords($nombre)." </td><td align='center'>".$dni. "</td><td align='center'>".$orden."</td><td align='center'>".$fecha_inscripcion; ?> 
</td>
<td><a href="inscripto_ficha.php?id=<?=$id ?>">ver</a></td>
</tr>


<?
}
    //echo $query;

    // run the query, check for errors, check if any rows found ('No matching row(s)' message if none), display result
    
}	
	

//fin por letra

// $rs = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM fusiogas_capacitacion WHERE matriculado ='si' ORDER BY apellido"); 
// while (list($id, $nombre, $apellido, $dni, $fecha_inscripcion, $orden) = mysql_fetch_row($rs)) {


// $nombre = strtolower($nombre);
?>
<!-- <tr>	
<td> <?= strtoupper($apellido)."</td><td>".ucwords($nombre)." </td><td align='center'>".$dni. "</td><td align='center'>".$orden."</td><td align='center'>".$fecha_inscripcion; ?> 
</td>
<td><a href="inscripto_ficha.php?id=<?=$id ?>">ver</a></td>
</tr> -->


<?
//}
desconectar();
?>	
</table>	
	</section>
	
	</body>
	</html>	



