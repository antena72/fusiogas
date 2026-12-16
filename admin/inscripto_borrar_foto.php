<?php
include('inc_login_tope.php');
include('datos.php');


echo "<pre>";
print_r($_REQUEST);
$id = $_REQUEST['id'];
$foto = $_REQUEST['foto'];

$documentRoot = $_SERVER['DOCUMENT_ROOT'];
$ruta = $documentRoot . '/fusiogas/admin/img/instaladores/thumbs/thumb_' . $foto;
$ruta2 = $documentRoot . '/fusiogas/admin/img/instaladores/' . $foto;

$sql = "UPDATE fusiogas_capacitacion SET
		foto = 'no' WHERE id = $id ";

//saca el nombre de la foto de la  base de datos
if ($conn->query($sql) === TRUE) {
     if (file_exists($ruta2)) {
        unlink($ruta);
        unlink($ruta2);
        echo "El archivo " . $ruta2 . " ha sido borrado.";
    } else {
        echo "El archivo " . $ruta2 . " no existe.";
    }
	header('Location: inscripto_ficha.php?id=' . $id);
} else {
	echo ("Error description: " . mysqli_error($conn));
}
echo "</pre>";

$conn->close();
