<?php
include ('datos.php');

	// Si se envió el formulario
  if(isset($_POST['submit-button'])) {

    // Y clickearon en el captcha
    if(isset($_POST['g-recaptcha-response']) && !empty($_POST['g-recaptcha-response'])) {
      
      // Tomamos el resultado del captcha
      require_once __DIR__ . '/php/recaptcha_config.php';
      $captcha=$_POST['g-recaptcha-response'];
    
      // Lo verificamos contra la API
      $response=file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=" . rawurlencode(recaptcha_secret('RECAPTCHA_LEGACY_SECRET')) . "&response=".$captcha."&remoteip=".$_SERVER['REMOTE_ADDR']);

      // Si es correcto
      if($response.success == true) {
				// Codigo que corre cuando es correcta la validacion
				if (isset($_REQUEST['dni'])) {
					$dnienviado = $_REQUEST['dni'];
				}

				$dq = "SELECT id, dni
				FROM fusiogas_capacitacion
				WHERE dni = $dnienviado ";
				$result_query = $conn->query($dq);
				if ($result_query->num_rows > 0) {
					$row = $result_query->fetch_assoc();
					echo $row['id'];
					$dni = $row['dni'];
				}else{
					$dni = 0;
					$conn->error;
				}

					if($dnienviado == $dni){
						header('Location: http://www.industriassaladillo.com.ar/fusiogas/inscripto_yaregistrado.php');
						}else{
						//convierte caracteres del nombre y apellido
							$nombre = $_POST['nombre'];
							// echo $nombre;
							$nombre = sanear_string($nombre);
							// echo $nombre;
							$apellido = $_POST['apellido'];
							// echo $apellido;
							$apellido = sanear_string($apellido);
							// echo $apellido;

						//inserta los registros en la base
						$fecha_inscripcion = date("Y-m-d");
						echo $fecha_inscripcion;
						$nacimiento = $_POST['ano'].'-'.$_POST['mes'].'-'.$_POST['dia'];
						echo $nacimiento;

						//busca nro de orden
						$rs = "SELECT id, orden, dni
						FROM fusiogas_capacitacion
						WHERE matriculado = 'no'
						ORDER BY orden DESC LIMIT 1";
						$result_query = $conn->query($rs);
						if ($result_query->num_rows > 0) {
							$row = $result_query->fetch_assoc();

						$orden2= intval($row['orden']);
						$orden2++;
					}


				echo $orden2;

						$sql = "INSERT INTO fusiogas_capacitacion SET
						fecha_inscripcion = '$fecha_inscripcion',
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
						matriculado = 'no',
						matricula = '$_POST[matricula]',
						categoria = '$_POST[categoria]',
						cat_otorgada = '$_POST[cat_otorgada]',
						termofusiona = '$_POST[termofusiona]',
						capacitacion = '$_POST[capacitacion]',
						asistio = 'no',
						orden = '$orden2',
						contacto_alta =  '$_POST[contacto_alta]' ";

						if ($conn->query($sql) === TRUE) {
								header('Location: http://www.industriassaladillo.com.ar/fusiogas/inscripto_nomatriculado.php');
						} else {
								echo "Error: " . $sql . "<br>" . $conn->error;
						}

				}

				$conn->close();
        
      } else {
				// Codigo que corre cuando es incorrecta la validacion
				echo "<script>alert('Falló la verificación. Por favor, intenta nuevamente.');document.location.href='/forms/preinscripcion-fusiogas-no-matriculado.php';</script>";
      }
    } else {
      // Si no clickearon en la validacion, mostramos un alertaa
      echo "<script>alert('Por favor, haz click en la validación para enviar tu mensaje.');document.location.href='/forms/preinscripcion-fusiogas-no-matriculado.php';</script>";
    }
  }
?>
