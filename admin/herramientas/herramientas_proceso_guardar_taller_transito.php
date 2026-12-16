<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
include('../inc_login_tope.php');
include('../datos.php');

session_start();
$_SESSION['herramientas'] = array();
$_SESSION['codigos'] = array();


$inserts = "";
$primera = false;
$sql = "";
$tipoTransito = $_REQUEST['tipoTransito'];

if ($tipoTransito == 'recibido') {
	$fecha = 'herramienta_proceso_fecha_taller_entrada';
	$herramienta_proceso_estado = 'taller';
}elseif($tipoTransito == 'taller'){
	$fecha = 'herramienta_proceso_fecha_taller_salida';
	$herramienta_proceso_estado = 'reparado';
}


	$rs = "SELECT MAX(herramienta_proceso_taller_remito) AS remito FROM fusiogas_herramientas_procesos ";
	$result_rs = $conn->query($rs);

	if ($result_rs->num_rows > 0) {

		while ($row = $result_rs->fetch_assoc()) {
			$remito = intval($row['remito']) + 1;
			echo '<br>remito: '.$remito.'</br>';
		}
	}	


if (isset($_POST['submit_form'])) {
	$taller = $_POST['taller'];
	print_r($taller);
	//busca ultimo remito de salida a taller

	echo '<br>remito: '.$remito.'</br>';

	// print_r($listaCorreo);
	//recorre el valores y genera query
	if (isset($_POST['listaRecibir'])) {
		echo "<br> <br>Lista recibidos ids: "; 
		$listaRecibidos = $_POST['listaRecibir'];
		$_SESSION['listaRecibidos'] = $listaRecibidos;
		$_SESSION['taller'] = $_POST['taller'];
		$_SESSION['remitoNro'] = $remito;
	
		//suma total de items
		$cantItems = count($listaRecibidos);
		echo '<br>Cantidad de items que se reciben = ' . $cantItems."<br>";


		foreach ($listaRecibidos as $key => $value) {

				echo "<br>key: ".$key." value:".$value."<br>";
                    //observaciones
                    //nombre del taller
					$sql = "UPDATE fusiogas_herramientas_procesos SET 
					$fecha = CURDATE(), 
                    herramienta_proceso_estado = '$herramienta_proceso_estado',
					herramienta_proceso_taller_remito = '$remito'
					WHERE herramienta_proceso_id = '".$key."'
					";
					echo "<br>".$sql."</br>";

					//guardar id en array para armar PDF en SESSION
					array_push($_SESSION['herramientas'], $key);
					array_push($_SESSION['codigos'], $value);


					if ($conn->query($sql) === TRUE) {
					
						echo "<br> todo ok";
						
					} else {
						echo "Error: " . $sql . "<br>" . $conn->error;
					}
					
		}

	}

			if ($conn->query($sql) === TRUE) {
			
				//si se registra salida a taller, se redirige a pagina para descargar pdf con detalle.
				echo "<br> todo ok";
				if ($tipoTransito == 'recibido') {
					header('Location: https://industriassaladillo.com.ar/fusiogas/admin/herramientas/herramientas_proceso_taller_salida_comprobante.php');
				}else{
					header('Location: https://industriassaladillo.com.ar/fusiogas/admin/index.php');
				}
				
			} else {
			    echo "Error: " . $sql . "<br>" . $conn->error;
			}

	 $conn->close();
 print_r($codigos);
 }