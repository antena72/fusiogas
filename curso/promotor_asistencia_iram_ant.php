<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">

<?php
include_once 'inc_head.php';
?>

<body>
	<div class="container">
		<?php
		include_once 'inc_header.php';
		?>
	</div>
	<div class="container">
		<div class="row bg-white mx-3 pb-5 justify-content-center">
			<div class="col-12 col-md-10 p-4 text-center">
				<h4>ASISTENCIA AL CURSO (IRAM)</h4>
				<?php
				// print_r($_REQUEST);
				if (isset($_REQUEST['nombre_curso'])) {
					$nombre_curso = $_REQUEST['nombre_curso'];
					$nombre_curso = explode('-', $nombre_curso);
					$fecha_curso = $_REQUEST['fecha_curso_picker'];

					$fecha_curso = explode("/", $fecha_curso);
					$fecha_curso = $fecha_curso[2] . "-" . $fecha_curso[1] . "-" . $fecha_curso[0];

					$fecha_curso_cast = explode("-", $fecha_curso);
					$fecha_curso_cast = $fecha_curso_cast[1] . "-" . $fecha_curso_cast[2] . "-" . $fecha_curso_cast[0];

					echo "<h5>INSCRIPTOS AL CURSO " . $fecha_curso_cast . "  NRO IRAM " . substr($fecha_curso_cast, -2) . "-0" . $nombre_curso[0] . " ORADOR " . strtoupper($nombre_curso[1]) . " </h5>";
				} else {
					$nombre_curso[0] = $_REQUEST['id_curso'];
					echo "<h5>INSCRIPTOS AL CURSO " . $nombre_curso[0] . " </h5>";
				}


				?>
			</div>
			<div class="col-12 col-md-2 p-3">
				<div class="row justify-content-center">
					<div class="col mx-auto text-center">
						<?php
						$folder_path = $_SERVER['DOCUMENT_ROOT'] .'/fusiogas/qr/temp/'; // 
						$filename = 'formulario_' . $nombre_curso[0] . '.png'; // Replace with the specific PNG filename

						if (!file_exists($folder_path . $filename)) {
							echo "<div class='bg-light p-2 rounded border-2 '><p>Es necesario ir a la ficha del curso para que se genere la imagen QR</p></div>";
						} else {

						?>
						<img class="img-fluid" src="/fusiogas/qr/temp/formulario_<?= $nombre_curso[0] ?>.png" alt="">
						<a class="btn btn-success mt-3" href="/fusiogas/qr/temp/formulario_<?= $nombre_curso['0'] ?>.png" download="formulario_<?= $nombre_curso['0'] ?>.png"> Descargar QR del curso </a>
						<br>
						<a class="fs-6 text-break text-secondary" href="https://industriassaladillo.com.ar/fusiogas/curso/qr-form.php?c=<?= $nombre_curso['0'] ?>" target="_blanc"><u>Link al formulario del curso:</u> https://industriassaladillo.com.ar/fusiogas/curso/qr-form.php?c=<?= $nombre_curso['0'] ?></a>
						<?php  } ?>
					</div>
				</div>
			</div>
			<!-- <div class="col-12 p-1 text-center">
				<form id='asistencia' method='post' action='promotor_asistencia_bajar_planilla_iram.php'>
					<input type='hidden' name='fecha_curso' value='<?= $fecha_curso ?>'>
					<input type='hidden' name='nombre_curso' value='<?= $nombre_curso[0] ?>'>
					<input type='hidden' name='promotor_curso' value='<?= $nombre_curso[1] ?>'>
					<div id='listado'><input class="btn btn-warning" type='submit' value='Bajar listado de inscriptos al curso en excel'><span id="icon-excel"></span></div>
				</form>
			</div> -->

			<!-- <div class="col-12 p-1 mb-4 text-center">
				<form id='asistencia' method='post' action='promotor_asistencia_bajar_planilla_iram_vacia.php'>
					<input type='hidden' name='fecha_curso' value='<?= $fecha_curso ?>'>
					<input type='hidden' name='nombre_curso' value='<?= $nombre_curso[0] ?>'>
					<input type='hidden' name='promotor_curso' value='<?= $nombre_curso[1] ?>'>

					<div id='listado'><input class="btn btn-warning" type='submit' value='Bajar listado de inscriptos al curso en excel SOLO NOMBRES'><span id="icon-excel"></span></div>
				</form>
			</div> -->


			<div class="row">
				<div class="col-12">

					<?php
					$curso = str_replace(" ", "-", $nombre_curso);
					include('../admin/datos.php');

					$fecha_curso = $_GET['fecha_curso'];

					if (empty($nombre_curso)) {
						header('Location: promotor_asistencia_mje_sinfecha.php');
					}

					$i = 0;
					$i2 = 0;

					// echo $nombre_curso[0];
					//AND provincia = '$_REQUEST[provincia]'
					$rs = "SELECT id, LOWER(nombre) AS nombre, UPPER(apellido) AS apellido, dni, asistio, contacto_credencial, curso_calificacion
							FROM fusiogas_capacitacion
							WHERE curso LIKE '$nombre_curso[0]'
							ORDER BY apellido";

					//bug anterior 26-062020 WHERE curso LIKE '%$nombre_curso[0]%'
					$result_rs = $conn->query($rs);

					if ($result_rs->num_rows > 0) {
					?>
						<table class="table" align='center' border='0' cellpadding='0' cellspacing='0' width='100%'>
							<form id='formulario' method='post' action='promotor_asistencia_insert2.php'> <!--  -->
								<input type='hidden' name="total_inscriptos" value='<?= $total_inscriptos ?>'>
								<input type='hidden' name='nombre_curso' value='<?= $nombre_curso[0] ?>'>
								<input type='hidden' name='promotor' value='<?= $nombre_curso[1] ?>'>
								<input type='hidden' name='fecha_curso' value='<?= $_REQUEST['fecha_curso_picker'] ?>'>
								<tr>
									<th>Apellido</th>
									<th>Nombre</th>
									<th>DNI</th>
									<th align='center'>Asistencia</th>
									<th align='center'>Credencial<br>entregada</th>
									<th align='center'>Calificaci&oacute;n</th>
								</tr>

								<?php
								while ($row = $result_rs->fetch_assoc()) {
									$i++;
								?>
									<tr>
										<input type='hidden' name='id[<?= $i ?>]' value='<?= $row['id'] ?>'>

										<?php
										echo "<td>" . $i . " <a href='promotor_inscripto_ficha.php?id=" . $row['id'] . "'>" . $row['apellido'] . "</td><td> " . ucwords($row['nombre']) . "</a></td><td>" . $row['dni'] . "</td>";
										echo "<input type='hidden' name='asistio[" . $i . "]' value='off'/>";
										echo "<input type='hidden' name='contacto_credencial[" . $i . "]' value='off'/>";
										echo "<input type='hidden' name='curso_calificacion[" . $i . "]' />";
										?>
										<td align='center'><input type='checkbox' name='asistio[<?= $i ?>]'
												<?php
												if ($row['asistio'] == "on") {
													echo "checked";
												} ?> /></td>
										<td align='center'>
											<input type='checkbox' name='contacto_credencial[<?= $i ?>]'
												<?php if ($row['contacto_credencial'] == "on") {
													echo "checked";
												} ?> />
										</td>
										<td align='center'>
											<select name="curso_calificacion[<?= $i ?>]" id="curso_calificacion">

												<option value='<?= $row['curso_calificacion'] ?>' selected='selected'><?= $row['curso_calificacion'] ?></option>

												<?php
												echo "<option value='Aprobado'>Aprobado</option>";
												echo "<option value='Desaprobado'>Desaprobado</option>";
												echo "<option value='calificar'>Calificar</option>";
												?>
											</select>


									<?php
								}
							}
									?>
									</tr>
									<tr align='center'>
										<td colspan="6"><input class="btn btn-secondary" name="cargarAsistencia" type='submit' value='cargar asistencia'></td>
									</tr>

							</form>

						</table>
				</div>
			</div>

			<?php
			//solo ale y yo podemos ver boton de envio de credenciales
			if ($_SESSION['s_username'] == 'Rodriguez' || $_SESSION['s_username'] == 'may' || $_SESSION['s_username'] == 'RodriguezA') {
			?>

				<div class="row justify-content-center my-5">
					<div class="col-12 col-md-4">
						<form id='asistencia' method='post' action='promotor_asistencia_aviso_credencial.php'>
							<input type='hidden' name='nombre_curso' value='<?= $nombre_curso[0] ?>'>
							<input type='hidden' name='promotor' value='<?= $nombre_curso[1] ?>'>
							<input type='hidden' name='fecha_curso' value='<?= $_REQUEST['fecha_curso_picker'] ?>'>
							<input class="btn btn-success" type='submit' name="aviso-credencial" value='Enviar aviso de credencial disponible'>
						</form>
					</div>
					<div class="col-12 col-md-6 p-2 bg-warning-light">
						<p>Es necesario "cargar la asistencia para que los cambios se hagan efectivos en el envio de mails"</p>
					</div>
				</div>

			<?php
			} //fin boton enviar aviso credencial
			?>
		</div>
		<!-- mensaje -->
		<div id="mensaje" class="row bg-success text-white mx-3 p-3 mb-4 justify-content-center">
			<?php
			if (!isset($_SESSION['mensaje_color'])) {
				$color = "secondary";
			} else {
				$color = $_SESSION['mensaje_color'];
			}
			if (isset($_SESSION['mensaje'])) {

				echo '
                  <div class="row mb-2">
                    <div class="col-11"> <p id="mensaje">' . $_SESSION['mensaje'] . '</p></div>
                    <div class="col-1"> <button id="clearMessage" class="btn btn-secondary" type="button">Cerrar</button> </div>
                  </div>
                  
              ';

				unset($_SESSION['mensaje']);
			}

			?>
		</div>
		<!-- fin mensaje -->

	</div>
	<?php
	$conn->close();
	?>

</body>
<script language="JavaScript" type="text/JavaScript">
	$(document).ready(function(){
//borra mensaje de session
	function clearSessionVariable(variableName) {
    	$.ajax({
                    url: '../partials/session_erase.php', // Path to your PHP script
                    type: 'POST',                       // Or 'GET', but POST is generally better for modifying data
                    data: { variable_name: variableName }, // Send the variable name to be cleared
                    dataType: 'json',                   // Expect JSON response from PHP
                    success: function(response) {
                        console.log('Response:', response);
                        $('#mensaje').text(response.message);
                        if (response.status === 'success') {
                            console.log('Successfully cleared:', variableName);
                        } else {
                            console.error('Error clearing:', variableName, response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#mensaje').text('AJAX Error: ' + error);
                        console.error("AJAX Error:", status, error, xhr.responseText);
                    }
                });
            }

    // Event listener for the "Clear Message" button
    $('#clearMessage').on('click', function() {
        clearSessionVariable('mensaje'); // Pass the actual session key name
    });

});
</script>

</html>