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
            <h3>Herramienta </h3>

            <div class="row m-3">

                <table class="table">
                    <?php
                    $rs = "SELECT herramienta_id, 
    herramienta_marca, 
    herramienta_codigo, 
    herramienta_nombre, 
    herramienta_descripcion,
    herramienta_stock,
    herramienta_prestamo,
    herramienta_reparacion 
    FROM fusiogas_herramientas
    WHERE herramienta_id = '$_REQUEST[herramienta_id]'
    ";

                    $result_rs = $conn->query($rs);

                    if ($result_rs->num_rows > 0) {
                    ?>
                        <tr>
                            <th>MARCA</th>
                            <th>ARTICULO</th>
                            <th>NOMBRE</th>
                            <th>CANT</th>
                            <th>PRESTAMO</th>
                            <th>REPARACION</th>
                        </tr>
                    <?php
                        while ($row = $result_rs->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td><p>" . $row['herramienta_marca'] . "</p></td>";
                            echo "<td><p>" . $row['herramienta_codigo'] . "</p></td>";
                            echo "<td><p>" . $row['herramienta_nombre'] . "</p></td>";
                            echo "<td align='center'><p>" . $row['herramienta_stock'] . "</p></td>";
                            echo "<td align='center'><p>" . $row['herramienta_prestamo'] . "</p></td>";
                            echo "<td align='center'><p>" . $row['herramienta_reparacion'] . "</p></td>";

                            echo "<td><a class='btn btn-warning btn-sm' href='herramienta_actualizar.php?herramienta_id=" . $row['herramienta_id'] . "'>editar</a></td>";
                            echo "<td><a class='btn btn-danger btn-sm' href='herramienta_eliminar.php?herramienta_id=" . $row['herramienta_id'] . "'>borrar</a></td>";

                            echo "</tr>";
                            $codigo = $row['herramienta_codigo'];
                        }
                    }

                    ?>
                </table>
            </div>

<div class="row m-3">

<!-- Si hay equipos en la base, muestra el estado -->
<?php 
$rs = "SELECT
  e.herramienta_equipo_id,
  e.herramienta_equipo_codigo,
  e.herramienta_equipo_fecha_prestamo,
  e.herramienta_equipo_fecha_devolucion,
  e.herramienta_equipo_observaciones,
  e.herramienta_equipo_proceso_nro,

    p.herramienta_proceso_id,
    p.herramienta_proceso_usuario,
    p.herramienta_proceso_nro,
    p.herramienta_proceso_instalador,
    p.herramienta_proceso_tipo,
    p.herramienta_proceso_marca,
    p.herramienta_proceso_codigo,
    p.herramienta_proceso_observaciones_entrega,
    DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,
    DATE_FORMAT(p.herramienta_proceso_fecha_final,'%d-%m-%y') AS herramienta_proceso_fecha_final

    FROM fusiogas_herramientas_equipos e
    LEFT JOIN fusiogas_herramientas_procesos p
    ON e.herramienta_equipo_proceso_nro = p.herramienta_proceso_nro

    WHERE herramienta_equipo_codigo = $codigo
";

                $result_rs = $conn->query($rs);

                if ($result_rs->num_rows > 0) {
                    echo '<h4>Equipos utilizados</h4>';
                    echo "<table class='table table-striped'>";
                    while ($row = $result_rs->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>".$row['herramienta_equipo_id']."</td>";
                        echo "<td>".$row['herramienta_equipo_codigo']."</td>";

                        if($row['herramienta_equipo_proceso_nro'] > 0){
                            echo "<td>".$row['herramienta_proceso_nro']."</td>";
                            echo "<td>".$row['herramienta_equipo_fecha_prestamo']."</td>";
                            echo "<td>".$row['herramienta_equipo_fecha_devolucion']."</td>";
                        }else{
                            echo "<td>disponible</td>";
                        }
                        
                       
                        echo "</tr>";
                    }
                    echo "</table>";
                }else{
                    echo($conn -> error);
                }
?>
</div>
        </section>
    </div>
</body>

</html>