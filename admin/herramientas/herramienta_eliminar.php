<?php
include('../inc_login_tope.php');
include("../datos.php");

$id = $_REQUEST['herramienta_id'];

$sql = "DELETE FROM fusiogas_herramientas
		WHERE herramienta_id = $id
		";

		if ($conn->query($sql) === TRUE) {
 				header('Location: herramientas.php');
 		} else {
 		    echo "Error: " . $sql . "<br>" . $conn->error;
 		}

$conn->close();
?>
