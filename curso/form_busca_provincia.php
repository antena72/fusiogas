<?php
include_once '../admin/datos.php';

$rs = "SELECT DISTINCT provincia
FROM distribuidores
WHERE pais = 'argentina'
ORDER BY CASE provincia WHEN 'ciudad de buenos aires' THEN '' ELSE provincia END ";//distribuidores
$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {
  echo "<option value=''>Seleccione provincia</option>";
	while($fila = $result_rs->fetch_assoc()){

	//si la opcion no es igual, lista la siguiente
    echo '<option value="'.str_replace(" ", "-", $fila['provincia']).'" name="provincia">'.xmlentities($fila['provincia']).'</option>';

  }
}else{
  echo "error: ".$rs."<br>".$conn->error;
}
//print_r(date_get_last());
$conn->close();
?>
