<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title></title>
    <meta charset="UTF-8" />
    <?php
    include('../inc_head.php');
    ?>
</head>

<body>

    <?php
    include('../inc_header.php');
    include('../datos.php');
    ?>
    <div class="container">
        <section>
            <?php
            //limpia todas las sessions
            unset($_SESSION['herramientas'], $_SESSION['codigos'], $_SESSION['herramienta_proceso_nro'], $_SESSION['taller'], $_SESSION['remitoNro']);

            $tipo = $_REQUEST['tipoTransito'];

            if ($tipo == 'salida') {
                $tipoEstado = 'recibido';
            } elseif ($tipo == 'entrada') {
                $tipoEstado = 'taller';
            }
            ?>

            <h3>Taller <?= $tipo; ?></h3>
            <div class="row justify-content-end m-2">

                <div class="col">

                    <form action="herramientas_proceso_guardar_taller_transito.php" class="bg-white border p-1" method="post">
                        <input type="hidden" name="herramienta_proceso_recibir_usuario" value="<?= $_SESSION['s_id']; ?> ">
                        <input type="hidden" name="herramienta_proceso_id" value="<?= $_REQUEST['herramienta_proceso_id']; ?> ">
                        <input type="hidden" name="tipoTransito" value="<?= $tipoEstado; ?>">
                        <input type="hidden" name="taller" value="">
                        

                        <div class=" col-6">
                            <select name="tallerNombre" class="tallerNombre form-select">
                                <option>Elegir un Taller de reparación</option>
                            </select>
                        </div>
                       

                        <table id="tablaEntrada" class="table table-striped">
                            <?php
                            // $taller = $_REQUEST['herramienta_proceso_taller_nombre'];
                       
                        //     $rs = "SELECT
                        // p.herramienta_proceso_id,
                        // p.herramienta_proceso_usuario,
                        // p.herramienta_proceso_nro,
                        // p.herramienta_proceso_instalador,
                        // p.herramienta_proceso_tipo,
                        // p.herramienta_proceso_codigo,
                        // p.herramienta_proceso_estado,
                        // DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
                        // p.herramienta_proceso_taller_nombre,

                        // u.id,
                        // u.nombre,
                        // UPPER(u.usuario) as usuario,

                        // c.dni,
                        // LOWER(c.nombre) AS nombre,
                        // UPPER(c.apellido) AS apellido,
                        // c.id AS instaladorId,

                        // h.herramienta_nombre,

                        // t.taller_id,
                        // t.taller_nombre

                        // FROM fusiogas_herramientas_procesos p
                        // LEFT JOIN fusiogas_promotores u
                        // ON p.herramienta_proceso_usuario = u.id

                        // LEFT JOIN fusiogas_capacitacion c
                        // ON p.herramienta_proceso_instalador = c.dni

                        // LEFT JOIN fusiogas_herramientas h
                        // ON p.herramienta_proceso_codigo = h.herramienta_codigo

                        // LEFT JOIN fusiogas_herramientas_talleres t
                        // ON p.herramienta_proceso_taller_nombre = t.taller_id

                        // WHERE p.herramienta_proceso_tipo LIKE 'reparacion' 
                        // AND p.herramienta_proceso_estado LIKE '$tipoEstado'

                        // ORDER BY p.herramienta_proceso_codigo ";
                            //AND p.herramienta_proceso_taller_nombre LIKE '%$taller%'
                            // $result_rs = $conn->query($rs);

                            // if ($result_rs->num_rows > 0) {

                            ?>
                            <thead>
                                <tr>
                                    <td colspan="7" class="bg-secondary text-white p-2">Tildar todos los artículos, el sistema guardará la fecha actual</td>
                                </tr>
                                <tr class="text-center">
                                    <th>Nro de proceso</th>
                                    <th>Promotor</th>
                                    <th>Instalador</th>
                                    <th>Art.</th>
                                    <th>Recibido</th>
                                    <th>Taller</th>
                                </tr>

                            </thead>
                            <?php

                        //         while ($row = $result_rs->fetch_assoc()) {
                        //             echo "<tr class='text-center'>";
                        //             echo '<td nowrap><div class="form-check form-check">
                        //     <input class="form-check-input" type="checkbox" name="listaRecibir[' . $row['herramienta_proceso_id'] . ']" value="'.$row['herramienta_proceso_nro'].'*'.$row['herramienta_proceso_codigo']." - ".$row['herramienta_nombre'].'">
                           
                          
                            
                        //     <label class="form-check-label" >';
                        //             echo $row['herramienta_proceso_nro'];
                        //             echo '</label>
                        //   </div></td>';
                        //             echo "<td><p>" . $row['usuario'] . "</p></td>";
                        //             echo "<td><p>" . $row['apellido'] . " " . $row['nombre'] . "</p></td>";
                        //             echo "<td><p>" . $row['herramienta_proceso_codigo'] . "</p></td>";
                        //             echo "<td nowrap>" . $row['herramienta_proceso_fecha_recepcion'] . "</td>";

                        //             // taller
                        //             echo '<td><p>' . $row['taller_nombre'] . '</p></td>';
                        //         }
                        //         echo '</tr>';
                        //         echo '<tr><td class="text-center" colspan="8"><button id="btnSubmit" class="btn btn-large btn-primary m-3" type="submit" name="submit_form" >Enviar</button></td></tr>';
                        //     } else {
                        //         echo '<h3>No hay registros disponibles</h3>';
                        //     }
                        //     $conn->close();
                            ?>

                                <tbody id="result">

                                </tbody>
                            </table>
                     
                    </form>
                </div>
        </section>
    </div>
</body>
<script>
    $( document ).ready(function() {
    console.log( "ready!" );
    datosTaller('tallerNombre'); 
    let html, nombreTaller;

    const tipoEstado = '<?php echo $tipoEstado; ?>';

    let valueTaller;


    $('.tallerNombre').on('change', function(){
        html = '';
        $('#result').empty();
        console.log('seleccion ' + this.value);
        valueTaller = this.value;
        esperar('result');
        mostrarTaller(valueTaller);
    });

    function mostrarTaller(valueTaller){
        $.ajax({
        type: "GET", //we are using GET method to get all record from the server
        url: '/fusiogas/admin/herramientas/herramientas_query_taller_salida.php',
        data: {
            'taller': valueTaller,
            'estado': tipoEstado 
        }, // get the route value
        success: function(response) { 
            response = JSON.parse(response);
            console.log('herramientas para arreglar' + response);
            $.each(response, function(key, value) {
              
                html += '<tr class="text-center">' ;
                html += '<td nowrap><div class="form-check form-check"><input class="form-check-input" type="checkbox" name="listaRecibir[' + value.herramienta_proceso_id + ']" value="' + value.herramienta_proceso_nro + '*' + value.herramienta_proceso_codigo + " - " + value.herramienta_nombre + '"> <label class="form-check-label" ><p> ';
                
                html += value.herramienta_proceso_nro;
                html += '</p></label></div></td>';
                html += "<td><p>" + value.usuario + "</p></td>";
                html += "<td><p>" + value.apellido + " " + value.nombre + "</p></td>";
                html += "<td><p>" + value.herramienta_proceso_codigo + "</p></td>";
                html += "<td nowrap><p>" + value.herramienta_proceso_fecha_recepcion + "</p></td>";
                                    // taller
                html += '<td><p>' + value.taller_nombre + '</p></td>';
                // html += '<td><p>' + tipoEstado + '</p></td>';
                html += '</tr>';
                nombreTaller = value.taller_nombre;
            })
            html += '<tr><td class="text-center" colspan="8"><button id="btnSubmit" class="btn btn-large btn-primary m-3" type="submit" name="submit_form" >Enviar</button></td></tr>';
    
        $("#result").html(html);
        $('input[name="taller"]').val(nombreTaller);
        },
        error: function (xhr, ajaxOptions, thrownError) {
            alert(xhr.status);
            alert(thrownError);
          }
    });
    }

    
});
</script>
</html>