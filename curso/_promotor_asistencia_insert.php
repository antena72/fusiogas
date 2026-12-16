<?session_start();
include('../admin/datos.php');
conectar();

//asistencia 
$asistio = $_POST['asistio'];
$count = count($asistio);
echo "asistentes ".$count." <br>";
//$id = $_POST['id'];
echo "segunda posicion ".$asistio[1]."<br>";
//print_r($_POST);
// $checkbox = isset($_POST['asistio']) ? $_POST['asistio'] : 0 ;
//print_r ($asistio);
//$valores = $_POST['id'];
for ($i=0; $i<=$count; $i++){

echo $asistio[$i].", ";
$query = "UPDATE fusiogas_capacitacion SET asistio = 'si' WHERE id = '$asistio[$i]' "; 
mysql_query($query) or die ("Error in query: $query"); 
};


//credencial entregada
$credencial = $_POST['contacto_credencial'];
echo $credencial[0];
$count2 = count($credencial);
echo "<br>credenciales entregadas ".$count2." <br>";

for ($i2=0; $i2<=$count2; $i2++){

echo $credencial[$i2].", ";
$query2 = "UPDATE fusiogas_capacitacion SET contacto_credencial = 'si' WHERE id = '$credencial[$i2]' "; 
mysql_query($query2) or die ("Error in query: $query2"); 
}

desconectar();

 //header("Location: {$_SERVER['HTTP_REFERER']}");
?>
