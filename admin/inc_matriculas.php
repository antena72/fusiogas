<?php 
include('inc_login_tope.php');
include("datos.php");

//actualiza registro
if (isset($_GET['actualizar']) && $_GET['actualizar'] == "si") {

    //reemplazar los datos en la bbdd de fusiogas

    $sql = "UPDATE fusiogas_capacitacion SET
        matriculado = 'si',
		matricula = '$_GET[matricula]',
		categoria = '$_GET[categoria]',
		cat_otorgada = '$_GET[cat_otorgada]' 
        WHERE id = '$_GET[id_instalador]' ";

    if ($conn->query($sql) === TRUE) {
        echo "Registro actualizado!<br>";
        //borra el registro y todos los registros de ese instalador para evitar duplicados
        $query = "DELETE FROM fusiogas_matriculas_revisar WHERE documento = $_GET[documento] AND matricula_aprobada = false";

        if ($conn->query($query) === TRUE) {
            echo "Se borra registro!<br>";
        } else {
            echo 'Error:' . $query . '<br>' . $conn->error;
            $conn->error;
        }

        header('Location: inscripto_ficha.php?id=' . $_GET['id_instalador']);
        exit();
    } else {
        echo 'Error:' . $sql . '<br>' . $conn->error;
        $conn->error;
    }



    $conn->close();
}

//borra registro actualizado
if (isset($_GET['borrar']) && $_GET['borrar'] == "si") {

    $sql = "DELETE FROM fusiogas_matriculas_revisar WHERE id_matricula = '$_GET[id]' ";

    if ($conn->query($sql) === TRUE) {
        header('Location: inscripto_ficha.php?id=' . $_GET['id_instalador']);
    } else {
        echo "Error deleting record: " . $conn->error;
    }

    $conn->close();
}
