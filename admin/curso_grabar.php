<?php
ob_start();
include_once 'inc_login_tope.php';
include_once "datos.php";
require_once __DIR__ . '/php/maygas.php';

if (isset($_POST)) {
	if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
		echo 'reCAPTHCA verification failed, please try again.';
	} else {
		$secret = '6LeoNXYqAAAAAO-0P8h4I5NH9mpYs1qT88jpZWzI';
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
				$promotor = $_POST['promotor_curso'] ?? null;
				$provincia = $_POST['provincia_curso'] ?? null;
				$fechaCurso = $_POST['fecha_curso'] ?? null;
				$auditorio = $_POST['auditorio_curso'] ?? null;
				$tipoCurso = $_POST['curso_tipo'] ?? null;
				$formatoCurso = $_POST['curso_formato'] ?? null;
				if (
					!is_string($promotor)
					|| !is_string($provincia)
					|| !is_string($fechaCurso)
					|| !is_string($auditorio)
					|| !is_string($tipoCurso)
					|| ($formatoCurso !== null && !is_string($formatoCurso))
				) {
					throw new InvalidArgumentException('Revisá los datos del curso e intentá nuevamente.');
				}

				$fechaCurso = trim($fechaCurso);
				$date = DateTimeImmutable::createFromFormat('!d-m-Y', $fechaCurso);
				$dateErrors = DateTimeImmutable::getLastErrors();
				if (
					$date === false
					|| $date->format('d-m-Y') !== $fechaCurso
					|| ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
				) {
					throw new InvalidArgumentException('Ingresá una fecha válida con formato día-mes-año.');
				}

				if (!$conn->begin_transaction()) {
					throw new RuntimeException('No se pudo iniciar la actualización del curso.');
				}

				$stmt = $conn->prepare(
					"SELECT id_curso, nombre_curso, nombre_curso_maygas, curso_marca, curso_formato,
					        DATE_FORMAT(fecha_curso, '%d-%m-%Y') AS fecha_curso
					 FROM fusiogas_cursos
					 WHERE id_curso = ?
					 LIMIT 1
					 FOR UPDATE"
				);
				if (!$stmt) {
					throw new RuntimeException('No se pudo consultar el curso: ' . $conn->error);
				}
				$stmt->bind_param('i', $courseId);
				if (!$stmt->execute()) {
					$message = $stmt->error;
					$stmt->close();
					throw new RuntimeException('No se pudo consultar el curso: ' . $message);
				}
				$result = $stmt->get_result();
				$course = $result ? $result->fetch_assoc() : null;
				$stmt->close();
				if (!$course) {
					throw new InvalidArgumentException('No se encontró el curso indicado.');
				}

				if ($course['fecha_curso'] !== $fechaCurso && curso_contar_inscriptos($conn, $course) > 0) {
					$conn->rollback();
					$_SESSION['curso_fecha_flash'] = 'La fecha no se cambió porque el curso tiene inscriptos.';
					ob_end_clean();
					header('Location: ' . $redirectBack);
					exit;
				}

				$sql = 'UPDATE fusiogas_cursos
				        SET promotor_curso = ?, provincia_curso = ?,
				            fecha_curso = STR_TO_DATE(?, \'%d-%m-%Y\'),
				            auditorio_curso = ?, curso_tipo = ?';
				if ($formatoCurso !== null) {
					$sql .= ', curso_formato = ?';
				}
				$sql .= ' WHERE id_curso = ?';
				$stmt = $conn->prepare($sql);
				if (!$stmt) {
					throw new RuntimeException('No se pudo preparar la actualización del curso: ' . $conn->error);
				}

				if ($formatoCurso !== null) {
					$stmt->bind_param('ssssssi', $promotor, $provincia, $fechaCurso, $auditorio, $tipoCurso, $formatoCurso, $courseId);
				} else {
					$stmt->bind_param('sssssi', $promotor, $provincia, $fechaCurso, $auditorio, $tipoCurso, $courseId);
				}
				if (!$stmt->execute()) {
					$message = $stmt->error;
					$stmt->close();
					throw new RuntimeException('No se pudo actualizar el curso: ' . $message);
				}
				$stmt->close();

				if (!$conn->commit()) {
					throw new RuntimeException('No se pudo confirmar la actualización del curso.');
				}
				ob_end_clean();
				header('Location: cursos_listado.php?tipo=' . rawurlencode((string) $course['curso_marca']));
				exit;
			} catch (InvalidArgumentException $exception) {
				$conn->rollback();
				$_SESSION['curso_fecha_flash'] = $exception->getMessage();
				ob_end_clean();
				header('Location: ' . $redirectBack);
				exit;
			} catch (mysqli_sql_exception | RuntimeException $exception) {
				$conn->rollback();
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
