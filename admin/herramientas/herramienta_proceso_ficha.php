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
            <h3>Proceso: ficha</h3>

            <div class="row justify-content-end m-5">

                <div class="row m-2">

                    <table class="table table-striped">
                        <?php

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
                        p.herramienta_proceso_observaciones_entrega,

                        DATE_FORMAT(p.herramienta_proceso_envio_correo_fecha,'%d-%m-%y') AS herramienta_proceso_envio_correo_fecha, 
                        p.herramienta_proceso_envio_correo_nombre, 
                        p.herramienta_proceso_envio_correo_nro, 
                        p.herramienta_proceso_envio_correo_observaciones,

                        DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
                        p.herramienta_proceso_recibir_usuario,
                        p.herramienta_proceso_recibir_observaciones,

                        DATE_FORMAT(p.herramienta_proceso_fecha_taller_entrada,'%d-%m-%y') AS herramienta_proceso_fecha_taller_entrada,
                        DATE_FORMAT(p.herramienta_proceso_fecha_taller_salida,'%d-%m-%y') AS herramienta_proceso_fecha_taller_salida,
                        p.herramienta_proceso_taller_nombre,
                        p.herramienta_proceso_taller_remito,
                        p.herramienta_proceso_devolucion_tipo,
                        DATE_FORMAT(p.herramienta_proceso_devolucion_fecha,'%d-%m-%y') AS herramienta_proceso_devolucion_fecha,
                        p.herramienta_proceso_devolucion_correo_nombre,	
                        p.herramienta_proceso_devolucion_correo_nro,	
                        p.herramienta_proceso_devolucion_correo_observaciones,	
                        DATE_FORMAT(p.herramienta_proceso_fecha_final,'%d-%m-%y') AS herramienta_proceso_fecha_final,
                        p.herramienta_proceso_recambio_inmediato,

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
                        ON herramienta_proceso_usuario = u.id

                        LEFT JOIN fusiogas_capacitacion c
                        ON p.herramienta_proceso_instalador = c.dni

                        LEFT JOIN fusiogas_herramientas_talleres t
                        ON p.herramienta_proceso_taller_nombre = t.taller_id

                        WHERE herramienta_proceso_id = '$_REQUEST[herramienta_proceso_id]'
                        ";

                        $result_rs = $conn->query($rs);

                        if ($result_rs->num_rows > 0) {
                            $row = $result_rs->fetch_assoc();
                        ?>
                            <tr>
                                <th>Nro proceso</th>
                                <td>
                                    <h2><?= $row['herramienta_proceso_nro']; ?></h2>
                                </td>

                                <td class="bg-warning text-center">
                                    <p class="text-uppercase"><?= $row['herramienta_proceso_estado']; ?></p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p><?= strtoupper($row['herramienta_proceso_tipo']) . "</p></td> <td><p>Artículo: " . $row['herramienta_proceso_codigo'] . "</p></td> <td><p>Marca: " . $row['herramienta_proceso_marca'] . "</p></td>"; ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <td>
                                    <p>Cliente: <?= "<a class='btn btn-secondary btn-sm' href='/fusiogas/admin/inscripto_ficha.php?id=" . $row['instaladorId'] . "' > " . $row['herramienta_proceso_instalador'] . "</a> "; ?>
                                        <?= $row['apellido'] . ", " . ucwords($row['nombre']); ?></p>
                                </td>

                                <td colspan="2">
                                    <p>Responsable: <?= $row['herramienta_proceso_usuario']?> <a class='btn btn-secondary btn-sm' href="/fusiogas/admin/promotores_promotor.php?id=<?= $row['id']; ?>"><?= $row['usuario_apellido'] . ", " . $row['usuario_nombre']; ?></a></p>
                                </td>
                            </tr>
                            <tr>
                                <!-- Entrega del cliente al promotor -->
                                <td>Fecha de entrega <?= $row['herramienta_proceso_fecha_entrega']; ?></td>
                                <td colspan="2">Tipo de envio: <?= $row['herramienta_proceso_envio_tipo'] ?></td>
                            </tr>

                            <tr>
                                <td colspan='3'>
                                    <p>Observaciones: <?= $row['herramienta_proceso_observaciones_entrega']; ?>
                                </td>
                            </tr>
                    </table>

                        <!-- transito -->
                            <?php
                            //si no es recambio en el momento se muestran las etapas
                          // if ($row['herramienta_proceso_recambio_inmediato'] == 'no' ) {
                                
                           
                            if ($row['herramienta_proceso_envio_tipo'] == 'correo') {
                                echo ' <table class="table table-striped">';
                                echo '<tr><h4>TRANSITO</h4></tr>';
                                echo '<tr>';
                                echo '<td>Fecha de envio: ' . $row['herramienta_proceso_envio_correo_fecha'] . '</td>';
                                echo '<td>Correo: ';

                                if($row['herramienta_proceso_envio_correo_nombre'] != 'no'){
                                    echo $row['herramienta_proceso_envio_correo_nombre'];
                                }else{
                                    echo 'pendiente';
                                }
                                 
                                echo '</td>';
                                echo '<td>Nro de envio: ' . $row['herramienta_proceso_envio_correo_nro'] . '</td>';
                                echo '</tr>';
                                echo '<tr>';
                                echo '<td colspan="3">Observaciones: ' . $row['herramienta_proceso_envio_correo_observaciones'] . '</td>';
                                echo '</tr>';
                                echo '</table>';
                            }
                            ?>
                            
                         <!-- Recepcion en oficina -->
                         
                        <table class="table table-striped">
                            <tr class="bg-success"><h4>TRANSITO</h4></tr>
                            <tr>
                                <td>Fecha de recepción: <?= $row['herramienta_proceso_fecha_recepcion']; ?></td>
                                <td>Recibió: <span id="mostrarPromotor"><?php $promotor = $row['herramienta_proceso_recibir_usuario']; ?></span></td>
                            </tr>
                            <tr>
                                <td colspan="2">Observaciones: <?= $row['herramienta_proceso_recibir_observaciones']; ?></td>
                            </tr>
                        </table>

                            <!-- Taller -->
                        <table class="table">
                            <tr class="bg-success"><h4>TALLER</h4></tr>
                            <tr>                 
                                <td>Fecha entrada: <?= $row['herramienta_proceso_fecha_taller_entrada']; ?></td>
                                <td>Taller asignado: <?= $row['taller_nombre']; ?> <a class="btn btn-sm btn-outline-secondary" href="herramienta_proceso_actualiza.php?herramienta_proceso_id=<?= $row['herramienta_proceso_id']?>&actualizacionTipo=taller"> editar </a> </td>
                            </tr>
                            <tr>
                                <td>Remito: <?php echo str_pad($row['herramienta_proceso_taller_remito'], 8, '0', STR_PAD_LEFT); ?></td>
                                <td>Fecha salida: <?= $row['herramienta_proceso_fecha_taller_salida']?></td>
                            </tr>
                        </table>
<?php 
 //}//fin devolucion no inmediata
?>

                            <!-- Devolución -->
                            
                            <div class="row  pb-1">
                                <div class="col-4 text-left">
                                <h4>DEVOLUCIÓN</h4> 
                                </div>
                                <div class="col-8 text-end">
                                <a class="btn btn-sm btn-success" href="herramienta_proceso_actualiza.php?herramienta_proceso_id=<?= $_REQUEST['herramienta_proceso_id']?>&actualizacionTipo=devolucion">editar datos</a>  
                                </div>
                            </div>
                            
                        <table class="table table-striped">
                            <tr>
                                <td>Tipo de devolución: <?php 
                                 if ($row['herramienta_proceso_recambio_inmediato'] == 'no' ) {
                                   echo $row['herramienta_proceso_devolucion_tipo'];
                                }else{
                                    echo 'Se entregó un equipo de recambio en el momento.<br>';
                                    echo $row['herramienta_proceso_devolucion_tipo'];
                                }
                                 
                                ?></td>
                                <td>Fecha de Devolución: <?= $row['herramienta_proceso_devolucion_fecha']; ?></td>
                            </tr>
                            <tr>
                                <td>Correo: <?= $row['herramienta_proceso_devolucion_correo_nombre']; ?></td>
                                <td>Nro envio: <?= $row['herramienta_proceso_devolucion_correo_nro']; ?></td>
                               
                            </tr>
                            <tr>
                                <td colspan="2"><?= $row['herramienta_proceso_devolucion_correo_observaciones']; ?> </td>
                            </tr>
                        </table>

                        <!-- finalizado -->
                        <?php 
                            if ($row['herramienta_proceso_fecha_final']) {
                        ?>
                        <div class="row  pb-1">
                                <div class="col-4 text-left">
                                <h4>DEVOLUCIÓN</h4> 
                                </div>
                                
                            </div>
                            <table class="table table-striped">
                                <tr>
                                    <td>El cliente recibe el equipo reparado<?= $row['herramienta_proceso_fecha_final']?></td>
                                </tr>
                            </table>
                        <?php
                        }
                        ?>
                        

                        <?php
                        }
                        $conn->close();
                        ?>
                    
                </div>
        </section>
    </div>
</body>
<script>
$(document).ready(function() {
    let valuePromotor = <?php echo $promotor; ?>;
    //busca promotor y pone el nombre
    datosPromotor(valuePromotor, 'mostrarPromotor');
})
   
</script>
</html>