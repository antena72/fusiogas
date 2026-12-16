<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

include('../datos.php');

$variable = "herramienta_marca LIKE '".$_REQUEST['herramienta_marca']."' AND ".$_REQUEST['tipoServicio']." LIKE 'si' ";

$rs = "SELECT herramienta_id, 
    herramienta_marca, 
    herramienta_codigo, 
    herramienta_nombre, 
    herramienta_descripcion,
    herramienta_prestamo,
    herramienta_reparacion 
    FROM fusiogas_herramientas
    WHERE $variable
    ORDER BY herramienta_marca, herramienta_codigo 
    ";

//$results = $mysqli->query($rs);
    $result_rs = $conn->query($rs);
	// Fetch Associative array
	$row = $result_rs->fetch_all(MYSQLI_ASSOC);

	// Free result set
	$result_rs->free_result();

	// Close the connection after using it
	$conn->close();

	echo json_encode($row);