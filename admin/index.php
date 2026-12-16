<?php
include('inc_login_tope.php');
?>
<!DOCTYPE html public>
<html lang="es">

<head>
	<meta name="author" content="Ximena May">
	<title>PANEL DE CONTROL</title>
	<meta charset="utf-8" />
	<?php
	include('inc_head.php');
	?>

</head>


<body>
	<?php
	include('inc_header.php')
	?>
	<div class="container">
		<section class="row justify-content-center">
			<article class="col-auto m-5">
				<h3>Últimos inscriptos</h3>
				<table class="table table-striped" id='listado1' align='center' border='1' cellpadding='2' cellspacing='0' width='90%'>
					<tr id='titulos'>
						<td>Apellido</td>
						<td>Nombre</td>
						<td>DNI</td>
						<td>Tipo</td>
						<td colspan="2">Fecha de inscripción</td>
					</tr>
					<?php
					include_once('datos.php');

					$rs = "SELECT id,
					LOWER(nombre) AS nombre,
					UPPER(apellido) AS apellido,
					dni,
					DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
					matriculado
					FROM fusiogas_capacitacion
					ORDER BY id
					DESC LIMIT 10 ";

					$result_rs = $conn->query($rs);

					if ($result_rs->num_rows > 0) {
						while ($row = $result_rs->fetch_assoc()) {

					?>
							<tr>
								<td>
									<?php
									echo $row['apellido'] . "</td><td>" . ucwords($row['nombre']) . " </td><td align='center'>" . $row['dni'] . "</td><td>";
									if ($row['matriculado'] == 'si') {
										echo "<span id='icon-matriculado'></span> matriculado";
									} else {
										echo "<span id='icon-nomatriculado'></span> no matriculado";
									};
									echo "</td><td align='center'>" . $row['fecha_inscripcion']
									?>
								</td>
								<td><a class="btn btn-secondary" href="inscripto_ficha.php?id=<?= $row['id'] ?>">ver</a></td>
							</tr>


					<?php
						}
					} else {
						echo "Error: " . $rs . "<br>" . $conn->error;
					}

					?>
				</table>
			</article>
			<!-- matriculas para revisar -->
			<?php
			//busca matriculados con matrículas a revisar
			// 2024 revision de matrículas

			$sql = "SELECT 
					m.documento,
					m.id_inscripto,
					LOWER(c.nombre) AS nombre,
					UPPER(c.apellido) AS apellido,
					c.id
					FROM fusiogas_matriculas_revisar m
						LEFT JOIN fusiogas_capacitacion c
						ON m.documento = c.dni
					WHERE matricula_aprobada = false 
					ORDER BY m.id_matricula DESC";

			$result_rs = $conn->query($sql);

			if ($result_rs->num_rows > 0) {
			?>
				<article class="col-auto m-5">
					<h3>Inscriptos con matrículas a revisar</h3>
					<table class="table table-striped" id='listado1' align='center' border='1' cellpadding='2' cellspacing='0' width='90%'>
						<tr id='titulos' align="center">
							<td>Apellido</td>
							<td>Nombre</td>
							<td>DNI</td>
							<td></td>
						</tr>
						<?php

						while ($row = $result_rs->fetch_assoc()) {
							if ($row['documento']) {

						?>
								<tr>
									<td><?= $row['id_inscripto']." ".$row['apellido'] ?></td>
									<td><?= ucwords($row['nombre']); ?></td>
									<td><?php echo ucwords($row['documento']); ?></td>
									<td align="left"><a class="btn btn-secondary" href="inscripto_ficha.php?id=<?= $row['id'] ?>">ver</a></td>
								</tr>
								<tr>
							<?php
							}
						}
							?>
					</table>
				</article>
			<?php
			}
			?>
			<!-- fin matriculas para revisar -->
		</section>
	</div>

</body>

</html>