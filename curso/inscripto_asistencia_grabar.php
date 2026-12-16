<?
include('../admin/datos.php');
conectar();
$fecha_curso = date("Y-m-d"); 
//echo $_POST[id];


$sql = "UPDATE fusiogas_capacitacion SET 
		fecha_curso = '$fecha_curso',
		asistio = 'si' WHERE id = '$_POST[id]' ";
	
mysql_query($sql);
		if (mysql_errno()) {
				echo mysql_error();
				mysql_close();
exit;
}
header('Location: http://www.industriassaladillo.com.ar/fusiogas/curso/index.php');

desconectar();
?>