<?php
include('inc_login_tope.php');
include("datos.php");
	//modificacion por globals OFF
	$id_curso= $_REQUEST['id_curso'];

$sql = "DELETE FROM fusiogas_cursos
WHERE id_curso = $id_curso ";

if ($conn->query($sql) === TRUE) {
		header('Location: cursos_listado.php');
} else {
	echo "Error: " . $sql . "<br>" . $conn->error;
}

$conn->close();
?>
