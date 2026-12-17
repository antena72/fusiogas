<?php
include('../inc_login_tope.php');
include("../datos.php");


if (isset($_POST)) {
	if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
		echo 'reCAPTHCA verification failed, please try again.';
	} else {
		require_once __DIR__ . '/../php/recaptcha_config.php';
		$secret = recaptcha_secret();
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify?secret=' . $secret . '&response=' . $_POST['g-recaptcha-response']);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$response = curl_exec($ch);
		curl_close($ch);
		$response = json_decode($response);

		if ($response->success) {
			// What happens when the CAPTCHA was entered incorrectly
			// echo 'Successful login.';

			//inicio funciones
			$id = $_REQUEST['herramienta_id'];

			$sql = "UPDATE fusiogas_herramientas SET
		herramienta_marca = '$_POST[herramienta_marca]',
		herramienta_codigo = '$_POST[herramienta_codigo]',
		herramienta_nombre = '$_POST[herramienta_nombre]',
		herramienta_stock = '$_POST[herramienta_stock]',
		herramienta_prestamo = '$_POST[herramienta_prestamo]',
		herramienta_reparacion = '$_POST[herramienta_reparacion]' 
		WHERE herramienta_id = $id
		";

			if ($conn->query($sql) === TRUE) {
				header('Location: herramientas.php');
			} else {
				echo "Error: " . $sql . "<br>" . $conn->error;
			}

			$conn->close();
			// fin funciones

		} else {
			// Your code here to handle a successful verification
			echo 'reCAPTHCA verification failed, please try again.';
		}
	}
}
