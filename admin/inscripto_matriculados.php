<?
include('login_tope.php'); 
include('datos.php');
conectar();

$fecha = date("d-m-Y"); 
$query_reg = sprintf("SELECT nombre, apellido, nacimiento, dni, localidad, provincia, matriculado, matricula, categoria, fecha_inscripcion FROM fusiogas_capacitacion WHERE matriculado ='si' ORDER BY fecha_inscripcion"); 
$c_reg = mysql_query($query_reg) or die(mysql_error());
$totalRows_reg = mysql_num_rows($c_reg); 
header('Content-type: application/vnd.ms-excel'); 
header("Content-Disposition: attachment; filename=backupinscriptos_fusiogas_al_$fecha.xls"); 
header("Pragma: no-cache"); 
header("Expires: 0"); 

echo "<table border=1> "; 
echo "<tr><th>PRE INSCRIPTOS MATRICULADOS</th> </tr>"; 
echo "<tr> "; 
echo "<th>APELLIDO</th> "; 
echo "<th>NOMBRE</th> "; 
echo "<th>DNI</th> "; 
echo "<th>CALLE</th>";
echo "<th>NRO</th>";
echo "<th>LOTE</th>";
echo "<th>PISO</th>";
echo "<th>DEPTO</th>";
echo "<th>CP</th>";
echo "<th>LOCALIDAD</th> "; 
echo "<th>PROVINCIA</th> "; 
echo "<th>PREFIJO TELEFONO</th>";
echo "<th>TELEFONO</th>";
echo "<th>PREFIJO CELULAR</th>";
echo "<th>MAIL</th>";
echo "<th>MATRICULADO</th>";
echo "<th>NRO MATRICULA</th> "; 
echo "<th>CATEGORIA</th> "; 
echo "<th>LICENCIATARIA</th>";
echo "<th>FECHA DE INSCRIPCION</th> ";
echo "<th>CALLE</th>";
echo "<th>CALLE</th>";

; 

echo "</tr> "; 
while($row_reg = mysql_fetch_assoc($c_reg)){ 
echo "<tr> "; 

echo "<td>".$row_reg['apellido'].", ".$row_reg['nombre']."</td> "; 
echo "<td>".$row_reg['dni']."</td> "; 
echo "<td>".$row_reg['localidad']."</td> "; 
echo "<td>".$row_reg['provincia']."</td> "; 
echo "<td>".$row_reg['matricula']."</td> "; 
echo "<td>".$row_reg['categoria']."</td> "; 
echo "<td>".$row_reg['fecha_inscripcion']."</td>";

echo "</tr> "; 
} 
echo "</table> "; 


desconectar();
header('Location: http://www.industriassaladillo.com.ar/fusiogas/index.php');
