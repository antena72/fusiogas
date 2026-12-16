<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html public>
<html lang="es">
<head>
<title>RE IMPRESIÓN DE CREDENCIALES POR CURSO NO MATRICULADOS</title>
<meta charset="utf-8" />
<?php
include('inc_head.php');
?>
<style type="text/css">
	tbody tr:nth-child(odd) {
   background-color: #ccc;
}
</style>

 <script src="//ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>
 <link rel="stylesheet" href="../js/jquery-ui.min.css">
 <script src="../js/jquery-ui.min.js"></script>
 <link rel="stylesheet" href="../js/jquery-ui.theme.min.css">
 <script language="JavaScript" type="text/JavaScript">
 </script>

 <script>
 $.datepicker.regional['es'] = {
   closeText: 'Cerrar',
   prevText: '<Ant',
   nextText: 'Sig>',
   currentText: 'Hoy',
   monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
   monthNamesShort: ['Ene','Feb','Mar','Abr', 'May','Jun','Jul','Ago','Sep', 'Oct','Nov','Dic'],
   dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
   dayNamesShort: ['Dom','Lun','Mar','Mié','Juv','Vie','Sáb'],
   dayNamesMin: ['Do','Lu','Ma','Mi','Ju','Vi','Sá'],
   weekHeader: 'Sm',
 //dateFormat: 'dd/mm/yy',
 firstDay: 1,
 isRTL: false,
 showMonthAfterYear: false,
 yearSuffix: ''
};
$.datepicker.setDefaults($.datepicker.regional['es']);


$(function() {

$( "#datepicker" ).datepicker({
  showOn: "button",
  buttonImage: "../js/images/calendar.gif",
  buttonImageOnly: true
});


});
</script>
</head>


<body>
<?php
include('inc_header.php')
?>

<section>
<article>
	<h3>NO MATRICULADOS: Reimpresi&oacute;n de credenciales</h3>

<form name="form3" method="post" action="inscripto_credenciales_reimprimir_nomat_selec.php">
<table cellspacing="0" cellpadding="0" width='70%' align='center'>

  <tr valign='top'>
    <td><p>Seleccione la fecha del curso<br>
      <input type="text" id="datepicker" name='fecha_curso_picker'></p></td>
    </tr>
    <tr>
      <td>

        <div id="select2">
        </div>
      </td>
      <script language="JavaScript" type="text/JavaScript">
      $(document).ready(function(){
        $("#datepicker").change(function(event){

          var fecha_curso = $("#datepicker").val();
          var fecha_curso = fecha_curso.split("/");
          var fecha_curso= fecha_curso[2]+fecha_curso[0]+fecha_curso[1];

          $("#select2").load('../curso/form_busca_curso.php?fecha_curso='+fecha_curso);
            // $("#fecha").val(fecha_curso);
          });


      });
      </script>
      <script type="text/javascript">


      </script>
    </tr>

    <tr height='50px' valign='top'>
      <td align="middle" align='center'>
        <INPUT name="submit" type="submit" value="obterner lista">
        </td>
      </tr>
    </table>
  </form>
</section>


</body>
</html>
