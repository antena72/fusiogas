<?php
include('inc_login_tope.php');
include('datos.php');

$rs = "SELECT id, nombre, provincia, localidad, direccion, cp, telefono
FROM distribuidores ORDER BY nombre";

$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {
	while($row = $result_rs->fetch_assoc()){


echo "<p>".$row['nombre'].", ".$row['localidad']."</p>";

}
}
$conn->close();
?>
