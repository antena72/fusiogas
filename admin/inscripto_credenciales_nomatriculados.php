<?php
include('inc_login_tope.php');
include('datos.php');

header('Content-type: application/vnd.ms-excel; charset=UTF-8');
header("Content-Disposition: attachment; filename=inscriptos_fusiogas_nomatriculados_al_$fecha.xls");
header("Pragma: no-cache");
header("Expires: 0");

$fecha = date("d-m-Y");
$query = "SELECT LOWER(nombre) AS nombre, UPPER(apellido) AS apellido, nacimiento, dni, localidad, provincia, DATE_FORMAT(fecha_inscripcion, '%d/%m/%Y') AS fecha_inscripcion, orden FROM fusiogas_capacitacion
WHERE matriculado LIKE 'no'
ORDER BY orden DESC";

$result_query = $conn->query($query);

if ($result_query->num_rows > 0) {


echo "<table border=1> ";
echo "<tr><th>PRE INSCRIPTOS no MATRICULADOS</th> </tr>";
echo "<tr> ";
echo "<th>ORDEN</th> ";
echo "<th>APELLIDO, Nombre</th> ";
echo "<th>DNI</th> ";
echo "<th>LOCALIDAD</th> ";
echo "<th>PROVINCIA</th> ";

echo "<th>FECHA DE INSCRIPCION</th> ";

echo "</tr> ";

  while($row = $result_query->fetch_assoc()){

$localidad = str_replace("-"," ",$row['localidad']);
$provincia = str_replace("-"," ",$row['provincia']);

echo "<tr> ";
echo "<td>".$row['orden']."</td> ";
echo "<td>".$row['apellido'].", ".ucwords($row['nombre'])."</td> ";
echo "<td>".$row['dni']."</td> ";
echo "<td>".$localidad."</td> ";
echo "<td>".$provincia."</td> ";
echo "<td>".$row['fecha_inscripcion']."</td>";

echo "</tr> ";
  }
}
echo "</table> ";

$conn->close();
print_r(error_get_last());
?>
