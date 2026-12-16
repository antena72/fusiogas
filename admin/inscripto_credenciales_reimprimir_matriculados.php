<?php
include('inc_login_tope_sin_nombres.php');
include('datos.php');

if ($_REQUEST['tipo']=="credenciales") {

 echo "<table border=1> ";
 echo "<tr><th colspan='8'>IMPRESION INSCRIPTOS MATRICULADOS</th></tr>";
 echo "<tr>";
 echo "<th>ORDEN</th> ";
 echo "<th>APELLIDO, Nombre</th> ";
 echo "<th>DNI</th> ";
 echo "<th>LOCALIDAD</th> ";
 echo "<th>PROVINCIA</th> ";
 echo "<th>NRO MATRICULA</th> ";
 echo "<th>CATEGORIA</th> ";
 echo "<th>FECHA DE INSCRIPCION</th> ";
 echo "</tr>";


foreach($_REQUEST['items'] as $valor) {

$query = "SELECT id, orden,
UPPER(apellido) AS apellido, dni,
	LOWER(nombre) AS nombre, localidad, provincia, matricula, categoria,
	DATE_FORMAT(fecha_inscripcion, '%d/%m/%Y') AS fecha_inscripcion
	FROM fusiogas_capacitacion WHERE id = $valor ";
  $result_rs = $conn->query($query);

  if ($result_rs->num_rows > 0) {
     	while($row = $result_rs->fetch_assoc()){
//arreglador
$localidad = str_replace("-"," ",$row['localidad']);
$provincia = str_replace("-"," ",$row['provincia']);

echo "<tr>";
echo "<td>".$row['orden']."</td> ";
echo "<td>".$row['apellido'].", ".ucwords($row['nombre'])."</td> ";
echo "<td>".$row['dni']."</td> ";
echo "<td>".$localidad."</td> ";
echo "<td>".$provincia."</td> ";
echo "<td>".$row['matricula']."</td> ";
echo "<td>".$row['categoria']."</td> ";
echo "<td>".$row['fecha_inscripcion']."</td>";

    }
  }
}//termina el loop
echo "</tr> </table>";

}else if($_REQUEST['tipo']=='mailing'){
//mailing
 echo "<table border=1> ";
 echo "<tr><th colspan='10'>MAILING IMPRESION INSCRIPTOS MATRICULADOS</th> </tr>";

 echo "<tr> ";
 echo "<th>ORDEN</th> ";
 echo "<th>APELLIDO, Nombre</th> ";
 echo "<th>CALLE</th> ";
 echo "<th>NRO</th> ";
 echo "<th>PISO</th> ";
 echo "<th>DEPTO</th> ";
 echo "<th>LOCALIDAD</th> ";
 echo "<th>PROVINCIA</th> ";
 echo "<th>CP</th> ";
 echo "<th>MATRICULADO</th> ";
 echo "</tr>";
//
// //junta todos los valores
foreach($_REQUEST['items'] as $valor) {

$query = "SELECT orden, UPPER(apellido) AS apellido,
	LOWER(nombre) AS nombre, calle, nro, piso, departamento, cp,
	localidad, provincia, matriculado
	FROM fusiogas_capacitacion WHERE id = $valor ";
  $result_rs = $conn->query($query);

  if ($result_rs->num_rows > 0) {
     	while($row = $result_rs->fetch_assoc()){

//arreglador
$localidad = str_replace("-"," ",$row['localidad']);
$provincia = str_replace("-"," ",$row['provincia']);

echo "<tr> ";
echo "<td>".$row['orden']."</td> ";
echo "<td>".$row['apellido'].", ".ucwords($row['nombre'])."</td> ";
echo "<td>".$row['calle']."</td> ";
echo "<td>".$row['nro']."</td> ";
echo "<td>".$row['piso']."</td> ";
echo "<td>".$row['departamento']."</td> ";

echo "<td>".$localidad."</td> ";
echo "<td>".$provincia."</td> ";
echo "<td>".$row['cp']."</td> ";
echo "<td>".$row['matriculado']."</td> ";

    }
  }
}
echo "</tr> </table>";

}else{
	echo "nada";
}//fin if

$conn-> close();

?>
</head>
</html>
