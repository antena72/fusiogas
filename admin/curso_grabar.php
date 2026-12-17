<?php
ob_start();
include_once 'inc_login_tope.php';
include_once "datos.php";
require_once __DIR__ . '/php/maygas.php';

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

			$courseId = filter_var($_POST['id_curso'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$redirectBack = $courseId === false
				? 'cursos_listado.php'
				: 'curso_actualizar.php?id_curso=' . (int) $courseId;

			if ($courseId === false) {
				http_response_code(400);
				echo 'El curso indicado no es válido.';
				exit;
			}

			try {
				$marca = curso_guardar_cambios($conn, (int) $courseId, $_POST);
				ob_end_clean();
				header('Location: cursos_listado.php?tipo=' . rawurlencode($marca));
				exit;
			} catch (InvalidArgumentException $exception) {
				$_SESSION['curso_fecha_flash'] = $exception->getMessage();
				ob_end_clean();
				header('Location: ' . $redirectBack);
				exit;
			} catch (mysqli_sql_exception | RuntimeException $exception) {
				maygas_log($exception->getMessage());
				$_SESSION['curso_fecha_flash'] = 'No se pudo actualizar el curso. Revisá los datos e intentá nuevamente.';
				ob_end_clean();
				header('Location: ' . $redirectBack);
				exit;
			}
		} else {
			// Your code here to handle a successful verification
			echo 'reCAPTHCA verification failed, please try again.';
		}
	}
}
