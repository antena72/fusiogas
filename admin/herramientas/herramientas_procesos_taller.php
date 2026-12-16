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

$tallerNombre = 'Luis Villaroel';
    ?>
    <div class="container">
        <section>
            <h3>TALLER </h3>
                <h4>Vista para el taller <?= $tallerNombre; ?> </h4>
            <div class="row justify-content-end m-5">

            <div class="row m-2">
                <div class="col-10">
               
                    <?php
                    //reparacion-taller. Muestra a cada taller sus equipos pedientes y en consignación
                    $tit_retiro = true;
                    $tit_reparacion = true;

                     $rs = "SELECT
                        p.herramienta_proceso_id,
                        p.herramienta_proceso_nro,
                        p.herramienta_proceso_codigo,
                        p.herramienta_proceso_marca,
                        p.herramienta_proceso_estado,
                        DATE_FORMAT(p.herramienta_proceso_fecha_recepcion,'%d-%m-%y') AS herramienta_proceso_fecha_recepcion,
                        p.herramienta_proceso_taller_nombre,
                        DATE_FORMAT(p.herramienta_proceso_fecha_taller_entrada,'%d-%m-%y') AS herramienta_proceso_fecha_taller_entrada

                        FROM fusiogas_herramientas_procesos p
                        
                        WHERE p.herramienta_proceso_taller_nombre LIKE '$tallerNombre'
                        AND (herramienta_proceso_estado LIKE 'recibido' OR herramienta_proceso_estado LIKE 'taller')

                        ORDER BY p.herramienta_proceso_estado, p.herramienta_proceso_id
                        ";

                    $result_rs = $conn->query($rs);

                    if ($result_rs->num_rows > 0) {
                    ?>

                    <?php
                        while ($row = $result_rs->fetch_assoc()) {
                            // echo '<tr><td>'. $row['herramienta_proceso_nro'].' '.$row['herramienta_proceso_estado'].' '.$row['herramienta_proceso_fecha_taller_entrada'].'</td></tr>';
                           //si el estado es recibido => entra en grupo para buscar
                           if($row['herramienta_proceso_estado'] == 'recibido'){
                                if ($tit_retiro) {
                                    echo ' <table class="table table-striped">';
                                   echo '<tr class="text-center"><td colspan="4"><h4>RETIRO</h4</td></tr>';
                                   echo '<tr class="text-center"><th>Nro de proceso</th><th>Artículo</th><th>Marca</th><th>Disponible desde</th></tr>';
                                   $tit_retiro = false;
                                }
                            echo '<tr class="text-center"><td>'. $row['herramienta_proceso_nro'].'</td>';
                            echo '<td>'.$row['herramienta_proceso_codigo'].'</td>';
                            echo '<td>'.$row['herramienta_proceso_marca'].'</td>';
                            echo '<td>'.$row['herramienta_proceso_fecha_recepcion'].'</td>';
                            echo '</tr>';
                            //si el estado es taller => en reparacion
                           }else{
                            if ($tit_reparacion) {
                                echo '<table class="table table-striped">';
                                echo '<tr class="text-center"><td colspan="3"><h4>EN REPARACION</h4</td></tr>';
                                echo '<tr class="text-center"><th>Nro de proceso</th><th>Artículo</th><th>Fecha de entrada</th></tr>';
                                $tit_reparacion = false;
                             }
                             echo '<tr class="text-center"><td>'. $row['herramienta_proceso_nro'].'</td>';
                             echo '<td>'.$row['herramienta_proceso_codigo'].'</td>';
                             echo '<td>'.$row['herramienta_proceso_fecha_taller_entrada'].'</td>';
                             echo '</tr>';
                           }

                        }
                    }
                    $conn->close();
                    ?>
                </table>
            </div>
            </div>
        </section>
    </div>
</body>

</html>