<?php
session_start();
include('../admin/datos.php');

$curso = $_REQUEST['nombre_curso'];
$promotor_curso = $_REQUEST['promotor_curso'];
$fecha_curso_cast = $_REQUEST['fecha_curso'];
$fecha_curso_cast = explode("-", $fecha_curso_cast);
$fecha_curso_cast = $fecha_curso_cast[1]."-" .$fecha_curso_cast[2]."-". $fecha_curso_cast[0];

$fecha = date("d-m-Y");
$fecha_ano =  explode("-", $_REQUEST['fecha_curso']);
$fecha_ano = substr($fecha_ano[0], -2);
$i = 0;

$rs = "SELECT nombre, apellido, dni, fecha_curso, provincia, asistio, contacto_credencial, curso_calificacion
FROM fusiogas_capacitacion
WHERE curso LIKE '$curso%'
ORDER BY apellido";

$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {


header('content="text/html; charset=utf-8" />');
header("Content-Disposition: attachment; filename=FS-291-IRAM-$fecha_ano-00$curso-$fecha_curso_cast.xls");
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
		<td colspan='3'>Curso: ".$fecha_ano."-0".$curso."</td>
</tr>";
echo "<tr>
		<td colspan='2'>INSTRUCTOR:</td>
		<td colspan='3'>".$promotor_curso."</td>
		<td colspan='3'>Fecha: ".$fecha_curso_cast."</td>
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
while($row_reg = $result_rs->fetch_assoc()){
//nro de orden
$i++;
//include('inc_arreglador.php');
          if($row_reg['asistio'] =='on'){
          	$asistio = 'si';
          }else if($row_reg['asistio'] =='si'){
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
        }else{
        	$contacto_credencial = 'no';
        }

$nombre = strtr($row_reg['nombre'], "á,é,í,ó,ú,ñ,Á,É,Í,Ó,Ú,Ñ", "a,e,i,o,u,ñ,A,E,I,O,U,Ñ");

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
}//fin while
}//fin if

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

$conn->close();

?>
