<?
session_start();
include('../admin/datos.php');
conectar();

$fecha_curso= $_POST['ano_fecha_curso']."-".$_POST['mes_fecha_curso']."-".$_POST['dia_fecha_curso'];
$fecha_curso = $_POST['fecha_curso'];
 $fecha_curso_cast = explode("-", $fecha_curso);
$provincia = $_POST['provincia_titulo'];
// $fecha_curso='2014-03-26';
// $fecha_curso_cast = explode("-", $fecha_curso);
// $provincia = 'rio-negro';

$fecha = date("d-m-Y"); 
$i = 0;

$query_reg = sprintf("SELECT nombre, apellido, dni, fecha_curso, provincia, asistio, contacto_credencial, curso_calificacion FROM fusiogas_capacitacion WHERE fecha_curso = '$fecha_curso' AND provincia = '$provincia' ORDER BY apellido"); 

$c_reg = mysql_query($query_reg) or die(mysql_error());
$totalRows_reg = mysql_num_rows($c_reg); 

header('content="text/html; charset=utf-8" />'); 
header("Content-Disposition: attachment; filename=backupinscriptos_fusiogas_al_$fecha.xls"); 
header("Pragma: no-cache"); 
header("Expires: 0"); 

echo "<table border=1> "; 
echo "<tr>
		<th colspan='2' rowspan='3' align='center' valign='middle'>INDUSTRIAS<br>SALADILLO<br>SA</th>
		<th colspan='5' align='center' valign='middle' rowspan='3'>REGISTRO DE ASISTENCIA<br>FS-291</th>
		<th align='center'>Revision No 01</th>
</tr>
<tr><th align='center'><br><br>Vigencia</th></tr>
<tr><th align='center'>7/1/2014</th></tr>";
echo "<tr>
		<td colspan='2'>ACTIVIDAD:</td>
		<th colspan='6'>Curso Capacitacion de Fusiogas</th>
</tr>";
echo "<tr>
		<td colspan='2'>INSTITUCION:</td>
		<td colspan='3'></td>
		<td colspan='3'>Curso Nº:</td>
</tr>";
echo "<tr>
		<td colspan='2'>INSTRUCTOR:</td>
		<td colspan='3'></td>
		<td colspan='3'>Fecha de realización: ".$fecha_curso_cast[2]."-".$fecha_curso_cast[1]."-".$fecha_curso_cast[0]."</td>
</tr>";

echo "<tr> "; 
echo "<th rowspan='2'>NRO</th> "; 
echo "<th rowspan='2'>APELLIDO</th> "; 
echo "<th rowspan='2'>NOMBRE</th> "; 
echo "<th rowspan='2'>DNI</th> ";
echo "<th rowspan='2'>ASISTIO</th>";
echo "<th rowspan='2'>CALIF</th>";
echo "<th colspan='2'>RECEPCION CREDENCIAL Y DOCUMENTACION</th>";
echo "</tr> "; 
echo "<tr>
<th>RECIBIO</th>
<th>FIRMA</th>
</tr>";

while($row_reg = mysql_fetch_assoc($c_reg)){ 
//nro de orden
$i++;

//include('inc_arreglador.php');
if($row_reg['asistio'] =='on'){
	$asistio = 'si';
}elseif($row_reg['asistio'] =='si'){
	$asistio = 'si';
}elseif($row_reg['asistio'] =='off'){
	$asistio = '';
}
else{
	$asistio = '';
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
echo "<td>".$i."</td>";
echo "<td>".strtoupper($row_reg['apellido'])."</td> "; 
echo "<td>".ucwords($nombre)."</td> "; 
echo "<td>".$row_reg['dni']."</td> "; 
echo "<td>".$asistio." </td>";
echo "<td>".$row_reg['curso_calificacion']."</td>";
echo "<td>".$contacto_credencial." </td>";
echo "<td></td>";
echo "</tr> "; 

}
// 20 renglones mas
for ($x=$i; $x<=$i+20; $x++) {
  echo "<tr><td>".$x."</td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
  </tr>";
}

echo "<tr>
<td colspan='8'>Comentarios</td>
</tr>
<tr>
<td colspan='8' height='70'></td>
</tr>";
echo "<tr>
<td colspan='4' height='30'>Firma:</td>
<td colspan='4'>Aclaracion:</td>
</tr>";
echo "</table> "; 


desconectar();




//imprime 3 tablas para completar
for ($x=0; $x<=2; $x++) {

echo "<table border='0'> 
<tr><td rowspan='5'></td></tr>
</table>"; 

echo "<table border='1'> "; 
echo "<tr>
		<th rowspan='3' align='center' valign='middle'>INDUSTRIAS<br> SALADILLO<br> SA</th>
		<th colspan='2' align='center' valign='middle' rowspan='3'>CALIFICACION DE LA ACTIVIDAD<br>FS-292</th>
		<th colspan='2' align='center'>Revision No 01</th>
</tr>
<tr><th colspan='2' align='center'><br><br>Vigencia</th></tr>
<tr>
<th colspan='2' align='center'>7/1/2014</th></tr>";
echo "<tr>
		<td>ACTIVIDAD:</td>
		<th colspan='4' align='left'>Curso Capacitacion de Fusiogas</th>
</tr>";
echo "<tr>
		<td>INSTITUCION:</td>
		<td colspan='2'></td>
		<td colspan='2'>Curso Nº:</td>
</tr>";
echo "<tr>
		<td>INSTRUCTOR:</td>
		<td colspan='2'></td>
		<td colspan='2'>Fecha de realización: ".$fecha_curso_cast[2]."-".$fecha_curso_cast[1]."-".$fecha_curso_cast[0]."</td>
</tr>";

echo "<tr> 
<td>PARTICIPANTE:</td>
		<td colspan='2'></td>
		<td colspan='2'>Matriculado: SI - NO </td>
</tr>";
echo "<tr> 
<td colspan='2'>1- OPINION DEL PARTICIPANTE</td>
		<td align='center' >Muy bueno</td>
		<td align='center' >Bueno</td>
		<td align='center' >Malo</td>
</tr>";

echo "<tr> 
<td colspan='2'>Contenido de la presentacion</td>
		<td> </td>
		<td> </td>
		<td> </td>
</tr>";
echo "<tr> 
<td colspan='2'>Nivel de exposicion del instructor</td>
		<td> </td>
		<td> </td>
		<td> </td>
</tr>";
echo "<tr> 
<td colspan='2'>Recursos utilizados (aula, peliculas, diapositivas, paneles)</td>
		<td> </td>
		<td> </td>
		<td> </td>
</tr>";
echo "<tr> 
<td colspan='2'>Calidad del material presentado y entregado</td>
		<td> </td>
		<td> </td>
		<td> </td>
</tr>";
echo "<tr> 
<td colspan='5'></td>
</tr>";
echo "<tr> 
<td colspan='5'></td>
</tr>";
echo "<tr> 
<td colspan='5'></td>
</tr>";
echo "<tr> 
<td colspan='5'></td>
</tr>";
echo "<tr> 
<td colspan='5'></td>
</tr>";
echo "<tr> 
<td colspan='5'></td>
</tr>";
echo "<tr> 
<th colspan='2' align='left'>FIRMA:</th>
<th colspan='3' align='left'>ACLARACION:</th>
</tr>";
echo "</table>";

}