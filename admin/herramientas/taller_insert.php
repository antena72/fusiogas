<?php
include('../inc_login_tope.php');
include("../datos.php");


$sql = "INSERT INTO fusiogas_herramientas_talleres SET
		taller_nombre = '$_POST[taller_nombre]',
		taller_mail = '$_POST[taller_mail]',
		taller_telefono = '$_POST[taller_telefono]',
		taller_direccion = '$_POST[taller_direccion]',
		taller_observaciones = '$_POST[taller_observaciones]'
		";

		if ($conn->query($sql) === TRUE) {
 				header('Location: talleres.php');
 		} else {
 		    echo "Error: " . $sql . "<br>" . $conn->error;
 		}

$conn->close();
?>
