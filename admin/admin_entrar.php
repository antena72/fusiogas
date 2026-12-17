<?php
require_once __DIR__ . '/inc_canonical_host.php';
session_start();
include('datos.php');

if (isset($_POST)) {
  if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
    echo 'reCAPTHCA verification failed, please try again.';
  } else {
    require_once __DIR__ . '/php/recaptcha_config.php';
    $secret = recaptcha_secret();
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify?secret=' . $secret . '&response=' . $_POST['g-recaptcha-response']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $response = json_decode($response);

    if ($response->success) {
      // What happens when the CAPTCHA was entered incorrectly
      //echo 'Successful login.';


      //inicio funciones
      if (isset($_REQUEST['username'], $_REQUEST['password'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];

        $query = "SELECT 
        id,
        usuario_admin, 
        clave_admin
        FROM fusiogas_usuarios
        WHERE usuario_admin LIKE '$username' AND clave_admin LIKE '$password'";

        $result_query = $conn->query($query);

        if ($result_query->num_rows > 0) {
          $row = $result_query->fetch_assoc();

          if ($username === $row['usuario_admin'] && $password === $row['clave_admin']) {
            $_SESSION["s_username"] = $row['usuario_admin'];
            $_SESSION["s_id"] = $row['id'];
            $_SESSION["s_admin_id"] = (int) $row['id'];
            header('Location: index.php');
            exit;
          } else {
            header('Location: admin_login_denuevo.php');
            exit;
          }
        } else {
          header('Location: admin_login_denuevo.php');
          exit;
        }
      } else {
        //faltan datos y lo manda de nuevo a loguearse
        header('Location: admin_login_denuevo.php');
        exit;
      }

      $conn->close();

      ///fin funciones

    } else {
      // Your code here to handle a successful verification
      echo 'reCAPTHCA verification failed, please try again.';
    }
  }
}
