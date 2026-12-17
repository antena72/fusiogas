<?php session_start();
include('../admin/datos.php');

if (isset($_REQUEST['username'])) {
  //Comprobacion del envio del nombre de usuario y password
  $username = $_REQUEST['username'];
  $password = $_REQUEST['password'];

  print_r($_POST);

  if (isset($_REQUEST['password']) == false) {
    echo "La password no fue enviada";
    header('Location: curso_login_denuevo.php');
  } else {

    $query = "SELECT usuario, clave
    FROM fusiogas_promotores
    WHERE usuario LIKE '$username'";

    $result_rs = $conn->query($query);
    //
    if ($result_rs->num_rows > 0) {
      $data = $result_rs->fetch_assoc();

      // echo "usuario encontrado: " . $data['usuario'];   
      //       echo "<br>";
      // echo "clave correcta: " . $data['clave']; 
      //
      if ($data['clave'] != $password) {
        header('Location: curso_login_denuevo.php');
      } else {
        unset($_SESSION['s_admin_id']);
        $_SESSION["s_username"] = $data['usuario'];
        echo "Has sido logueado correctamente " . $_SESSION['s_username'] . " y puedes acceder al index.php.";
        header('Location: index.php');
      }
    } else {
      header('Location: curso_login_denuevo.php');
    }
  }
}
$conn->close();
print_r(error_get_last());
