<?php
include('inc_login_tope.php');
include('datos.php');

$fecha = date("Y-m-d-h:i:s");
$año = date("yy");

$tipo = $_REQUEST['tipo']; //si = matriculados, no = no matriculados

//si no es un backup gral, muestra todos los gasistas del año
if (!$tipo) {
	$tipo = "%";
}

// echo "<pre>";

// echo $tipo;
$condicion = '';
$condiciones = '';

if (isset($_POST['year'])) {
	$cantidad = count($_POST['year']);
	// print_r($_POST['year']);
	// echo 'hay años: '.$cantidad;

	foreach ($_POST['year'] as $checkboxID => $checkboxVal) {
		//si hay un solo año
		if ($cantidad === 1) {
			//$condicion = " AND DATE_FORMAT(fusiogas_capacitacion.fecha_inscripcion,'%Y') LIKE '" . $_POST['year'][0] . "' ";
			$condicion = " AND year(fecha_inscripcion) = '" . $_POST['year'][0] . "' ";
		} else {
			//primer valor del array
			if ($checkboxID == 0) {
				// $condicion = " AND ( DATE_FORMAT(fusiogas_capacitacion.fecha_inscripcion,'%Y') LIKE '" . $checkboxVal . "' ";
				$condicion = " AND year(fecha_inscripcion) = '" . $checkboxVal . "' ";
			}

			//suma otro OR
			if ($checkboxID > 0 && $checkboxID < $cantidad) {
				$condiciones .= "  OR  year(fecha_inscripcion) = '" . $checkboxVal . "' ";
			}
			//cierra AND OR
			if ($checkboxID == ($cantidad - 1)) {
				$condiciones .= " )";
			}
		}
	}
}
// echo '<br>' . $condicion;
// echo $condiciones . "<br>";
// echo $tipo;
//nombre curso


function nombre_curso_iram($nombre_curso, $fecha_curso)
{
	$nombre_curso = number_pad($nombre_curso, 4);
	return substr($fecha_curso, -2) . "-" . $nombre_curso . " ";
}

function campo_binario($binario)
{
	if ($binario == "on") {
		$binario = "si";
	} elseif ($binario == 'off') {
		$binario = "no";
	} elseif (empty($binario)) {
		$binario = "no"; # code...
	}
	return $binario;
	//print_r($campo);
}


header('content="text/html; charset=utf-8" />');
header("Content-Disposition: attachment; filename=FS-290-$tipo-matriculados-$fecha.xls");
header("Pragma: no-cache");
header("Expires: 0");


echo "<table border=1>
<tr>";
echo "<th colspan='25'>DATOS GENERALES</th>";
echo "<th colspan='15'>CURSO FUSIOGAS</th>";
echo "<th colspan='13'>CURSO MAYGAS</th>";
echo "</tr>";
//DATOS GENERALES
echo "<tr>
	<th>NOMBRE</th>
	<th>APELLIDO</th>
	<th>DNI</th>
	<th>NACIMIENTO</th>
	<th>PREFIJO TELEFONO</th>
	<th>TELEFONO</th>
	<th>PREFIJO CELULAR</th>
	<th>CELULAR</th>
	<th>MAIL</th>
	<th>CALLE</th>
	<th>NRO</th>
	<th>LOTE</th>
	<th>PISO</th>
	<th>DEPARTAMENTO</th>
	<th>CP</th>
	<th>LOCALIDAD</th>
	<th>PROVINCIA</th>
	<th>ES MATRICUALDO?</th>
	<th>NRO MATRICULA</th>
	<th>CATEGORIA</th>
	<th>LICENCIATARIA</th>
	<th>NRO DE ORDEN</th>
	<th>FECHA DE INSCRIPCION</th>
		<th>ALTA DEL INSCRIPTO</th>
	<th>MODIFICADO POR</th>";

//datos CURSO FUSIOGAS
echo "
	<th>MARCA</th>
	<th>ASISTIO AL CURSO</th>
	<th>CURSO IRAM</th>
	<th>FECHA CURSO IRAM</th>
	<th>TIPO CURSO</th>
	<th>FECHA CURSO ANTERIOR</th>
	<th>CALIFICACION</th>
	<th>OBSERVACIONES</th>
	<th>FORMA DE CONTACTO</th>
	<th>FECHA DE CONTACTO</th>
	<th>ESTADO DEL CONTACTO</th>
	<th>RECIBIO CREDENCIAL</th>
	<th>CANJEO CUPON</th>
	<th>COMERCIO</th>
	<th>DESCARGA CREDENCIAL</th>";

//datos CURSO MAYGAS

echo "
	<th>MARCA</th>
	<th>ASISTIO AL CURSO</th>
	<th>CURSO IRAM</th>
	<th>FECHA CURSO IRAM</th>
	<th>TIPO CURSO</th>
	<th>CALIFICACION</th>
	<th>OBSERVACIONES</th>
	<th>FORMA DE CONTACTO</th>
	<th>FECHA DE CONTACTO</th>
	<th>ESTADO DEL CONTACTO</th>
	<th>CANJEO CUPON</th>
	<th>COMERCIO</th>
	<th>DESCARGA CREDENCIAL</th>";

echo "</tr>";

$sql = "SELECT
	i.id,
	LOWER(i.nombre) AS nombre,
	i.apellido,
	i.dni,
	i.nacimiento,
	i.prefijo_telefono,
	i.telefono,
	i.prefijo_celular,
	i.celular,
	i.mail,
	i.calle,
	i.nro,
	i.lote,

	i.piso,
	i.departamento,
	i.cp,
	i.localidad,
	i.provincia,
	i.matriculado,
	i.matricula,
	i.categoria,
	i.cat_otorgada,
	i.termofusiona,
	i.capacitacion,
	i.orden,
	i.fecha_inscripcion,
	DATE_FORMAT(i.fecha_inscripcion,'%Y') AS year,
	i.asistio,
	i.observaciones,
	i.contacto_forma,
	i.contacto_fecha,
	i.contacto_estado,
	i.contacto_credencial,
	i.contacto_alta,
	i.contacto_modificado,
	i.cupon,
	i.cupon_comercio,
	i.curso_calificacion,

	c.curso_marca,
	c.nombre_curso,
	c.nombre_curso_maygas,
	DATE_FORMAT(c.fecha_curso,'%y') AS ano_curso,
	DATE_FORMAT(c.fecha_curso,'%d-%m-%Y') AS fecha_curso,
	c.curso_tipo,

	COUNT(d.descarga_id) AS cantidad_descargas,
	d.descarga_marca
	
	FROM fusiogas_capacitacion i
    
	LEFT JOIN fusiogas_cursos c
	ON i.curso = c.nombre_curso

	LEFT JOIN fusiogas_descarga_certificados d
    ON i.dni = d.descarga_instalador_dni

	WHERE i.matriculado LIKE '$tipo'
	$condicion
	$condiciones
	GROUP BY 
		i.id
	";
// year(fecha_inscripcion) = 2022


$result = $conn->query($sql);

if ($result->num_rows > 0) {
	// output data of each row
	while ($row = $result->fetch_assoc()) {

		$localidad = $row['localidad'];
		$localidad = str_replace("-", " ", $row['localidad']);

		$provincia = $row['provincia'];
		$provincia = str_replace("-", " ", $row['provincia']);

		$id = $row['id'];

		echo "<tr>";
		echo "<td>" . ucwords($row['nombre']) . "</td> ";
		echo "<td>" . strtoupper($row['apellido']) . "</td> ";
		echo "<td>" . $row['dni'] . "</td>";
		echo "<td>" . $row['nacimiento'] . "</td>";
		echo "<td>" . $row['prefijo_telefono'] . "</td>";
		echo "<td>" . $row['telefono'] . "</td>";
		echo "<td>" . $row['prefijo_celular'] . "</td>";
		echo "<td>" . $row['celular'] . "</td>";
		echo "<td>" . $row['mail'] . "</td>";
		echo "<td>" . $row['calle'] . "</td>";
		echo "<td>" . $row['nro'] . "</td>";
		echo "<td>" . $row['lote'] . "</td>";
		echo "<td>" . $row['departamento'] . "</td>";
		echo "<td>" . $row['piso'] . "</td>";
		echo "<td>" . $row['cp'] . "</td>";
		echo "<td>" . $localidad . "</td>";
		echo "<td>" . $provincia . "</td>";
		echo "<td>" . $row['matriculado'] . "</td>";
		echo "<td>" . $row['matricula'] . "</td>";
		echo "<td>" . $row['categoria'] . "</td>";
		echo "<td>" . $row['cat_otorgada'] . "</td>";

		echo "<td>" . $row['orden'] . "</td>";
		echo "<td>" . $row['fecha_inscripcion'] . "</td>";
		echo "<td>" . $row['contacto_alta'] . "</td>";
		echo "<td>" . $row['contacto_modificado'] . "</td>";

		//CURSO FUSIOGAS

		if ($row['curso_marca'] == 'fusiogas') {
			echo "<td>" . $row['curso_marca'] . "</td>";
			echo "<td>" . campo_binario($row['asistio']) . "</td>";

			//echo "<td> IRAM ".substr($row[fecha_curso],2,2)."-00".$row[nombre_curso]."</td> ";
			echo "<td> IRAM " . nombre_curso_iram($row['nombre_curso'], $row['fecha_curso']) . "</td>";
			echo "<td>" . $row['fecha_curso'] . "</td>";
			echo "<td>" . $row['curso_tipo'] . "</td>";


			echo "<td>" . $row['fecha_curso_anterior'] . "</td>";
			echo "<td>" . $row['curso_calificacion'] . "</td>";


			echo "<td>" . $row['observaciones'] . "</td>";
			echo "<td>" . $row['contacto_forma'] . "</td>";
			echo "<td>" . $row['contacto_fecha'] . "</td>";

			echo "<td>" . $row['contacto_estado'] . "</td>";
			echo "<td>" . campo_binario($row['contacto_credencial']) . "</td>";
			echo "<td>" . campo_binario($row['cupon']) . "</td>";
			echo "<td>" . $row['cupon_comercio'] . "</td>";



			if ($row['descarga_marca'] == 'fusiogas') {
				echo "<td>" . $row['cantidad_descargas'] . "</td>";
			} else {
				echo "<td></td>";
			}
		}


		//buscar datos de cursos maygas
		//busca si hay datos de curso maygas  
		$maygas = '';
		$maygas = buscarDatosCursoMaygas($conn, $id);
		if ($maygas['maygas_id']) {
			//si hay registros con el instalador
			if ($maygas['maygas_id']) {
				$dni = $maygas['dni'];

				if ($maygas['curso'] != null) {
					$nombre_curso_maygas =  $maygas['curso_ano'] . "-" . number_pad($maygas['curso'], 4) . " " . $maygas['promotor_curso'] . " " . $maygas['provincia_curso'] .   " " . formatSqlDate($maygas['fecha_curso']) . " " . $maygas['auditorio_curso'];
				} else {
					$nombre_curso_maygas = "";
				}


				echo "<td>maygas</td>";
				echo "<td>" . campo_binario($maygas['asistio']) . "</td>";
				echo "<td>" . $nombre_curso_maygas . "</td>";
				echo "<td>" . $maygas['fecha_curso'] . "</td>";
				echo "<td>" . $maygas['curso_tipo'] . "</td>";
				echo "<td>" . $maygas['curso_calificacion'] . "</td>";
				echo "<td>" . $maygas['observaciones'] . "</td>";

				echo "<td>" . $maygas['contacto_forma'] . "</td>";
				echo "<td>" . $maygas['contacto_fecha'] . "</td>";
				echo "<td>" . $maygas['contacto_estado'] . "</td>";

				echo "<td>" .  campo_binario($maygas['cupon']) . "</td>";
				echo "<td>" . $maygas['cupon_comercio'] . "</td>";

				echo "<td>" . buscaDescargacertificadosBackup($dni, 'maygas') . "</td>";
			} //fin busqueda maygas
		} else {
			for ($i = 0; $i < 14; $i++) {
				echo "<td></td>";
			}
		}

		echo "</tr> ";
	}

	echo "</table> ";
}
$conn->close();

// echo "<pre>";

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
