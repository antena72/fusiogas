<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
include('../datos.php');

$inserts = "";
$primera = false;
$enviarMail = false;
$sql = "";


//toma los elementos seleccionados y los convierte en lista para agregar al mail
$listaItems = $_POST['listaDevolver'];
print_r($listaItems);
//cuenta los mismos valores
$listaItems = array_count_values($listaItems);
print_r($listaItems);
echo "<br><br>";

$listaMail = $_POST['descripcion'];
print_r($listaMail);
echo "<br><br>";


foreach($listaMail as $key => $value) {
	$lista .= $value. "<br>";
  }
echo "<br><br>";
echo 'Lista para enviar: '. $lista;


if (isset($_POST['submit_form'])) {

	function enviaMail($nombre,$direccionMail,$lista)
	{
		//$direccionMail = $_POST['mailCliente'];
		$nombreCliente = ucwords($nombre);
		$textSubject = 'Industrias Saladillo S.A. - Servicio de Reparación de Termofusor - Entrega';
		// $direccionMail = 'ximenamay@gmail.com';
		//$direccionMail = $_POST['clienteMail'];

		//enviar mensaje de mail al cliente
		$to      = $direccionMail;
		$cabeceras = 'From: serviciotecnico@industriassaladillo.com.ar' . "\r\n" . 'X-Mailer: PHP/' . phpversion();
		$cabeceras .= "MIME-Version: 1.0\r\n";
		$cabeceras .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
		$subject = $textSubject;

		$message_body = 'Estimado/a ' . $nombreCliente . ' por medio de la presente le informamos que se le entregaron su
        termofusor/es de recambio según el siguiente detalle.<br>' . $lista . 'Industrias Saladillo S.A en su permanente búsqueda de una mejor atención al cliente, solicita su colaboración para completar la siguiente encuesta, ingresando a través del link que se detalla. De esta manera establecer las acciones necesarias para mejorar la calidad de nuestros productos y servicios.
        <a href="https://forms.gle/pFX9BbLBi37FaGWA9" target="_blanc" https://forms.gle/pFX9BbLBi37FaGWA9</a><br>
		<br>Dpto Técnico.
		
		<br>Saluda atte.
		<br>Industrias Saladillo S.A.';

		//suspendido hasta ver texto del mensaje
		mail($to, $subject, $message_body, $cabeceras);
		echo '<br> subject' . $subject;
		echo '<br> body' . $message_body;

	}

	//recorre el valores y genera query
	if (isset($_POST['listaDevolver'])) {

		$listaRecibidos = $_POST['listaDevolver'];
		echo '<br>';
		print_r($listaRecibidos);
		echo '<br>';

		//suma total de items
		$cantItems = count($listaRecibidos);
		echo '<br>Cantidad de items que se reciben = ' . $cantItems . "<br>";

		foreach ($listaRecibidos as $key => $value) {
			echo $key . '<br>';
			
			//actualiza el estado para finalizar todo el proceso

				$sql = "UPDATE fusiogas_herramientas_procesos SET 
						herramienta_proceso_fecha_final = CURDATE(), 
						herramienta_proceso_estado = 'finalizado'
						WHERE herramienta_proceso_id = '" . $key . "'
						";
				$destino = 'https://industriassaladillo.com.ar/fusiogas/admin/index.php';
		


			echo "<br>" . $sql . "</br>";

			if ($conn->query($sql) === TRUE) {

				echo "<br> todo ok";
				$enviarMail = true;

			} else {
				echo "Error: " . $sql . "<br>" . $conn->error;
			}
		}
	}

	//prepara mail de aviso si no es entrega inmediata
		enviaMail($_POST['nombreCliente'],'ximenamay@gmail.com',$lista);
	

	header('Location: https://industriassaladillo.com.ar/fusiogas/admin/index.php');
	$conn->close();
}
