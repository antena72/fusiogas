<!DOCTYPE html>
<html lang="es">

<head>
    <title>FUSIOGAS :: formulario de inscripci&oacute;n gasistas matriculados</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- estilos -->
    <!-- <link href="../css/general.css" rel="stylesheet" type="text/css" /> -->
    <link href="../css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <style type="text/css">
        /*formularios*/
        body {
            background-color: black;
        }

        #formulario {
            background: url('../img/fondo_cuerpo.png') no-repeat bottom left white;
        }

        #formulario h3 {
            margin: 0;
        }

        .campo-incompleto {
            border: 2px solid red !important;
            background-color: #ffeaea;
        }
    </style>


    <!-- recaptcha v3 -->
    <script src="https://www.google.com/recaptcha/enterprise.js?render=6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"></script>
    <?php
    $curso = $_REQUEST['c'];

    if ($_REQUEST['m'] == 'f') {
        $marca = 'fusiogas';
    } else {
        $marca = 'maygas';
    }
    ?>

</head>

<body>
    <div class="container">

        <div class="row justify-content-center bg-warning p-3 p-md-5 border-0 rounded">
            <div class="col-6 col-md-8">
               <h2>CURSOS DE CAPACITACION</h2>
            </div>
            <div class="col-6 col-md-4 text-end">
                <img class="img-fluid" src="../img/logo_<?= $marca?>.png" alt="">
            </div>
        </div>

        <div id='formulario' class="row d-order rounded-1">

            <!-- encabezado -->
            <div class="col-12">
                <h4 class="p-2 p-md-5">
                    Por favor, complete el formulario al curso <strong><?php echo $curso; ?></strong> sin omitir ningún dato.<br><br>

                    La información solicitada será utilizada para la emisión de su credencial.
                </h4>

            </div>

            <div class="col-12 col-md-4">
                <figure id='credencial'>
                    <!-- <img src="../img/logo_<?= $marca ?>.png" alt=""> -->
                </figure>
            </div>
            <!-- <img src="../img/logo_<?= $marca ?>.png" alt=""> -->
            <!-- formulario -->
      
                <div class="row p-3 p-md-5">
                    <form id="fomularioQr" action="promotor_insert_inscripcion-qr.php" method="post">
                        <input type='hidden' name='contacto_alta' value='qr'>
                        <input type='hidden' name='curso' value='<?= $curso ?>'>
                        <input type='hidden' name='marca' value='<?= $marca ?>'>
                        <div id="validationSummary" class="alert alert-danger d-none mt-3" role="alert" aria-live="assertive" tabindex="-1"></div>

                        <!-- matriculado  -->
                        <div class=" col col-md-6 mb-5">
                            <label class="form-label"><strong>¿Es Gasista matriculado?</strong></label>
                            <div class="row m-2">
                                <div class="form-check col">
                                    <input class="form-check-input" type="radio" name="matriculado" id="gridRadios1" value="si">
                                    <label class="form-check-label" for="gridRadios1">
                                        SI
                                    </label>
                                </div>
                                <div class="form-check col">
                                    <input class="form-check-input" type="radio" name="matriculado" id="gridRadios2" value="no">
                                    <label class="form-check-label" for="gridRadios2">
                                        NO
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="paso2">
                            <!-- dni -->
                            <div class="col-12 col-md-6 mb-3">
                                <label class="form-label">DNI</label>
                                <input class="form-control required" type="number" name="dni" id="dni" min="1" step="1" aria-describedby="dniHelp" required />
                                <div id="dniHelp" class="form-text">Ej: 22333444</div>
                            </div>
                            <!-- nombre -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Nombre</label>
                                <input class="form-control  required" type="text" name="nombre" id="nombre" aria-describedby="nombreHelp" required />
                                <div id="nombreHelp" class="form-text">Ej: Alberto</div>
                            </div>
                            <!-- apellido -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Apellido</label>
                                <input class="form-control  required" type="text" name="apellido" id="apellido" aria-describedby="apellidoHelp" required />
                                <div id="apellidoHelp" class="form-text">Ej: Dominguez</div>
                            </div>
                            <!-- nacimiento -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label pl-3">Fecha de nacimiento (opcional)</label>
                                <div class="row  p-2">
                                    <div class="col-3 col-md-2 px-1">
                                        <input class="form-control inicioOculto" type="number" name="dia" id="dia" min="1" max="31" step="1" aria-describedby="diaHelp" />
                                        <div id="diaHelp" class="form-text">12</div>
                                    </div>

                                    <div class="col-3 col-md-2 px-1">
                                        <input class="form-control inicioOculto" type="number" name="mes" id="mes" min="1" max="12" step="1" aria-describedby="mesHelp" />
                                        <div id="mesHelp" class="form-text">03</div>
                                    </div>
                                    <div class="col-4 col-md-3 px-1">
                                        <input class="form-control inicioOculto" type="number" name="ano" id="ano" min="1" max="32767" step="1" aria-describedby="anoHelp" />
                                        <div id="anoHelp" class="form-text">1970</div>
                                    </div>
                                </div>
                            </div>
                            <!-- telefono -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <div class="row px-2">
                                    <div class="col-4 col-md-2 p-1">
                                        <input class="form-control inicioOculto" type="number" name="prefijo_telefono" id='prefijo_telefono' class="required" aria-describedby="prefijo_telefonoHelp" />
                                        <div id="prefijo_telefonoHelp" class="form-text">0234</div>
                                    </div>

                                    <div class="col-8 col-md-4 p-1">
                                        <input class="form-control inicioOculto" type="number" name="telefono" id="telefono" class="required" aria-describedby="telefonoHelp" />
                                        <div id="telefonoHelp" class="form-text">77774545</div>
                                    </div>

                                </div>
                            </div>
                            <!-- celular -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label  px-2">Celular</label>
                                <div class="row  px-2">
                                    <div class="col-4 col-md-2 p-1">
                                        <input class="form-control inicioOculto" type="number" name="prefijo_celular" id='prefijo_celular' aria-describedby="prefijo_celularHelp" />
                                        <div id="prefijo_celularHelp" class="form-text">0234</div>
                                    </div>

                                    <div class="col-8 col-md-4 p-1">
                                        <input class="form-control inicioOculto" type="number" name="celular" id="celular" min="1" step="1" aria-describedby="celularHelp" required />
                                        <div id="celularHelp" class="form-text">1565802222</div>
                                    </div>

                                </div>
                            </div>
                            <!-- mail -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Mail</label>
                                <input class="form-control inicioOculto required" type="email" name="mail" id="mail" aria-describedby="emailHelp" required />
                                <div id="emailHelp" class="form-text">Ej: gasista@hotmail.com</div>
                            </div>
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Confirme Mail</label>
                                <input class="form-control inicioOculto required" type="email" name="confirmail" id="confirmail" aria-describedby="confirmailHelp" required />
                                <div id="confirmailHelp" class="form-text">Ej: gasista@hotmail.com</div>
                            </div>
                            <!-- domicilio -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Provincia</label>
                                <select class="form-control inicioOculto" name="selectp" id="selectp" required>
                                    <?php include('form_busca_provincia.php') ?></select>
                                <div id="provinciaHelp" class="form-text">Seleccione provincia</div>
                            </div>
                            <!-- localidad -->
                            <div class="inicioOculto col col-md-6 mb-3">
                                <label class="form-label">Localidad</label>
                                <select name="selectlocalidad" id="selectlocalidad" class="form-control inicioOculto" id='localidad' required></select>
                                <div id="localidadHelp" class="form-text">Seleccione localidad</div>
                            </div>

                            <!-- matricula -->
                            <div id="matriculados">
                                <hr>
                                <h3 class=" m-2 mb-4">DATOS DE LA MATRÍCULA</h3>
                                <div class="inicioOculto col col-md-4 mb-3">
                                    <label class="form-label">Gasista matriculado nro</label>
                                    <input class="form-control inicioOculto" type="number" name="matricula" id="matricula" min="1" step="1" aria-describedby="matriculaHelp" required />
                                    <div id="localidadHelp" class="form-text">Ej: 345632</div>
                                </div>

                                <!-- categoria/licenciataria -->
                                <div class="inicioOculto col col-md-4 mb-3">
                                    <label class="form-label">Categoría</label>
                                    <select name="categoria" id="categoria" class='form-control inicioOculto required' required>
                                        <option value="">Seleccionar alguna opción</option>
                                        <option value="1">1&ordm;</option>
                                        <option value="2">2&ordm;</option>
                                        <option value="3">3&ordm;</option>
                                    </select>
                                    <div id="categoriadHelp" class="form-text">Seleccione alguna categoría</div>
                                </div>
                                <!-- licenciataria -->
                                <div class="inicioOculto col col-md-4 mb-3">
                                    <label class="form-label">Licenciataria</label>
                                    <select name="cat_otorgada" id="cat_otorgada" class='form-control inicioOculto required' required>
                                        <option value="">Seleccionar alguna opción</option>
                                        <option value='Camuzzi Gas Pampeana'>Camuzzi Gas Pampeana</option>
                                        <option value='Camuzzi Gas del Sur'>Camuzzi Gas del Sur</option>
                                        <option value='Distribuidora de Gas del Centro'>Distribuidora de Gas del Centro (Ecogas)</option>
                                        <option value='Distribuidora de Gas Cuyana'>Distribuidora de Gas Cuyana</option>
                                        <option value='Gas Natural Fenosa'>Gas Natural Fenosa (Gas Natural BAN)</option>
                                        <option value='Gas Nea'>Gas Nea</option>
                                        <option value='GASNOR'>GASNOR</option>
                                        <option value='Litoral Gas'>Litoral Gas</option>
                                        <option value='Metrogas'>Metrogas</option>
                                    </select>
                                    <div id="categoriadHelp" class="form-text">Seleccione alguna licenciataria</div>
                                </div>
                                <hr>
                            </div>

                            <!-- termofusion -->
                            <div class="preguntas mt-5">
                                <!-- pregunta 1 -->
                                <div class="inicioOculto col col-md-6 mb-5">
                                    <label class="form-label"><strong>¿Realizó algún curso de capacitación específico de tubos y accesorios de acero y polietileno para gas con uniones por termofusión?</strong></label>
                                    <div class="row m-2">
                                        <div class="form-check col ">
                                            <input class="form-check-input" type="radio" name="capacitacion" id="gridRadios1" value="si">
                                            <label class="form-check-label" for="gridRadios1">
                                                SI
                                            </label>
                                        </div>
                                        <div class="form-check col">
                                            <input class="form-check-input" type="radio" name="capacitacion" id="gridRadios2" value="no">
                                            <label class="form-check-label" for="gridRadios2">
                                                NO
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <!-- pregunta 2 -->
                                <div class="inicioOculto col col-md-6 mb-3">
                                    <label class="form-label"><strong>¿Realizó algún curso de capacitación específico de tubos y accesorios de acero y polietileno para gas con uniones por termofusión?</strong></label>
                                    <div class="row m-2">
                                        <div class="form-check col ">
                                            <input class="form-check-input" type="radio" name="termofusiona" id="gridRadios1" value="si">
                                            <label class="form-check-label" for="gridRadios1">
                                                SI
                                            </label>
                                        </div>
                                        <div class="form-check col">
                                            <input class="form-check-input" type="radio" name="termofusiona" id="gridRadios2" value="no">
                                            <label class="form-check-label" for="gridRadios2">
                                                NO
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <br><br>
                            <div class="myButton my-5 col-12 text-center">
                                <button class="g-recaptcha btn btn-dark btn-lg"
                                    data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
                                    data-callback='onSubmit'
                                    data-action='submit'>
                                    Enviar
                                </button>
                            </div>
                        </div>
                    </form>
                    
                </div>
            </div>
        
    </div>






</body>

<script src="/fusiogas/admin/js/jquery-3.7.1.js"></script>



<script>

    const formularioQr = document.getElementById("fomularioQr");
    const resumenValidacion = document.getElementById("validationSummary");
    const botonEnvioQr = formularioQr.querySelector(".g-recaptcha");
    let envioEnCurso = false;

    function fechaNacimientoValida(dia, mes, ano) {
        const diaTexto = String(dia).trim();
        const mesTexto = String(mes).trim();
        const anoTexto = String(ano).trim();
        if (diaTexto === "" && mesTexto === "" && anoTexto === "") {
            return true;
        }

        const diaNumero = Number(diaTexto);
        const mesNumero = Number(mesTexto);
        const anoNumero = Number(anoTexto);

        if (
            !/^\d{1,2}$/.test(diaTexto)
            || !/^\d{1,2}$/.test(mesTexto)
            || !/^\d{1,5}$/.test(anoTexto)
            || anoNumero < 1
            || anoNumero > 32767
            || mesNumero < 1
            || mesNumero > 12
        ) {
            return false;
        }

        const esBisiesto = anoNumero % 4 === 0 && (anoNumero % 100 !== 0 || anoNumero % 400 === 0);
        const diasPorMes = [31, esBisiesto ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        return diaNumero >= 1 && diaNumero <= diasPorMes[mesNumero - 1];
    }

    function validarFormularioQr() {
        const errores = [];
        formularioQr.querySelectorAll(".campo-incompleto").forEach(campo => {
            campo.classList.remove("campo-incompleto");
            campo.removeAttribute("aria-invalid");
        });

        function marcarInvalido(campo, mensaje) {
            if (campo) {
                campo.classList.add("campo-incompleto");
                campo.setAttribute("aria-invalid", "true");
            }
            errores.push({ campo, mensaje });
        }

        const matriculado = formularioQr.querySelector('input[name="matriculado"]:checked');
        if (!matriculado || !["si", "no"].includes(matriculado.value)) {
            marcarInvalido(
                formularioQr.querySelector('input[name="matriculado"]'),
                "Indicá si sos gasista matriculado."
            );
            return errores;
        }

        const curso = formularioQr.querySelector('input[name="curso"]');
        const marca = formularioQr.querySelector('input[name="marca"]');
        if (!curso.value.trim()) {
            marcarInvalido(null, "No se pudo identificar el curso. Volvé a abrir el enlace de inscripción.");
        }
        if (!["fusiogas", "maygas"].includes(marca.value)) {
            marcarInvalido(null, "No se pudo identificar la marca del curso. Volvé a abrir el enlace de inscripción.");
        }

        const dni = document.getElementById("dni");
        if (!/^\d+$/.test(dni.value.trim()) || !Number.isSafeInteger(Number(dni.value)) || Number(dni.value) < 1) {
            marcarInvalido(dni, "Ingresá un DNI válido.");
        }

        const camposObligatorios = [
            [document.getElementById("nombre"), "Ingresá tu nombre."],
            [document.getElementById("apellido"), "Ingresá tu apellido."],
            [document.getElementById("celular"), "Ingresá un número de celular válido."],
            [document.getElementById("mail"), "Ingresá un correo electrónico válido."],
            [document.getElementById("confirmail"), "Confirmá tu correo electrónico."],
            [document.getElementById("selectp"), "Seleccioná una provincia."],
            [document.getElementById("selectlocalidad"), "Seleccioná una localidad."]
        ];
        camposObligatorios.forEach(([campo, mensaje]) => {
            if (!campo.value.trim()) {
                marcarInvalido(campo, mensaje);
            }
        });

        const dia = document.getElementById("dia");
        const mes = document.getElementById("mes");
        const ano = document.getElementById("ano");
        if (!fechaNacimientoValida(dia.value, mes.value, ano.value)) {
            marcarInvalido(dia, "Ingresá una fecha de nacimiento válida.");
            mes.classList.add("campo-incompleto");
            mes.setAttribute("aria-invalid", "true");
            ano.classList.add("campo-incompleto");
            ano.setAttribute("aria-invalid", "true");
        }

        const mail = document.getElementById("mail");
        const confirmaMail = document.getElementById("confirmail");
        mail.value = mail.value.trim();
        confirmaMail.value = confirmaMail.value.trim();
        if (mail.value && !mail.checkValidity()) {
            marcarInvalido(mail, "Ingresá un correo electrónico válido.");
        }
        if (confirmaMail.value && !confirmaMail.checkValidity()) {
            marcarInvalido(confirmaMail, "Ingresá un correo válido en la confirmación.");
        }
        if (
            mail.value
            && confirmaMail.value
            && mail.value.toLowerCase() !== confirmaMail.value.toLowerCase()
        ) {
            marcarInvalido(confirmaMail, "Los correos electrónicos no coinciden.");
        }

        ["prefijo_telefono", "telefono", "prefijo_celular"].forEach(nombre => {
            const campo = formularioQr.elements.namedItem(nombre);
            if (campo.value.trim() && !/^\d+$/.test(campo.value.trim())) {
                marcarInvalido(campo, "Ingresá solo números en los campos telefónicos.");
            }
        });

        if (matriculado.value === "si") {
            const matricula = document.getElementById("matricula");
            const categoria = document.getElementById("categoria");
            const licenciataria = document.getElementById("cat_otorgada");
            if (!/^\d+$/.test(matricula.value.trim()) || !Number.isSafeInteger(Number(matricula.value)) || Number(matricula.value) < 1) {
                marcarInvalido(matricula, "Ingresá un número de matrícula válido.");
            }
            if (!["1", "2", "3"].includes(categoria.value)) {
                marcarInvalido(categoria, "Seleccioná una categoría.");
            }
            if (!licenciataria.value.trim()) {
                marcarInvalido(licenciataria, "Seleccioná una licenciataria.");
            }
        }

        ["capacitacion", "termofusiona"].forEach(nombre => {
            const respuesta = formularioQr.querySelector(`input[name="${nombre}"]:checked`);
            if (respuesta && !["si", "no"].includes(respuesta.value)) {
                marcarInvalido(respuesta, "Seleccioná una respuesta válida.");
            }
        });

        return errores;
    }

    function mostrarErroresFormulario(errores) {
        resumenValidacion.textContent = "";
        if (errores.length === 0) {
            resumenValidacion.classList.add("d-none");
            return;
        }

        const titulo = document.createElement("p");
        titulo.className = "mb-2";
        titulo.textContent = "Revisá estos datos antes de enviar:";
        resumenValidacion.appendChild(titulo);

        const lista = document.createElement("ul");
        lista.className = "mb-0";
        errores.forEach(error => {
            const item = document.createElement("li");
            item.textContent = error.mensaje;
            lista.appendChild(item);
        });
        resumenValidacion.appendChild(lista);
        resumenValidacion.classList.remove("d-none");

        const primerCampoInvalido = errores.find(error => error.campo);
        if (primerCampoInvalido) {
            primerCampoInvalido.campo.focus();
        } else {
            resumenValidacion.focus();
        }
    }

    formularioQr.addEventListener("input", function(evento) {
        if (!evento.target.classList) {
            return;
        }
        evento.target.classList.remove("campo-incompleto");
        evento.target.removeAttribute("aria-invalid");
        if (evento.target.name === "matriculado") {
            formularioQr.querySelectorAll('input[name="matriculado"]').forEach(campo => {
                campo.classList.remove("campo-incompleto");
                campo.removeAttribute("aria-invalid");
            });
        }
    });

    formularioQr.addEventListener("submit", function(evento) {
        evento.preventDefault();
        const errores = validarFormularioQr();
        if (errores.length === 0) {
            errores.push({ campo: null, mensaje: 'Usá el botón "Enviar" para completar la verificación.' });
        }
        mostrarErroresFormulario(errores);
    });

    botonEnvioQr.addEventListener("click", function(evento) {
        const errores = validarFormularioQr();
        if (errores.length > 0) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            mostrarErroresFormulario(errores);
        }
    }, true);

    function onSubmit(token) {
        const errores = validarFormularioQr();
        if (!token) {
            errores.push({ campo: null, mensaje: "No se pudo completar la verificación de seguridad. Volvé a intentar." });
        }
        if (errores.length > 0) {
            mostrarErroresFormulario(errores);
            return;
        }
        if (envioEnCurso) {
            return;
        }

        envioEnCurso = true;
        botonEnvioQr.disabled = true;
        botonEnvioQr.textContent = "Enviando...";
        formularioQr.submit();
    }

    $(document).ready(function() {

        const marca = "<?php echo $marca ?>";
            console.log(marca); // For debugging purposes
        //oculta todo hasta saber tipo de usuario
        $('#paso2').hide();
        //oculta campos de matriculados 
        $('input[name="matriculado"]').on('change', function() {
            $('#paso2').show('slow');
            if ($(this).val() === 'no') {
                $('#matriculados').hide();
                $('#matriculados').find('[required]').each(function() {
                    $(this).removeAttr('required');
                });
            } else {
                $('#matriculados').show();
                $('#matriculados').find('input, select').each(function() {
                    // Vuelve a agregar required solo si el campo lo necesita
                    if ($(this).attr('name') === 'matricula' || $(this).attr('name') === 'categoria' || $(this).attr('name') === 'cat_otorgada') {
                        $(this).attr('required', true);
                    }
                });
            }
        });
        //verifica dni y completa datos
        $('#dni').blur(function() {
            $(".inicioOculto").val('');
            var inputValue = $(this).val();
            console.log(inputValue); // For debugging purposes
            
            if (inputValue !== '') {
                $.ajax({
                    url: 'inc_busca_dni.php', // Replace with your URL
                    type: 'POST',
                    data: {
                        documento: inputValue,
                        marca: marca
                    },
                    success: function(response) {
                        console.log('Success:', response);

                        if (!response || typeof response !== 'object' || !response.nombre) {
                            return;
                        }

                        $("#nombre").val(response.nombre);
                        $("#apellido").val(response.apellido);
                        var fechaParts = String(response.nacimiento || '').split('-');
                        if (fechaParts.length === 3 && !fechaParts.every(parte => Number(parte) === 0)) {
                            $("#dia").val(fechaParts[0]);
                            $("#mes").val(fechaParts[1]);
                            $("#ano").val(fechaParts[2]);
                        }
                        $("#prefijo_telefono").val(response.prefijo_telefono);
                        $("#telefono").val(response.telefono);
                        $("#prefijo_celular").val(response.prefijo_celular);
                        $("#celular").val(response.celular);
                        $("#mail").val(response.mail);
                        $("#confirmail").val(response.mail);
                        $("#selectp").prepend('<option value="' + response.provincia + '" selected="selected" >' + response.provincia + '</option>', '', true, true);
                        $("#selectlocalidad").prepend('<option value="' + response.localidad + '" selected="selected" >' + response.localidad + '</option>', '', true, true);
                        $("#matricula").val(response.matricula);
                        $("#categoria").prepend('<option value="' + response.categoria + '" selected="selected" >' + response.categoria + '</option>', '', true, true);
                        $("#cat_otorgada").prepend('<option value="' + response.cat_otorgada + '" selected="selected" >' + response.cat_otorgada + '</option>', '', true, true);

                        if (response.capacitacion === 'si') {
                            $('input[name="capacitacion"][value="si"]').prop('checked', true);
                        } else if (response.capacitacion === 'no') {
                            $('input[name="capacitacion"][value="no"]').prop('checked', true);
                        }
                        if (response.termofusiona === 'si') {
                            $('input[name="termofusiona"][value="si"]').prop('checked', true);
                        } else if (response.termofusiona === 'no') {
                            $('input[name="termofusiona"][value="no"]').prop('checked', true);
                        }


                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                        $(".inicioOculto").val('');
                        // Handle errors here
                    }
                });
            }
        });

        function actualizarCoincidenciaMail() {
            var email = $('#mail').val().trim();
            var confirmEmail = $('#confirmail').val().trim();
            var statusMessage = $('#confirmailHelp');

            if (!confirmEmail) {
                statusMessage.text('Confirme su correo electrónico.').css('color', '');
                $('#mail, #confirmail').removeClass('mismatch match');
            } else if (email.toLowerCase() === confirmEmail.toLowerCase()) {
                statusMessage.text('Mail bien ingresado').css('color', 'green');
                $('#mail, #confirmail').removeClass('mismatch').addClass('match');
            } else {
                statusMessage.text('Revise la dirección de mail, los campos no coinciden.').css('color', 'red');
                $('#mail, #confirmail').removeClass('match').addClass('mismatch');
            }
        }

        $('#mail, #confirmail').on('input blur', actualizarCoincidenciaMail);

        //opciones de provincia y localidades
        $("#selectp").change(function(event) {
            var provincia = $("#selectp").find(':selected').val();
            $("#select1").load('form_busca_localidad.php?provincia=' + provincia);
            //              });
            $("#selectlocalidad").load('form_busca_localidad_todas.php?provincia=' + provincia);
        });

        $("#select1").change(function(event) {
            var localidad = $("#select1").find(':selected').val();
            $("#select2").load('form_busca_distribuidores.php?localidad=' + localidad);
        });

    });
</script>

</html>