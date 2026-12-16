<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>Listado de cursos</title>
	<meta charset="UTF-8" />
	<?php
	include('inc_head.php');
	?>
</head>

<body>
	<?php
	include('inc_header.php');

	$tipo = isset($_GET['tipo']) && is_string($_GET['tipo']) ? $_GET['tipo'] : '';
	$pagina = isset($_GET['pagina']) ? filter_var($_GET['pagina'], FILTER_VALIDATE_INT) : 1;
	$porPagina = 50;

	if ($pagina === false || $pagina < 1) {
		$pagina = 1;
	}

	if ($tipo == 'virtual') {
		$tipoTitulo = "Cursos virtuales";
		$condicion = "WHERE curso_tipo LIKE 'virtual' ";
	} elseif ($tipo == 'presencial') {
		$tipoTitulo = "Cursos presenciales";
		$condicion = "WHERE curso_tipo LIKE 'presencial' ";
	}
	elseif ($tipo == 'fusiogas') {
		$tipoTitulo = "Cursos Fusiogas";
		$condicion = "WHERE curso_marca LIKE 'fusiogas' ";
	}elseif ($tipo == 'maygas') {
		$tipoTitulo = "Cursos Maygas";
		$condicion = "WHERE curso_marca LIKE 'maygas' ";
	}else {
		$tipoTitulo = "Todos los cursos";
		$condicion = "";
	}
	?>
	<div class="container">
		<section class="p-2 row">
			<h3><?= $tipoTitulo ?></h3>
			<table class="table table-striped table-sm small">
				<tr class="titulos">
					<td colspan="11" align="right"><a class="btn btn-secondary text-white" href="curso_nuevo.php"><strong>+</strong> agregar curso</a></td>
				</tr>
				<tr class="titulos">
					<th>Nombre</th>
					<th>Orador</th>
					<th>Provincia</th>
					<th>Fecha</th>
					<th>Auditorio</th>
					<th>Marca</th>
					<th>Tipo</th>
					<th>Formato</th>
					<th colspan="3"></th>
				</tr>

				<?php
				include_once ("datos.php");

				$countQuery = "SELECT COUNT(*) AS total FROM fusiogas_cursos $condicion";
				$countResult = $conn->query($countQuery);
				$countRow = $countResult->fetch_assoc();
				$totalCursos = (int) $countRow['total'];
				$totalPaginas = max(1, (int) ceil($totalCursos / $porPagina));
				$pagina = min($pagina, $totalPaginas);
				$offset = ($pagina - 1) * $porPagina;

				$query = "SELECT 
				id_curso, 
				nombre_curso,
				nombre_curso_maygas,
				LOWER(promotor_curso) AS promotor_curso, 
				provincia_curso,
				EXTRACT(YEAR FROM fecha_curso) AS ano_fecha_curso,
				auditorio_curso, 
				DATE_FORMAT(fecha_curso, '%d-%m-%y') AS fecha_castellano, 
				curso_tipo,
				curso_formato,
				curso_marca
				FROM fusiogas_cursos
				$condicion
				ORDER BY fecha_curso DESC, id_curso DESC
				LIMIT $porPagina OFFSET $offset
				";

				$result_rs = $conn->query($query);

				if ($result_rs->num_rows > 0) {
					while ($row = $result_rs->fetch_assoc()) {
						echo "<tr>";

						//muestra el nombre del curso que corresponde
						if ($row['curso_marca'] == "fusiogas") {
							echo "<td nowrap><p class='text'>" . substr($row['ano_fecha_curso'], -2) . "-" . number_pad($row['nombre_curso'], 4) . "</p></td>";
						}else{
							echo "<td nowrap><p class='text'>" . substr($row['ano_fecha_curso'], -2) . "-" . number_pad($row['nombre_curso_maygas'], 4) . "</p></td>";
						}
						
						echo "<td><p>" . ucwords($row['promotor_curso']) . "</p></td><td><p class='text'>" . $row['provincia_curso'] . "</p></td><td nowrap><p>" . $row['fecha_castellano'] . "</p></td>";
						echo "<td><p>" . $row['auditorio_curso'] . "</p></td>";
						echo "<td><p>" . $row['curso_marca'] . "</p></td>";
						echo "<td><p class='text-center'>" . $row['curso_tipo'] . "</p></td>";
						echo "<td><p class='text-center'>" . $row['curso_formato'] . "</p></td>";

						echo "<td><a class='btn btn-sm btn-secondary text-white'  href='curso.php?id_curso=" . $row['id_curso'] . "''>ver</a></td>";
						echo "<td><a class='btn btn-sm btn-secondary text-white'  href='curso_actualizar.php?id_curso=" . $row['id_curso'] . "''>editar</a></td><td><a class='btn btn-sm btn-secondary text-white' href='curso_eliminar.php?id_curso=" . $row['id_curso'] . "'>borrar</a></td></tr>";
					}
				}
				?>
			</table>
			<?php if ($totalCursos > 0) { ?>
				<p class="text-center small">Mostrando <?= $offset + 1 ?> a <?= min($offset + $porPagina, $totalCursos) ?> de <?= $totalCursos ?> cursos</p>
			<?php } ?>
			<?php if ($totalPaginas > 1) {
				$primeraPagina = max(1, $pagina - 2);
				$ultimaPagina = min($totalPaginas, $primeraPagina + 4);
				$primeraPagina = max(1, $ultimaPagina - 4);
				$urlAnterior = '?' . http_build_query(array('tipo' => $tipo, 'pagina' => max(1, $pagina - 1)));
				$urlSiguiente = '?' . http_build_query(array('tipo' => $tipo, 'pagina' => min($totalPaginas, $pagina + 1)));
			?>
				<nav aria-label="Paginación de cursos">
					<ul class="pagination justify-content-center">
						<li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
							<a class="page-link" href="<?= htmlspecialchars($urlAnterior, ENT_QUOTES, 'UTF-8') ?>" aria-label="Anterior" <?= $pagina <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Anterior</a>
						</li>
						<?php for ($numeroPagina = $primeraPagina; $numeroPagina <= $ultimaPagina; $numeroPagina++) {
							$urlPagina = '?' . http_build_query(array('tipo' => $tipo, 'pagina' => $numeroPagina));
						?>
							<li class="page-item <?= $numeroPagina === $pagina ? 'active' : '' ?>">
								<a class="page-link" href="<?= htmlspecialchars($urlPagina, ENT_QUOTES, 'UTF-8') ?>" <?= $numeroPagina === $pagina ? 'aria-current="page"' : '' ?>><?= $numeroPagina ?></a>
							</li>
						<?php } ?>
						<li class="page-item <?= $pagina >= $totalPaginas ? 'disabled' : '' ?>">
							<a class="page-link" href="<?= htmlspecialchars($urlSiguiente, ENT_QUOTES, 'UTF-8') ?>" aria-label="Siguiente" <?= $pagina >= $totalPaginas ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Siguiente</a>
						</li>
					</ul>
				</nav>
			<?php } ?>
		</section>
	</div>
</body>
</html>