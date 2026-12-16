<?
include('login_tope.php');
	include_once ('datos.php');
	conectar();
	
	
	$sql = "UPDATE fusiogas_capacitacion SET asistio = '$_POST[asistio]' WHERE  id = '$_POST[id]' ";
	
	mysql_query($sql);
	
	desconectar();
//vuelve a pagina anterior
	header('Location: ' . $_SERVER['HTTP_REFERER']);
?>
