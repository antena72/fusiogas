<?php
ob_start();
include('inc_login_tope.php');
include("datos.php");
require_once __DIR__ . '/php/maygas_examen.php';

if (isset($_POST)) {
	if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
		echo 'fallo en reCAPTHCA intentar nuevamente.';
		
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
			$fecha_curso = explode("-", $_POST['fecha_curso']);
			//echo $fecha_curso;
			$fecha_curso = $_POST['ano_fecha_curso'] . "-" . $_POST['mes_fecha_curso'] . "-" . $_POST['dia_fecha_curso'];

			$promotor =	$_POST['promotor_curso'];
			$curso_formato = isset($_POST['curso_formato']) ? $_POST['curso_formato'] : '';

			try {
				if (!is_string($_POST['curso_marca'] ?? null) || !is_string($curso_formato)) {
					throw new InvalidArgumentException('La marca o el formato del curso no son válidos.');
				}
				$examenId = maygas_leer_examen_opcional($_POST['curso_marca'], $curso_formato, $_POST['examen_id'] ?? '');
				if ($examenId !== null) {
					maygas_verificar_examen_activo($conn, $examenId);
				}
			} catch (InvalidArgumentException $exception) {
				http_response_code(400);
				echo '<p>No se creó el curso: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
				echo '<button type="button" onclick="history.back()">Volver al formulario</button>';
				exit;
			} catch (mysqli_sql_exception | RuntimeException $exception) {
				error_log('Error al verificar el examen del curso nuevo: ' . $exception->getMessage());
				http_response_code(500);
				echo '<p>No se creó el curso: no se pudo verificar el examen. Intentá nuevamente.</p>';
				echo '<button type="button" onclick="history.back()">Volver al formulario</button>';
				exit;
			}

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
				if ($examenId !== null) {
					$transactionStarted = false;
					try {
						if (!$conn->begin_transaction()) {
							throw new RuntimeException('No se pudo iniciar la vinculación: ' . $conn->error);
						}
						$transactionStarted = true;
						maygas_vincular_examen($conn, $inserted_id, $examenId);
						if (!$conn->commit()) {
							throw new RuntimeException('No se pudo confirmar la vinculación: ' . $conn->error);
						}
						$transactionStarted = false;
					} catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $exception) {
						if ($transactionStarted) {
							try {
								$conn->rollback();
							} catch (mysqli_sql_exception $rollbackException) {
								error_log('Error al revertir la vinculación: ' . $rollbackException->getMessage());
							}
						}
						error_log('No se pudo vincular el examen al curso nuevo ' . $inserted_id . ': ' . $exception->getMessage());
						$_SESSION['curso_examen_error_flash'] = 'El curso se creó, pero no se pudo confirmar la vinculación del examen. Revisá el vínculo antes de volver a intentarlo.';
						header('Location: curso_examen.php?id_curso=' . $inserted_id);
						exit;
					}
				}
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