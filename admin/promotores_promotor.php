<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Ficha promotor</title>
    <meta charset="UTF-8" />
    <?php
    include('inc_head.php');
    ?>

</head>

<body>
    <?php
    include('inc_header.php');
    ?>
    <div class="container">
        <section>
            <h3>Promotor</h3>
            <!-- <h4>Definir si ve reparaciones finalizadas</h4> -->
            <div class="row justify-content-end m-5">

                <div class="col-6">
                    <table class="table border" id='listado1' align='center' border='1' cellpadding='2' cellspacing='0' width='90%'>

                        <?php
                        include('datos.php');

                        $id = $_REQUEST['id'];
                        $rs = "SELECT 
                            u.id AS id, 
                            LOWER(u.nombre) AS nombre, 
                        u.usuario, 
                        u.clave, 
                        LOWER(u.zona) AS zona,    
                        UPPER(u.funcion) AS funcion, 
                        u.proceso_nro
                        FROM fusiogas_promotores u
                        WHERE id = $id";

                        $result_rs = $conn->query($rs);

                        if ($result_rs->num_rows > 0) {
                            $row = $result_rs->fetch_assoc();
                        ?>
                            <tr>
                                <td>Apellido</td>
                                <td align="right"> <?= strtoupper($row['usuario']) . "</td></tr>";
                                                    echo "<tr><td>Nombre</td><td align='right'>" . ucwords($row['nombre']) . " </td></tr>";
                                                    echo "<tr><td>DNI</td><td align='right'>" . $row['clave'] . "</td></tr>";
                                                    echo "<tr><td>Zona</td><td align='right'>" . ucwords($row['zona']) . "</td></tr>";
                                                    echo "<tr><td>Función</td><td align='right'>" . $row['funcion'] . "</td></tr>";
                                                    echo "<tr><td>Siguiente nro de proceso</td><td align='right'>" . $row['proceso_nro'] . "</td>";
                                                    ?>
                            </tr>
                    </table>
                </div>
                <!-- permisos para borrar -->
                <div class="col-3 offset-1">
                    <?php
                            if ($row['id'] == 70 || $row['id'] == 105 || $row['id'] == 55 || $row['id'] == 79) {
                                //Si los usuarios son Administradores, no se pueden borrar 70 Menvielle, 109 May, 55 Rodriguez, Veld 79

                                echo '<div class="card">
                <div class="card-header">
                  USUARIO PROTEGIDO
                </div>
                <div class="card-body">
                  <h5 class="card-title">El usuario es administrador</h5>
                  <p class="card-text">El usuario no puede eliminarse porque el sistema dejaría de funcionar correctamente.</p>
                </div>
              </div>';
                            } else {
                    ?>
                        <a class="btn btn-danger btn-sm text-white" href='promotores_eliminar.php?id=<?= $row['id'] ?>'>eliminar</a>
                <?php
                            }
                            //necesario para mostrar las herramientas en proceso
                            $dni = $row['clave'];
                        }
                ?>
                </div>
        </section>

        <section>
            <!-- herramientas -->
            <div class="row">
                <div class="col mt-3">
                    <h4>Herramientas</h4>

                    <a id="btnCargarCorreo" class="btn btn-warning m-4" href="/fusiogas/admin/herramientas/herramienta_proceso_actualiza.php?actualizacionTipo=correoPendiente">CARGAR DATOS DE ENVIOS POR CORREO</a>

                    <?php
                    $correo_pendiente = false;

                    $rs = "SELECT
            p.herramienta_proceso_id,
            p.herramienta_proceso_usuario,
            p.herramienta_proceso_nro,
            p.herramienta_proceso_instalador,
            p.herramienta_proceso_tipo,
            p.herramienta_proceso_marca,
            p.herramienta_proceso_codigo,
			p.herramienta_proceso_estado,
            p.herramienta_proceso_observaciones_entrega,
            p.herramienta_proceso_envio_tipo,
            p.herramienta_proceso_envio_correo_nombre,
            DATE_FORMAT(p.herramienta_proceso_envio_correo_fecha,'%d-%m-%y') AS herramienta_proceso_envio_correo_fecha,
            DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,
            DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
            DATE_FORMAT(p.herramienta_proceso_fecha_taller_entrada,'%d-%m-%y') AS herramienta_proceso_fecha_taller_entrada,
            DATE_FORMAT(p.herramienta_proceso_fecha_taller_salida,'%d-%m-%y') AS herramienta_proceso_fecha_taller_salida,
            DATE_FORMAT(p.herramienta_proceso_devolucion_fecha,'%d-%m-%y') AS herramienta_proceso_devolucion_fecha,
            DATE_FORMAT(p.herramienta_proceso_fecha_final,'%d-%m-%y') AS herramienta_proceso_fecha_final,
            p.herramienta_proceso_recambio_inmediato,

            u.id,
            u.nombre,
            UPPER(u.usuario) as usuario,

            c.dni,
            LOWER(c.nombre) AS nombre,
            UPPER(c.apellido) AS apellido,
            c.id AS instaladorId

            FROM fusiogas_herramientas_procesos p
            LEFT JOIN fusiogas_promotores u
            ON p.herramienta_proceso_usuario = u.id

            LEFT JOIN fusiogas_capacitacion c
            ON p.herramienta_proceso_instalador = c.dni      

			WHERE u.id = '$_REQUEST[id]'

			ORDER BY FIELD(p.herramienta_proceso_estado, 'entregado', 'devuelto', 'reparado','taller', 'recibido', 'finalizado'), p.herramienta_proceso_id";

                    $result_rs = $conn->query($rs);

                    if ($result_rs->num_rows > 0) {
                    ?>
                        <table class="table table-success table-striped border small">
                            <tr class="text-center small">
                                <th>Proceso</th>
                                <th>Tipo</th>
                                <th>Cliente</th>
                                <th>Entrega</th>
                                <th>Recibida</th>
                                <th>Taller</th>
                                <th>Reparada</th>
                                <th>Devuelta</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                            <?php
                            while ($row = $result_rs->fetch_assoc()) {
                            ?>

                                <tr class="small text-center">
                                    <td><?php echo "<p><a class='btn btn-primary btn-sm' href='/fusiogas/admin/herramientas/herramienta_proceso_ficha.php?herramienta_proceso_id=" . $row['herramienta_proceso_id'] . "' >" . $row['herramienta_proceso_nro'] . "</a></p>"; ?></td>
                                    <td><?= $row['herramienta_proceso_tipo']; ?></td>
                                    <td><?php echo "<p><a class='btn btn-secondary btn-sm' href='/fusiogas/admin/inscripto_ficha.php?id=" . $row['instaladorId'] . "' > " . $row['apellido'] . "</a></p>"; ?></td>
                                    <td class="text-nowrap">
                                        <?php echo "Tipo: " . $row['herramienta_proceso_envio_tipo'] . " " . $row['herramienta_proceso_fecha_entrega'];

                                        //si es entrega inmediata
                                        if ($row['herramienta_proceso_recambio_inmediato'] == 'si') {
                                            echo '<br><br>Se entrega un equipo<br>en el momento<br>';
                                        }

                                        //si el envio es por correo y no se pusieron datos
                                        if ($row['herramienta_proceso_envio_correo_nombre'] == 'no' && $row['herramienta_proceso_envio_tipo'] == 'correo' && $row['herramienta_proceso_estado'] == 'entregado') {
                                            echo "<br><a class='btn btn-warning btn-sm' href='/fusiogas/admin/herramientas/herramienta_proceso_actualiza.php?herramienta_proceso_id=" . $row['herramienta_proceso_id'] . "&actualizacionTipo=correo'>envio pendiente</a>";
                                        } else {

                                            if ($row['herramienta_proceso_envio_correo_fecha']) {
                                                echo "<br>Despachado: " . $row['herramienta_proceso_envio_correo_fecha'];
                                            }
                                        }

                                        //verifica si hay correo pendiente para mostrar boton
                                        if ($row['herramienta_proceso_envio_tipo'] == 'correo' && $row['herramienta_proceso_envio_correo_fecha'] == '') {
                                            $correo_pendiente = true;
                                        }

                                        ?></td>

                                    <td class="text-nowrap"><?= $row['herramienta_proceso_fecha_recepcion']; ?></td>
                                    <td class="text-nowrap"><?= $row['herramienta_proceso_fecha_taller_entrada']; ?></td>
                                    <td class="text-nowrap"><?= $row['herramienta_proceso_fecha_taller_salida']; ?></td>
                                    <td class="text-nowrap"><?= $row['herramienta_proceso_devolucion_fecha']; ?></td>
                                    <td class="text-uppercase text-center small"><?php
                                                                                    if ($row['herramienta_proceso_estado'] == 'devuelto' && $row['herramienta_proceso_recambio_inmediato'] != 'si') {
                                                                                        echo '<a class="btn btn-sm text-light bg-danger" href="/fusiogas/admin/herramientas/herramienta_proceso_entrega_cliente.php?dni=' . $row['herramienta_proceso_instalador'] . '">ENTREGA AL CLIENTE PENDIENTE</a>';
                                                                                    } else {
                                                                                        if ($row['herramienta_proceso_recambio_inmediato'] == 'si') {
                                                                                            echo 'Finalizado para el cliente. Equipo a reparar en etapa: ' . $row['herramienta_proceso_estado'];
                                                                                        } else {
                                                                                            echo $row['herramienta_proceso_estado'];
                                                                                        }
                                                                                    }; ?></td>
                                    <td>

                                    </td>
                                </tr>

                            <?php

                            }
                            ?>
                        </table>
                    <?php

                    }
                    ?>

                </div>

            </div>
    </div>
    </section>
    </div>
    <?php $conn->close(); ?>
</body>
<script>
    $(document).ready(function() {
        //boton de correo pendiente. Se desactiva si no hay nada para marcar
        const activaCorreo = '<?php echo $correo_pendiente; ?>';
        console.log(activaCorreo);
        if (activaCorreo != '1') {
            $('#btnCargarCorreo').hide();
        }
    });
</script>

</html>