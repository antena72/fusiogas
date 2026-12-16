<?php
ob_start();
include_once 'inc_login_tope.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_banda'])) {
	include('datos.php');
	require_once __DIR__ . '/php/maygas.php';

	$courseId = filter_var($_POST['id_curso'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if ($courseId === false) {
		http_response_code(400);
		ob_end_clean();
		exit('El curso indicado no es válido.');
	}

	$redirect = 'curso_actualizar.php?id_curso=' . (int) $courseId;
	if (!maygas_csrf_valido($_POST['csrf_token'] ?? null)) {
		$_SESSION['curso_bandas_flash'] = [
			'type' => 'danger',
			'message' => 'La sesión del formulario venció. Actualizá la página e intentá nuevamente.',
		];
	} else {
		try {
			$action = $_POST['accion_banda'] ?? '';
			if ($action === 'agregar') {
				$spaceId = filter_var($_POST['espacio_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				[$slots, $error] = maygas_validar_franjas(
					$_POST['horario_inicio'] ?? null,
					$_POST['horario_fin'] ?? null,
					$_POST['horario_cupo'] ?? null
				);
				if ($error !== '') {
					throw new InvalidArgumentException($error);
				}
				if ($spaceId === false) {
					throw new InvalidArgumentException('Seleccioná un espacio válido para las nuevas bandas.');
				}

				maygas_agregar_franjas_curso_practico($conn, (int) $courseId, (int) $spaceId, $slots);
				$_SESSION['curso_bandas_flash'] = [
					'type' => 'success',
					'message' => count($slots) === 1 ? 'Se agregó la banda horaria.' : 'Se agregaron las bandas horarias.',
				];
			} elseif ($action === 'eliminar') {
				$slotId = filter_var($_POST['horario_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				if ($slotId === false) {
					throw new InvalidArgumentException('La banda indicada no es válida.');
				}

				maygas_eliminar_franja_curso_practico($conn, (int) $courseId, (int) $slotId);
				$_SESSION['curso_bandas_flash'] = [
					'type' => 'success',
					'message' => 'Se quitó la banda horaria del curso.',
				];
			} else {
				throw new InvalidArgumentException('La operación solicitada no es válida.');
			}
		} catch (InvalidArgumentException $exception) {
			$_SESSION['curso_bandas_flash'] = [
				'type' => 'danger',
				'message' => $exception->getMessage(),
			];
		} catch (mysqli_sql_exception | RuntimeException $exception) {
			maygas_log($exception->getMessage());
			$_SESSION['curso_bandas_flash'] = [
				'type' => 'danger',
				'message' => 'No se pudo actualizar la banda horaria. Revisá los datos e intentá nuevamente.',
			];
		}
	}

	ob_end_clean();
	header('Location: ' . $redirect);
	exit;
}

ob_end_flush();
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>Editar curso</title>
	<meta charset="UTF-8" />
	<?php
	include('inc_head.php');
	?>
</head>

<body>
	<?php
	include('inc_header.php');
	include('datos.php');
	require_once __DIR__ . '/php/maygas.php';

	$id_curso = $_REQUEST['id_curso'];

	$rs = "SELECT id_curso, 
	nombre_curso,
	nombre_curso_maygas,
	promotor_curso,
	provincia_curso,
	DATE_FORMAT(fecha_curso,'%d-%m-%Y') AS fecha_curso,
 	auditorio_curso,
  	curso_tipo,
	curso_marca,
	curso_formato
FROM fusiogas_cursos
WHERE id_curso = $id_curso ";
	$result_rs = $conn->query($rs);

	if ($result_rs->num_rows > 0) {
		$row = $result_rs->fetch_assoc();
		$esMaygasPractico = $row['curso_marca'] === 'maygas' && $row['curso_formato'] === 'practico';
		$inscriptosCurso = null;
		$errorConteoInscriptos = '';
		$errorBandas = '';
		$bandasHorarias = [];
		$espaciosMaygas = [];
		$bandasOk = false;
		$flashBandas = $_SESSION['curso_bandas_flash'] ?? null;
		unset($_SESSION['curso_bandas_flash']);
		$flashFecha = $_SESSION['curso_fecha_flash'] ?? '';
		unset($_SESSION['curso_fecha_flash']);
		$csrfBandas = '';
		try {
			$inscriptosCurso = curso_contar_inscriptos($conn, $row);
		} catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
			maygas_log($e->getMessage());
			$errorConteoInscriptos = 'No se pudo verificar si el curso tiene inscriptos; la fecha queda bloqueada.';
		}
		if ($esMaygasPractico) {
			if ($inscriptosCurso !== null) {
				try {
					$bandasHorarias = maygas_listar_horarios_curso($conn, (int) $row['id_curso']);
					$espaciosMaygas = maygas_listar_espacios($conn);
					$csrfBandas = maygas_csrf_token();
					$bandasOk = true;
				} catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
					maygas_log($e->getMessage());
					$errorBandas = 'No se pudieron cargar las bandas; la edición queda bloqueada.';
				}
			} else {
				$errorBandas = $errorConteoInscriptos;
			}
		}
	?>

		<div class="container">
			<div class="row bg-white d-flex justify-content-center">
				<div class="col-12 p-3">

					<h3 class="my-3">Editar curso</h3>

					<?php if ($esMaygasPractico && $bandasOk): ?>
						<form id="form-eliminar-banda" action="curso_actualizar.php?id_curso=<?= (int) $row['id_curso'] ?>" method="post">
							<input type="hidden" name="id_curso" value="<?= (int) $row['id_curso'] ?>">
							<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfBandas, ENT_QUOTES, 'UTF-8') ?>">
							<input type="hidden" name="accion_banda" value="eliminar">
						</form>
					<?php endif; ?>

					<form id="form" class="form-control" method='post' action='curso_grabar.php'>
						<div class="row mb-3">
							<label class="col-sm-4 col-form-label">Nombre de curso</label>
							<div class="col-sm-8">
								<?php
								//$nombre_curso = date("y")."-".number_pad($nombre_curso,4);
								$codigoCurso = $row['curso_marca'] === 'maygas'
									? $row['nombre_curso_maygas']
									: $row['nombre_curso'];
								echo substr($row['fecha_curso'], -2, 2) . "-" . number_pad($codigoCurso, 4);
								?>

								<input type='hidden' name='id_curso' value='<?= $id_curso ?>' />
							</div>
							<div class="row mb-3">
								<label class="col-sm-4 col-form-label">Promotor orador</label>
								<div class="col-sm-8">
									<div class="row mb-3">
										<select class="form-control" name="promotor_curso" id="promotor_curso">
											<option value='<?= $row['promotor_curso'] ?>'><?= $row['promotor_curso'] ?></option>
										<?php
									}
									//tomar lista de promotores dados de alta
									$ts = "SELECT usuario, nombre
						FROM fusiogas_promotores
						ORDER BY usuario";
									$result_rs = $conn->query($ts);

									if ($result_rs->num_rows > 0) {
										while ($row_promotor = $result_rs->fetch_assoc()) {

											echo "<option value='" . $row_promotor['usuario'] . " " . $row_promotor['nombre'] . "'>" . strtoupper($row_promotor['usuario']) . " " . ucwords($row_promotor['nombre']) . "</option>";
										}
									}
										?>
										</select>
									</div>
								</div>
								<div class="row mb-3">
									<label class="col-sm-4 col-form-label">Provincia</label>
									<div class="col-sm-8">
										<select class="form-control" name="provincia_curso" id="provincia_curso">
											<option value='<?= $row['provincia_curso'] ?>'><?= $row['provincia_curso'] ?></option>
											<?php
											$consultap = "SELECT DISTINCT provincia
								FROM distribuidores
								WHERE pais LIKE 'argentina'
								ORDER BY CASE provincia
								WHEN 'ciudad de buenos aires'
								THEN '' ELSE provincia END "; //distribuidores

											$result_rs = $conn->query($consultap);

											if ($result_rs->num_rows > 0) {
												echo "<option value=''>Seleccione provincia</option>";
												while ($fila = $result_rs->fetch_assoc()) {
													//si la opcion no es igual, lista la siguiente
													echo '<option value="' . str_replace(" ", "-", $fila['provincia']) . '" name="provincia_curso">' . xmlentities($fila['provincia']) . '</option>';
												}
											}
											?>
										</select>
									</div>
								</div>
								<hr>
								<div class="row mb-3">
									<label class="col-sm-4 col-form-label">Tipo</label>
									<div class="col-sm-8">
										<div class="form-check">
											<input class="form-check-input" type="radio" name="curso_tipo" value="virtual" <?php if ($row['curso_tipo'] == 'virtual') {
																																echo "checked";
																															} ?>>
											<label class="form-check-label">
												virtual
											</label>
											<br>
											<input class="form-check-input" type="radio" name="curso_tipo" value="presencial" <?php if ($row['curso_tipo'] == 'presencial') {
																																	echo "checked";
																																} ?>>
											<label class="form-check-label mb-2">
												Presencial
											</label>
										</div>

									</div>

									<?php if ($row['curso_marca'] === 'maygas'): ?>
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label">Formato</label>
											<div class="col-sm-8">
												<?php $curso_formato = $row['curso_formato'] === 'teorico' ? 'teorico' : 'practico'; ?>
												<div class="form-check">
													<input class="form-check-input" type="radio" name="curso_formato" id="curso_formato_practico" value="practico" <?= $curso_formato === 'practico' ? 'checked' : '' ?>>
													<label class="form-check-label" for="curso_formato_practico">Práctico</label>
												</div>
												<div class="form-check">
													<input class="form-check-input" type="radio" name="curso_formato" id="curso_formato_teorico" value="teorico" <?= $curso_formato === 'teorico' ? 'checked' : '' ?>>
													<label class="form-check-label" for="curso_formato_teorico">Teórico</label>
												</div>
											</div>
										</div>
									<?php endif; ?>

									<hr>
									<div class="row mb-3">
										<label class="col-sm-4 col-form-label">Fecha <?= $row['fecha_curso'] ?></label>
										<div class="col-sm-8">
											<?php if ($flashFecha !== ''): ?>
												<div class="alert alert-danger" role="alert">
													<?= htmlspecialchars((string) $flashFecha, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
												</div>
											<?php endif; ?>
											<input
												class="form-control"
												type="text"
												name="fecha_curso"
												value="<?= htmlspecialchars((string) $row['fecha_curso'], ENT_QUOTES, 'UTF-8') ?>"
												<?= $inscriptosCurso === null || $inscriptosCurso > 0 ? 'readonly aria-describedby="fecha-curso-ayuda"' : '' ?>>
											<?php if ($inscriptosCurso === null || $inscriptosCurso > 0): ?>
												<div class="form-text" id="fecha-curso-ayuda">
													<?= $inscriptosCurso === null ? htmlspecialchars($errorConteoInscriptos, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : 'La fecha no se puede modificar porque el curso tiene inscriptos.' ?>
												</div>
											<?php endif; ?>
										</div>
									</div>

									<div class="row mb-3">
										<label class="col-sm-4 col-form-label">Auditorio</label>
										<div class="col-sm-8">
											<input type="text" class="form-control" name='auditorio_curso' value='<?= $row['auditorio_curso'] ?>'>
										</div>
									</div>
					</form>

									<?php if ($esMaygasPractico): ?>
										<section class="mb-4" aria-labelledby="bandas-horarias-titulo">
											<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
												<h4 class="h5 mb-0" id="bandas-horarias-titulo">Bandas horarias</h4>
												<?php if ($bandasOk && $inscriptosCurso === 0): ?>
													<a class="btn btn-outline-secondary btn-sm" href="curso_practico_nuevo.php?id_curso=<?= (int) $row['id_curso'] ?>">
														Editar horarios y cupos
													</a>
												<?php endif; ?>
											</div>

											<?php if ($flashBandas && is_array($flashBandas)): ?>
												<?php $flashTipo = in_array($flashBandas['type'] ?? '', ['success', 'danger'], true) ? $flashBandas['type'] : 'info'; ?>
												<div class="alert alert-<?= $flashTipo ?>" role="<?= $flashTipo === 'danger' ? 'alert' : 'status' ?>" aria-live="polite">
													<?= htmlspecialchars((string) ($flashBandas['message'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
												</div>
											<?php endif; ?>

											<?php if (!$bandasOk): ?>
												<div class="alert alert-danger" role="alert">
													<?= htmlspecialchars($errorBandas, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
												</div>
											<?php else: ?>
												<?php if ($inscriptosCurso > 0): ?>
													<div class="alert alert-warning" role="status">
														El curso tiene inscriptos, reservas o personas en lista de espera. No se pueden agregar ni quitar bandas.
													</div>
												<?php else: ?>
													<p class="text-body-secondary">
														Todavía no hay inscriptos. Podés agregar o quitar bandas; los horarios y cupos existentes se editan desde el botón de arriba.
													</p>
												<?php endif; ?>

												<?php if ($bandasHorarias !== []): ?>
													<div class="table-responsive">
														<table class="table table-sm table-striped align-middle mb-3">
															<thead>
																<tr>
																	<th scope="col">Espacio</th>
																	<th scope="col">Horario</th>
																	<th scope="col">Cupo fijado</th>
																	<th scope="col">Cupo vacante</th>
																	<th scope="col"><span class="visually-hidden">Acciones</span></th>
																</tr>
															</thead>
															<tbody>
																<?php foreach ($bandasHorarias as $banda): ?>
																	<tr>
																		<td><?= htmlspecialchars((string) $banda['maygas_espacio_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
																		<td>
																			<?= htmlspecialchars(substr((string) $banda['horario_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
																			a <?= htmlspecialchars(substr((string) $banda['horario_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
																		</td>
																		<td><?= (int) $banda['horario_cupo'] ?></td>
																		<td><?= (int) $banda['cupos_disponibles'] ?></td>
																		<td class="text-end">
																			<button
																				class="btn btn-outline-danger btn-sm"
																				type="submit"
																				form="form-eliminar-banda"
																				name="horario_id"
																				value="<?= (int) $banda['horario_id'] ?>"
																				<?= $inscriptosCurso > 0 ? 'disabled' : '' ?>
																				onclick="return confirm('¿Quitar esta banda horaria del curso?')">
																				Quitar
																			</button>
																		</td>
																	</tr>
																<?php endforeach; ?>
															</tbody>
														</table>
													</div>
												<?php else: ?>
													<p class="text-body-secondary">Este curso todavía no tiene bandas horarias.</p>
												<?php endif; ?>

												<?php if ($inscriptosCurso === 0 && $espaciosMaygas !== []): ?>
													<form id="form-agregar-bandas" class="mt-3" action="curso_actualizar.php?id_curso=<?= (int) $row['id_curso'] ?>" method="post">
														<input type="hidden" name="id_curso" value="<?= (int) $row['id_curso'] ?>">
														<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfBandas, ENT_QUOTES, 'UTF-8') ?>">
														<input type="hidden" name="accion_banda" value="agregar">
														<fieldset>
														<legend class="h6">Agregar una banda horaria</legend>
														<div class="mb-3">
															<label class="form-label" for="espacio-nuevas-bandas">Espacio</label>
															<select class="form-control" id="espacio-nuevas-bandas" name="espacio_id" required>
																<?php foreach ($espaciosMaygas as $espacio): ?>
																	<option value="<?= (int) $espacio['maygas_espacio_id'] ?>">
																		<?= htmlspecialchars((string) $espacio['maygas_espacio_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
																		<?= !empty($espacio['maygas_espacio_direccion']) ? ' — ' . htmlspecialchars((string) $espacio['maygas_espacio_direccion'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '' ?>
																	</option>
																<?php endforeach; ?>
															</select>
														</div>

														<div class="row g-2 align-items-end mb-3">
															<div class="col-sm-4">
																<label class="form-label" for="banda-inicio">Inicio</label>
																<input class="form-control" id="banda-inicio" type="time" name="horario_inicio[]" required>
															</div>
															<div class="col-sm-4">
																<label class="form-label" for="banda-fin">Fin</label>
																<input class="form-control" id="banda-fin" type="time" name="horario_fin[]" required>
															</div>
															<div class="col-sm-4">
																<label class="form-label" for="banda-cupo">Cupo</label>
																<input class="form-control" id="banda-cupo" type="number" min="1" step="1" name="horario_cupo[]" required>
															</div>
														</div>
														<button class="btn btn-success" type="submit">Agregar banda horaria</button>
														</fieldset>
													</form>
												<?php elseif ($inscriptosCurso === 0): ?>
													<div class="alert alert-info mt-3" role="status">
														No hay espacios disponibles para asignar. <a href="curso_practico_nuevo.php?id_curso=<?= (int) $row['id_curso'] ?>">Crear un espacio y configurar bandas</a>.
													</div>
												<?php endif; ?>
											<?php endif; ?>
										</section>
									<?php endif; ?>

									<div class="row d-flex justify-content-center">
										<div class="col-md-6">
											<button class="g-recaptcha btn btn-success m-4" type="submit" form="form"
												data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
												data-callback='onSubmit'
												data-action='submit'>
												Modificar curso
											</button>
										</div>


				</div>
			</div>
		</div>



</body>
<script>
	function onSubmit(token) {
		document.getElementById("form").submit();
	}
</script>

</html>