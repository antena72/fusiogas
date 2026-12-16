<?php
include('inc_login_tope.php');
include("datos.php");

	//modificacion por globals OFF
	$id= $_REQUEST['id'];
$sql = "DELETE FROM fusiogas_promotores WHERE id = $id ";

if ($conn->query($sql) === TRUE) {
	header('Location: promotores_listado.php');
} else {
	echo "Error: " . $sql . "<br>" . $conn->error;
}
$conn->close();
?>
