<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>Inscripto: ficha</title>
	<meta charset="utf-8" />
	<?php
	include('inc_head.php');
	?>
</head>

<body>
	<?php
	include('inc_header.php');
	include('datos.php');
	$matricula = false;
	function number_pad($number, $n)
	{
		return str_pad((int) $number, $n, "0", STR_PAD_LEFT);
	};


	//modificacion por globals OFF
	$id = $_REQUEST['id'];

	$query = "SELECT
		i.id,
		LOWER(i.nombre) AS nombre,
		UPPER(i.apellido) AS apellido,
		i.dni,
		i.foto,
		DATE_FORMAT(i.nacimiento,'%d-%m-%Y') AS nacimiento, DATE_FORMAT(i.fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
		i.prefijo_telefono,
		i.telefono,
		i.prefijo_celular,
		i.celular,
		LOWER(i.mail) AS mail,
		i.matriculado,
		i.matricula,
		i.categoria,
		i.cat_otorgada,
		i.capacitacion,
		i.termofusiona,
		i.calle,
		i.nro,
		i.lote,
		i.piso,
		i.departamento,
		i.localidad,
		i.cp,
		i.provincia,
		i.asistio,
		DATE_FORMAT(i.fecha_curso, '%d/%m/%Y') AS fecha_curso,
		i.curso,
		i.orden,
		i.contacto_alta,
		i.contacto_credencial,
		i.observaciones,
		i.contacto_forma,
		DATE_FORMAT(i.contacto_fecha,'%d/%m/%Y') AS contacto_fecha, i.contacto_estado,
		i.contacto_modificado,
		i.cupon,
		i.cupon_comercio,
		i.curso_calificacion,
		i.contacto_credencial_imp,
		c.id_curso,
		c.nombre_curso,
		DATE_FORMAT(c.fecha_curso, '%d-%m-%Y') AS fecha_curso_curso,
		c.nombre_curso,
		c.promotor_curso,
		c.provincia_curso,
		c.auditorio_curso

		FROM fusiogas_capacitacion i
			LEFT JOIN fusiogas_cursos c
			ON i.curso = c.nombre_curso

		WHERE id = $id ";
	$result_query = $conn->query($query);

	if ($result_query->num_rows > 0) {
		$row = $result_query->fetch_assoc();

		$localidad = str_replace("-", " ", $row['localidad']);
		$provincia = str_replace("-", " ", $row['provincia']);
		$curso = $row['curso'];
		$curso = explode('-', $curso);
		$dni = $row['dni'];

	?>
		<div class="container">
			<section class="text-center">
				<article class="mx-auto m-0 p-0">
					<div class="row m-2">
						<ul class="nav navbar-light bg-light justify-content-end rounded-2">
							<li class="nav-item ">
								<a class="nav-link text-black" href="inscripto_actualizar.php?id=<?= $id ?>"> <span id="icon-editar"> </span> EDITAR </a>
							</li>
							<li class="nav-item">
								<a class="nav-link text-black" href="inscripto_eliminar.php?id=<?= $id ?>&documento=<?= $dni; ?>"> <span id='icon-eliminar'></span> ELIMINAR</a>
							</li>
						</ul>
					</div>
					<table class="table">
						<tr>
							<td colspan="4">
								<h3>FICHA <?= $dni; ?></h3>
							</td>

						<tr id='titulos'>
							<td class="table-warning text-center" rowspan="2">
								<?php
								if ($row['foto'] != 'no') {
									echo "<img class='img-thumbnail' src='/fusiogas/admin/img/instaladores/thumbs/thumb_" . $row['foto'] . "' width='150px' alt='Foto de " . $row['nombre'] . "'>";
									echo "<p>archivo de foto: ".$row['foto']."</p>";
								?>
									<a class="btn btn-success btn-sm text-white mt-1" href="../curso/inscripto_cargar_foto.php?dni=<?= $row['dni'] ?>"></span>modificar foto</a>
								<?php
								} else {
								?>


									<i class="fas fa-user fa-3x text-center"></i>
									<a class="btn btn-success btn-sm mt-1 text-white" href="../curso/inscripto_cargar_foto.php?dni=<?= $row['dni'] ?>"></span>Agregar foto</a>
								<?php
								}
								?>
							</td>
							<td class="table-warning" width='32%'>Apellido: <strong><?= $row['apellido'] ?></strong> <br />Nombre: <strong><?= ucwords($row['nombre']); ?></strong></td>
							<td class="table-warning" width='32%' align='center'>
								<?php if ($row['matriculado'] == 'si') {
									echo "<span id='icon-matriculado'></span> MATRICULADO <span id='icon-matriculado'></span><br>" . $row['matricula'] . " (cat: " . $row['categoria'] . " - " . $row['cat_otorgada'] . " )";
								} else {
									echo "<span id='icon-nomatriculado'></span> NO MATRICULADO <span id='icon-nomatriculado'></span>";
								}
								?></td>
							<td class="table-warning" width='32%'>Nro de orden: <?= $row['orden'] ?></td>
						</tr>
						<!-- MATRICULA A REVISAR -->
						<?php revisar_matricula($row['dni'], $conn, $id); ?>
						<!-- FIN MATRICULA A REVISAR -->
						<tr>

							<td>DNI: <?= $row['dni'] ?></td>
							<td>Nacimiento: <?= $row['nacimiento'] ?></td>
							<td align='right' nowrap >Inscripto: <?= $row['fecha_inscripcion'] ?></td>
						</tr>
						<tr>
							<td></td>
							<td><span id="icon-telefono"></span> Teléfono: <?= $row['prefijo_telefono'] . " " . $row['telefono'] ?></td>
							<td><span id="icon-celular"></span> Celular: <?= $row['prefijo_celular'] . " " . $row['celular'] ?></td>
							<td><span id="icon-mail"></span> Mail: <a href='mailto:<?= $row['mail'] ?>'><?= $row['mail'] ?></a></td>
						</tr>
						<tr>
							<td></td>
							<td colspan='2'><span id='icon-direccion'></span> Dirección: <?= $row['calle'] . " " . $row['nro'] . "<br/>" . $row['localidad'] . " (" . $row['cp'] . ")<br/>" . $row['provincia'] ?> </td>
							<td valign='top'>
								<?php
								if (empty($row['lote'])) {
								} else {
									echo "lote: " . $row['lote'];
								};
								if (empty($row['piso'])) {
								} else {
									echo "<br/>piso: " . $row['piso'];
								};
								if (empty($row['departamento'])) {
								} else {
									echo "<br/>departamento: " . $row['departamento'];
								};
								?></td>
						</tr>
						<tr>
							<td colspan='4' height='20px'></td>
						</tr>
						<tr>
							<td></td>
							<td colspan='2'>&iquest;Realiz&oacute; alg&uacute;n curso de capacitaci&oacute;n espec&iacute;fico de tubos y accesorios de acero y polietileno para gas con uniones por termofusi&oacute;n?</td>
							<td><?= $row['capacitacion'] ?></td>
						</tr>
						<tr>
							<td></td>
							<td colspan='2'>&iquest;Es usuario de tubos y accesorios de acero y polietileno para gas con uniones por termofusi&oacute;n?</td>
							<td><?= $row['termofusiona'] ?></td>
						</tr>
						<tr>
							<td colspan='4' height='20px'></td>
						</tr>

						<tr>
							<td colspan='4' bgcolor='white'>Observaciones:<br><br> <?= $row['observaciones'] ?></td>
						</tr>

						<tr>
							<td class="table-warning" colspan='2' align='center'><img src="../img/logo_fusiosgas.png" height="64" width="185"></td>
							<td class="table-warning" align='center' valign='bottom'>
								<h4>DATOS DE CONTACTO</h4>
							</td>
							<td class="table-warning" align='right' valign='bottom'>
								<table width='50%' id='botonera' border='0' cellspacing='2px' cellpadding='2px'>
									<tr align='center'>
										<td><a class="btn btn-success text-white" href="inscripto_contacto_actualizar.php?id=<?= $row['id'] ?>"> <span id="icon-editar"> </span> EDITAR</a></td>
									</tr>
								</table>
							</td>
						</tr>
						<tr>
							<td></td>
							<td colspan='3'>
								<?php echo "Inscripto por: <strong>";
								if (!empty($row['contacto_alta'])) {
									echo $row['contacto_alta'];
								} else {
									echo "se inscribió personalmente";
								};
								echo "</strong>"; ?> </td>
						</tr>
						<tr>
							<td></td>
							<td>Fecha del contacto:
								<?php
								if ($row['contacto_fecha'] == '00/00/0000') {
									echo "Aún no ha sido contactado";
								} else {
									echo $row['contacto_fecha'];
								}
								?></td>
							<td>Forma del contacto: <?= $row['contacto_forma'] ?></td>

							<td>Estado del contacto: <?= $row['contacto_estado'] ?></td>
						</tr>

						<tr>
							<td class="table-primary" colspan="5" align='center' valign='middle'>
								<h4>DATOS DEL CURSO</h4>
							</td>
						</tr>

						<td></td>
						<td>Fecha del curso:
							<?php
							if (empty($row['fecha_curso'])) {
								echo "Aún no fue asignado";
							} else {
								echo $row['fecha_curso'];
							};
							?> </td>
						<td>Asistió a la capacitación:
							<?php
							if ($row['asistio'] == "on") {
								echo "si";
							} else if ($row['asistio'] == "si") {
								echo "si";
							} else if ($row['asistio'] == "off") {
								echo "no";
							} else {
								echo "no";
							}

							if (!empty($row['curso'])) {
								echo "<br>Curso: " . $curso[0];
							}

							?>
						</td>
						<td>
							Credencial entregada:
							<?php
							if ($row['contacto_credencial'] == "on") {
								echo "si";
							} elseif ($row['contacto_credencial'] == "si") {
								echo "si";
							} elseif ($row['contacto_credencial'] == "off") {
								echo "no";
							} else {
								echo "no";
							}
							?>
							<br>
							Credencial re impresa: <?= $row['contacto_credencial_imp']  ?>
						</td>
						</tr>
						<?php
						if ($row['asistio'] == 'on') {
							echo "<tr>
									<td></td>
									<td colspan='3'>Calificaci&oacute;n: " . $row['curso_calificacion'] . "</td>
								</tr>";
						}
						?>
						<tr>
							<td></td>
							<td>Canje&oacute; cup&oacute;n promoción:
								<?php
								if ($row['cupon'] == "on") {
									echo "si";
								} elseif ($row['cupon'] == "si") {
									echo "si";
								} elseif ($row['cupon'] == "off") {
									echo "no";
								} else {
									echo "no";
								}
								?>
							</td>
							<td colspan='2'>Nombre del comercio: <?= $row['cupon_comercio'] ?> </td>
						</tr>

						<tr>
							<td></td>
							<td colspan='3'>CURSO IRAM:
								<?php

								$nombre_curso =  substr($row['fecha_curso_curso'], -2) . "-" . number_pad($row['nombre_curso'], 4) . " " . $row['promotor_curso'] . " " . $row['provincia_curso'] .   " " . $row['fecha_curso_curso'] . " " . $row['auditorio_curso'];

								if ($row["nombre_curso"] == '') {
									$nombre_curso = "Sin curso asignado";
								}
								echo $nombre_curso;

								?>
							</td>
						</tr>
					</table>

				<?php
			}
				?>


				<!-- HERRAMIENTAS -->

				<!-- <div class="container">
	<div class="row">
		<div class="col">
			<h3>HERRAMIENTAS</h3>
			
			<?php
			$rs = "SELECT
			p.herramienta_proceso_id,
            p.herramienta_proceso_usuario,
            p.herramienta_proceso_nro,
            p.herramienta_proceso_instalador,
            p.herramienta_proceso_tipo,
            p.herramienta_proceso_marca,
            p.herramienta_proceso_codigo,
			p.herramienta_proceso_estado,
            p.herramienta_proceso_observaciones_entrega,
            DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,
		    DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
			DATE_FORMAT(p.herramienta_proceso_fecha_taller_entrada,'%d-%m-%y') AS herramienta_proceso_fecha_taller_entrada,
			DATE_FORMAT(p.herramienta_proceso_fecha_taller_salida,'%d-%m-%y') AS herramienta_proceso_fecha_taller_salida,
			p.herramienta_proceso_recambio_inmediato,
			DATE_FORMAT(p.herramienta_proceso_devolucion_fecha,'%d-%m-%y') AS herramienta_proceso_devolucion_fecha,
			p.herramienta_proceso_devolucion_tipo,

            u.id,
            u.nombre,
            UPPER(u.usuario) as usuario,

            c.dni,
            c.id AS instaladorId

            FROM fusiogas_capacitacion c
            

            LEFT JOIN fusiogas_herramientas_procesos p
            ON c.dni =  p.herramienta_proceso_instalador

			LEFT JOIN fusiogas_promotores u
            ON p.herramienta_proceso_usuario = u.id

			WHERE c.dni = '$dni'

			ORDER BY p.herramienta_proceso_id DESC
			";

			$result_rs = $conn->query($rs);

			if ($result_rs->num_rows > 0) {
				echo "<table class='table table-success table-striped'>";

				echo "<tr class='text-center small' >";
				echo "<th>Proceso</th>";
				echo "<th>Resp</th>";
				echo "<th>Tipo</th>";
				echo "<th>Marca</th>";
				echo "<th>Art</th>";
				echo "<th>Entregado</th>";
				echo "<th>Recibido</th>";
				echo "<th>Taller</th>";
				echo "<th>Reparado</th>";
				echo "<th>Devuelto al promotor</th>";
				echo "<th>Estado</th>";

				echo "</tr>";

				while ($row = $result_rs->fetch_assoc()) {

					echo "<tr class='small text-nowrap'>";
					// echo "<td><p>" . $row['herramienta_proceso_id'] . "</p></td>";
					echo "<td><p><a class='btn btn-primary btn-sm' href='/fusiogas/admin/herramientas/herramienta_proceso_ficha.php?herramienta_proceso_id=" . $row['herramienta_proceso_id'] . "' >" . $row['herramienta_proceso_nro'] . "</a></p></td>";
					echo "<td><p><a class='btn btn-outline-secondary btn-sm' href='/fusiogas/admin/promotores_promotor.php?id=" . $row['id'] . "'>" . $row['usuario'] . "</a></p></td>";
					echo "<td><p>" . $row['herramienta_proceso_tipo'] . "</p></td>";
					echo "<td><p>" . $row['herramienta_proceso_marca'] . "</p></td>";
					echo "<td><p>" . $row['herramienta_proceso_codigo'] . "</p></td>";
					echo "<td><p>" . $row['herramienta_proceso_fecha_entrega'] . "</p></td>";

					//si no se recambia en el momento
					if ($row['herramienta_proceso_recambio_inmediato'] == 'no') {
						echo "<td><p>" . $row['herramienta_proceso_fecha_recepcion'] . "</p></td>";
						echo "<td><p>" . $row['herramienta_proceso_fecha_taller_entrada'] . "</p></td>";
						echo "<td><p>" . $row['herramienta_proceso_fecha_taller_salida'] . "</p></td>";
						echo "<td><p>" . $row['herramienta_proceso_devolucion_fecha'] . "</p></td>";
					} else {
						echo "<td colspan='4'><p>Se entrega un equipo similar en el momento</p></td>";
					}

					echo "<td><p class='text-uppercase  text-center'>" . $row['herramienta_proceso_estado'] . "</p></td>";
					echo "<td><a class='btn btn-primary btn-sm' href='/fusiogas/admin/herramientas/herramienta_proceso_ficha.php?herramienta_proceso_id=" . $row['herramienta_proceso_id'] . "'>ver</a></td>";
					echo "</tr>";
				}
				echo "</table>";
			}
			?>
			
		</div>
	</div>
</div>

 -->
				</article>
				<!-- descarga de certificado -->
				<article class="mx-auto bg-white">
					<div class="container">
						<div class="row p-2">
							<div class="col-8 p3 mx-auto">
								<h4 class=" bg-success p-2 text-white">CERTIFICADO</h4>
								<H5>Descargas</H5>
								<table class="table table-striped table-success">
									<tr>
										<td class="text-center"><strong>Fecha</strong></td>
										<td class="text-center"><strong>Certificado</strong></td>
									</tr>
									<?php
									buscaDescargacertificados($dni);
									?>
								</table>
							</div>
						</div>
					</div>
				</article>
			</section>


		</div>
</body>

</html>
<?php
$conn->close();
?>