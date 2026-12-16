<?php include('login_tope.php'); ?>
<!DOCTYPE html public>
<html lang="es">

<head>
	<title> </title>
	<meta charset="utf-8" />
	<?php
	include('inc_head.php');
	?>

</head>

<body>
	<?php
	include('inc_header.php');

	$gettipo = $_GET['tipo'];
	if ($tipo == 'si') {
		$titulo = 'Pre inscriptos Matriculados';
		$tipo = 'si';
	} else {
		$titulo = 'Pre inscriptos NO Matriculados';
		$tipo = 'no';
	}
	?>
	<div class="container">
		<section class="p-2">
			<h3><span id='icon-nomatriculado'></span> <?php echo $titulo; ?> <span id='icon-nomatriculado'></span></h3>

			<div class="row justify-content-center my-5">
				<div class="col mx-auto text-center">
					<?php
					include('datos.php');

					$links = range('a', 'z');

					// produce the links
					//echo "Seleccionar letra: ";
					foreach ($links as $value) {
						echo "<a class='btn btn-secondary btn-sm' href = '?search=$value'>" . strtoupper($value) . "</a> ";
					}
					?>
				</div>
			</div>
			<?php

			// condition and validate the search value
			$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
			if (!in_array($search, $links)) {
				// supplied search term is not an expected value
				$search = '';
			}

			// use the search value
			if (empty($search)) {
				// nothing selected
				//echo "Seleccionar letra.<br>";
				$query = "SELECT id, nombre, UPPER(apellido) AS apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion, orden
							FROM fusiogas_capacitacion
							WHERE matriculado LIKE '$tipo'
							ORDER BY apellido";
			} else {
				// perform the search
				//echo "You searched for $search.<br>";
				if ($search == '0-9') {
					// special handling for a 0-9 leading wild-card search
					$query = "SELECT id, nombre, UPPER(apellido) AS apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion, orden
				FROM  fusiogas_capacitacion
				WHERE  apellido REGEXP '^[0-9]'
				AND matriculado LIKE '$tipo'
				ORDER BY apellido";
				} else {
					$query = "SELECT id, nombre, UPPER(apellido) AS apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion, orden
				FROM  fusiogas_capacitacion
				WHERE  apellido LIKE  '$search%'
				AND matriculado LIKE '$tipo'
				ORDER BY apellido";
				}
			?>
				<table class="table table-success table-striped">
					<tr>
						<td>Apellido</td>
						<td>Nombre</td>
						<td>DNI</td>
						<td>Nro de orden</td>
						<td>Fecha de inscripci&oacute;n</td>
					</tr>
					<?php
					$result_query = $conn->query($query);

					if ($result_query->num_rows > 0) {
						while ($row = $result_query->fetch_assoc()) {
					?>

							<tr>
								<td> <?php echo $row['apellido'] . "</td><td>" . ucwords($row['nombre']) . " </td><td align='center'>" . $row['dni'] . "</td><td align='center'>" . $row['orden'] . "</td><td align='center'>" . $row['fecha_inscripcion']; ?>
								</td>
								<td><a class="btn btn-secondary btn-sm" href="inscripto_ficha.php?id=<?= $row['id'] ?>">ver</a></td>
							</tr>

				<?php
						} //fin while

					} //fin if
				} //fin else
				?>



				<?php

				$conn->close();
				?>
				</table>
		</section>
	</div>
</body>

</html>