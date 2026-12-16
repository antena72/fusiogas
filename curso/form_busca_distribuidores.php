<?php
include('../admin/datos.php');
conectar();

$localidad = $_GET["localidad"];
$localidad = str_replace('-',' ',urldecode($_GET['localidad']));

$consulta = ("SELECT id, nombre, localidad
FROM distribuidores WHERE localidad = '$localidad' ORDER BY localidad");
$query = mysql_query($consulta);
echo "<option value=' ' class='required' data-required='true'>Seleccione comercio</option>";
while ($fila = mysql_fetch_array($query)) {
    echo '<option value="'.$fila['nombre'].'" >'.$fila['nombre'].'</option>';
};
//name="'.$fila['nombre'].'"
desconectar();
?>