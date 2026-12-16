<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
include('../datos.php');

$inserts = "";
$primera = false;
$sql = "";

if (isset($_POST['submit_form'])) {
	//usuario promotor
	$usuario = $_POST['herramienta_proceso_usuario'];

    $actualizacionTipo = $_REQUEST['actualizacionTipo'] ;

	echo $actualizacionTipo;

                    switch ($actualizacionTipo) {
                        case "correo":
							$sql = "UPDATE fusiogas_herramientas_procesos SET 
							herramienta_proceso_envio_correo_fecha = CURDATE(), 
							herramienta_proceso_envio_correo_nombre = '$_POST[herramienta_proceso_envio_correo_nombre]', 
							herramienta_proceso_envio_correo_nro = '$_POST[herramienta_proceso_envio_correo_nro]', 
							herramienta_proceso_envio_correo_observaciones = '$_POST[herramienta_proceso_envio_correo_observaciones]'
							WHERE herramienta_proceso_id = '$_REQUEST[herramienta_proceso_id]'
							";
							$destino = header('Location: https://industriassaladillo.com.ar/fusiogas/admin/promotores_promotor.php?id='.$usuario);
                            break; 
						case "correoPendiente":
							$destino = header('Location: https://industriassaladillo.com.ar/fusiogas/admin/promotores_promotor.php?id='.$usuario);
							break;
						case "taller":
							$destino = header('Location: https://industriassaladillo.com.ar/fusiogas/admin');
							break;
						case "devolucion":
							$sql = "UPDATE fusiogas_herramientas_procesos SET 
								herramienta_proceso_estado = 'devuelto',
								herramienta_proceso_devolucion_tipo = '$_POST[herramienta_proceso_devolucion_tipo]', 
								herramienta_proceso_devolucion_fecha = CURDATE(), 
								herramienta_proceso_devolucion_correo_nombre = '$_POST[herramienta_proceso_devolucion_correo_nombre]', 
								herramienta_proceso_devolucion_correo_nro = '$_POST[herramienta_proceso_devolucion_correo_nro]', 
								herramienta_proceso_devolucion_correo_observaciones = '$_POST[herramienta_proceso_devolucion_correo_observaciones]'
								WHERE herramienta_proceso_id = '$_REQUEST[herramienta_proceso_id]'
								";
							$destino = header('Location: https://industriassaladillo.com.ar/fusiogas/admin/promotores_promotor.php?id='.$usuario);
							break;
                        
                      };

	//correo


	// print_r($listaCorreo);
	//recorre el valores y genera query
	if (isset($_POST['listaCorreo'])) {
		echo "<br> <br>Lista de correo ids: "; 
		$listaCorreo = $_POST['listaCorreo'];
	
		//suma total de items
		$cantItems = count($listaCorreo);
		echo '<br>Cantidad de items por correo = ' . $cantItems."<br>";

		foreach ($listaCorreo as $key => $value) {

				echo "<br>key: ".$key." value:".$value."<br>";

					$sql = "UPDATE fusiogas_herramientas_procesos SET 
					herramienta_proceso_envio_correo_fecha = CURDATE(), 
					herramienta_proceso_envio_correo_nombre = '$_POST[herramienta_proceso_envio_correo_nombre]', 
					herramienta_proceso_envio_correo_nro = '$_POST[herramienta_proceso_envio_correo_nro]', 
					herramienta_proceso_envio_correo_observaciones = '$_POST[herramienta_proceso_envio_correo_observaciones]' 
					WHERE herramienta_proceso_id = '".$key."'
					";
					echo "<br>".$sql."</br>";
	  
					if ($conn->query($sql) === TRUE) {
					
						echo "<br> todo ok";
						
					} else {
						echo "Error: " . $sql . "<br>" . $conn->error;
					}
					
		}

	}
	
	if (isset($_POST['actualizacionTipo']) && $actualizacionTipo == 'taller') {
		echo "recibe nombre de taller";
		$sql = "UPDATE fusiogas_herramientas_procesos SET 
				herramienta_proceso_taller_nombre = '$_POST[herramienta_proceso_taller_nombre]' 
				WHERE herramienta_proceso_id = '$_REQUEST[herramienta_proceso_id]'
				";
				echo "<br>".$sql."</br>";
	  
				if ($conn->query($sql) === TRUE) {
					
					echo "<br> todo ok";
					$destino;
						
				} else {
						echo "Error: " . $sql . "<br>" . $conn->error;
				}
	}


	//inserta procesos por cada herramienta recibida
	$sql;

	 echo "<br>".$sql."</br>";
	  
			if ($conn->query($sql) === TRUE) {
			
				echo "<br> todo ok";
				//header a distintas páginas
				//$destino;

			} else {
			    echo "Error: " . $sql . "<br>" . $conn->error;
			}

	 $conn->close();

}
