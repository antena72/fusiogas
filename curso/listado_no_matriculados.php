<?
session_start();
session_write_close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>FUSIOGAS ::</title>
<meta charset="utf-8" />
<link rel="stylesheet" type="text/css" href="../css/normalize.css">
<link href="../css/general.css" rel="stylesheet" type="text/css" />
<style type="text/css">
<!--
#box2 {
  min-height:350px;
  margin-bottom: 50px;
}
#box2 h3{
  display: block;
  font-size: 14px;
  margin: 10px;
  padding: 0;
  width: 90%;
}
.listado #listado1 #listado td{
  text-transform: uppercase;
}
.letra{
  color: #454545;
}
.ficha{
  color:#454545;
  background-color: #fee132;
}
-->
</style>
<script src="//ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>
 <link rel="stylesheet" href="../js/jquery-ui.min.css">
  <script src="../js/jquery-ui.min.js"></script>
  <link rel="stylesheet" href="../js/jquery-ui.theme.min.css">
 <script language="JavaScript" type="text/JavaScript">
 </script>

 
</head>
<body>
<section>
<div id='box1'>
<img src="../img/fondo_heading_video.png">

<div id='box2'>
<?php 
include('inc_usuario.php');  
?>
<br class='clearit'>
<h3>NO Matriculados</h3>
<div class='listado'>
  <table id='listado1' align='center' border='1' cellpadding='2' cellspacing='0' width='90%'>

<tr>
  <td colspan='5' align='center'>
<?php

include('../admin/datos.php');

conectar();
//por letra


// make a list of the links (expected values)
//$links = array_merge(array('0-9'),range('a','z'));
$links = range('a','z');

// produce the links
//echo "Seleccionar letra: ";
foreach($links as $value){
    echo "<a class= 'letra' href = '?search=$value'>".strtoupper($value)."</a> ";
}
echo "</td></tr>";

// condition and validate the search value
$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
if(!in_array($search,$links)){
    // supplied search term is not an expected value
    $search = '';
}

// use the search value
if(empty($search)){
    // nothing selected
    //echo "Seleccionar letra.<br>";
    $rs = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM fusiogas_capacitacion WHERE matriculado ='no' ORDER BY apellido"); 
} else {
    // perform the search
    //echo "You searched for $search.<br>";
    if($search == '0-9'){
        // special handling for a 0-9 leading wild-card search
        $query = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM  fusiogas_capacitacion WHERE  apellido REGEXP '^[0-9]' AND matriculado ='no' ORDER BY apellido");
    } else {
        $query = mysql_query("SELECT id, nombre, apellido, dni, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y'), orden FROM  fusiogas_capacitacion WHERE  apellido LIKE  '$search%' AND matriculado ='no' ORDER BY apellido");
    }
?>
<tr id='titulos' bgcolor='#fee132'>
  <td>Apellido</td>
  <td>Nombre</td>
  <td>DNI</td>
  <td>Nro de orden</td>
  <td>Fecha de inscripci&oacute;n</td>
</tr>
<?php   
    while (list($id, $nombre, $apellido, $dni, $fecha_inscripcion, $orden) = mysql_fetch_row($query)) {


$nombre = strtolower($nombre);
?>

<tr>  
<td> <?= strtoupper($apellido)."</td><td>".ucwords($nombre)." </td><td align='center'>".$dni. "</td><td align='center'>".$orden."</td><td align='center'>".$fecha_inscripcion; ?> 
</td>
<td><a class='ficha' href="promotor_inscripto_ficha.php?id=<?=$id ?>">ver</a></td>
</tr>


<?
}

    
} 


desconectar();
?>  
</table>  
  
</div>






<br class="clearit" />
</div><!-- fin box2 -->
<br class="clearit" />
</div><!-- fin box1 -->

</section>
<? desconectar(); ?>
</body>
</html>