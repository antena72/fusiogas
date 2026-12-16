<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
include('../datos.php');

$inserts = "";
$primera = false;
$enviarMail = false;
$sql = "";

echo 'Entrega Inmediata '.$_POST['entregaInmediata'];
echo '<br>';

$tipo = trim($_REQUEST['tipo']);
//toma los elementos seleccionados y los convierte en lista para agregar al mail
$listaItems = $_POST['descripcion'];
// print_r($listaItems);
//cuenta los mismos valores
$listaItems = array_count_values($listaItems);
// print_r($listaItems);
// echo "<br><br>";
$lista = '';
foreach($listaItems as $key => $value) {
	$lista .= $key.' cant '. $value. "<br>";
  }
//   echo "<br><br>";
// echo 'Lista para enviar: '. $lista;


if (isset($_POST['submit_form'])) {

	//usuario promotor
	$usuario = $_POST['herramienta_proceso_recibir_usuario'];
	$taller = $_POST['taller'];
	print_r($taller);
	$nombreTaller = '';

	//prepara mail de aviso
	function enviaMail($nombre,$direccionMail,$lista)
	{
		//$direccionMail = $_POST['mailCliente'];
		$nombreCliente = $nombre;
		$textSubject = 'Industrias Saladillo S.A. - Servicio de Reparación de Termofusor - Envío';
		// $direccionMail = 'ximenamay@gmail.com';
		//$direccionMail = $_POST['clienteMail'];

		//enviar mensaje de mail al cliente
		$to      = $direccionMail;
		$cabeceras = 'From: serviciotecnico@industriassaladillo.com.ar' . "\r\n" . 'X-Mailer: PHP/' . phpversion();
		$cabeceras .= "MIME-Version: 1.0\r\n";
		$cabeceras .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
		$subject = $textSubject;
		$message_body = 'Estimado/a ' . $nombreCliente . ' por medio de la presente le informamos que se encuentra en proceso de entrega su termofusor/es de recambio según el siguiente detalle.<br>' . $lista . '<br>Por cualquier inquietud o duda, comuníquese con su representante técnico asignado o al 11 4793-0700 -
		<br>Dpto Técnico.
		
		<br>Saluda atte.
		<br>Industrias Saladillo S.A.';

		//suspendido hasta ver texto del mensaje
		mail($to, $subject, $message_body, $cabeceras);
		echo '<br> subject' . $subject;
		echo '<br> body' . $message_body;


	}


	//recorre el valores y genera query
	if (isset($_POST['listaRecibir'])) {

		$listaRecibidos = $_POST['listaRecibir'];
		echo '<br>';
		print_r($listaRecibidos);
		echo '<br>';

		//suma total de items
		$cantItems = count($listaRecibidos);
		echo '<br>Cantidad de items que se reciben = ' . $cantItems . "<br>";

		foreach ($listaRecibidos as $key => $value) {
			echo $key . '<br>';
			

			//actualiza el estado según el tipo de accion en oficina
			if ($tipo == 'inicial' || $tipo = 'asignarTaller') {
				echo "<br>INICIAL<br>";
				//si ademas se asignó taller
				//buscar en el array taller el valor del id
				if (array_key_exists($key, $taller)) {
					//obtener valor del array de talleres en la posicion correcta
					$nombreTaller = $taller[$key];
				} else {
					$nombreTaller = '';
				}
				$sql = "UPDATE fusiogas_herramientas_procesos SET 
						herramienta_proceso_fecha_recepcion = CURDATE(), 
						herramienta_proceso_recibir_usuario = '$_POST[herramienta_proceso_recibir_usuario]',
						herramienta_proceso_taller_nombre = '$nombreTaller',
						herramienta_proceso_estado = 'recibido'
						WHERE herramienta_proceso_id = '" . $key . "'
						";
				$destino = 'https://industriassaladillo.com.ar/fusiogas/admin/herramientas/herramientas_procesos.php?listadoTipo=reparacion-recibidas';
			} elseif ($tipo == 'envioCorreo') {
				$sql = "UPDATE fusiogas_herramientas_procesos SET 
						herramienta_proceso_devolucion_fecha = CURDATE(), 
						herramienta_proceso_devolucion_correo_nombre = '$_POST[herramienta_proceso_devolucion_correo_nombre]',
						herramienta_proceso_devolucion_correo_nro = '$_POST[herramienta_proceso_devolucion_correo_nro]',
						herramienta_proceso_devolucion_correo_observaciones = '$_POST[herramienta_proceso_devolucion_correo_observaciones]',
						herramienta_proceso_estado = 'devuelto'
						WHERE herramienta_proceso_id = '" . $key . "'
						";
				$destino = 'https://industriassaladillo.com.ar/fusiogas/admin/herramientas/herramientas_procesos.php?listadoTipo=devueltas-correo';
				//buscar codigo y descripcion
				

			} elseif ($tipo == 'entregarPromotor') {
				$sql = "UPDATE fusiogas_herramientas_procesos SET 
						herramienta_proceso_devolucion_fecha = CURDATE(), 
						herramienta_proceso_estado = 'devuelto'
						WHERE herramienta_proceso_id = '" . $key . "'
						";
				$destino = 'https://industriassaladillo.com.ar/fusiogas/admin/herramientas/herramientas_procesos.php?listadoTipo=devueltas-presencial';
			}


			echo "<br>" . $sql . "</br>";

			if ($conn->query($sql) === TRUE) {

				echo "<br> todo ok";
				//si no se entregó en el momento, se envia mail de aviso
				if ($_POST['entregaInmediata'] != 'si') {
					$enviarMail = true;
				}else{
					$enviarMail = false;
				}
				
				//envia mail si todo está ok
				
				

			} else {
				echo "Error: " . $sql . "<br>" . $conn->error;
			}
		}
	}

	if ($tipo != 'inicial' && $enviarMail = true ) {
		//busca cantidades de cada codigo
		//busca en nombre
		//arma lista
		enviaMail($_POST['cliente'],'ximenamay@gmail.com',$lista);
	}

	$conn->close();
	header('Location:'.$destino);
}
