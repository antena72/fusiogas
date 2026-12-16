<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
include('../datos.php');

$inserts = "";
$primera = false;
$enviarMail = false;
$sql = "";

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
			} 


			echo "<br>" . $sql . "</br>";

			if ($conn->query($sql) === TRUE) {

				echo "<br> todo ok";

			} else {
				echo "Error: " . $sql . "<br>" . $conn->error;
			}
		}
	}


	$conn->close();
	header('Location:'.$destino);
}
