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

        <?php
        $tipo = $_REQUEST['tipo'];
        //filtrar por usuario
        $usuario = '109';

        switch ($tipo) {
            case 'inicial':
                $pag = 'Recibir equipos para reparar';
                $campos = '<th>Asignar Taller</th>';
                $mensaje = 'Tildar todos los artículos que se reciben. El sistema guardará la fecha actual y el promotor que las procesa';
                $valores = '';
                $parametros = "WHERE p.herramienta_proceso_tipo LIKE 'reparacion' AND herramienta_proceso_estado LIKE 'entregado'";
                $orden = "ORDER BY p.herramienta_proceso_fecha_entrega DESC, p.herramienta_proceso_codigo";
                break;
            case 'envioCorreo':
                $pag = 'Enviar equipos reparados por correo';
                $campos = '';
                $mensaje = 'Tildar todos los artículos que se enviarán en el mismo paquete';
                $valores = '';
                $parametros = "WHERE p.herramienta_proceso_tipo LIKE 'reparacion' 
                AND herramienta_proceso_estado LIKE 'reparado' AND  herramienta_proceso_devolucion_tipo LIKE '%correo%' ";
                $orden = "ORDER BY p.herramienta_proceso_instalador";
                break;
            case 'entregarPromotor':
                $pag = 'Entregar equipos reparados a promotor responsable';
                $campos = '';
                $mensaje = 'Tildar todos los artículos que se entregarán al promotor';
                $valores = '';
                $parametros = "WHERE p.herramienta_proceso_tipo LIKE 'reparacion' 
                    AND herramienta_proceso_estado LIKE 'reparado' AND  herramienta_proceso_devolucion_tipo LIKE 'presencial' ";
                $orden = "ORDER BY p.herramienta_proceso_usuario";
                break;
        }
        ?>
        <section>
            <h3><?= $pag; ?></h3>

            <div class="row justify-content-end m-2">

                <div class="col">
                    <!--  -->
                    <form action="herramientas_proceso_guardar_recibidos.php" class="bg-white border p-1" method="post">
                        <input type="hidden" name="herramienta_proceso_recibir_usuario" value="<?= $_SESSION['s_id']; ?>">
                        <input type="hidden" name="herramienta_proceso_id" value="<?= $_REQUEST['herramienta_proceso_id']; ?> ">
                        <input type="hidden" name="tipo" value="<?= $_REQUEST['tipo'] ?>">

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

                                    if ($tipo == 'inicial') {
                                ?>
                                        <td nowrap>
                                            <div class="">
                                                <select class="selectListTalleres form-select" name=taller[<?= $row['herramienta_proceso_id'] ?>]>
                                                    <option>Seleccionar taller</option>
                                                </select>
                                                <!-- <input class="form-check-input" type="checkbox" name="taller[<?= $row['herramienta_proceso_id'] ?>]" value="Luis Villaroel">
                                                <label class="form-check-label">Luis Villaroel</label> -->
                                            </div>
                                        </td>

                                <?php
                                    }
                                    echo '</tr>';
                                }
                            } else {
                                echo '<h3>No hay registros disponibles</h3>';
                            }

                            // devolucion por correo
                            if ($tipo == 'envioCorreo') {
                                echo '<input type="hidden" name="cliente" value="' . $cliente . '" />';
                                echo '<input type="hidden" name="clienteMail" value="' . $clienteMail . '" />';
                                echo '<input type="hidden" name="entregaInmediata" value="'.$entregaInmediata.'" />';
                                ?>
                                <tr>
                                    <td colspan="5">
                                        <div id="datosCorreo" class="row">
                                            <div class="col mb-3">
                                                <h4 class="bg-secondary p-2 text-white">Datos del correo</h4>
                                            </div>
                                            <div class="row ml-2 align-items-center">
                                                <div class="col-auto">
                                                    <label for="envioNombre" class="col-form-label">Nombre del Correo</label>
                                                </div>
                                                <div class="col-auto">
                                                    <input type="text" id="envioNombre" class="form-control" name="herramienta_proceso_devolucion_correo_nombre">
                                                </div>
                                            </div>
                                            <div class="row ml-2 align-items-center mt-1">
                                                <div class="col-auto">
                                                    <label for="envioNro" class="col-form-label">Nro de envio</label>
                                                </div>
                                                <div class="col-auto">
                                                    <input type="text" id="envioNro" class="form-control" name="herramienta_proceso_devolucion_correo_nro">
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

                                    </td>
                                </tr>
                            <?php
                                //entrega promotor
                            } elseif ($tipo == 'entregarPromotor' && $result_rs->num_rows > 0) {
                                echo '<input type="hidden" name="cliente" value="' . $cliente . '" />';
                                echo '<input type="hidden" name="clienteMail" value="' . $clienteMail . '" />';
                            ?>
                                <tr>
                                    <td colspan="5">
                                        <h3>El promotor que recibió los equipos del cliente será el resposable de su devolución</h3>
                                    </td>
                                </tr>
                            <?php
                            } //fin entrega promotor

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