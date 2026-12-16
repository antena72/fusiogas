<?php
session_start();
include('../admin/datos.php');
if (isset($_REQUEST['aviso-credencial'])) {


  echo "<h1>Credenciales Fusiogas</h1>";
  $curso = $_REQUEST['nombre_curso'];
  // print_r($_REQUEST);

  $listaMailsOk = [];
  $listaMailsError = [];
  $para = '';

  $rs = "SELECT nombre, apellido, mail
        FROM fusiogas_capacitacion
        WHERE curso LIKE '$curso' 
        AND asistio LIKE 'on'
        ORDER BY apellido";

  $result_rs = $conn->query($rs);

  if ($result_rs->num_rows > 0) {

    // header('Location: index.php');
    while ($row = $result_rs->fetch_assoc()) {

      //mandar mail
      $para = strtolower($row['mail']);


      $titulo = "Credencial Fusiogas - Industrias Saladillo";
      $cabeceras = 'From: arodriguez@industriassaladillo.com.ar' . "\r\n";
      $cabeceras .= "Reply-To: arodriguez@industriassaladillo.com.ar" . "\r\n" . 'X-Mailer: PHP/' . phpversion();
      $cabeceras .= "MIME-Version: 1.0\r\n";
      $cabeceras .= "Content-Type: text/html; charset=ISO-8859-1\r\n";

      $mensaje = '<html>
        <head>
        </head>
        <body>
          <img src="http://www.industriassaladillo.com.ar/assets/images/products/logos/saladillo@2x.jpg" alt="Industrias Saladillo" />
          <hr style="border: none; border-top: 1px solid #AAAAAA; margin: 24px 0;" />

          <p style="font-family: \'Helvetica\', Arial, sans-serif; color: #666666; font-size: 16px; margin-bottom: 16px;"> Estimado/a ' . $row["nombre"] . ' ' . $row["apellido"] . '<br><br>

          Su Credencial Digital de FusioGas se encuentra disponible para descargar en el siguiente <a href="http://industriassaladillo.com.ar/certificados/login.php" >enlace</a>. Le informamos que la misma no tiene vencimiento. <br><br>

          En el supuesto caso, que los datos que figuran en la misma, no sean los correctos o necesite actualizarlos en un futuro, por favor comunique al 011-5004-2973 vía WhatsApp para pedir la renovación de la misma. <br><br>

          Saludos<br>
          Alejandro Rodriguez<br>
          Cel: (011) 5004-2973<br>
          Industrias Saladillo S.A.</p>';

      echo 'para ' . $para . "<br>";

      //manda mail a la lista
      $success = mail($para, $titulo, $mensaje, $cabeceras);

      if (!$success) {
        $errorMessage = error_get_last()['message'];
        $errorMessage .= error_log(" Error " . $para);
        $listaMailsError[] = $para;
      } else {
        $listaMailsOk[] = $para;
      }
    } //fin while

  } //fin if

  

  $conn->close();

  // echo "<pre>";
  $listaMailsOk = implode(', ', $listaMailsOk);
  $listaMailsError = implode(', ', $listaMailsError);

  //prueba para control 
$mensaje .= "Usuario que envió ". $_SESSION['s_username'] . "<br> a las direcciones: ". $listaMailsOk;
  //mail de prueba
  mail('ximenamay@gmail.com', "envio de mensaje de credencial", $mensaje, $cabeceras);


  // echo "</pre>";  
  $_SESSION['mensaje'] = "Se envió un aviso de credencial disponible para descargar a los correos: " . $listaMailsOk;
  //agrega direcciones con error
  if (!empty($listaMailsError)) {
    $_SESSION['mensaje'] .= "La siguiente lista no se envió: " . $listaMailsError." ". $errorMessage;
  }

} else {
  $_SESSION['mensaje'] = "Fallo, revisar promotor_asistencia_aviso_credencial.php ";
}

echo $_SESSION['mensaje'];
header('Location: index.php');
exit();
