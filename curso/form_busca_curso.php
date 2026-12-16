<?php
include('../admin/datos.php');

if (isset($_REQUEST['fecha_curso'])) {
	$fecha_curso = $_GET['fecha_curso'];
}

//fecha chequeada
$fecha_curso_ano = substr($fecha_curso, 0, -4);
$fecha_curso_mes = substr($fecha_curso, -4, 2);
$fecha_curso_dia = substr($fecha_curso, -2);

$fecha_curso_sql = $fecha_curso_ano . "-" . $fecha_curso_mes . "-" . $fecha_curso_dia;

$rs = "SELECT id_curso, 
nombre_curso, 
nombre_curso_maygas, 
promotor_curso, 
provincia_curso, 
fecha_curso, 
auditorio_curso,
curso_marca,
curso_formato
FROM fusiogas_cursos
WHERE fecha_curso = '$fecha_curso_sql' ";
//
$result_rs = $conn->query($rs);

if ($result_rs->num_rows > 0) {
	while ($fila_curso = $result_rs->fetch_assoc()) {

		//si la opcion no es igual, lista la siguiente
		$fecha = explode("-", $fila_curso['fecha_curso']);

		if ($nombre_curso != '0') {

			if ($fila_curso['curso_marca'] == 'fusiogas') {
				$curso = $fila_curso['nombre_curso'];
				$marca = $fila_curso['curso_marca'];
			} else {
				$curso = $fila_curso['nombre_curso_maygas'];
				$marca = $fila_curso['curso_marca'];
			}

			$promotor = $fila_curso['promotor_curso'];
			$formato = '';
			if (($_GET['mostrar_formato'] ?? '') === '1') {
				if ($fila_curso['curso_formato'] === 'teorico') {
					$formato = ' - Teórico';
				} elseif ($fila_curso['curso_formato'] === 'practico') {
					$formato = ' - Práctico';
				}
			}

			echo '<p><input type="radio" name="nombre_curso" value="' . $curso . '-' . $marca . '-' . $promotor . '"> ' . strtoupper($fila_curso['curso_marca']) . ': ' . $curso . ' ' . substr($fecha_curso_ano, -2) . '-0' . $curso . "-" . $fila_curso['provincia_curso'] . "-" . $fila_curso['promotor_curso'] . "-" . $fecha[2] . "/" . $fecha[1] . "/" . $fecha[0] . "-" . $fila_curso['auditorio_curso'] . $formato . '</p><br>';
		}
	}
}
$conn->close();
