<?php
include('../inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Herramienta :: entrega a cliente</title>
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

            <h3>Herramientas: devolución a cliente</h3>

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
                    <form id="altaProceso" class="bg-white border col-10 offset-1 p-2" action="herramienta_proceso_entrega_guardar.php" method="post">
                        <!-- toma el usuario en session -->
                        <input type="hidden" name="herramienta_proceso_usuario" value="<?= $_SESSION['s_id']; ?> ">
                        <!-- datos del cliente para el mensaje -->
                        <input id="inputMailCliente" type="hidden" name="mailCliente">

                        <label class="col bg-secondary mb-4">
                            <p class=" p-2 text-white">Complete el formulario para finalizar el proceso. Marque las herramientas que recibe el cliente.</p>
                        </label>
                        <!-- busca cliente que recibe beneficio -->

                        <div class="col">
                            <label class="form-label">DNI cliente</label>

                            <div class="col-6 mb-3 input-group flex-nowrap">

                                <input id="btnDni" class="col-auto form-control" type="number" name="herramienta_proceso_instalador" size="4" value="<?= $_REQUEST['dni'] ?>">
                                <span class="input-group-text" id="alertaDni"></span>
                                <input id="inputNombreCliente" type="hidden" name='nombreCliente'>
                                <input id="inputPedidoCliente" type="hidden" name='pedidoCliente'>
                                <input type="hidden" name="">
                            </div>
                            <div class="col" id="mostrarInstalador"></div>
                        </div>
                        <hr>


                        <!-- herramienta_proceso_codigo -->
                        <label class="col-auto">Artículos</label>
                        <div id="mostrarEquipos" class="row mb-3">

                        </div>
                        <hr>

                        <button id="btnSubmit" class="btn btn-primary m-3" type="submit" name="submit_form">Enviar</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
    <?php include '../partials/footer.html'; ?>
</body>
<script>
    $(document).ready(function() {

        let codigos = [];
        let codigoCorrecto = false;
        let dniCorrecto = false;
        let valueId = "<?= $_SESSION['s_id'] ?>";
        let pedido = '';
        let dni = '<?= $_REQUEST['dni'] ?>';
        console.log(dni);

        if (dni) {
            verificaDni();
            buscaDevoluciones();
        }


        $('#cerrarMensaje').on('click', function() {
            $('#mensaje').hide('slow');
        });
        //busca DNI de instalador en la base cuando sale del campo
        $('#btnDni').on('focusout', function(e) {
            verificaDni();
            buscaDevoluciones();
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
                        // validar();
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

        //busca herramientas con estado "devuelta" asociadas al cliente
        function buscaDevoluciones() {
            const dniCLiente = $("#btnDni").val();
            console.log(dniCLiente);

            $('#mensaje').append('<p><i id="spinner" class="fas fa-spinner fa-spin fa-3x"></i> <br>Cargando herramientas</p>');

            //buscar equipos
            $.ajax({
                type: "GET", //we are using GET method to get all record from the server
                url: 'herramientas_query_devolver_herramientas.php',
                data: {
                    'herramienta_proceso_instalador': dniCLiente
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
                            // listado de productos disponibles que se devuelven al instalador. Si se hizo recambio inmediato, no entra en la lista
                            html += '<div class="col-12">';
                            html += '<div class="form-check form-check">';
                            html += '<input id="' + value.herramienta_proceso_codigo + ' ' + value.herramienta_nombre + '" class="form-check-input" type="checkbox" name="listaDevolver[' + value.herramienta_proceso_id + ']">';
                            html += '<label class="item form-check-label">' + value.herramienta_proceso_codigo + ' ' + value.herramienta_nombre + '</label>';
                            html += '</div></div>';

                            //armar array para despues verificar si existe
                            codigos.push(value.herramienta_proceso_id);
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

        }



        $("#btnSubmit").on("click", function(event) {
            event.preventDefault();
            //busca todos los seleccionados y los pasa como seleccionados como texto para el mail
            $("input:checkbox").each(function() {
                let i = 0;
                var $this = $(this);
                let cantPorCodigo = {};
                if ($this.is(":checked")) {
                    //le saca el check para dejar solo el id 
                    let itemDevolucion = $this.attr("id");
                    

                    let campoExtra = '<input type="hidden" name="descripcion[' + i + ']" value="' + itemDevolucion + '" />';
                    //agrega campo hidden
                    $('form').append(campoExtra);
                    // console.log(itemDevolucion + ' descripcion: ' + itemDescripcion + ' ' + itemCodigo);
                    console.log(campoExtra);
                    //agrega todo a lista de devolucion
                    //listaDevolucion.push(itemDevolucion);
                    i++;
                }
            })

            //tomar todos los campos con nro
            $("#btnSubmit").unbind('click').click();
        });

    })
</script>

</html>