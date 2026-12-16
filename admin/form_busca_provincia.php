<?php
include_once 'datos.php';

$rs = "SELECT DISTINCT provincia
FROM distribuidores
WHERE pais = 'argentina'
ORDER BY CASE provincia
WHEN 'ciudad de buenos aires' THEN '' ELSE provincia END ";//distribuidores

$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {
  echo "<option value=''>Seleccione provincia</option>";
	while($row = $result_rs->fetch_assoc()){

    echo '<option value="'.str_replace(" ", "-", $row['provincia']).'" name="provincia">'.xmlentities($row['provincia']).'</option>';

  }
}else{
  echo "Error: ".$rs."<br>".$conn->error;
}
$conn->close();
print_r(error_get_last());
?>
