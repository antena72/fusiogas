<?php
include('../admin/datos.php');
conectar();

$fecha_curso = $_GET['fecha_curso'];


//fecha chequeada
$fecha_curso_ano = substr($fecha_curso, 0,-4);
$fecha_curso_mes = substr($fecha_curso, -4,2);
$fecha_curso_dia = substr($fecha_curso, -2);

$fecha_curso_sql = $fecha_curso_ano."-".$fecha_curso_mes."-".$fecha_curso_dia;

$consulta_curso = "SELECT id_curso, nombre_curso, promotor_curso, provincia_curso, fecha_curso, auditorio_curso from fusiogas_cursos WHERE fecha_curso = '$fecha_curso_sql' ";
//
$query_curso = mysql_query($consulta_curso);

//echo "<option value=''>Seleccione curso</option>";

while ($fila_curso = mysql_fetch_array($query_curso)) {
	//si la opcion no es igual, lista la siguiente
$fecha = explode("-", $fila_curso['fecha_curso']);
	if ($nombre_curso!= "0") {
		
		//echo '<option value="'.$fila_curso['nombre_curso'].'" name="nombre_curso">14-00'.$fila_curso['nombre_curso']."-".$fila_curso['provincia_curso']."-".$fila_curso['promotor_curso']."-".$fecha[2]."/".$fecha[1]."/".$fecha[0]."-".$fila_curso['auditorio_curso'].'</option>';
		echo '<p><input type="radio" name="curso" value="'.$fila_curso['nombre_curso'].'">probando '.substr($fecha_curso,-2).'-'.$fila_curso['nombre_curso']."-".$fila_curso['provincia_curso']."-".$fila_curso['promotor_curso']."-".$fecha[2]."/".$fecha[1]."/".$fecha[0]."-".$fila_curso['auditorio_curso'].'</p><br>';
		//echo '<input type="hidden" name="curso" value="'.$fila_curso['nombre_curso'].'">' ;
		//echo '<input type="hidden" name="orador" value="'.$fila_curso['promotor_curso'].'">' ;
	};
};
// echo "</select>";

desconectar();
?>

