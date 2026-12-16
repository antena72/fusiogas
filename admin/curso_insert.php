<?php
ob_start();
include('inc_login_tope.php');
include("datos.php");

if (isset($_POST)) {
	if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
		echo 'fallo en reCAPTHCA intentar nuevamente.';
		
	} else {
		$secret = '6LeoNXYqAAAAAO-0P8h4I5NH9mpYs1qT88jpZWzI';
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify?secret=' . $secret . '&response=' . $_POST['g-recaptcha-response']);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$response = curl_exec($ch);
		curl_close($ch);
		$response = json_decode($response);

		if ($response->success) {
			$fecha_curso = explode("-", $_POST['fecha_curso']);
			//echo $fecha_curso;
			$fecha_curso = $_POST['ano_fecha_curso'] . "-" . $_POST['mes_fecha_curso'] . "-" . $_POST['dia_fecha_curso'];

			$promotor =	$_POST['promotor_curso'];
			$curso_formato = isset($_POST['curso_formato']) ? $_POST['curso_formato'] : '';


			//se duplican todos los cursos de maygas (presenciales u virtual) y los de fusiogas unicamente si son virtual
			if($_POST['curso_marca'] == 'maygas') {
				$nombre_curso_maygas = $_POST['nombre_curso_maygas'];
				$nombre_curso = 0;
			}else if($_POST['curso_marca'] == 'fusiogas' ){
				$nombre_curso_maygas = 0;
				$nombre_curso = $_POST['nombre_curso'];
			}

			$sql = "INSERT INTO fusiogas_cursos SET
			nombre_curso = '$nombre_curso',
			nombre_curso_maygas = '$nombre_curso_maygas',
			promotor_curso = '$_POST[promotor_curso]',
			provincia_curso = '$_POST[provincia_curso]',
			fecha_curso = '$fecha_curso',
			auditorio_curso = '$_POST[auditorio_curso]',
			curso_tipo = '$_POST[curso_tipo]',
			curso_marca = '$_POST[curso_marca]',
			curso_formato = '$curso_formato'
			";

			if ($conn->query($sql) === TRUE) {
				//recuperta el id insertado
				$inserted_id = $conn->insert_id;
				if (
					$_POST['curso_marca'] === 'maygas'
					&& $curso_formato === 'practico'
				) {
					header('Location: curso_practico_nuevo.php?id_curso=' . $inserted_id);
				} else {
					//va a la ficha del curso para que se genere el QR y pueda incluirse en la ficha de asistencia
					header('Location: curso.php?id_curso=' . $inserted_id);
				}
			} else {
				echo "Error: " . $sql . "<br>" . $conn->error;
			}

			$conn->close();

		} else {
			// Your code here to handle a successful verification
			echo 'fallo el reCAPTHCA.';
		}
	}
}
?>