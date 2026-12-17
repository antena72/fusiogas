<?php
include('inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>Agregar curso</title>
	<meta charset="UTF-8" />
	<?php
	include('inc_head.php');
	?>
	<!-- Your code -->

</head>

<body>

	<?php
	include('inc_header.php');
	require_once 'datos.php';

	$nombre_curso = buscaUltimoCursoMarca('fusiogas', $conn);
	$nombre_curso_maygas = buscaUltimoCursoMarca('maygas', $conn);
	?>
	<div class="container">
		<div class="row  bg-white d-flex justify-content-center">
			<div class="col-md-7  p-3">
				<h3 class="my-3">Agregar curso</h3>

				<form id="form" class="form-control" method='post' action='curso_insert.php'>

					<h5 class="my-3">Nombre de curso oficial correlativo FUSIOGAS <?php echo date("y") . "-" . number_pad($nombre_curso, 4); ?></h5>

					<h5 class="my-3">Nombre de curso oficial correlativo MAYGAS <?php echo date("y") . "-" . number_pad($nombre_curso_maygas, 4); ?></h5>

					<!-- mandar los dos posibles nros y solo se tomará el valor de la marca seleccionada -->
					<input type='hidden' name='nombre_curso' value='<?= $nombre_curso ?>' />
					<input type='hidden' name='nombre_curso_maygas' value='<?= $nombre_curso_maygas	 ?>' />

					<!-- MARCA -->
					 <hr>
					<label for="">MARCA</label>
					<div class="form-check">
						<input class="form-check-input" type="radio" name="curso_marca" id="gridRadios1" value="fusiogas" checked>
						<label class="form-check-label" for="gridRadios1">
							Fusiogas
						</label>
					</div>
					<div class="form-check">
						<input class="form-check-input" type="radio" name="curso_marca" id="gridRadios2" value="maygas">
						<label class="form-check-label" for="gridRadios2">
							Maygas
						</label>
					</div>

					<div id="maygas_tipo_container" class="d-none">
						<hr>
						<label class="text-uppercase">Tipo de capacitación Maygas</label>
						<div class="form-check p3 mt-1">
							<input class="form-check-input" type="radio" name="curso_formato" id="maygas_tipo_practico" value="practico" checked disabled>
							<label class="form-check-label" for="maygas_tipo_practico">Práctico</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="curso_formato" id="maygas_tipo_teorico" value="teorico" disabled>
							<label class="form-check-label" for="maygas_tipo_teorico">Teórico</label>
						</div>
					</div>

					<div id="maygas_examen_container" class="d-none">
						<hr>
						<label class="form-label" for="examen_id">ID de examen activo (opcional)</label>
						<input class="form-control" type="number" id="examen_id" name="examen_id" min="1" step="1" disabled>
						<a href="examenes/examenes.php" target="_blank" rel="noopener noreferrer">Ver exámenes e IDs</a>
					</div>

					<hr>

					<label class="text-uppercase">Seleccione promotor</label>
					<select class="form-control form-select-md mb-3" name="promotor_curso" id="promotor_curso">
						<option value='Asignar promotor'>Asignar promotor</option>
						<?php
						// //tomar lista de promotores dados de alta
						$ts = "SELECT usuario, nombre
						FROM fusiogas_promotores
						ORDER BY usuario";
						$result_rs = $conn->query($ts);

						if ($result_rs->num_rows > 0) {
							while ($row = $result_rs->fetch_assoc()) {

								echo "<option value='" . htmlspecialchars($row['usuario'] . " " . $row['nombre'], ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars(strtoupper($row['usuario']) . " " . ucwords($row['nombre']), ENT_QUOTES, 'UTF-8') . "</option>";
							}
						}
						?>
					</select>

					<label class="text-uppercase">Provincia</label>

					<select class="form-control form-select-md mb-3" name="provincia_curso" id="provincia_curso">
						<option value=''>Seleccione provincia</option>
						<?php
						$consultap = "SELECT DISTINCT provincia
						FROM distribuidores
						WHERE pais LIKE 'argentina'
						ORDER BY CASE provincia
						WHEN 'ciudad de buenos aires'
						THEN ''
						ELSE provincia END
						"; //distribuidores

						$result_rs = $conn->query($consultap);

						if ($result_rs->num_rows > 0) {
							while ($fila = $result_rs->fetch_assoc()) {
								//si la opcion no es igual, lista la siguiente
								echo '<option value="' . str_replace(" ", "-", $fila['provincia']) . '" name="provincia_curso">' . xmlentities($fila['provincia']) . '</option>';
							}
						} else {
							echo $conn->error;
						}

						?>
					</select>
					<hr>
					<label class="text-uppercase">Tipo</label>
					<div class="form-check">
						<input class="form-check-input" type="radio" name="curso_tipo" id="gridRadios1" value="virtual" checked>
						<label class="form-check-label" for="gridRadios1">
							Virtual
						</label>
					</div>
					<div class="form-check">
						<input class="form-check-input" type="radio" name="curso_tipo" id="gridRadios2" value="presencial">
						<label class="form-check-label" for="gridRadios2">
							Presencial
						</label>
					</div>

					<hr>
					<label class="text-uppercase">Fecha</label>
					<div class="input-group">
						<?php
						echo "<select class='form-control' name='dia_fecha_curso'>\n";
						echo "<option selected>día</option>";
						for ($i = 1; $i <= 31; $i++) {
							$i = str_pad($i, 2, "0", STR_PAD_LEFT);
							echo "<option value='" . $i . "' >";
							echo $i . "</option>\n";
						};
						echo "</select>\n";

						echo "<select class='form-control' name='mes_fecha_curso'>\n";
						echo "<option selected>mes</option>";
						for ($i = 00; $i <= 12; $i++) {
							$i = str_pad($i, 2, "0", STR_PAD_LEFT);
							echo "<option value='" . $i . "' >";
							echo $i . "</option>\n";
						};
						echo "</select>\n";
						echo "<select class='form-control' name='ano_fecha_curso'>\n";
						echo "<option selected>año</option>";
						for ($i = date("Y"); $i <= date("Y") + 1; $i++) {
							$i = str_pad($i, 2, "0", STR_PAD_LEFT);
							echo "<option value='" . $i . "' >";
							echo $i . "</option>\n";
						};
						echo "</select>\n";

						$conn->close();
						// print_r(error_get_last());

						?>
					</div>
					<hr>
					<div class="row g-2 align-items-center m-3">
						<div class="col-auto">
							<label class="form-label">Auditorio</label>
						</div>
						<div class="col-auto">
							<input type="text" class="form-control" name='auditorio_curso'>
						</div>
					</div>
					<hr>
					<div class="row">
						<div class="col-md-4 m-5">
							<button class="g-recaptcha btn btn-success"
								data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
								data-callback='onSubmit'
								data-action='submit'>
								Agregar curso
							</button>
						</div>
					</div>
					<!-- <input type='submit' name='agregar ' value='agregar curso'> -->

				</form>

			</div>
		</div>
	</div>

</body>

<script>
	const maygasTipoContainer = document.getElementById("maygas_tipo_container");
	const maygasTipoRadios = document.querySelectorAll('input[name="curso_formato"]');
	const maygasExamenContainer = document.getElementById("maygas_examen_container");
	const examenId = document.getElementById("examen_id");

	function actualizarTipoMaygas() {
		const mostrar = document.querySelector('input[name="curso_marca"]:checked').value === "maygas";
		maygasTipoContainer.classList.toggle("d-none", !mostrar);
		maygasTipoRadios.forEach((radio) => {
			radio.disabled = !mostrar;
		});
		const mostrarExamen = mostrar && document.getElementById("maygas_tipo_teorico").checked;
		maygasExamenContainer.classList.toggle("d-none", !mostrarExamen);
		examenId.disabled = !mostrarExamen;
	}

	document.querySelectorAll('input[name="curso_marca"]').forEach((radio) => {
		radio.addEventListener("change", actualizarTipoMaygas);
	});
	maygasTipoRadios.forEach((radio) => {
		radio.addEventListener("change", actualizarTipoMaygas);
	});

	actualizarTipoMaygas();

	function onSubmit(token) {
		document.getElementById("form").submit();
	}
</script>

</html>