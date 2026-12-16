<?php
include('inc_login_tope.php');

//nombre curso
function number_pad($number, $n) {
return str_pad((int) $number,$n,"0",STR_PAD_LEFT);
}

function nombre_curso_iram($nombre_curso, $fecha_curso){
	$nombre_curso = number_pad($nombre_curso,4);
return substr($fecha_curso, -2)."-".$nombre_curso." ";
}

$fecha = date("Y-m-d-h:i:s");
$año = date("yy");

header('content="text/html; charset=utf-8" />');
header("Content-Disposition: attachment; filename=FS-290-$fecha.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border=1>
		<tr>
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
<th>¿Realizó algún curso de capacitación específico de tubos y accesorios de acero y polietileno para gas con uniones por termofusión?</th>
<th>¿Es usuario de tubos y accesorios de acero y polietileno para gas con uniones por termofusión?</th>
<th>NRO DE ORDEN</th>
<th>FECHA DE INSCRIPCION</th>
<th>ASISTIO AL CURSO</th>
<th>CURSO IRAM</th>
<th>FECHA CURSO IRAM</th>
<th>FECHA CURSO ANTERIOR</th>
<th>CALIFICACION</th>
<th>OBSERVACIONES</th>
<th>FORMA DE CONTACTO</th>
<th>FECHA DE CONTACTO</th>
<th>ESTADO DEL CONTACTO</th>
<th>RECIBIO CREDENCIAL</th>
<th>CANJEO CUPON</th>
<th>COMERCIO</th>
<th>ALTA DEL INSCRIPTO</th>
<th>MODIFICADO POR</th>
</tr>";

include('datos.php');

function campo_binario($binario)
{
		if ($binario == "on"){
			$binario = "si";
		}
		elseif ($binario == 'off') {
			$binario = "no";
		}elseif (empty($binario)) {
			$binario = "no";# code...
		}
		return $binario;
		//print_r($campo);
 }

$sql = "SELECT
	LOWER(fusiogas_capacitacion.nombre) AS nombre,
	fusiogas_capacitacion.apellido,
	fusiogas_capacitacion.dni,
	fusiogas_capacitacion.nacimiento,
	fusiogas_capacitacion.prefijo_telefono,
	fusiogas_capacitacion.telefono,
	fusiogas_capacitacion.prefijo_celular,
	fusiogas_capacitacion.celular,
	fusiogas_capacitacion.mail,
	fusiogas_capacitacion.calle,
	fusiogas_capacitacion.nro,
	fusiogas_capacitacion.lote,

	fusiogas_capacitacion.piso,
	fusiogas_capacitacion.departamento,
	fusiogas_capacitacion.cp,
	fusiogas_capacitacion.localidad,
	fusiogas_capacitacion.provincia,
	fusiogas_capacitacion.matriculado,
	fusiogas_capacitacion.matricula,
	fusiogas_capacitacion.categoria,
	fusiogas_capacitacion.cat_otorgada,
	fusiogas_capacitacion.termofusiona,
	fusiogas_capacitacion.capacitacion,
	fusiogas_capacitacion.orden,
	fusiogas_capacitacion.fecha_inscripcion,
	fusiogas_capacitacion.asistio,
	fusiogas_capacitacion.observaciones,
	fusiogas_capacitacion.contacto_forma,
	fusiogas_capacitacion.contacto_fecha,
	fusiogas_capacitacion.contacto_estado,
	fusiogas_capacitacion.contacto_credencial,
	fusiogas_capacitacion.contacto_alta,
	fusiogas_capacitacion.contacto_modificado,
	fusiogas_capacitacion.cupon,
	fusiogas_capacitacion.cupon_comercio,
	fusiogas_capacitacion.curso_calificacion,

	fusiogas_cursos.nombre_curso,
	DATE_FORMAT(fusiogas_cursos.fecha_curso,'%y') AS ano_curso,
	DATE_FORMAT(fusiogas_cursos.fecha_curso,'%d-%m-%Y') AS fecha_curso

	FROM fusiogas_capacitacion
LEFT JOIN fusiogas_cursos
ON fusiogas_capacitacion.curso=fusiogas_cursos.nombre_curso


";



$result = $conn->query($sql);

if ($result->num_rows > 0) {
     // output data of each row
     while($row = $result->fetch_assoc()) {

// $row[nombre] = $nombre_orig;
// $nombre = strtr($nombre_orig, "á,é,í,ó,ú,ñ,Á,É,Í,Ó,Ú,Ñ", "a,e,i,o,u,ñ,A,E,I,O,U,Ñ");
// // $apellido = strtr($row_reg['apellido'], "á,é,í,ó,ú,ñ,Á,É,Í,Ó,Ú,Ñ", "a,e,i,o,u,ñ,A,E,I,O,U,Ñ");

// $nombre = strtolower($nombre);

$localidad = $row[localidad];
$localidad = str_replace("-"," ",$row['localidad']);

$provincia = $row[provincia];
$provincia = str_replace("-"," ",$row['provincia']);

echo "<tr> ";
echo "<td>".ucwords($row[nombre])."</td> ";
echo "<td>".strtoupper($row[apellido])."</td> ";
echo "<td>".$row[dni]."</td>";
echo "<td>".$row[nacimiento]."</td>";
echo "<td>".$row[prefijo_telefono]."</td>";
echo "<td>".$row[telefono]."</td>";
echo "<td>".$row[prefijo_celular]."</td>";
echo "<td>".$row[celular]."</td>";
echo "<td>".$row[mail]."</td>";
echo "<td>".$row[calle]."</td>";
echo "<td>".$row[nro]."</td>";
echo "<td>".$row[lote]."</td>";
echo "<td>".$row[departamento]."</td>";
echo "<td>".$row[piso]."</td>";
echo "<td>".$row[cp]."</td>";
echo "<td>".$localidad."</td>";
echo "<td>".$provincia."</td>";
echo "<td>".$row[matriculado]."</td>";
echo "<td>".$row[matricula]."</td>";
echo "<td>".$row[categoria]."</td>";
echo "<td>".$row[cat_otorgada]."</td>";
echo "<td>".$row[termofusiona]."</td>";
echo "<td>".$row[capacitacion]."</td>";
echo "<td>".$row[orden]."</td>";
echo "<td>".$row[fecha_inscripcion]."</td>";
echo "<td>".campo_binario($row[asistio])."</td>";

//echo "<td> IRAM ".substr($row[fecha_curso],2,2)."-00".$row[nombre_curso]."</td> ";
echo "<td> IRAM ".nombre_curso_iram($row[nombre_curso],$row[fecha_curso])."</td>";
echo "<td>".$row[fecha_curso]."</td>";
echo "<td>".$row[fecha_curso_anterior]."</td>";
echo "<td>".$row[curso_calificacion]."</td>";


echo "<td>".$row[observaciones]."</td>";
echo "<td>".$row[contacto_forma]."</td>";
echo "<td>".$row[contacto_fecha]."</td>";

echo "<td>".$row[contacto_estado]."</td>";
echo "<td>".campo_binario($row[contacto_credencial])."</td>";
echo "<td>".campo_binario($row[cupon])."</td>";
echo "<td>".$row[cupon_comercio]."</td>";

echo "<td>".$row[contacto_alta]."</td>";
echo "<td>".$row[contacto_modificado]."</td>";

echo "</tr> ";

}

echo "</table> ";

}
$conn->close();
?>
