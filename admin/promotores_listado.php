<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>Listado de promotores</title>
	<meta charset="UTF-8" />
	<?php
	include('inc_head.php');
	?>

</head>


<body>
	<?php
	include('inc_header.php');
	?>
	<div class="container">
		<section class="p-2">
			<h3>Promotores / Usuarios registrados</h3>
			<div class="row justify-content-end">
				<div class="col-6 bg-light p-3 m-3 border">
					<h5>La función asignada determinará los permisos dentro del sistema. Administrador - Vendedor - Taller. </h5>
				</div>
			</div>
			<table class="table table-striped table-hover">
				<tr class='titulos'>
					<td colspan='6' align='right'><a class="btn btn-secondary btn-sm text-white" href="promotores_nuevo.php"><strong>+</strong> agregar promotor</a></td>
				</tr>
				<tr class='titulos'>
					<td>Apellido</td>
					<td>Nombre</td>
					<td>DNI</td>
					<td>Zona</td>
					<td colspan="2">Función</td>

				</tr>

				<?php
				include('datos.php');
				//
				$rs = "SELECT id, LOWER(nombre) AS nombre, usuario, clave, LOWER(zona) AS zona, UPPER(funcion) AS funcion
FROM fusiogas_promotores
ORDER BY funcion, nombre
";

				$result_rs = $conn->query($rs);

				if ($result_rs->num_rows > 0) {
					while ($row = $result_rs->fetch_assoc()) {
				?>
						<tr>
							<td> <?= strtoupper($row['usuario']) . "</td><td>" . ucwords($row['nombre']) . " </td><td align='center'>" . $row['clave'] . "</td><td align='center'>" . ucwords($row['zona']) . "</td><td align='center'>" . $row['funcion']; ?>
							</td>
							<td><a class="btn btn-success btn-sm text-white" href='promotores_promotor.php?id=<?= $row['id'] ?>'>ver</a></td>
							<!-- <td><a class="btn btn-danger btn-sm text-white" href='promotores_eliminar.php?id=<?= $row['id'] ?>' id='eliminar'>eliminar</a></td> -->
						</tr>

				<?php
					}
				}

				$conn->close();

				?>

			</table>
		</section>
	</div>
</body>

</html>