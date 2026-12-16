<?php
include('inc_login_tope.php');
?>
<!DOCTYPE html public>
<html lang="es">

<head>
	<meta name="author" content="Ximena May">
	<title>MATRICULAS</title>
	<meta charset="utf-8" />
	<?php
	include('inc_head.php');
	?>

</head>


<body>
	<?php
	include('inc_header.php');
    include 'datos.php';
	?>
	<div class="container">
		<section>
			<?php
			//busca matriculados con matrículas a revisar
			// 2024 revision de matrículas

			$sql = "SELECT 
					m.documento,
					LOWER(c.nombre) AS nombre,
					UPPER(c.apellido) AS apellido,
					c.id,
                    m.matricula_aprobada
					FROM fusiogas_matriculas_revisar m
						LEFT JOIN fusiogas_capacitacion c
						ON m.documento = c.dni
                    ORDER BY documento
";

			$result_rs = $conn->query($sql);

			if ($result_rs->num_rows > 0) {
			?>
				<article class="col-auto m-5">
					<h3>Inscriptos y matrículas</h3>
					<table class="table table-striped" id='listado1' align='center' border='1' cellpadding='2' cellspacing='0' width='90%'>
						<tr id='titulos' align="center">
							<td>Apellido</td>
							<td>Nombre</td>
							<td>DNI</td>
                            <td>APROBADA</td>
							<td></td>
						</tr>
						<?php

						while ($row = $result_rs->fetch_assoc()) {
							if ($row['documento']) {
                                if (!$row['matricula_aprobada']) {
                                    $pendiente = "table-warning";
                                }

						?>
								<tr class="<?= $pendiente; ?>">
									<td><?= $row['apellido'] ?></td>
									<td><?= $row['nombre'] ?></td>
									<td><?php echo ucwords($row['documento']); ?></td>
                                    <td><?php 
                                        if ($row['matricula_aprobada']) {
                                            echo "SI";
                                        }else{
                                            echo "Pendiente";
                                        }

                                    ?></td>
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
            $conn->close();
			?>
		</section>
	</div>

</body>

</html>