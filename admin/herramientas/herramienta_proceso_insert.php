<?php
session_start();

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



			///// inicio funciones
			header('Access-Control-Allow-Origin: *');
			header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
			header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
			include('../datos.php');

			$inserts = "";
			$primera = false;


			if (isset($_POST['submit_form'])) {


				if ($_POST['herramienta_proceso_recambio_inmediato']) {
					$entregaInmediata = 'si';
					$estado = 'recibido';
					$fecha_recibido = date('Y-m-d');
					echo $fecha_recibido;
				} else {
					$entregaInmediata = 'no';
					$estado = 'entregado';
					$fecha_recibido = '0000-00-00';
				}


				//usuario promotor
				$usuario = $_POST['herramienta_proceso_usuario'];

				//cantidad de items de nuevo proceso
				$items = $_POST['items'];

				print_r($items);

				//suma total de items
				$cantItems = array_sum($items);
				echo '<br>suma items = ' . $cantItems . "<br>";

				//se intentan cambiar mas de 1 herramienta en el proceso
				if (isset($_POST['herramienta_proceso_recambio_inmediato']) == 'si' && $cantItems > 1) {
					$_SESSION['mensaje'] = 'Solo puede hacerse 1 reposición inmediata por formulario.';
					$_SESSION['mensaje_color'] = 'danger';
					header('Location: herramienta_proceso_nuevo.php');
					exit();
				}





				//busca nro correlativo de nro de proceso segun usuario
				$rs = "SELECT proceso_nro FROM fusiogas_promotores WHERE id = $usuario ";

				$result_rs = $conn->query($rs);

				if ($result_rs->num_rows > 0) {
					$row = $result_rs->fetch_assoc();
					$proceso_nro = $row['proceso_nro'];
					$lote = trim($_REQUEST['herramienta_proceso_usuario']) . $proceso_nro;
					echo "proceso:  " . $proceso_nro . "<br>";
					//incrementa para guardar el nuevo valor

				} else {
					echo "no pasa naranja";
				}

				//guarda nro correlativo nuevo sumar cantidad de items
				$proceso_nro_siguiente = $proceso_nro + $cantItems;
				echo "proceso nro: " . $proceso_nro . "<br>";


				//recorre el array de items

				foreach ($items as $key => $value) {

					//si hay cantidad la muestra
					if ($value) {
						echo "<br>" . $key . " " . $value . "<br>";
						//repite por cada item del mismo código
						for ($i = 0; $i < $value; $i++) {

							// $proceso_nuevo = trim($_REQUEST['herramienta_proceso_usuario'])."-".$key."-".$proceso_nro;
							$proceso_nuevo = trim($_REQUEST['herramienta_proceso_usuario']) . "-" . $proceso_nro;

							echo "<br><br> nro de proceso " . $proceso_nuevo . "<br>";

							if ($primera) {
								$inserts .= ", ";
							}

							$inserts .= " ('" . $_POST['herramienta_proceso_usuario'] . "', '" . $proceso_nuevo . "', '" . $_POST['herramienta_proceso_instalador'] . " ', '" . $_POST['herramienta_proceso_tipo'] . "', '" . $_POST['herramienta_proceso_marca'] . "', '" . $key . "', '" . $_POST['herramienta_proceso_envio_tipo'] . "' ,'" . $_POST['herramienta_proceso_observaciones_entrega'] . "', CURDATE(), '" . $estado . "', '" . $lote . "', '" . $_POST['herramienta_proceso_envio_tipo'] . " ', '" . $entregaInmediata . "', '" . $fecha_recibido . "') ";
							// 
							$primera = true;
							$proceso_nro++;
						}
					}
				}

				echo $inserts;

				//inserta procesos por cada herramienta recibida. Por defecto se pone entrega y devolucion con los mismo valores
				$sql = "INSERT INTO fusiogas_herramientas_procesos (herramienta_proceso_usuario, herramienta_proceso_nro, herramienta_proceso_instalador, herramienta_proceso_tipo, herramienta_proceso_marca, herramienta_proceso_codigo,  herramienta_proceso_envio_tipo, herramienta_proceso_observaciones_entrega, herramienta_proceso_fecha_entrega, herramienta_proceso_estado, herramienta_proceso_lote,  herramienta_proceso_devolucion_tipo, herramienta_proceso_recambio_inmediato, herramienta_proceso_fecha_recepcion ) 
	VALUES $inserts ";

				if ($conn->query($sql) === TRUE) {

					echo "<br> todo ok";

					//se modifica nro correlativo
					$xs = "UPDATE fusiogas_promotores SET
				proceso_nro = '$proceso_nro_siguiente'
				WHERE id = '$_REQUEST[herramienta_proceso_usuario]'";

					if ($conn->query($xs) === TRUE) {
						echo "<br>Se actualizo el nro" . $proceso_nro_siguiente . "<br>";
					} else {
						echo "Error: " . $xs . "<br>" . $conn->error;
					}



					$nombre = $_POST['nombreCliente'];
					$listaEquipos = $_POST['pedidoCliente'];
					//$direccionMail = $_POST['mailCliente'];
					$direccionMail = 'ximenamay@gmail.com';
					echo '<br>mail cliente ' . $direccionMail;
					//enviar mensaje de mail al cliente


					//elige el tipo de mensaje
					if ($entregaInmediata == 'si') {
						$textSubject = 'Industrias Saladillo S.A. - Servicio de Reparación de Termofusor - Entrega';
						$message_body = 'Estimado/a ' . $nombre . ' por medio de la presente informamos que se le entregaron su
					termofusor/es de recambio según el siguiente detalle.<br>'
							. $listaEquipos . '<br>Industrias Saladillo S.A en su permanente búsqueda de una mejor atención al cliente, solicita su colaboración para completar la siguiente encuesta, ingresando a través del link que se detalla. De esta manera establecer las acciones necesarias para mejorar la calidad de nuestros productos y servicios.<br>
				<a href="https://forms.gle/pFX9BbLBi37FaGWA9" target="_blanc">https://forms.gle/pFX9BbLBi37FaGWA9</a><br>
				Por cualquier inquietud o duda, comuníquese con su representante técnico asignado o al 11 4793-0700 -
				Dpto Técnico.<br>
				<br>
				Saluda atte.<br>
				Industrias Saladillo S.A.';
					} else {
						$textSubject = 'Industrias Saladillo S.A. - Servicio de Reparación de Termofusor - Recepción';
						$message_body = 'Estimado/a ' . $nombre . ' por medio de la presente informamos que fue ingresado a reparación su termofusor/es según el siguiente detalle.<br>'
							. $listaEquipos . '<br>A la brevedad se le hará entrega de termofusor/es de recambio de iguales características al recibido.<br>
				Por cualquier inquietud o duda, comuníquese con su representante técnico asignado o al 11 4793-0700 -
				Dpto Técnico.<br><br>Saluda atte.<br>Industrias Saladillo S.A.';
					}


					$to = $direccionMail;
					$cabeceras = 'From: serviciotecnico@industriassaladillo.com.ar' . "\r\n" . 'X-Mailer: PHP/' . phpversion();
					$cabeceras .= "MIME-Version: 1.0\r\n";
					$cabeceras .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
					$subject = $textSubject;


					//suspendido hasta ver texto del mensaje
					mail($to, $subject, $message_body, $cabeceras);
					echo '<br> subject' . $subject;
					echo '<br> body' . $listaEquipos;
					//redirecciona a detalle de equipos
					header('Location: herramientas_procesos_mensajeNro.php?lote=' . $lote);
				} else {
					echo "Error: " . $sql . "<br>" . $conn->error;
				}

				$conn->close();
			}
			/////// fin funciones


		} else {
			// Your code here to handle a successful verification
			echo 'reCAPTHCA verification failed, please try again.';
		}
	}
}
