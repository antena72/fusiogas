<?php
include('inc_login_tope.php');
include('datos.php');

if (!isset($_POST['id']) || $_POST['id'] == '') {
	header('Location: inscriptos_listado.php');
	exit;
}
echo "<pre>";
print_r($_POST);

$sql = "UPDATE fusiogas_capacitacion SET
		nombre = '$_POST[nombre]',
		apellido ='$_POST[apellido]',
		nacimiento = '$_POST[nacimiento]',
		dni = '$_POST[dni]',
		prefijo_telefono = '$_POST[prefijo_telefono]',
		telefono = '$_POST[telefono]',
		prefijo_celular = '$_POST[prefijo_celular]',
		celular = '$_POST[celular]',
		mail = '$_POST[mail]',
		calle = '$_POST[calle]',
		nro = '$_POST[nro]',
		piso = '$_POST[piso]',
		lote = '$_POST[lote]',
		departamento = '$_POST[departamento]',
		cp = '$_POST[cp]',
		localidad = '$_POST[localidad]',
		provincia = '$_POST[provincia]',
		matriculado = '$_POST[matriculado]',
		matricula = '$_POST[matricula]',
		categoria = '$_POST[categoria]',
		observaciones = '$_POST[observaciones]',
		cat_otorgada = '$_POST[cat_otorgada]' WHERE id = '$_POST[id]' ";


if ($conn->query($sql) === TRUE) {
	header('Location: inscripto_ficha.php?id=' . $_POST["id"]);
} else {
	echo ("Error description: " . mysqli_error($conn));
}
echo "</pre>";
$conn->close();
