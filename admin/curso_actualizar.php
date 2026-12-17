<?php
ob_start();
include_once 'inc_login_tope.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_estado'])) {
	include('datos.php');
	require_once __DIR__ . '/php/maygas.php';

	$courseId = filter_var($_POST['id_curso'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if ($courseId === false) {
		http_response_code(400);
		ob_end_clean();
		exit('El curso indicado no es válido.');
	}

	try {
		if (!maygas_csrf_valido($_POST['csrf_token'] ?? null)) {
			throw new InvalidArgumentException('La sesión del formulario venció. Actualizá la página e intentá nuevamente.');
		}
		$estado = $_POST['curso_activo'] ?? null;
		if ($_POST['accion_estado'] !== 'actualizar' || !in_array($estado, ['0', '1'], true)) {
			throw new InvalidArgumentException('El estado indicado no es válido.');
		}
		curso_establecer_estado($conn, (int) $courseId, (int) $estado);
		$_SESSION['curso_estado_flash'] = [
			'type' => 'success',
			'message' => $estado === '1'
				? 'El curso está activo.'
				: 'El curso está inactivo. Los alumnos que ya estaban inscriptos siguen inscriptos en este curso.',
		];
	} catch (InvalidArgumentException $exception) {
		$_SESSION['curso_estado_flash'] = [
			'type' => 'danger',
			'message' => $exception->getMessage(),
		];
	} catch (mysqli_sql_exception | RuntimeException $exception) {
		maygas_log($exception->getMessage());
		$_SESSION['curso_estado_flash'] = [
			'type' => 'danger',
			'message' => 'No se pudo cambiar el estado del curso. Intentá nuevamente.',
		];
	}

	ob_end_clean();
	header('Location: curso_actualizar.php?id_curso=' . (int) $courseId);
	exit;
}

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
		$flashEstado = $_SESSION['curso_estado_flash'] ?? null;
		unset($_SESSION['curso_estado_flash']);
		$estadoCurso = null;
		$errorEstado = '';
		$csrfEstado = '';
		$csrfBandas = '';
		try {
			$estadoCurso = curso_obtener_estado($conn, (int) $row['id_curso']);
			$csrfEstado = maygas_csrf_token();
		} catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
			maygas_log($e->getMessage());
			$errorEstado = 'No se pudo cargar el estado del curso. Verificá que la base de datos tenga la columna curso_activo.';
		}
		try {
			$inscriptosCurso = curso_contar_inscriptos($conn, $row);
		} catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
			maygas_log($e->getMessage());
			$errorConteoInscriptos = 'No se pudo verificar si el curso tiene inscriptos; la edición de datos generales y bandas existentes queda bloqueada.';
		}
		$camposBloqueados = $inscriptosCurso === null || $inscriptosCurso > 0;
		$disabledAttr = $camposBloqueados ? 'disabled' : '';
		if ($esMaygasPractico) {
			try {
				$bandasHorarias = maygas_listar_horarios_curso($conn, (int) $row['id_curso']);
				$espaciosMaygas = maygas_listar_espacios($conn);
				$csrfBandas = maygas_csrf_token();
				$bandasOk = true;
			} catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
				maygas_log($e->getMessage());
				$errorBandas = 'No se pudieron cargar las bandas; la edición queda bloqueada.';
			}
		}
	?>

		<div class="container">
			<div class="row bg-white d-flex justify-content-center">
				<div class="col-12 p-3">

					<h3 class="my-3">Editar curso</h3>

					<?php if (is_array($flashEstado)): ?>
						<?php $tipoEstado = ($flashEstado['type'] ?? '') === 'success' ? 'success' : 'danger'; ?>
						<div class="alert alert-<?= $tipoEstado ?>" role="<?= $tipoEstado === 'danger' ? 'alert' : 'status' ?>">
							<?= htmlspecialchars((string) ($flashEstado['message'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
						</div>
					<?php endif; ?>

					<?php if ($estadoCurso !== null): ?>
						<form id="form-estado-curso" class="mb-3" action="curso_actualizar.php?id_curso=<?= (int) $row['id_curso'] ?>" method="post">
							<input type="hidden" name="id_curso" value="<?= (int) $row['id_curso'] ?>">
							<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfEstado, ENT_QUOTES, 'UTF-8') ?>">
							<input type="hidden" name="accion_estado" value="actualizar">
							<span class="me-2">Estado del curso:</span>
							<button class="btn <?= $estadoCurso === 1 ? 'btn-success' : 'btn-secondary' ?>" type="submit"
								name="curso_activo" value="<?= $estadoCurso === 1 ? '0' : '1' ?>"
								role="switch" aria-label="Curso activo" aria-checked="<?= $estadoCurso === 1 ? 'true' : 'false' ?>">
								<?= $estadoCurso === 1 ? 'ON - Activo' : 'OFF - Inactivo' ?>
							</button>
							<div class="form-text">El estado se guarda inmediatamente y la página se recarga.</div>
						</form>
					<?php else: ?>
						<div class="alert alert-danger" role="alert">
							<?= htmlspecialchars($errorEstado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
						</div>
					<?php endif; ?>

					<?php if ($camposBloqueados): ?>
						<div class="alert alert-warning" role="status">
							<?= $inscriptosCurso === null
								? htmlspecialchars($errorConteoInscriptos, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
								: 'Este curso tiene inscriptos, por eso los datos generales (promotor, provincia, tipo, formato, fecha y auditorio) no se pueden modificar. Solo se pueden actualizar mientras no haya inscriptos.' ?>
						</div>
					<?php endif; ?>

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
										<select class="form-control" name="promotor_curso" id="promotor_curso" <?= $disabledAttr ?>>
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
										<select class="form-control" name="provincia_curso" id="provincia_curso" <?= $disabledAttr ?>>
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
											<input class="form-check-input" type="radio" name="curso_tipo" value="virtual" <?= $disabledAttr ?> <?php if ($row['curso_tipo'] == 'virtual') {
																																echo "checked";
																															} ?>>
											<label class="form-check-label">
												virtual
											</label>
											<br>
											<input class="form-check-input" type="radio" name="curso_tipo" value="presencial" <?= $disabledAttr ?> <?php if ($row['curso_tipo'] == 'presencial') {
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
													<input class="form-check-input" type="radio" name="curso_formato" id="curso_formato_practico" value="practico" <?= $disabledAttr ?> <?= $curso_formato === 'practico' ? 'checked' : '' ?>>
													<label class="form-check-label" for="curso_formato_practico">Práctico</label>
												</div>
												<div class="form-check">
													<input class="form-check-input" type="radio" name="curso_formato" id="curso_formato_teorico" value="teorico" <?= $disabledAttr ?> <?= $curso_formato === 'teorico' ? 'checked' : '' ?>>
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
											<input type="text" class="form-control" name='auditorio_curso' value='<?= $row['auditorio_curso'] ?>' <?= $disabledAttr ?>>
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
												<button class="btn btn-outline-primary" type="button" disabled>Sumar otra banda horaria</button>
											<?php else: ?>
												<?php if ($inscriptosCurso > 0): ?>
													<div class="alert alert-warning" role="status">
														El curso tiene inscriptos, reservas o personas en lista de espera. Podés agregar bandas, pero no modificar ni quitar las existentes.
													</div>
												<?php elseif ($inscriptosCurso === null): ?>
													<div class="alert alert-warning" role="status">
														No se pudo verificar si hay inscriptos. Podés agregar bandas, pero no modificar ni quitar las existentes.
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
																				<?= $inscriptosCurso !== 0 ? 'disabled' : '' ?>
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

												<?php if ($espaciosMaygas !== []): ?>
													<form id="form-agregar-bandas" class="mt-3" action="curso_actualizar.php?id_curso=<?= (int) $row['id_curso'] ?>" method="post">
														<input type="hidden" name="id_curso" value="<?= (int) $row['id_curso'] ?>">
														<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfBandas, ENT_QUOTES, 'UTF-8') ?>">
														<input type="hidden" name="accion_banda" value="agregar">
														<fieldset>
														<legend class="h6">Agregar bandas horarias</legend>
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

														<div id="bandas-nuevas" data-max-franjas="<?= MAYGAS_MAX_FRANJAS ?>">
															<div class="banda-nueva row g-2 align-items-end mb-3">
																<div class="col-sm-4">
																	<label class="form-label" for="banda-inicio-0">Inicio</label>
																	<input class="form-control" id="banda-inicio-0" type="time" name="horario_inicio[]" required>
																</div>
																<div class="col-sm-4">
																	<label class="form-label" for="banda-fin-0">Fin</label>
																	<input class="form-control" id="banda-fin-0" type="time" name="horario_fin[]" required>
																</div>
																<div class="col-sm-3">
																	<label class="form-label" for="banda-cupo-0">Cupo</label>
																	<input class="form-control" id="banda-cupo-0" type="number" min="1" step="1" name="horario_cupo[]" required>
																</div>
																<div class="col-sm-1">
																	<button class="btn btn-outline-danger btn-sm quitar-banda" type="button" aria-label="Quitar esta banda horaria" title="Quitar banda">
																		&times;
																	</button>
																</div>
															</div>
														</div>
														<template id="plantilla-banda-horaria">
															<div class="banda-nueva row g-2 align-items-end mb-3">
																<div class="col-sm-4">
																	<label class="form-label" for="banda-inicio-plantilla">Inicio</label>
																	<input class="form-control" id="banda-inicio-plantilla" type="time" name="horario_inicio[]" required>
																</div>
																<div class="col-sm-4">
																	<label class="form-label" for="banda-fin-plantilla">Fin</label>
																	<input class="form-control" id="banda-fin-plantilla" type="time" name="horario_fin[]" required>
																</div>
																<div class="col-sm-3">
																	<label class="form-label" for="banda-cupo-plantilla">Cupo</label>
																	<input class="form-control" id="banda-cupo-plantilla" type="number" min="1" step="1" name="horario_cupo[]" required>
																</div>
																<div class="col-sm-1">
																	<button class="btn btn-outline-danger btn-sm quitar-banda" type="button" aria-label="Quitar esta banda horaria" title="Quitar banda">
																		&times;
																	</button>
																</div>
															</div>
														</template>
														<div class="d-flex flex-wrap gap-2">
															<button class="btn btn-outline-primary" id="agregar-banda" type="button">Sumar otra banda horaria</button>
															<button class="btn btn-success" type="submit">Guardar bandas horarias</button>
														</div>
														</fieldset>
													</form>
												<?php else: ?>
													<div class="alert alert-info mt-3" role="status">
														No hay espacios activos disponibles para asignar.
														<?php if ($inscriptosCurso === 0): ?>
															<a href="curso_practico_nuevo.php?id_curso=<?= (int) $row['id_curso'] ?>">Crear un espacio y configurar bandas</a>.
														<?php endif; ?>
													</div>
													<button class="btn btn-outline-primary" type="button" disabled>Sumar otra banda horaria</button>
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
		const form = document.getElementById('form');
		const bandsForm = document.getElementById('form-agregar-bandas');
		if (!form.reportValidity()) {
			return;
		}

		form.querySelectorAll('[data-banda-pendiente]').forEach((input) => input.remove());
		if (bandsForm) {
			const bandInputs = bandsForm.querySelectorAll('input[name="horario_inicio[]"], input[name="horario_fin[]"], input[name="horario_cupo[]"]');
			const hasPendingBands = Array.from(bandInputs).some((input) => input.value !== '');
			if (hasPendingBands) {
				if (!bandsForm.reportValidity()) {
					return;
				}
				const addHidden = (name, value) => {
					const input = document.createElement('input');
					input.type = 'hidden';
					input.name = name;
					input.value = value;
					input.dataset.bandaPendiente = '1';
					form.appendChild(input);
				};
				addHidden('agregar_bandas', '1');
				addHidden('csrf_bandas', bandsForm.elements.csrf_token.value);
				addHidden('espacio_id', bandsForm.elements.espacio_id.value);
				bandInputs.forEach((input) => addHidden(input.name, input.value));
			}
		}
		form.submit();
	}

	const bandsContainer = document.getElementById('bandas-nuevas');
	const addBandButton = document.getElementById('agregar-banda');
	const bandTemplate = document.getElementById('plantilla-banda-horaria');
	let nextBandIndex = 1;

	function updateBandButtons() {
		if (!bandsContainer || !addBandButton) {
			return;
		}

		const bands = bandsContainer.querySelectorAll('.banda-nueva');
		const maxBands = Number(bandsContainer.dataset.maxFranjas);
		bandsContainer.querySelectorAll('.quitar-banda').forEach((button) => {
			button.disabled = bands.length === 1;
		});
		addBandButton.disabled = bands.length >= maxBands;
	}

	if (bandsContainer && addBandButton && bandTemplate) {
		addBandButton.addEventListener('click', () => {
			const maxBands = Number(bandsContainer.dataset.maxFranjas);
			if (bandsContainer.querySelectorAll('.banda-nueva').length >= maxBands) {
				return;
			}

			const band = bandTemplate.content.firstElementChild.cloneNode(true);
			const index = nextBandIndex++;
			[
				['inicio', 'horario_inicio'],
				['fin', 'horario_fin'],
				['cupo', 'horario_cupo'],
			].forEach(([field, name]) => {
				const input = band.querySelector(`input[name="${name}[]"]`);
				const label = band.querySelector(`label[for="banda-${field}-plantilla"]`);
				input.id = `banda-${field}-${index}`;
				label.htmlFor = input.id;
			});
			bandsContainer.appendChild(band);
			updateBandButtons();
		});

		bandsContainer.addEventListener('click', (event) => {
			const button = event.target.closest('.quitar-banda');
			if (button && bandsContainer.querySelectorAll('.banda-nueva').length > 1) {
				button.closest('.banda-nueva').remove();
				updateBandButtons();
			}
		});
		updateBandButtons();
	}

	const stateForm = document.getElementById('form-estado-curso');
	const courseForm = document.getElementById('form');
	if (stateForm && courseForm) {
		const generalFields = ['promotor_curso', 'provincia_curso', 'fecha_curso', 'auditorio_curso', 'curso_tipo', 'curso_formato'];
		const generalValues = () => {
			const data = new FormData(courseForm);
			return JSON.stringify(generalFields.map((name) => data.getAll(name)));
		};
		const initialGeneralValues = generalValues();
		stateForm.addEventListener('submit', (event) => {
			const pendingBands = bandsContainer && Array.from(bandsContainer.querySelectorAll('input')).some((input) => input.value !== '');
			if ((generalValues() !== initialGeneralValues || pendingBands)
				&& !confirm('Al cambiar el estado se perderán los cambios sin guardar. ¿Continuar?')) {
				event.preventDefault();
			}
		});
	}
</script>

</html>