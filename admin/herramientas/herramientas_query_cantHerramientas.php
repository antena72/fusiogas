<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

include('../datos.php');


//cuenta todas las herramientas con el mismo código que estén para reparar
$rs = "SELECT herramienta_proceso_codigo, COUNT(*) AS cantidadPorCodigo FROM fusiogas_herramientas_procesos WHERE herramienta_proceso_tipo LIKE 'reparacion' group by herramienta_proceso_codigo";

//$results = $mysqli->query($rs);
    $result_rs = $conn->query($rs);
	// Fetch Associative array
	$row = $result_rs->fetch_all(MYSQLI_ASSOC);

	// Free result set
	$result_rs->free_result();

	// Close the connection after using it
	$conn->close();

	echo json_encode($row);