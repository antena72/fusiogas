<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Herramienta :: proceso</title>
    <meta charset="UTF-8" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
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

            <h3>Herramientas: prestamo / reparación</h3>

            <div class="row justify-content-center">
                <div class="col-md-9">
                    <!-- mensaje de proceso insert -->
                    <div id="mensaje">
                        <?php include '../partials/mensaje.php'; ?>
                    </div>
                </div>
                <div id="boxEquipos" class="col-12 p-2 ">
                    <div class=" p-2 ">
                        <div id="mensaje"></div>
                    </div>
                </div>
                <div class="col-10">
                    <form id="altaProceso" class="bg-white border col-10 offset-1 p-2" action="herramienta_proceso_insert.php" method="post">
                        <!-- toma el usuario en session -->
                        <input type="hidden" name="herramienta_proceso_usuario" value="<?= $_SESSION['s_id']; ?> ">
                        <!-- datos del cliente para el mensaje -->
                        <input id="inputMailCliente" type="hidden" name="mailCliente">

                        <label class="col bg-secondary mb-4">
                            <p class=" p-2 text-white">Complete el formulario para iniciar el proceso y obtener nro de registro</p>
                        </label>
                        <!-- busca cliente que recibe beneficio -->

                        <div class="col">
                            <label class="form-label">DNI cliente</label>

                            <div class="col-6 mb-3 input-group flex-nowrap">

                                <input id="btnDni" class="col-auto form-control" type="number" name="herramienta_proceso_instalador" size="4">
                                <span class="input-group-text" id="alertaDni"></span>
                                <input id="inputNombreCliente" type="hidden" name='nombreCliente'>
                                <input id="inputPedidoCliente" type="hidden" name='pedidoCliente'>
                            </div>
                            <div class="col" id="mostrarInstalador"></div>
                        </div>
                        <hr>

                        <label>
                            <h6>Servicio solicitado</h6>
                        </label>
                        <div class="form-check col-12 mb-3">
                            <!-- <input class="form-check-input" type="radio" name="herramienta_proceso_tipo" value="prestamo" > -->
                            <label class="form-check-label">Préstamo</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="herramienta_proceso_tipo" value="reparacion" checked />
                            <label class="form-check-label">Reparación</label>
                        </div>
                        <hr>
                        <div class="col-12 mb-1">
                            <label class="col-auto">Marca</label>
                            <select id="selectMarca" class="col-auto form-select" name="herramienta_proceso_marca">
                                <option selected>Seleccionar marca</option>
                                <option value="hidro3">hidro3</option>
                                <option value="fusiogas">fusiogas</option>
                                <option value="awaduct">awaduct</option>
                            </select>
                        </div>
                        <!-- herramienta_proceso_codigo -->
                        <label class="col-auto">Artículos</label>
                        <div id="mostrarEquipos" class="row mb-3">

                        </div>
                        <hr>
                        <label class="col-auto">Tipo de envio</label>
                        <div class="form-check">
                            <input id="selectEntrega" class="form-check-input" type="radio" name="herramienta_proceso_envio_tipo" value="correo" />
                            <label class="form-check-label">Correo</label>
                        </div>
                        <div class="form-check">
                            <input id="selectEntrega" class="form-check-input" type="radio" name="herramienta_proceso_envio_tipo" value="presencial" checked/>
                            <label class="form-check-label">Presencial</label>
                        </div>
                        <hr>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="si" name="herramienta_proceso_recambio_inmediato" id="flexCheckDefault">
                            <label class="form-check-label" for="flexCheckDefault">
                                Se entrega un equipo en el momento
                            </label>
                        </div>
                        <hr>

                        <label class="col-auto">Observaciones</label>
                        <textarea class="form-control" name="herramienta_proceso_observaciones_entrega" rows="3"></textarea>

                        <hr>

                        <!-- <button id="btnSubmit" class="btn btn-primary m-3" type="submit" name="submit_form">Enviar</button> -->
                        
                        <button id="btnSubmit" class="g-recaptcha btn btn-primary m-3"
                        data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
                        data-callback='onSubmit'
                        data-action='submit' name="submit_form">
                       Enviar
                </button>
                    </form>
                </div>
            </div>
        </section>
    </div>
    <?php include '../partials/footer.html';?>
</body>
<script>
    $(document).ready(function() {

        let codigos = [];
        let codigoCorrecto = false;
        let dniCorrecto = false;
        let valueId = "<?= $_SESSION['s_id'] ?>";
        let procesoNro = 0;
        $('#datosCorreo').hide();

        $('#cerrarMensaje').on('click', function(){
            $('#mensaje').hide('slow');
        });
        //busca DNI de instalador en la base cuando sale del campo
        $('#btnDni').on('focusout', function(e) {
            verificaDni();
        });

        function verificaDni() {
            $("#mostrarInstalador").html(' ');

            let valueDni = $("input[name=herramienta_proceso_instalador]").val();
            //busca en la base
            //buscar equipos
            $.ajax({
                type: "GET", //we are using GET method to get all record from the server
                url: 'herramientas_query_instalador.php',
                data: {
                    'documento': valueDni
                }, // get the route value
                success: function(response) { //once the request successfully process to the server side it will return result here
                    // Parse the json result
                    response = JSON.parse(response);
                    console.log(response);
                    let html = "";

                    // Check if there is available records
                    if (response.length) {

                        html += '<div>';
                        // Loop the parsed JSON
                        $.each(response, function(key, value) {
                            // Our employee list template
                            html += "<p><small><strong>" + value.apellido + '</strong> ' + toTitleCase(value.nombre);
                            html += " <br><i class='far fa-envelope'></i> " + value.mail;
                            if (value.matriculado == 'si') {
                                $matriculado = 'matriculado';
                            } else {
                                $matriculado = 'no matriculado';
                            }
                            html += " <br>" + toTitleCase($matriculado);
                            html += "<br> <a class='btn btn-secondary btn-sm' href='https://industriassaladillo.com.ar/fusiogas/admin/inscripto_ficha.php?id=" + value.id + "'>ver</a>";

                            //agrega mail del cliente para mensaje
                            $('#inputMailCliente').val(value.mail);
                            $('#inputNombreCliente').val(value.nombre + ' ' + value.apellido);


                        });
                        html += "</small></p>";
                        html += '</div>';
                        //armar array para despues verificar si existe
                        $("#mensajeInstalador").hide();
                        $('#alertaDni').html('<i class="fas fa-check text-success"></i>');

                        dniCorrecto = true;
                        //Si no está registrado, lo manda al formulario existente
                        //verifica si ya lo puede mandar
                        validar();
                    } else {
                        html += '<div id="mensajeInstalador" class="alert alert-danger">';
                        html += 'Registro no encontrado. El instalador debe estar en nuestra base de datos.';
                        html += '<br><a class="border btn btn-warning" href="https://industriassaladillo.com.ar/fusiogas/curso/promotor_form_inscripcion_matriculados.php">Alta matriculados</a>';
                        html += ' <a class="border btn btn-warning" href="https://industriassaladillo.com.ar/fusiogas/curso/promotor_form_inscripcion_nomatriculados.php">Alta no matriculados</a>';
                        html += '</div>';
                        $('#alertaDni').html('<i class="fas fa-times-circle text-danger"></i>');
                    }

                    // Insert the HTML Template and display all employee records
                    $("#mostrarInstalador").append(html);

                }
            });
        }

        //busca opcion de marca para mostrar artículos

        $('#selectMarca').on('change', function(e) {
            let optionSelected = $("option:selected", this);
            let tipoServicio = 'herramienta_' + $('input[name="herramienta_proceso_tipo"]:checked').val();
            let valueSelected = this.value;
            console.log(tipoServicio);

            $('#mensaje').append('<p><i id="spinner" class="fas fa-spinner fa-spin fa-3x"></i> <br>Cargando equipos de esa marca</p>');

            //buscar equipos
            $.ajax({
                type: "GET", //we are using GET method to get all record from the server
                url: 'herramientas_query_herramientas.php',
                data: {
                    'herramienta_marca': valueSelected,
                    tipoServicio: tipoServicio
                }, // get the route value
                success: function(response) { //once the request successfully process to the server side it will return result here
                    //console.log(response);
                    // Parse the json result
                    response = JSON.parse(response);
                    let html = "";

                    // Check if there is available records
                    if (response.length) {

                        // Loop the parsed JSON
                        $.each(response, function(key, value) {
                            // listado de productos disponibles
                            html += '<div class="col-12 input-group input-group-sm m-1">';
                            html += '<span class="input-group-text">' + value.herramienta_codigo + ' ' + value.herramienta_nombre + '</span>';
                            html += "<input id='" + value.herramienta_nombre + "' class='item form-control' type='number' name='items[" + value.herramienta_codigo + "]' />";

                            //armar array para despues verificar si existe
                            codigos.push(value.herramienta_codigo);
                            html += '</div>';
                        });


                    } else {
                        html += '<div class="alert alert-warning">';
                        html += 'No hay registros disponibles';
                        html += '</div>';
                    }

                    // Insert the HTML Template and display all employee records
                    $("#mostrarEquipos").append(html);
                    $("#mensaje").html('');


                }
            });

        });


        //El tipo de envio determina campos 
        $('input[name="herramienta_proceso_envio_tipo"]').on("click", function() {
            var tipoEnvio = $('input[name="herramienta_proceso_envio_tipo"]:checked').val();
            console.log('Envio ' + tipoEnvio);
            //mostrar campos de envio
            if (tipoEnvio == 'correo') {
                $('#datosCorreo').fadeIn('slow');
            } else {
                $('#datosCorreo').hide();
            }

        });

        //Si el codigo es correcto, hay un nro correlativo de proceso y hay nro de usuario => submit
        function validar() {

            if (dniCorrecto === true) {
                console.log('Se envia info');
                $("span").html('<i class="fas fa-check"></i>').show();
                // $('#btnSubmit').prop('disabled', false);
                // $("#btnSubmit").unbind('click').click();
                // return true;
            }

        }

        $("#btnSubmit").on("click", function(event) {
            event.preventDefault();
            let itemCompletos = $('.item');
            let pedido = '<br>';
            for (var i = 0; i < itemCompletos.length; i++) {
                if ($(itemCompletos[i]).val() >= 1) {
                    pedido += $(itemCompletos[i]).attr('id') + ' cant ' + $(itemCompletos[i]).val() + '<br> ';
                }

            }
            console.log(pedido);
            $('#inputPedidoCliente').val(pedido);
            //tomar todos los campos con nro
            $("#btnSubmit").unbind('click').click();
        });

    })
</script>

<script>
        function onSubmit(token) {
                document.getElementById("altaProceso").submit();
        }
</script>
</html>