<?php
include('inc_login_tope.php');
include("datos.php");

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
			// echo 'Successful login.';
			///inicio funciones
			$sql = "INSERT INTO fusiogas_promotores SET
		nombre = '$_POST[nombre]',
		usuario = '$_POST[apellido]',
		clave = '$_POST[dni]',
		zona = '$_POST[zona]',
		funcion = '$_POST[funcion]' ";

			if ($conn->query($sql) === TRUE) {
				header('Location: promotores_listado.php');
			} else {
				echo "Error: " . $sql . "<br>" . $conn->error;
			}

			$conn->close();

			///fin funciones
		} else {
			// Your code here to handle a successful verification
			echo 'reCAPTHCA verification failed, please try again.';
		}
	}
}
