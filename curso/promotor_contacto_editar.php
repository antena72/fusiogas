<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>FUSIOGAS :: modificar ficha</title>
	<meta charset="utf-8" />
	<?php
	include_once 'inc_head.php';
	?>
</head>

<div class="container">

	<?php
	include_once 'inc_header.php';
	$nombre_curso = '';
	?>

	<div class="row bg-white justify-content-center">
		<?php
		include('../admin/datos.php');

		//modificacion por globals OFF
		$id = $_REQUEST['id'];
		$marca = $_REQUEST['marca'];

		//Las bbdd de fusiogas y maygas se guardan en la variable $row
		if ($marca == 'fusiogas') {
			//query a fusiogas_capacitacion
			$row = buscarDatosCursoFusiogas($conn, $id);
			// echo "es fusiogas";
		} else if ($marca == 'maygas') {
			//query a maygas_capacitacion
			$row = buscarDatosCursoMaygas($conn, $id);
		}

		?>
		<!-- datos generales del instalador -->
		<div class="row mb-2 justify-content-start">
			<div class="col-6">
				<h3>FICHA <?= $row['dni']; ?></h3>
			</div>
		</div>

		<div class="row p-1">
			<div class="col-4 col-md-2 text-center">
				<!-- foto -->
				<?php
				if ($row['foto'] != 'no') {
					echo "<img class='img-thumbnail' src='/fusiogas/admin/img/instaladores/thumbs/thumb_" . $row['foto'] . "' width='150px' alt='Foto de " . $row['nombre'] . "'>";
					// echo "<p>archivo de foto: " . $row['foto'] . "</p>";
				?>
					<a class="btn btn-success btn-sm text-white mt-1" href="inscripto_cargar_foto.php?dni=<?= $row['dni'] ?>">modificar foto</a>
				<?php
				} else {
				?>
					<i class="fas fa-user fa-3x text-center"></i>
					<a class="btn btn-success btn-sm mt-1 text-white" href="inscripto_cargar_foto.php?dni=<?= $row['dni'] ?>">Agregar foto</a>
				<?php
				}
				?>
			</div>
			<!-- fin foto -->
			<!-- datos personales -->
			<div class="col-8 col-md-10 p-3">
				<div class="row mt-3 ">
					<div class="col-12 col-md-4">
						<strong>Apellido:</strong> <?= $row['apellido'] ?><br>
						<strong>Nombre:</strong> <?= ucwords($row['nombre']); ?>
					</div>
					<div class="col-12 col-md-4">
						<!-- matricula fusiogas -->
						<?php if ($row['matriculado'] == 'si') {
							echo "<span id='icon-matriculado'></span> MATRICULADO <span id='icon-matriculado'></span><br>Nro " . $row['matricula'] . " <br>cat: " . $row['categoria'] . "º - " . $row['cat_otorgada'];
						} else {
							echo "<span id='icon-nomatriculado'></span> NO MATRICULADO <span id='icon-nomatriculado'></span>";
						}
						?>
					</div>
					<div class="col-12 col-md-4">
						<strong>Nro de orden</strong> <?= $row['orden'] ?>
					</div>
				</div>
				<div class="row">
					<div class="col-12 mt-2 bg-warning border-2 border-warning">
						<!-- MATRICULA A REVISAR -->
						<?php revisar_matricula($row['dni'], $conn, $id); ?>
						<!-- FIN MATRICULA A REVISAR -->
					</div>
				</div>
				<div class="row mt-3">
					<div class="row">
						<div class="col-12 col-md-4">
							<strong>DNI:</strong> <?= $row['dni'] ?>
						</div>
						<div class="col-12 col-md-4">
							<strong>Nacimiento:</strong> <span class="text-nowrap"><?= $row['nacimiento'] ?></span>
						</div>
						<div class="col-12 col-md-4">
							<strong>Inscripto:</strong> <span class="text-nowrap"><?= $row['fecha_inscripcion'] ?></span>
						</div>
					</div>
				</div>

			</div>
			<!-- fin datos personales -->

			<div class="row justify-content-center mt-5">

				<div class="col-12 col-md-10">
					<table class="table">

						<!-- form datos contacto FUSIOGAS -->
						<!-- form datos contacto MAYGAS -->
						<form id="promotor-contacto-form" class="form-control" action='promotor_contacto_grabar.php' method='post'>
							<input type='hidden' name='contacto_modificado' value='<?= $_SESSION['s_username'] ?>'>
							<input type='hidden' name='id' value='<?= $id ?>'>
							<input type='hidden' name='marca' value='<?= $marca ?>'>
							<input type='hidden' name='dni' value='<?= $row['dni'] ?>'>
							<input type='hidden' name='id_curso' id='id_curso' value='0'>
							<tr>
								<td class="bg-warning" colspan='3'>CONTACTO</td>
							</tr>

							<tr>
								<td>Fecha del contacto:<br>
									<input class="form-control" type="date" name="contacto_fecha" value="<?= $row['contacto_fecha'] ?>" />
								</td>

								<td>Forma del contacto:
									<select class="form-select" name="contacto_forma" id="contacto_forma">
										<?php
										if ($row['contacto_forma']) {
											echo "<option value=" . $row['contacto_forma'] . " selected>" . $row['contacto_forma'] . "</option>";
										}
										?>
										<option value=''>Seleccione</option>
										<option value="sms">sms</option>
										<option value="telefono">telefono</option>
										<option value="mail">mail</option>
										<option value="comercio">comercio</option>
										<option value="espontaneo">espontaneo</option>
									</select>
								</td>

								<td>Estado del contacto: <br>
									<select class="form-select" name="contacto_estado" id="contacto_estado">
										<?php
										if ($row['contacto_estado']) {
											echo "<option value=" . $row['contacto_estado'] . " selected>" . $row['contacto_estado'] . "</option>";
										}
										?>
										<option value=''>Seleccione</option>
										<option value="confirmado">confirmado </option>
										<option value="no_contactar">no volver a contactar</option>
										<option value="mensaje">se dejó mensaje</option>
										<option value="futuro">le interesa a futuro</option>
									</select>
								</td>

							</tr>

							<tr>
								<td class="bg-primary text-white" colspan="3">DATOS DEL CURSO</td>
							</tr>
							<tr>
								<td>Fecha del curso: <br>
									<input class="form-control" type="date" name="fecha_curso" value="<?= $row['fecha_curso'] ?>">
								</td>
								<td>Asisti&oacute; a la capacitaci&oacute;n:<br>
									<?php
									if ($row['asistio'] == 'on' || $row['asistio'] == 'si') {
										$noAsistio = "";
										$siAsistio = "checked";
									} else if ($row['asistio'] == 'off' || $row['asistio'] == 'no') {
										$noAsistio = "checked";
										$siAsistio = "";
									} else {
										$noAsistio = "checked";
										$siAsistio = "";
									}
									?>

									<div class="form-check">
										<input class="form-check-input" type="radio" name="asistio" value="off" <?= $noAsistio ?>>
										<label class="form-check-label" for="asistio1">
											No
										</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="radio" name="asistio" value="on" <?= $siAsistio ?>>
										<label class="form-check-label" for="asistio2">
											Si
										</label>
									</div>
								</td>
								<td>Calificaci&oacute;n:
									<select class="form-select" name="curso_calificacion" id="curso_calificacion">
										<?php
										if ($row['curso_calificacion']) {
											echo '<option value="' . $row['curso_calificacion'] . '" selected="selected">' . $row['curso_calificacion'] . '</option>';
										}
										?>
										<option value=''>Seleccione la calificación</option>
										<option value='Aprobado'>Aprobado</option>
										<option value='Desaprobado'>Desaprobado</option>
									</select>
								</td>
							</tr>

							<tr>
								<td colspan="3">
									Credencial entregada: <br>
									<?php

									if ($row['contacto_credencial'] == 'on' || $row['contacto_credencial'] == 'si') {
										$nocontacto_credencial = "";
										$sicontacto_credencial = "checked";
									} else if ($row['contacto_credencial'] == 'off' || $row['contacto_credencial'] == 'no') {
										$nocontacto_credencial = "checked";
										$sicontacto_credencial = "";
									} else {
										$nocontacto_credencial = "checked";
										$sicontacto_credencial = "";
									}
									?>
									<div class="form-check">
										<input class="form-check-input" type="radio" name="contacto_credencial" value="off" <?= $nocontacto_credencial ?>>
										<label class="form-check-label" for="contacto_credencial1">
											No
										</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="radio" name="contacto_credencial" value="on" <?= $sicontacto_credencial ?>>
										<label class="form-check-label" for="contacto_credencial2">
											Si
										</label>
									</div>
								</td>
							</tr>

							<tr>
								<td>Canje&oacute; cup&oacute;n promoci&oacute;n <br>
									<?php
									if ($row['cupon'] == 'on' || $row['cupon'] == 'si') {
										$nocupon = "";
										$sicupon = "checked";
									} else if ($row['cupon'] == 'off' || $row['cupon'] == 'no') {
										$nocupon = "checked";
										$sicupon = "";
									} else {
										$nocupon = "checked";
										$sicupon = "";
									}
									?>
									<div class="form-check">
										<input class="form-check-input" type="radio" name="cupon" value="off" <?= $nocupon ?>>
										<label class="form-check-label" for="cupon1">
											No
										</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="radio" name="cupon" value="on" <?= $sicupon ?>>
										<label class="form-check-label" for="cupon2">
											Si
										</label>
									</div>

								</td>
								<td>Nombre del comercio <input class="form-control" type="text" name="cupon_comercio" value='<?= $row['cupon_comercio'] ?>' />
								</td>
							</tr>

							<tr>
								<td colspan='3'>
									<h5>CURSO IRAM <?= strtoupper($marca) ?></h5><br>
									<select class="form-select" name="nombre_curso" id="nombre_curso">
										<option value="">Selecciones alguna de las opciones</option>
										<?php
										//si es fusiogas
										$curs = "SELECT id_curso, 
                  nombre_curso,
                  nombre_curso_maygas, 
                  promotor_curso, 
                  provincia_curso, 
                  DATE_FORMAT(fecha_curso,'%Y-%m-%d') AS fecha_curso_orden, 
                  DATE_FORMAT(fecha_curso,'%d-%m-%Y') AS fecha_curso, 
                  auditorio_curso,
                  curso_marca,
                  curso_formato
                  FROM fusiogas_cursos 
                  WHERE curso_marca LIKE '$marca'
                  ORDER BY fecha_curso_orden DESC ";

										$result_curs = $conn->query($curs);

										if ($result_curs->num_rows > 0) {
											while ($row_cursos = $result_curs->fetch_assoc()) {

												if ($marca == 'fusiogas') {
													if ($row['curso'] == $row_cursos['nombre_curso']) {
														echo "<option selected='selected'  value='" . $row_cursos['nombre_curso'] . "'>" . $marca . ": " . substr($row_cursos['fecha_curso'], -2) . "-" . number_pad($row_cursos['nombre_curso'], 4) . " " . $row_cursos['promotor_curso'] . " " . $row_cursos['provincia_curso'] . " " . $row_cursos['fecha_curso'] . " " . $row_cursos['auditorio_curso'] . "</option>";
													} else {
														echo "<option value='" . $row_cursos['nombre_curso'] . "'>" . $marca . ": " . substr($row_cursos['fecha_curso'], -2) . "-" . number_pad($row_cursos['nombre_curso'], 4) . " " . $row_cursos['promotor_curso'] . " " . $row_cursos['provincia_curso'] . " " . $row_cursos['fecha_curso'] . " " . $row_cursos['auditorio_curso'] . "</option>";
													}
												} else if ($marca == 'maygas') {
													$selectedMaygasCourse = !empty($row['id_curso'])
														? (int) $row['id_curso'] === (int) $row_cursos['id_curso']
														: $row['curso'] == $row_cursos['nombre_curso_maygas'];
													if ($selectedMaygasCourse) {
														echo "<option selected='selected' data-course-id='" . (int) $row_cursos['id_curso'] . "' data-course-format='" . htmlspecialchars((string) $row_cursos['curso_formato'], ENT_QUOTES, 'UTF-8') . "' value='" . $row_cursos['nombre_curso_maygas'] . "'>" . $marca . ": " . substr($row_cursos['fecha_curso'], -2) . "-" . number_pad($row_cursos['nombre_curso_maygas'], 4) . " " . $row_cursos['promotor_curso'] . " " . $row_cursos['provincia_curso'] . " " . $row_cursos['fecha_curso'] . " " . $row_cursos['auditorio_curso'] . "</option>";
													} else {
														echo "<option data-course-id='" . (int) $row_cursos['id_curso'] . "' data-course-format='" . htmlspecialchars((string) $row_cursos['curso_formato'], ENT_QUOTES, 'UTF-8') . "' value='" . $row_cursos['nombre_curso_maygas'] . "'>" . $marca . ": " . substr($row_cursos['fecha_curso'], -2) . "-" . number_pad($row_cursos['nombre_curso_maygas'], 4) . " " . $row_cursos['promotor_curso'] . " " . $row_cursos['provincia_curso'] . " " . $row_cursos['fecha_curso'] . " " . $row_cursos['auditorio_curso'] . "</option>";
													}
												}
											}
										}

										?>
									</select>
								</td>
							</tr>

							<tr id="horario-practico-row" class="d-none">
								<td colspan="3">
									<label class="form-label" for="horario_id">Horario práctico MAYGAS</label>
									<select class="form-select" name="horario_id" id="horario_id" disabled>
										<option value="">Seleccioná un curso práctico para ver los horarios</option>
									</select>
									<div id="horario-practico-status" class="form-text" role="status" aria-live="polite"></div>
									<div id="otras-reservas" class="alert alert-warning mt-2 d-none" role="status">
										<p>Ya tiene una reserva confirmada en otro curso práctico:</p>
										<ul id="otras-reservas-lista"></ul>
										<label><input type="checkbox" name="confirmar_cambio_reserva" id="confirmar-cambio-reserva"> Confirmo el cambio y la cancelación de la reserva anterior.</label>
									</div>
								</td>
							</tr>

							<tr>
								<td class="text-center" colspan="3">
									<input class="btn btn-success" type='submit' value='actualizar datos' id='enviar'>
								</td>
							</tr>

						</form>

					</table>
				</div>
				<?php

				$conn->close();

				?>
			</div>
		</div>
	</div>

	<!-- fin cuerpo -->
</div>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		const form = document.getElementById('promotor-contacto-form');
		const courseSelect = document.getElementById('nombre_curso');
		const courseIdInput = document.getElementById('id_curso');
		const slotRow = document.getElementById('horario-practico-row');
		const slotSelect = document.getElementById('horario_id');
		const status = document.getElementById('horario-practico-status');
		const otherReservations = document.getElementById('otras-reservas');
		const otherReservationsList = document.getElementById('otras-reservas-lista');
		const confirmChange = document.getElementById('confirmar-cambio-reserva');
		let practicalCourseSelected = false;
		let loadingSlots = false;
		let slotRequestId = 0;

		async function loadSlots() {
			const requestId = ++slotRequestId;
			const option = courseSelect.options[courseSelect.selectedIndex];
			const courseId = option ? Number(option.dataset.courseId) : 0;
			practicalCourseSelected = form.elements.marca.value === 'maygas'
				&& option?.dataset.courseFormat === 'practico' && courseId > 0;
			courseIdInput.value = String(courseId || 0);
			slotRow.classList.toggle('d-none', !practicalCourseSelected);
			slotSelect.required = practicalCourseSelected;
			slotSelect.disabled = true;
			slotSelect.replaceChildren(new Option(
				practicalCourseSelected ? 'Cargando horarios...' : 'Seleccioná un curso práctico para ver los horarios',
				''
			));
			status.textContent = '';
			otherReservations.classList.add('d-none');
			otherReservationsList.replaceChildren();
			confirmChange.checked = false;
			confirmChange.required = false;
			confirmChange.value = '';

			if (!practicalCourseSelected) {
				loadingSlots = false;
				return;
			}

			loadingSlots = true;
			status.textContent = 'Consultando cupos disponibles...';
			try {
				const url = new URL('form_busca_horarios_practico.php', window.location.href);
				url.searchParams.set('id_curso', String(courseId));
				url.searchParams.set('dni', document.querySelector('input[name="dni"]').value);
				const response = await fetch(url, {
					headers: { Accept: 'application/json' },
					credentials: 'same-origin'
				});
				const payload = await response.json();
				if (requestId !== slotRequestId) {
					return;
				}
				if (!response.ok) {
					throw new Error(payload.error || 'No se pudieron cargar los horarios.');
				}

				if (payload.otras_reservas.length > 0) {
					for (const reservation of payload.otras_reservas) {
						const item = document.createElement('li');
						item.textContent = `Curso ${reservation.nombre_curso_maygas}, ${reservation.fecha_curso}, ${reservation.maygas_espacio_nombre}, ${reservation.maygas_espacio_direccion || ''}, ${String(reservation.horario_inicio).slice(0, 5)} a ${String(reservation.horario_fin).slice(0, 5)}`;
						otherReservationsList.appendChild(item);
					}
					confirmChange.value = payload.confirmacion_cambio;
					confirmChange.required = true;
					otherReservations.classList.remove('d-none');
				}

				slotSelect.replaceChildren(new Option('Seleccioná un horario', ''));
				let currentReservationSelected = false;
				for (const slot of payload.slots) {
					const reservedByInstaller = Number(slot.reservado_por_instalador) === 1;
					const start = String(slot.horario_inicio).slice(0, 5);
					const end = String(slot.horario_fin).slice(0, 5);
					const available = Number(slot.cupos_disponibles);
					const availableLabel = available === 1 ? '1 cupo disponible' : `${available} cupos disponibles`;
					const label = `${slot.maygas_espacio_nombre} - ${start} a ${end} - ${availableLabel} (${slot.reservas_confirmadas}/${slot.horario_cupo} ocupados)${reservedByInstaller ? ' - reserva actual' : ''}`;
					const slotOption = new Option(label, String(slot.horario_id));
					slotSelect.add(slotOption);
					if (reservedByInstaller) {
						slotOption.selected = true;
						currentReservationSelected = true;
					}
				}

				if (payload.slots.length === 0) {
					slotSelect.replaceChildren(new Option('No hay horarios con cupo disponible', ''));
					status.textContent = 'No hay horarios activos con cupos disponibles para este curso.';
				} else {
					slotSelect.disabled = false;
					status.textContent = currentReservationSelected
						? 'Se mantiene seleccionada la reserva actual. Podés cambiarla si lo necesitás.'
						: 'Los horarios completos no aparecen en la lista.';
				}
			} catch (error) {
				if (requestId !== slotRequestId) {
					return;
				}
				slotSelect.replaceChildren(new Option('No se pudieron cargar los horarios', ''));
				status.textContent = error.message || 'No se pudieron cargar los horarios. Intentá nuevamente.';
			} finally {
				if (requestId === slotRequestId) {
					loadingSlots = false;
				}
			}
		}

		courseSelect.addEventListener('change', loadSlots);
		form.addEventListener('submit', function (event) {
			if (practicalCourseSelected && (loadingSlots || !slotSelect.value)) {
				event.preventDefault();
				status.textContent = loadingSlots
					? 'Esperá a que terminen de cargar los horarios.'
					: 'Seleccioná un horario práctico con cupo disponible.';
				slotSelect.focus();
			}
		});

		loadSlots();
	});
</script>

</body>