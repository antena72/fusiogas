<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

include('../datos.php');

$rs = "SELECT
                        p.herramienta_proceso_id,
                        p.herramienta_proceso_usuario,
                        p.herramienta_proceso_nro,
                        p.herramienta_proceso_instalador,
                        p.herramienta_proceso_tipo,
                        p.herramienta_proceso_codigo,
                        p.herramienta_proceso_estado,
                        DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
                        p.herramienta_proceso_taller_nombre,

                        u.id,
                        u.nombre,
                        UPPER(u.usuario) as usuario,

                        c.dni,
                        LOWER(c.nombre) AS nombre,
                        UPPER(c.apellido) AS apellido,
                        c.id AS instaladorId,

                        h.herramienta_nombre,

                        t.taller_id,
                        t.taller_nombre

                        FROM fusiogas_herramientas_procesos p
                        LEFT JOIN fusiogas_promotores u
                        ON p.herramienta_proceso_usuario = u.id

                        LEFT JOIN fusiogas_capacitacion c
                        ON p.herramienta_proceso_instalador = c.dni

                        LEFT JOIN fusiogas_herramientas h
                        ON p.herramienta_proceso_codigo = h.herramienta_codigo

                        LEFT JOIN fusiogas_herramientas_talleres t
                        ON p.herramienta_proceso_taller_nombre = t.taller_id

                        WHERE p.herramienta_proceso_tipo LIKE 'reparacion' 
                        AND p.herramienta_proceso_estado LIKE '$_REQUEST[estado]'
                        AND p.herramienta_proceso_taller_nombre LIKE '$_REQUEST[taller]'

                        ORDER BY p.herramienta_proceso_codigo ";
//AND p.herramienta_proceso_taller_nombre LIKE '%$taller%'


$result_rs = $conn->query($rs);
// Fetch Associative array
$row = $result_rs->fetch_all(MYSQLI_ASSOC);

// Free result set
$result_rs->free_result();

// Close the connection after using it
$conn->close();

echo json_encode($row);
