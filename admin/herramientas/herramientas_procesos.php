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
            <h3>Procesos activos: <?= $_REQUEST['listadoTipo']; ?></h3>
     
            <div class="row justify-content-end mx-1 my-5">

            <div class="row m-2">

                <table class="table table-striped">
                    <?php
                    //reparacion-taller

                    //Verifica el tipo de listado
                    // todos / prestamos / reparación 
                    $listadoTipo = $_REQUEST['listadoTipo'] ;

                    switch ($listadoTipo) {
                        case "finalizados":
                            $listado = ' WHERE  p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_fecha_final > 0 ';
                            $fechaEstado = 'Fecha de Terminado';
                            $tipo = 'finalizado';
                            $explicacion = 'Equipos que fueron reparados y recibidos por el promotor a cargo.';
                            break;
                        case "estado":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_fecha_final IS NULL ORDER BY p.herramienta_proceso_estado';
                            $fechaEstado = 'no';
                            $tipo = 'estado';
                            $camposExtra = '<th>Estado</th>';
                            $explicacion = 'Equipos en algún estadío de reparación activa ordenados por su estado en el proceso.';
                          break;
                        case  "prestamo":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "prestamo" AND herramienta_proceso_fecha_final IS NULL ';
                            $fechaEstado = 'Fecha de entregada';
                            $tipo = 'prestamo';
                            $explicacion = 'Equipos en algún estadío de préstamo.';
                            break;
                        case "reparacion":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_fecha_final IS NULL ';
                            $fechaEstado = 'Fecha de entregada';
                            $tipo = 'reparacion';
                            $explicacion = 'Equipos en algún estadío de reparación activa.';
                            break;
                        case "reparacion-entregadas":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "entregado" ';
                            $fechaEstado = 'Fecha de entregada';
                            $tipo = 'reparacion-entregadas';
                            $camposExtra = '<th></th>';
                            $boton = 'guardar-recibido';
                            $explicacion = 'Equipos entregados al promotor para su reparación.';
                            break;
                        case "reparacion-recibidas":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "recibido" ';
                            $fechaEstado = 'Fecha de recibida';
                            $tipo = 'reparacion-recibidas';
                            $camposExtra = '<th>Taller Asignado</th>';
                            $explicacion = 'Equipos recibidos en la oficina para reparar.';
                            break;
                            //taller
                            //Sin taller asignado
                        case "reparacion-taller-pendiente":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "recibido" AND herramienta_proceso_taller_nombre != "" ';
                            $fechaEstado = 'Fecha de recibida';
                            $explicacion = 'Equipos para reparar sin taller asignado.';
                            break;
                            //En taller
                        case "reparacion-taller":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "taller" ';
                            $fechaEstado = 'Fecha de entrada';
                            $tipo = "reparacion-taller";
                            $camposExtra = '<th>Taller</th><th>Días</th><th></th>';
                            $explicacion = 'Equipos que fueron retirados por el taller y se están reparando.';
                            break;
                        case "reparacion-taller-demorado":
                                $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "taller" AND (DATEDIFF(CURDATE(), p.herramienta_proceso_fecha_taller_entrada) > 20)';
                                $fechaEstado = 'Fecha de entrada';
                                $tipo = "reparacion-taller";
                                $camposExtra = '<th>Taller</th><th>Días</th><th></th>';
                                $explicacion = 'Equipos que llevan más de 20 días en taller.';
                            break;
                        case "reparadas":
                            //no terminada
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND (herramienta_proceso_estado LIKE "reparado" AND herramienta_proceso_devolucion_tipo LIKE "presencial") OR (herramienta_proceso_devolucion_tipo LIKE "correo" AND herramienta_proceso_estado LIKE "devuelto" AND herramienta_proceso_devolucion_correo_nombre LIKE "") OR herramienta_proceso_estado LIKE "reparado" ';
                            $fechaEstado = 'Fecha de entrada';
                            $tipo = "reparadas";
                            $boton = 'correoYPresencial';
                            $camposExtra = '<th>Tipo devolución</th>';
                            $explicacion = 'Equipos reparados que se entregan personalmente, y por correo pero que aún no tienen datos de envio. Por defecto se asigna el mismo método de devolución que tuvo cuando se entregó.';
                            break;
                        case "devueltas-correo":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "devuelto" AND herramienta_proceso_devolucion_tipo LIKE "%correo%" ';
                            $fechaEstado = 'Fecha de envio';
                            $tipo = "devueltas-correo";
                            $camposExtra = '<th>Tipo devolución</th><th></th>';
                            $explicacion = 'Equipos reparados que se devuelven por correo y fueron enviados';
                            break;
                        case "devueltas-presencial":
                            $listado = ' WHERE p.herramienta_proceso_tipo LIKE "reparacion" AND herramienta_proceso_estado LIKE "devuelto" AND herramienta_proceso_devolucion_tipo LIKE "presencial"';
                            $fechaEstado = 'Fecha de entrega';
                            $tipo = "devueltas-presencial";
                            $camposExtra = '<th>Tipo devolución</th><th></th>';
                            $explicacion = 'Equipos reparados que se devuelven a través del promotor responsable';
                            break;
                        default:
                            $listado = ' WHERE herramienta_proceso_fecha_final IS NULL ';
                      };

                      if($boton == 'guardar-recibido'){
                        echo '<a class="btn btn-warning mb-4" href="herramientas_proceso_recibir.php?tipo=inicial">Marcar recibidos</a>';
                    }elseif ($boton == 'correoYPresencial') {
                        echo '<div class="col-6"><a class="btn btn-warning mb-4" href="https://industriassaladillo.com.ar/fusiogas/admin/herramientas/herramientas_proceso_recibir.php?tipo=envioCorreo">Devolver por correo</a>';
                        echo '<a class="btn btn-warning mb-4" href="https://industriassaladillo.com.ar/fusiogas/admin/herramientas/herramientas_proceso_recibir.php?tipo=entregarPromotor">Devolver en mano</a></div>';
                    }

                     $rs = "SELECT
                        p.herramienta_proceso_id,
                        p.herramienta_proceso_usuario,
                        p.herramienta_proceso_nro,
                        p.herramienta_proceso_instalador,
                        p.herramienta_proceso_tipo,
                        p.herramienta_proceso_envio_tipo,
                        p.herramienta_proceso_marca,
                        p.herramienta_proceso_codigo,
                        p.herramienta_proceso_estado,
                        p.herramienta_proceso_observaciones_entrega,
                        DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,
                        DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
                        p.herramienta_proceso_taller_nombre,
                        DATE_FORMAT(p.herramienta_proceso_fecha_taller_entrada,'%d-%m-%y') AS herramienta_proceso_fecha_taller_entrada,
                        DATE_FORMAT(p.herramienta_proceso_fecha_taller_salida,'%d-%m-%y') AS herramienta_proceso_fecha_taller_salida,
                        DATE_FORMAT(p.herramienta_proceso_devolucion_fecha,'%d-%m-%y') AS herramienta_proceso_devolucion_fecha,
                        DATE_FORMAT(p.herramienta_proceso_fecha_final,'%d-%m-%y') AS herramienta_proceso_fecha_final,
                        p.herramienta_proceso_devolucion_tipo,
                        p.herramienta_proceso_devolucion_correo_nombre,
                        p.herramienta_proceso_estado,
                        DATEDIFF(CURDATE(), p.herramienta_proceso_fecha_taller_entrada ) + 1  AS dias_taller,

                        u.id,
                        u.nombre,
                        UPPER(u.usuario) as usuario,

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

                        $listado

                        ";

                    $result_rs = $conn->query($rs);

                    if ($result_rs->num_rows > 0) {
                        
                    ?>
<span class="bg-secondary text-white p-3"  id="explicacion"><?= $explicacion; ?></span>
                        <tr class="text-center" >
                            <th>Nro proceso</th>                    
                            <th>Promotor</th>
                            <th>Instalador</th>                
                            <th>Artículo</th>
                            <?php 
                            if ($fechaEstado != 'no') {
                                echo "<th>".$fechaEstado."</th>"; 
                            }
                            ?>
                            <?= $camposExtra; ?>
  
                        </tr>
                    <?php
                        while ($row = $result_rs->fetch_assoc()) {
                            echo "<tr class='text-center'>";
                            echo "<td><a class='btn btn-primary btn-sm' href='herramienta_proceso_ficha.php?herramienta_proceso_id=" . $row['herramienta_proceso_id'] . "' >" . $row['herramienta_proceso_nro'] . "</a></td>";
                            echo "<td><a class='btn btn-secondary btn-sm' href='/fusiogas/admin/promotores_promotor.php?id=" . $row['id']. "'>" . $row['usuario'] . "</a></td>";
                            echo "<td><a class='btn btn-secondary btn-sm' href='/fusiogas/admin/inscripto_ficha.php?id=" . $row['instaladorId'] . "' > " . $row['apellido'] ." ".$row['nombre'] ."</a></td>";   
                            echo "<td>" . $row['herramienta_proceso_codigo'] . "</td>";
                           

                            //muestra campos
                            switch ($tipo) {
                                case 'reparacion-entregadas': 
                                    $mostrar = "<td><p>" . $row['herramienta_proceso_fecha_entrega'] . "</td>";
                                    break;
                                case 'reparacion-recibidas':
                                    $mostrar = "<td>" . $row['herramienta_proceso_fecha_recepcion'] . "</td><td>".$row['taller_nombre']."</td>";
                                    break;
                                case 'reparacion-taller':
                                    $mostrar = "<td>" . $row['herramienta_proceso_fecha_taller_entrada'] . "</td> <td>".$row['taller_nombre']."</td><td>".$row['dias_taller']."</td>";
                                    break;
                                case 'reparacion-taller-demorado':
                                    $mostrar = "<td>" . $row['herramienta_proceso_fecha_taller_entrada'] . "</td> <td>".$row['taller_nombre']."</td><td>".$row['dias_taller']."</td>";
                                    break;
                                    
                                case 'reparadas':
                                    $mostrar = "<td>" . $row['herramienta_proceso_fecha_taller_salida'] . "</td> <td>".$row['herramienta_proceso_devolucion_tipo']."</td>";
                                    break;
                                case 'devueltas-correo':
                                    $mostrar = "<td>" . $row['herramienta_proceso_devolucion_fecha'] . "</td> <td>".$row['herramienta_proceso_devolucion_tipo']." ".$row['herramienta_proceso_devolucion_correo_nombre']."</td>";
                                    break;
                                case 'devueltas-presencial':
                                    $mostrar = "<td>" . $row['herramienta_proceso_devolucion_fecha'] . "</td> <td>".$row['herramienta_proceso_devolucion_tipo']."</td>";
                                    break;
                                case 'todo':
                                    $mostrar = "<td><p>" . $row['herramienta_proceso_fecha_entrega'] . "</td>";
                                    break;
                                case 'prestamo':
                                    $mostrar = "<td><p>" . $row['herramienta_proceso_fecha_entrega'] . "</td>";
                                    break;
                                case 'reparacion':
                                    $mostrar = "<td><p>" . $row['herramienta_proceso_fecha_entrega'] . "</td>";
                                    break;
                                case 'estado':
                                    $mostrar = "<td><p>" . $row['herramienta_proceso_estado'] . "</td>";
                                    break;
                                case 'finalizado':
                                    $mostrar = "<td>" . $row['herramienta_proceso_fecha_final'] . "</td>";
                                    break;
                                }
                                                       
                            echo $mostrar;
                       
                            echo "<td><a class='btn btn-primary btn-sm' href='herramienta_proceso_ficha.php?herramienta_proceso_id=" . $row['herramienta_proceso_id'] . "'>ver</a></td>";
                            echo "</tr>";
                        }
                    }else{
                        echo '<h4 class="bg-white p-4">No hay registros disponibles.</h4>';
                    }
                    $conn->close();
                    ?>
                </table>
               
            </div>
        </section>
    </div>
</body>

</html>