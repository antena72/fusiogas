<?php
include('inc_login_tope.php');
	include("datos.php");

	//modificacion por globals OFF
	$id= $_REQUEST['id'];

	$sql = "DELETE FROM fusiogas_capacitacion WHERE id = $id ";

	if ($conn->query($sql) === TRUE) {
	    	header('Location: index.php');
	} else {
	    echo "Error deleting record: " . $conn->error;
	}

	function borrar_matriculas($documento, $conn){

		$sql = "DELETE FROM fusiogas_matriculas_revisar WHERE documento = $documento " ;

		if ($conn->query($sql) === TRUE) {
			header('Location: index.php');
		} else {
			echo "Error deleting record: " . $conn->error;
		}
		$conn->close();
	}

	borrar_matriculas($_REQUEST['documento'], $conn);
	$conn->close();


?>
