<?php session_start();
include('../admin/datos.php');
//junta todos los valores


if (isset($_POST['cargarAsistencia'])) {

  $id = $_POST['id'];
  // echo "<pre>";
  // print_r($_POST);
  // echo "</pre>";

  $marca = $_POST['marca'];
  $asistio = $_POST['asistio'];
  // print_r($asistio);
  echo "<br>";

  $contacto_credencial = $_POST['contacto_credencial'];
  // print_r($contacto_credencial);
  echo "<br>";

  $curso_calificacion = $_POST['curso_calificacion'];
  // print_r($curso_calificacion);
  echo "<br>";

  echo 'contacto_credencial ' . $contacto_credencial[1] . "<br>";

  for ($i = 1; $i <= count($id); $i++) {

  if ($marca == 'fusiogas') {
    $sql = "UPDATE fusiogas_capacitacion SET
    asistio = '$asistio[$i]',
    contacto_credencial = '$contacto_credencial[$i]',
    curso_calificacion = '$curso_calificacion[$i]'
    WHERE id = '$id[$i]' ";
  }elseif($marca == 'maygas'){
    $sql = "UPDATE maygas_capacitacion SET
    maygas_asistio = '$asistio[$i]',
    maygas_curso_calificacion = '$curso_calificacion[$i]'
    WHERE maygas_instalador_id = '$id[$i]' ";
  

  }

    
    if ($conn->query($sql) === TRUE) {
      echo "actualizada asistencia de " . $asistio[$i] . "<br>";
    } else {
      echo "Error: " . $sql . "<br>" . $conn->error;
    }
  }
  $_SESSION['mensaje'] = "La asistencia de ".$marca." fue modificada";
}else{
  echo "No se recibieron datos para actualizar la asistencia.";
}

$conn->close();

header("Location: index.php");

// if (isset($_SERVER['HTTP_REFERER'])) {
//     header("Location: " . $_SERVER['HTTP_REFERER']);
//     exit(); // Always use exit after header to stop script execution
// } else {
//     // Fallback if the referer isn't set (e.g., direct URL access)
//     header("Location: index.php"); 
//     exit();
// }
