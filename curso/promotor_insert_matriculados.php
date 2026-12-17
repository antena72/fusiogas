<?php
session_start();
include('../admin/datos.php');

if (isset($_POST)) {
	if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
		echo 'reCAPTHCA verification failed, please try again.';
	} else {
		require_once __DIR__ . '/../admin/php/recaptcha_config.php';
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

			////inicio de funciones
			$id = 0;
			if (isset($_REQUEST['dni'])) {
				$dnienviado = $_REQUEST['dni'];
				echo $dnienviado;
			}

			//verifica si ya existe el instalador
			$rs = "SELECT id, dni
					FROM fusiogas_capacitacion
					WHERE dni LIKE '$dnienviado' ";

			$result_rs = $conn->query($rs);

			if ($result_rs->num_rows > 0) {
				$row = $result_rs->fetch_assoc();

				$id = $row['id'];
				echo $row['id'];
			} 

			//si existe, lo redirecciona
			if ($id > 1) {
				//opción cargar foto
				if ($_SESSION["s_username"] == 'may') {
					header('Location: inscripto_cargar_foto.php?dni=' . $dnienviado);
				} else {
					header('Location: inscripto_yaregistrado.php');
					echo "inscripto ya registrado";
				}
			} else {
				//convierte caracteres del nombre y apellido
				$nombre = $_REQUEST['nombre'];
				// echo $nombre;
				$nombre = sanear_string($nombre);
				// echo $nombre;
				$apellido = $_REQUEST['apellido'];
				// echo $apellido;
				$apellido = sanear_string($apellido);
				// echo $apellido;
				//
				//inserta los registros en la base
				// echo $fecha_inscripcion;
				$nacimiento = $_POST['ano'] . '-' . $_POST['mes'] . '-' . $_POST['dia'];
				$fecha_curso = $_POST['ano_fecha_curso'] . '-' . $_POST['mes_fecha_curso'] . '-' . $_POST['dia_fecha_curso'];

				//busca nro de orden
				$rs = "SELECT id, orden, dni
		FROM fusiogas_capacitacion
		WHERE matriculado LIKE 'si'
		ORDER BY orden
		DESC LIMIT 1";

				$result_rs = $conn->query($rs);

				if ($result_rs->num_rows > 0) {
					$row = $result_rs->fetch_assoc();
					$orden = $row['orden'];
					// echo "<p>".$id.', '.$orden." ".$dni."</p>";
					$orden2 = $orden + 1;
				}
				echo $orden2;

				$sql = "INSERT INTO fusiogas_capacitacion SET
		fecha_inscripcion = CURDATE(),
		nombre = '$nombre',
		apellido='$apellido',
		nacimiento = '$nacimiento',
		dni='$_POST[dni]',
		prefijo_telefono= '$_POST[prefijo_telefono]',
		telefono = '$_POST[telefono]',
		prefijo_celular = '$_POST[prefijo_celular]',
		celular = '$_POST[celular]',
		mail = '$_POST[mail]',
		calle = '$_POST[calle]',
		nro = '$_POST[nro]',
		piso = '$_POST[piso]',
		lote = '$_POST[lote]',
		departamento = '$_POST[departamento]',
		cp = '$_POST[cp]',
		localidad = '$_POST[selectlocalidad]',
		provincia = '$_POST[selectp]',
		matriculado = 'si',
		matricula = '$_POST[matricula]',
		categoria = '$_POST[categoria]',
		cat_otorgada = '$_POST[cat_otorgada]',
		termofusiona = '$_POST[termofusiona]',
		capacitacion = '$_POST[capacitacion]',
		orden = '$orden2',
		contacto_credencial = '$_POST[contacto_credencial]',
		contacto_alta = '$_POST[contacto_alta]',
		curso = '$_POST[nombre_curso]',
		fecha_curso = '$fecha_curso',
		asistio = '$_POST[asistio]'
		 ";

				if ($conn->query($sql) === TRUE) {
					//opción cargar foto
					if ($_SESSION["s_username"] == 'may') {
						echo "Hola May";
						header('Location: index.php');
					} else {
						header('Location: index.php');
					}
				} else {
					echo "Error: " . $sql . "<br>" . $conn->error;
				}
			}

			$conn->close();

			////fin de funciones
		} else {
			// Your code here to handle a successful verification
			echo 'reCAPTHCA verification failed, please try again.';
		}
	}
}
