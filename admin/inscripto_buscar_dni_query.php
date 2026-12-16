<?php
include('inc_login_tope.php'); ?>
<!DOCTYPE html public>
	<html lang="es">
	<head>
	<title>buscar por dni </title>
	<meta charset="utf-8" />
<?php
include('inc_head.php');
?>
	

	</head>

	<body>
<?php
include('inc_header.php');
?>
<div class="container">
<section>
	<h3>RESULTADO</h3>

<?php
include('datos.php');

if (empty($row['id'])){
	echo "<h6>No hay resultados</h6>";
}

$rs = "SELECT id, nombre, apellido, dni, matriculado, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y')  AS fecha_inscripcion
FROM fusiogas_capacitacion WHERE dni ='$_REQUEST[dni]' ";

$result = $conn->query($rs);

if ($result->num_rows > 0) {
     // output data of each row
     $row = $result->fetch_assoc();

		 if (empty($row['id'])){
		 	
		 }else{
		 	header("Location: inscripto_ficha.php?id=".$row['id'] );
		 }
}
$conn->close();
?>

	</section>
</div>
	</body>
	</html>
