<?php
include('inc_login_tope.php');
include('datos.php');

$fecha = date("d-m-Y");

$query = "SELECT nombre, apellido, nacimiento, dni, localidad, provincia, matriculado, matricula, categoria, fecha_inscripcion, orden
 FROM fusiogas_capacitacion
 WHERE matriculado LIKE 'si'
 ORDER BY orden DESC";

 $result_rs = $conn->query($query);

 if ($result_rs->num_rows > 0) {
header('Content-type: application/vnd.ms-excel; charset=UTF-8');
header("Content-Disposition: attachment; filename=inscriptos_fusiogas_matriculados_al_$fecha.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border=1> ";
echo "<tr><th>PRE INSCRIPTOS MATRICULADOS</th> </tr>";
echo "<tr> ";
echo "<th>ORDEN</th> ";
echo "<th>APELLIDO, Nombre</th> ";
echo "<th>DNI</th> ";
echo "<th>LOCALIDAD</th> ";
echo "<th>PROVINCIA</th> ";
echo "<th>NRO MATRICULA</th> ";
echo "<th>CATEGORIA</th> ";
echo "<th>FECHA DE INSCRIPCION</th> ";

echo "</tr> ";
 	while($row_reg = $result_rs->fetch_assoc()){
include('inc_arreglador.php');

echo "<tr> ";
echo "<td>".$row_reg['orden']."</td> ";
echo "<td>".strtoupper($row_reg['apellido']).", ".ucwords($row_reg['nombre'])."</td> ";
echo "<td>".$row_reg['dni']."</td> ";
echo "<td>".$row_reg['localidad']."</td> ";
echo "<td>".$row_reg['provincia']."</td> ";
echo "<td>".$row_reg['matricula']."</td> ";
echo "<td>".$row_reg['categoria']."</td> ";
echo "<td>".$row_reg['fecha_inscripcion']."</td>";

echo "</tr> ";
}
echo "</table> ";
}else{
  echo "error: ".$sql."<br>".$conn->error;
}

$conn->close();

?>
