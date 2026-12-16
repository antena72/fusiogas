<?php
include('inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>buscar por dni</title>
<meta charset="utf-8" />
<?php
include('inc_head.php');
?>
<style type="text/css">
#listado1 tr:nth-child(odd) {
   background-color: #DDD;
}
#listado1 tr:nth-child(even) {
   background-color: #BBB;
}
#listado1 td {
   border: 1px solid black;
}
</style>
<script type="text/javascript" src='../js/jquery.table2excel.js'></script>
</head>

<body>
<?php
include('inc_header.php');
?>
<section>

<table border='0' cellpadding='0' cellspacing='0' width='70%' align='center'>
	<tr>
		<td height='30'> </td>
	</tr>
<?php
if (isset($_REQUEST['nombre_curso'])) {
  $curso = $_REQUEST['nombre_curso'];
    $curso = explode('-', $curso);
  echo "<tr><td>MATRICULADOS INSCRIPTOS AL CURSO IRAM".date("y")."-00".$curso[0]." </td></tr>";

}

?>
<tr><td height='10px'></td></tr>
<tr>
<td>

<?php
include('datos.php');

$i=0;
$i2=0;

$query = "SELECT id, LOWER(nombre) AS nombre,
UPPER(apellido) AS apellido,
dni, asistio, contacto_credencial
 FROM fusiogas_capacitacion
 WHERE curso LIKE '$curso[0]%'
 AND matriculado LIKE 'si'
 ORDER BY apellido";

$result_rs = $conn->query($query);

if ($result_rs->num_rows > 0) {

?>
	<table id='listado1' align='center' border='1'  cellpadding='2' cellspacing='0' width='100%'>
		<tr id='titulos' >
      <td></td>
			<td align='center'>Apellido</td>
			<td align='center'>Nombre</td>
			<td align='center'>DNI</td>
			<td>Asisti&oacute;</td>
			<td align='center' width='10'>Credencial entregada</td>
<td align='right'><input type="checkbox" id="bt_seleccionar_todo" /> Seleccionar todos </td>
		</tr>

		<tr>
			<td height='10'></td>

<?php
while($row = $result_rs->fetch_assoc()){
	$i++;
	$i2++;

echo "<tr>";
echo "<td>".$i."</td><td><a href='inscripto_ficha.php?id='".$row['id']."''>".$row['apellido']."</a></td><td> ".ucwords ($row['nombre'])."</td><td>".$row['dni']."</td>";

    if ($row['asistio']=="on") {
    	echo "<td align='center'>si</td>";
    }else{
    	echo "<td align='center'>no</td>";
    };

    if ($row['contacto_credencial']=="on") {
    	echo "<td align='center'>si</td>";
    }else{
    	echo "<td align='center'>no</td>";
    }

?>

<td align='center'>
<!-- le pasa el id para identificarlo -->
	<input type='checkbox' class='items' name='reimprimir[<?=$row['id']?>]' value='<?=$row['id']?>'/>
</td>
	</tr>

<?php
  }
}else{
//  echo $sql."<br>".$conn->error;
}
$conn->close();

print_r(error_get_last());
?>

<tr><td height='30px'></td></tr>
<tr>
	<td colspan="6" align='center'>

<button id='credenciales'>Excel impresión de credencial</button>
<button id='mailing'>Excel impresión etiqueta</button>
</td>
</tr>


</table>
<table>
  <tr>
    <td id='resultado'></td>
  </tr>
</table>
</td>
</tr>
		</table>



</section>

<script>
$( document ).ready(function() {
  console.log('Listo');
  const curso = '<?= $_REQUEST['curso']?>';
  const ano = (new Date).getFullYear();
  let tipo;
  let nombre_curso;
  console.log(curso);
  seleccionados = new Array();

  $('#bt_seleccionar_todo').click(function() {
      var c = this.checked;
      $(':checkbox').prop('checked',c);
  });

  $('#credenciales').on('click', function(e){
    e.preventDefault();
    // console.log('boton_credenciales');
    seleccionar_items('credenciales', 'impresioncredencialesmatriculados');
})

$('#mailing').on('click', function(e){
  e.preventDefault();
  // console.log('boton_mailing');
  seleccionar_items('mailing',' inscriptos_fusiogas_reimpresion_mailing');
})
  //
function seleccionar_items(tipo, nombre_curso){
  seleccionados = $("input[type=checkbox]:checked.items").map(function(){
        return $(this).val();
      }).get(); // <----
      console.log(seleccionados);
          $.ajax({
            url: "inscripto_credenciales_reimprimir_matriculados.php",
            type: "POST",
            dataType: "html",
            data: {items: seleccionados, tipo: tipo, curso: curso},
          })
          .done(function(data) {
          console.log(data);
          $('#resultado').html(data);
          imprimir_excel(curso,ano,nombre_curso);
})
          .fail(function(jqXHR, textStatus, errorThrown) {
            if (jqXHR.status === 0) { console.log("Not connect: Verify Network."); } else if (jqXHR.status == 404) { console.log("Requested page not found [404]"); } else if (jqXHR.status == 500) { console.log("Internal Server Error [500].");
          } else if (textStatus === "parsererror") { console.log("Requested JSON parse failed."); } else if (textStatus === "timeout") { console.log("Time out error."); } else if (textStatus === "abort") { console.log("Ajax request aborted.");
          } else { console.log("Uncaught Error: " + jqXHR.responseText); } })
          .always(function() { console.log("complete"); });

  }//fin credenciales


//imprimir excel
function imprimir_excel(curso, ano, nombre_curso) {
  $("#resultado").table2excel({
    exclude: ".noExl",
    name: "curso",
    filename: ano+'-00'+curso+'-'+nombre_curso+'.xls',
    fileext: ".xls",
    exclude_img: true,
    exclude_links: true,
    exclude_inputs: true
  });
}

  $('#mailing').click(function(e) {
    e.preventDefault();
    console.log('boton_mailing');
  });//fin mailing

  })

</script>
</body>
</html>
