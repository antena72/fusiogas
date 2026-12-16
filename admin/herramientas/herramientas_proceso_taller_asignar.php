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
            <h3>Asignar taller</h3>

            <div class="row justify-content-end m-2">

                <div class="col">
                    <!--  -->
                    <form action="herramientas_proceso_guardar_taller.php" class="bg-white border p-1" method="post">
                        <input type="hidden" name="herramienta_proceso_id" value="<?= $_REQUEST['herramienta_proceso_id']; ?> ">
                        <input type="hidden" name="tipo" value="asignarTaller">

                        <table class="table table-striped">
                            <?php

                            $rs = "SELECT
                        p.herramienta_proceso_id,
                        p.herramienta_proceso_usuario,
                        p.herramienta_proceso_nro,
                        p.herramienta_proceso_instalador,
                        p.herramienta_proceso_tipo,
                        p.herramienta_proceso_codigo,
                        p.herramienta_proceso_estado,
                        DATE_FORMAT(p.herramienta_proceso_fecha_entrega,'%d-%m-%y') AS herramienta_proceso_fecha_entrega,
                        p.herramienta_proceso_taller_nombre,
                        p.herramienta_proceso_recambio_inmediato,

                        u.id,
                        u.nombre,
                        UPPER(u.usuario) as usuario,

                        c.dni,
                        LOWER(c.nombre) AS nombre,
                        UPPER(c.apellido) AS apellido,
                        c.mail,
                        c.id AS instaladorId,

                        h.herramienta_codigo,
                        h.herramienta_nombre

                        FROM fusiogas_herramientas_procesos p
                        LEFT JOIN fusiogas_promotores u
                        ON p.herramienta_proceso_usuario = u.id

                        LEFT JOIN fusiogas_capacitacion c
                        ON p.herramienta_proceso_instalador = c.dni

                        LEFT JOIN fusiogas_herramientas h
                        ON p.herramienta_proceso_codigo = h.herramienta_codigo

                        WHERE herramienta_proceso_taller_nombre < 1
                        AND p.herramienta_proceso_estado LIKE 'recibido'

                        $parametros
                        $orden
                        ";

                            $result_rs = $conn->query($rs);

                            if ($result_rs->num_rows > 0) {
                                $id = $row['herramienta_proceso_id'];
                                $procesoNro = $row['herramienta_proceso_nro'];
                                $entregaInmediata = $row['herramienta_proceso_recambio_inmediato'];
                            ?>
                                <tr>
                                    <td colspan="7" class="bg-secondary text-white p-2"><?= $mensaje; ?></td>
                                </tr>
                                <tr class="text-center">
                                    <th>Nro de proceso</th>
                                    <th>Promotor</th>
                                    <th>Instalador</th>
                                    <th>Art.</th>
                                    <?= $campos; ?>
                                </tr>
                                <?php

                                while ($row = $result_rs->fetch_assoc()) {
                                    $cliente = ucwords($row['nombre']) . ' ' . ucwords($row['apellido']);
                                    $clienteMail = $row['mail'];

                                    echo "<tr class='text-center'>";
                                    echo '<td nowrap><div class="form-check form-check">
                            <input class="itemDevolucion" id="check-' . $row['herramienta_proceso_id'] . '" form-check-input" type="checkbox" name="listaRecibir[' . $row['herramienta_proceso_id'] . ']" >
                            <label class="form-check-label" >';
                                    echo $row['herramienta_proceso_nro'];
                                    echo '</label>
                          </div></td>';
                                    echo "<td><p>" . $row['usuario'] . "</p></td>";
                                    echo "<td><p>" . $row['apellido'] . " " . $row['nombre'] . "</p></td>";
                                    echo "<td><p id='codigo-" . $row['herramienta_proceso_id'] . "'>" . $row['herramienta_proceso_codigo'] . "</p></td>";
                                    echo "<td><p id='texto-" . $row['herramienta_proceso_id'] . "' >" . $row['herramienta_nombre'] . "</p></td>";
                                    echo $valores;

                                  
                                ?>
                                        <td nowrap>
                                            <div class="">
                                                <select class="selectListTalleres form-select" name=taller[<?= $row['herramienta_proceso_id'] ?>]>
                                                    <option>Seleccionar taller</option>
                                                </select>
                                            </div>
                                        </td>

                                <?php
                                 
                                    echo '</tr>';
                                }
                            } else {
                                echo '<h3>No hay registros disponibles</h3>';
                            }

                            if ($result_rs->num_rows > 0) {
                                echo '<tr><td class="text-center" colspan="8"><button id="btnSubmit" class="btn btn-large btn-primary m-3" type="submit" name="submit_form">Enviar</button></td></tr>';
                            }


                            $conn->close();
                            ?>
                        </table>
                    </form>
                </div>
        </section>
    </div>
</body>
<script>
    $(document).ready(function() {
        //pone datos en lista de talleres disponibles
        datosTaller('selectListTalleres');

        //si esta seleccionado agrega campo extra con codigo y descripcion
        $('#btnSubmit').on('click', function() {
            let i = 0;

            $("input:checkbox").each(function() {

                var $this = $(this);
                let cantPorCodigo = {};
                if ($this.is(":checked")) {
                    //le saca el check para dejar solo el id 
                    let itemDevolucion = $this.attr("id").substring(6);
                    //toma el texto del mismo renglon con la descripcion
                    let itemDescripcion = $('#texto-' + itemDevolucion).text();
                    let itemCodigo = $('#codigo-' + itemDevolucion).text();

                    let campoExtra = '<input type="hidden" name="descripcion['+ i +']" value="'+itemCodigo+ ' '+itemDescripcion+'" />';
                    //agrega campo hidden
                    $('form').append(campoExtra);
                    // console.log(itemDevolucion + ' descripcion: ' + itemDescripcion + ' ' + itemCodigo);
                    console.log(campoExtra);
                    //agrega todo a lista de devolucion
                    //listaDevolucion.push(itemDevolucion);
                    i++;
                }
            })
        
        })

    })
</script>

</html>