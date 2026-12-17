<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">

<?php
include_once 'inc_head.php';
 ?>

<body>
    <div class="container">
<?php
 include_once 'inc_header.php';
 $nombre_curso = '';
 ?>
        <div class="row bg-white justify-content-center">
            <div class="col col-md-5 border p-5 border-rounded m-1">
                <h5 class="text-center">ALTA DE INSCRIPTOS</h5>
                <a class="btn btn-secondary m-3" href="promotor_form_inscripcion_matriculados.php">Dar de alta nuevo inscripto matriculado</a><br>
                <a class="btn btn-secondary m-3" href="promotor_form_inscripcion_nomatriculados.php">Dar de alta nuevo inscripto <strong>NO</strong> matriculado</a>
            </div>
            <!-- asistencia al curso -->
            <div class="col col-md-5 border p-5 border-rounded m-1">
                <h5 class="text-center">ASISTENCIA AL CURSO (IRAM)</h5>
                <br>
                <form name="form3" method="post" action="promotor_asistencia_iram.php">
                    <input type="hidden" name="origen" value="curso_index">
                    <p>Seleccione la fecha del curso<br>
                        <input type="text" id="datepicker" name='fecha_curso_picker'>
                    </p>
                    <div id="select2"></div>
                    <input class="btn btn-warning" name="submit" type="submit" value="obtener lista">
                </form>
            </div>
        </div>

        <div class="row bg-white mb-3 justify-content-center">
            <div class="col col-md-5 border p-5 border-rounded m-1">
                <h5 class="text-center">INSCRIPTO</h5>
                <p>Por favor, ingrese el DNI del asistente para ver ficha personal</p>

                <form name="form1" id="form1" method="post" action="inscripto_buscar_dni_query.php">
                    <p><input maxLength="25" size="15" class="form-control" placeholder="DNI" aria-label="DNI" name="dni"></p>
                    <p><input class="btn btn-warning" name="submit" type="submit" value="buscar por DNI"></p>
                </form>
            </div>
            <div class="col col-md-5 border p-5 border-rounded m-1">
                <h5 class="text-center">INSCRIPTO</h5>
                <p>favor, ingrese el apellido del asistente para ver ficha personal</p>

                <form method="post" action="inscripto_buscar_apellido_query.php">
                    <p><input type='text' size="15" class="form-control" placeholder="Apellido" aria-label="Apellido" name="apellido"></p>

                    <p> <input class="btn btn-warning" name="submit" type="submit" value="buscar por apellido"></p>

                </form>
            </div>
        </div>

        <?php
         if (isset($_SESSION['mensaje']) != '' ) {
             $color = $_SESSION['mensaje_color'] ?? 'success';
             if (!in_array($color, ['success', 'warning', 'danger', 'secondary'], true)) {
                 $color = 'secondary';
             }
         ?>
        <!-- mensaje -->
        <div id="mensaje" class="row bg-<?= $color ?> <?= $color === 'warning' ? 'text-dark' : 'text-white' ?> mb-3 p-3 mb-4 justify-content-center" role="status">
            <?php
            if (isset($_SESSION['mensaje'])) {

                echo '
                  <div class="row mb-2">
                    <div class="col-11"> <p id="mensaje">' . $_SESSION['mensaje'] . '</p></div>
                    <div class="col-1"> <button id="clearMessage" class="btn btn-secondary" type="button">Cerrar</button> </div>
                  </div>
                  
              ';

                unset($_SESSION['mensaje']);
                unset($_SESSION['mensaje_color']);
            }

            ?>
        </div>
<!-- fin mensaje -->
 <?php
         }
  ?>
    </div>

</body>
<script>
    $.datepicker.regional['es'] = {
        closeText: 'Cerrar',
        prevText: '<Ant',
        nextText: 'Sig>',
        currentText: 'Hoy',
        monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
        monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
        dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
        dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
        dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
        weekHeader: 'Sm',
        //dateFormat: 'dd/mm/yy',
        firstDay: 1,
        isRTL: false,
        showMonthAfterYear: false,
        yearSuffix: ''
    };
    $.datepicker.setDefaults($.datepicker.regional['es']);
    $(function() {

        $("#datepicker").datepicker({
            showOn: "button",
            buttonImage: "../js/images/calendar.gif",
            buttonImageOnly: true
        });
    });
</script>
<script language="JavaScript" type="text/JavaScript">
    $(document).ready(function(){
        $("#datepicker").change(function(event){
          var fecha_curso = $("#datepicker").val();
          var fecha_curso = fecha_curso.split("/");
          var fecha_curso= fecha_curso[2]+fecha_curso[0]+fecha_curso[1];
          $("#select2").load('form_busca_curso.php?fecha_curso='+fecha_curso+'&mostrar_formato=1');

        });

//borra mensaje de session
function clearSessionVariable(variableName) {
    $.ajax({
                    url: '../partials/session_erase.php', // Path to your PHP script
                    type: 'POST',                       // Or 'GET', but POST is generally better for modifying data
                    data: { variable_name: variableName }, // Send the variable name to be cleared
                    dataType: 'json',                   // Expect JSON response from PHP
                    success: function(response) {
                        console.log('Response:', response);
                        $('#mensaje').text(response.message);
                        if (response.status === 'success') {
                            console.log('Successfully cleared:', variableName);
                        } else {
                            console.error('Error clearing:', variableName, response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#mensaje').text('AJAX Error: ' + error);
                        console.error("AJAX Error:", status, error, xhr.responseText);
                    }
                });
            }

            // Event listener for the "Clear Message" button
            $('#clearMessage').on('click', function() {
                clearSessionVariable('mensaje'); // Pass the actual session key name
            });


    });
</script>

</html>