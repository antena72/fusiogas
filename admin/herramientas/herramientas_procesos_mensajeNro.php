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
            <h3>Procesos iniciado</h3>

            <div class="row justify-content-center m-5">

            <div class="row m-2 bg-white p-3">
                
                    <?php
                    $cliente = true;
                     $rs = "SELECT
                        p.herramienta_proceso_id,
                        p.herramienta_proceso_usuario,
                        p.herramienta_proceso_nro,
                        p.herramienta_proceso_instalador,
                        p.herramienta_proceso_tipo,
                        p.herramienta_proceso_marca,
                        p.herramienta_proceso_codigo,
                        p.herramienta_proceso_observaciones_entrega,
                        DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,

                        u.id,
                        u.nombre,
                        UPPER(u.usuario) as usuario,

                        c.dni,
                        c.id AS instaladorId,
                        c.nombre,
                        c.apellido

                        FROM fusiogas_herramientas_procesos p
                        
                        LEFT JOIN fusiogas_promotores u
                        ON p.herramienta_proceso_usuario = u.id

                        LEFT JOIN fusiogas_capacitacion c
                        ON p.herramienta_proceso_instalador = c.dni

                        WHERE p.herramienta_proceso_lote LIKE '$_REQUEST[lote]'

                        ORDER BY p.herramienta_proceso_nro
                        ";

                    $result_rs = $conn->query($rs);

                    if ($result_rs->num_rows > 0) {
                    ?>
                        
                    <?php
                        while ($row = $result_rs->fetch_assoc()) {
                            if($cliente){
                                echo '<div class="col-4">
                                <h6>Detalle de procesos '.$_REQUEST['lote'].'</h6>
                               
                                <hr>
                                <p><i class="fas fa-envelope"></i> Se ha enviado un mensaje automático a <strong><a class="btn btn-outline-success btn-sm" href="/fusiogas/admin/inscripto_ficha.php?id='.$row['instaladorId'].'">'.ucwords($row['nombre']).' '.ucwords($row['apellido']).'</a></strong>  con un resumen del requerimiento.</p>
                                <p>Responsable: <a class="btn btn-outline-secondary btn-sm" href="/fusiogas/admin/promotores_promotor.php?id='.$row['id'].'">'.$row['usuario'].'</a></p>
                            <hr>
                            </div>
                           
                            <div class="col-8 ml-2">
                            <table class="table table-striped">';

                                echo "<tr>
                                <th>Listado de procesos iniciados</th>                    
                                <th>Marca</th>                    
                                <th>Artículo</th>
                                </tr>";

                            $cliente = false;
                            }

                            echo "<tr>";
                            echo "<td><h2>" . $row['herramienta_proceso_nro'] . "</h2></td>";                                               
                            echo "<td><p>" . $row['herramienta_proceso_marca'] . "</p></td>";
                            echo "<td><p>" . $row['herramienta_proceso_codigo'] . "</p></td>";
                            echo "</tr>";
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