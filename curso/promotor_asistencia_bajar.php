<?php
session_start();
include('../admin/datos.php');
conectar();

// $fecha_curso= $_POST['ano_fecha_curso']."-".$_POST['mes_fecha_curso']."-".$_POST['dia_fecha_curso'];
$fecha_curso = $_POST['fecha_curso'];
$fecha_curso_cast = explode("-", $fecha_curso);
$provincia = $_POST['provincia_titulo'];

$fecha = date("d-m-Y"); 
$query_reg = sprintf("SELECT nombre, apellido, dni, fecha_curso, provincia, asistio, contacto_credencial FROM fusiogas_capacitacion WHERE fecha_curso = '$fecha_curso' AND provincia = '$provincia' ORDER BY apellido"); 

$c_reg = mysql_query($query_reg) or die(mysql_error());
$totalRows_reg = mysql_num_rows($c_reg); 

header('content="text/html; charset=utf-8" />'); 
header("Content-Disposition: attachment; filename=backupinscriptos_fusiogas_al_$fecha.xls"); 
header("Pragma: no-cache"); 
header("Expires: 0"); 

echo "<table border=1> "; 


echo "<tr><td colspan='5'>".$provincia." ".$fecha_curso_cast[2]."-".$fecha_curso_cast[1]."-".$fecha_curso_cast[0]."</td></tr>"; 
echo "<tr> "; 
echo "<th>APELLIDO</th> "; 
echo "<th>NOMBRE</th> "; 
echo "<th>DNI</th> ";
echo "<th>ASISTIO</th>";
echo "<th>RECIBIO CREDENCIAL</th>";

echo "</tr> "; 
while($row_reg = mysql_fetch_assoc($c_reg)){ 
//include('inc_arreglador.php');
if($row_reg['asistio'] =='on'){
	$asistio = 'si';
}elseif($row_reg['asistio'] =='si'){
	$asistio = 'si';
}elseif($row_reg['asistio'] =='off'){
	$asistio = 'no';
}
else{
	$asistio = 'no';
};
//credencial
if($row_reg['contacto_credencial'] =='on'){
	$contacto_credencial = 'si';
}elseif($row_reg['contacto_credencial'] =='si'){
	$contacto_credencial = 'si';
}elseif($row_reg['contacto_credencial'] =='off'){
	$contacto_credencial = 'no';
}
else{
	$contacto_credencial = 'no';
};
// $apellido = limpiar_caracteres_especiales($row_reg['apellido']);
$nombre = strtr($row_reg['nombre'], "á,é,í,ó,ú,ñ,Á,É,Í,Ó,Ú,Ñ", "a,e,i,o,u,ñ,A,E,I,O,U,Ñ");
// $apellido = strtr($row_reg['apellido'], "á,é,í,ó,ú,ñ,Á,É,Í,Ó,Ú,Ñ", "a,e,i,o,u,ñ,A,E,I,O,U,Ñ");

$nombre = strtolower($nombre);

$localidad = str_replace("-"," ",$row_reg['localidad']);
$provincia = str_replace("-"," ",$row_reg['provincia']);

echo "<tr> "; 
echo "<td>".strtoupper($row_reg['apellido'])."</td> "; 
echo "<td>".ucwords($nombre)."</td> "; 
echo "<td>".$row_reg['dni']."</td> "; 
echo "<td>".$asistio." </td>";
echo "<td>".$contacto_credencial." </td>";


echo "</tr> "; 
} 
echo "</table> "; 


desconectar();
