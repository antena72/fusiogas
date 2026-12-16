<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Herramienta :: proceso</title>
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

            <h3>Herramientas</h3>

            <div class="row justify-content-center">
                <div id="boxEquipos" class="col-12 p-2 ">
                    <div class=" p-2 ">
                        <div id="mensaje"></div>
                    </div>
                </div>
                <div class="col-10">

                    <form id="altaProceso" class="bg-white border col-10 offset-1 p-2" action="herramienta_proceso_guardar.php" method="post">
                        <!-- toma el usuario, proceso y tipo de actualizacion-->
                        <input type="hidden" name="herramienta_proceso_usuario" value="<?= $_SESSION['s_id']; ?> ">
                        <input type="hidden" name="herramienta_proceso_id" value="<?= $_REQUEST['herramienta_proceso_id']; ?> ">

                        <?php
                        //busca en la base según tipo de actualizacion
                        $actualizacionTipo = $_REQUEST['actualizacionTipo'];

                        switch ($actualizacionTipo) {
                            case "correo":
                                $query = 'WHERE herramienta_proceso_id = "' . $_REQUEST['herramienta_proceso_id'] . '"';
                                $hidden = '<input type="hidden" name="actualizacionTipo" value="correo" />';
                                break;
                            case "correoPendiente":
                                $query = 'WHERE herramienta_proceso_usuario = ' . $_SESSION['s_id'] . ' AND (herramienta_proceso_envio_tipo LIKE "correo" AND  herramienta_proceso_envio_correo_nombre LIKE "no" AND herramienta_proceso_estado LIKE "entregado" )';
                                $hidden = '<input type="hidden" name="actualizacionTipo" value="correoPendiente" />';
                                $detalle = 'Equipos entregados al promotor para su reparación que se enviarán por correo';
                                break;
                            case "taller":
                                $query = 'WHERE herramienta_proceso_id = "' . $_REQUEST['herramienta_proceso_id'] . '"';
                                $hidden = '<input type="hidden" name="actualizacionTipo" value="taller" />';
                                break;
                            case "devolucion":
                                $query = 'WHERE herramienta_proceso_id = "' . $_REQUEST['herramienta_proceso_id'] . '"';
                                $hidden = '<input type="hidden" name="actualizacionTipo" value="devolucion" />';
                                break;
                        };
                        //tipo de actualizacion
                        echo $hidden;
                        $rs = "SELECT
                        p.herramienta_proceso_id,
                        p.herramienta_proceso_usuario,
                        p.herramienta_proceso_nro,
                        p.herramienta_proceso_instalador,
                        p.herramienta_proceso_tipo,
                        p.herramienta_proceso_marca,
                        p.herramienta_proceso_codigo,
                        p.herramienta_proceso_estado,
                        p.herramienta_proceso_envio_tipo,
                        p.herramienta_proceso_observaciones_entrega,
                        DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,
                        p.herramienta_proceso_envio_correo_nombre,
                        DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
                        DATE_FORMAT(p.herramienta_proceso_fecha_taller_entrada,'%d-%m-%y') AS herramienta_proceso_fecha_taller_entrada,
                        p.herramienta_proceso_taller_nombre,
                        p.herramienta_proceso_devolucion_tipo,
                        DATE_FORMAT(p.herramienta_proceso_devolucion_fecha,'%d-%m-%y') AS herramienta_proceso_devolucion_fecha,
                        p.herramienta_proceso_devolucion_correo_nombre,	
                        p.herramienta_proceso_devolucion_correo_nro,	
                        p.herramienta_proceso_devolucion_correo_observaciones,	
                        

                        u.id,
                        u.nombre AS usuario_nombre,
                        UPPER(u.usuario) AS usuario_apellido,

                        c.dni,
                        LOWER(c.nombre) AS nombre,
                        UPPER(c.apellido) AS apellido,
                        c.id AS instaladorId,

                        t.taller_id,
                        t.taller_nombre

                        FROM fusiogas_herramientas_procesos p
                        LEFT JOIN fusiogas_promotores u
                        ON p.herramienta_proceso_usuario = u.id

                        LEFT JOIN fusiogas_capacitacion c
                        ON p.herramienta_proceso_instalador = c.dni

                        LEFT JOIN fusiogas_herramientas_talleres t
                        ON p.herramienta_proceso_taller_nombre = t.taller_id

                       $query
                        ";

                        $result_rs = $conn->query($rs);
                        
                        $i = 1;
                        if ($result_rs->num_rows > 0) {
                            $num_rows = mysqli_num_rows($result_rs);
                        
                            if ($actualizacionTipo == 'correoPendiente') {
                                echo '<h4 class="bg-secondary p-2 text-white">Las herramientas seleccionadas tendrán los mismos datos de correo</h4>';
                                echo '<p class="small border p-1">'.$num_rows.' '.$detalle.'</p>';
                                echo '<div class="row m-3">';
                                while ($row = $result_rs->fetch_assoc()) { 
                            
                                    echo '<div class="form-check">';
                                    echo '<input class="form-check-input" type="checkbox" name="listaCorreo[' . $row['herramienta_proceso_id'] . ']" id="flexCheckChecked" checked>';
                                    echo '<label class="form-check-label" for="flexCheckChecked"> ' . $i . ') ' . $row['herramienta_proceso_nro'];
                                    echo '</label></div>';
                                    $i++;
                                }
                               
                        ?>
                </div>
                <div id="datosCorreo" class="row">
                    <div class="col mb-3">
                        <h4 class="bg-secondary p-2 text-white">Datos del correo</h4>
                    </div>
                    <div class="row ml-2 align-items-center">
                        <div class="col-auto">
                            <label for="envioNombre" class="col-form-label">Nombre del Correo</label>
                        </div>
                        <div class="col-auto">
                            <input type="text" id="envioNombre" class="form-control" name="herramienta_proceso_envio_correo_nombre" aria-describedby="passwordHelpInline">
                        </div>
                    </div>
                    <div class="row ml-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="envioNro" class="col-form-label">Nro de envio</label>
                        </div>
                        <div class="col-auto">
                            <input type="text" id="envioNro" class="form-control" name="herramienta_proceso_envio_correo_nro" aria-describedby="passwordHelpInline">
                        </div>
                    </div>
                    <div class="row ml-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="envioObservaciones" class="col-form-label">Observaciones</label>
                        </div>
                        <div class="col-auto">
                            <textarea class="form-control" id="exampleFormControlTextarea1" name="herramienta_proceso_devolucion_correo_observaciones" rows="3"></textarea>
                        </div>

                    </div>
            <?php
                                echo "</table>";
                            } elseif ($actualizacionTipo == 'taller') {

                                $row = $result_rs->fetch_assoc();
                                $taller = $row['herramienta_proceso_taller_nombre'];
                                //    echo $taller;
                            }elseif($actualizacionTipo == 'devolucion'){
                                $row = $result_rs->fetch_assoc();
                                //guarda variables de tipo de devolucion
                                $devolucionTipo = $row['herramienta_proceso_devolucion_tipo'];
                                $devolucionFecha = $row['herramienta_proceso_devolucion_fecha'];
                                $devolucionCorreoNombre = $row['herramienta_proceso_devolucion_correo_nombre'];
                                $devolucionCorreoNro = $row['herramienta_proceso_devolucion_correo_nro'];
                                $devolucionCorreoObserva = $row['herramienta_proceso_devolucion_correo_observaciones'];
                            }
                        } else {
                            //echo '<h4 class="bg-white p-5" >No hay registros</h4>';
                        }
                       
            ?>


            <!-- //correo -->
            <?php
            if ($actualizacionTipo == 'correo') {
            ?>
                <div id="datosCorreo" class="row">
                    <div class="col mb-3">
                        <h4 class="bg-secondary p-2 text-white">Datos del correo</h4>
                    </div>
                    <div class="row ml-2 align-items-center">
                        <div class="col-auto">
                            <label for="envioNombre" class="col-form-label">Nombre del Correo</label>
                        </div>
                        <div class="col-auto">
                            <input type="text" id="envioNombre" class="form-control" name="herramienta_proceso_envio_correo_nombre" aria-describedby="passwordHelpInline">
                        </div>
                    </div>
                    <div class="row ml-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="envioNro" class="col-form-label">Nro de envio</label>
                        </div>
                        <div class="col-auto">
                            <input type="text" id="envioNro" class="form-control" name="herramienta_proceso_envio_correo_nro" aria-describedby="passwordHelpInline">
                        </div>
                    </div>
                    <div class="row ml-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="envioObservaciones" class="col-form-label">Observaciones</label>
                        </div>
                        <div class="col-auto">
                            <textarea class="form-control" id="exampleFormControlTextarea1" name="herramienta_proceso_envio_correo_observaciones" rows="3"></textarea>
                        </div>

                    </div>
                <?php
                // taller
            } elseif ($actualizacionTipo == 'taller') {
                ?>
                    <div class="row">
                        <div class="col-12 mb-3">
                            <h4 class="bg-secondary p-2 text-white">Asignar taller</h4>
                        </div>
                        <div id="listaTaller" class="col mb-3">
                            <div class="">
                            <select id="talleres" class="selectListTalleres form-select" name="taller">
                                <?php 
                                if ($row['taller_id']) {
                                    echo '<option value="'.$row['taller_id'].'" selected>'.$row['taller_nombre'].'</option>';
                                }else{
                                    echo '<option>Seleccionar Taller</option>';
                                }
                                ?>
                              
                            </select>
                             
                            </div>
                        </div>

                    </div>
                <?php
            } elseif ($actualizacionTipo == 'devolucion') {
                ?>
                    <div id="datosCorreo" class="row">
                        <div class="col-12 mb-3">
                            <h4 class="bg-secondary p-2 text-white">Datos de devolución <?= $row['herramienta_proceso_devolucion_tipo']; ?></h4>
                        </div>
                        <div class="col-1">
                            <label for="">Tipo</label>
                        </div>
                        <div class="col-4">
                            <div class="form-check form-check-inline">
                                <?php radio_checked($devolucionTipo, 'presencial', 'herramienta_proceso_devolucion_tipo'); ?>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-check form-check-inline">
                                <?php radio_checked($devolucionTipo, 'correo', 'herramienta_proceso_devolucion_tipo'); ?>
                            </div>
                        </div>
                    </div>

                    <div class="row ml-2 align-items-center">
                        <div class="col-auto">
                            <label for="envioNombre" class="col-form-label">Nombre del Correo</label>
                        </div>
                        <div class="col-auto">
                            <input type="text" id="envioNombre" class="form-control" name="herramienta_proceso_devolucion_correo_nombre" value="<?= $devolucionCorreoNombre ?>">
                        </div>
                    </div>
                    <div class="row ml-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="envioNro" class="col-form-label">Nro de envio</label>
                        </div>
                        <div class="col-auto">
                            <input type="text" id="envioNro" class="form-control" name="herramienta_proceso_devolucion_correo_nro" value="<?= $devolucionCorreoNro ?>">
                        </div>
                    </div>
                    <div class="row ml-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="envioObservaciones" class="col-form-label">Observaciones</label>
                        </div>
                        <div class="col-auto">
                            <textarea class="form-control" id="exampleFormControlTextarea1" name="herramienta_proceso_devolucion_correo_observaciones" rows="3"><?= $devolucionCorreoObserva; ?></textarea>
                        </div>

                    </div>
                <?php
                 $conn->close();
            }
                ?>


                <div class="row mt-3">
                    <div class="col text-center">
                        <!-- <button id="btnSubmit" class="btn btn-primary m-3" type="submit" name="submit_form">Enviar</button> -->

                        <button id="btnSubmit" class="g-recaptcha btn btn-primary m-3"
                        data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
                        data-callback='onSubmit'
                        data-action='submit'>
                        Enviar
                </button>
                    </div>
                </div>
                </form>
                </div>


                </div>

        </section>
    </div>
</body>
<script>
    $(document).ready(function() {
        //pone datos en lista de talleres disponibles
        datosTaller('selectListTalleres');
        //Si hay mas talleres, se pueden agrerar en el array
        //listaTalleres('checklist','herramienta_proceso_taller_nombre',['Luis Villaroel'],'#listaTaller');
    })
</script>


<script>
        function onSubmit(token) {
                document.getElementById("altaProceso").submit();
        }
</script>
</html>