<?php
include('../admin/datos.php');

$provincia = str_replace('-',' ',urldecode($_REQUEST['provincia']));

$rs = "SELECT DISTINCT localidad
FROM localidades
WHERE provincia LIKE '$provincia'
ORDER BY localidad ASC";
$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {
  echo "<option value=''>Seleccione localidad</option>";
	while($fila = $result_rs->fetch_assoc()){
    echo '<option value="'.str_replace(" ", "-", $fila['localidad']).'" name="'.str_replace(" ", "-", $fila['localidad']).'" >'.$fila['localidad'].' </option>';
  }
}else{
  echo "error: ".$rs."<br>".$conn->error;
}
print_r(error_get_last());
$conn->close();
?>
