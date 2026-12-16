<?session_start();
include('../admin/datos.php');
conectar();
//junta todos los valores
$asistio = $_POST['asistio'];
print_r($asistio);
echo "<br>";
$id = $_POST['id'];
print_r($id);
echo "<br>";

//junta todos los valores
$contacto_credencial = $_POST['contacto_credencial'];
print_r($contacto_credencial);
//echo "<br>";

//echo "total de inscriptos:".$_POST['total_inscriptos']."<br>";
$total_inscriptos = $_POST['total_inscriptos'];
//asistencia 

for ($i=1; $i<=$total_inscriptos; $i++){
	// echo $id[$i]." asistio: ".$asistio[$i]."<br>";
	// if (empty($asistio[$i])) {
	// 	$asistio = 'no';
	// }else{
	// 	$asistio = "si";
	// }

$query = "UPDATE fusiogas_capacitacion SET 
asistio = '$asistio[$i]'
WHERE id = '$id[$i]' "; 
mysql_query($query) or die ("Error in query: $query"); 
 };

for ($i2=1; $i2<=$total_inscriptos; $i2++){
//echo $id2[$i2]." credencial: ".$contacto_credencial[$i2]."<br>";

$query2 = "UPDATE fusiogas_capacitacion SET 
contacto_credencial = '$contacto_credencial[$i2]'
WHERE id = '$id[$i2]' "; 
mysql_query($query2) or die ("Error in query: $query"); 
 };
//credencial entregada
// $credencial = $_POST['contacto_credencial'];
// echo $credencial[0];
// $count2 = count($credencial);
// echo "<br>credenciales entregadas ".$count2." <br>";

// for ($i2=0; $i2<=$count2; $i2++){

// echo $credencial[$i2].", ";
// $query2 = "UPDATE fusiogas_capacitacion SET contacto_credencial = 'si' WHERE id = '$credencial[$i2]' "; 
// mysql_query($query2) or die ("Error in query: $query2"); 
// }


//CALIFICACION
$curso_calificacion = $_POST['curso_calificacion'];
$id = $_POST['id'];
// echo $curso_calificacion;
for ($i3=1; $i3<=$total_inscriptos; $i3++){
//echo $id[$i3]." curso_calificacion: ".$curso_calificacion[$i3]."<br>";

$query3 = "UPDATE fusiogas_capacitacion SET 
curso_calificacion = '$curso_calificacion[$i3]'
WHERE id = '$id[$i3]' "; 
mysql_query($query3) or die ("Error in query: $query"); 
 };
echo "LISTO";
desconectar();

header('Location: http://www.industriassaladillo.com.ar/fusiogas/curso/index.php');
?>
