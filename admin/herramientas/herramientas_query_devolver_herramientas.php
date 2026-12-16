<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

include('../datos.php');

$variable =  "herramienta_proceso_instalador = ".$_REQUEST['herramienta_proceso_instalador']." AND herramienta_proceso_estado LIKE 'devuelto' AND herramienta_proceso_recambio_inmediato LIKE 'no' ";

// AND herramienta_proceso_estado LIKE 'devuelto' 
$rs = "SELECT p.herramienta_proceso_id,
    p.herramienta_proceso_usuario,
    p.herramienta_proceso_nro,
    p.herramienta_proceso_instalador,
    p.herramienta_proceso_tipo,
    p.herramienta_proceso_marca,
    p.herramienta_proceso_codigo,
    p.herramienta_proceso_estado,
    p.herramienta_proceso_observaciones_entrega,
    p.herramienta_proceso_envio_tipo,
    p.herramienta_proceso_envio_correo_nombre,
    p.herramienta_proceso_recambio_inmediato,

    h.herramienta_id, 
    h.herramienta_marca, 
    h.herramienta_codigo, 
    h.herramienta_nombre, 
    h.herramienta_descripcion,
    h.herramienta_prestamo,
    h.herramienta_reparacion 

    FROM fusiogas_herramientas_procesos p

    LEFT JOIN fusiogas_herramientas h
    ON herramienta_proceso_codigo = herramienta_codigo

    WHERE $variable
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