<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

include('../datos.php');

$rs = "SELECT taller_id, taller_nombre
    FROM fusiogas_herramientas_talleres";

$result_rs = $conn->query($rs);
// Fetch Associative array
$row = $result_rs->fetch_all(MYSQLI_ASSOC);

// Free result set
$result_rs->free_result();

// Close the connection after using it
$conn->close();

echo json_encode($row);
