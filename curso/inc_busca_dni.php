<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once('fusiogas/admin/datos.php');

$rs = "SELECT id, nombre, apellido, dni, matriculado, DATE_FORMAT(nacimiento,'%d-%m-%Y')  AS nacimiento, prefijo_telefono, telefono, prefijo_celular, celular, mail, provincia, localidad, matricula, categoria, cat_otorgada, capacitacion, termofusiona
    FROM fusiogas_capacitacion WHERE dni LIKE '$_POST[documento]' ";

$result = $conn->query($rs);

if ($result->num_rows > 0) {
    // output data of each row
    $row = $result->fetch_assoc();

    if (empty($row['id'])) {
        echo "<h6>No hay resultados</h6>";
    } else {
        // PHP associative array
        $row = array(
            "nombre" => $row['nombre'],
            "apellido" => $row['apellido'], 
            "dni" => $row['dni'],
            "nacimiento" => $row['nacimiento'],
            "prefijo_telefono" => $row['prefijo_telefono'],
            "telefono" => $row['telefono'],
            "prefijo_celular" => $row['prefijo_celular'],
            "celular" => $row['celular'],
            "mail" => $row['mail'],
            "provincia" => $row['provincia'],
            "localidad" => str_replace("-", " ", $row['localidad']),
            "matricula" => $row['matricula'],
            "categoria" => $row['categoria'],
            "cat_otorgada" => $row['cat_otorgada'],
            "capacitacion" => $row['capacitacion'],
            "termofusiona" => $row['termofusiona']

        );

        // Convert the PHP array to a JSON string
       
           $jsonString = json_encode($row);

        // Output the JSON string
        echo $jsonString;
 
        
    }
}else{
    echo "{}";
}
$conn->close();
