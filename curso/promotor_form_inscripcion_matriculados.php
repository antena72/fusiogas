<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">

<head>
  <title>FUSIOGAS :: formulario de inscripci&oacute;n gasistas matriculados</title>
  <meta charset="utf-8" />

  <link rel="stylesheet" type="text/css" href="../css/normalize.css">
  <link href="../css/general.css" rel="stylesheet" type="text/css" />
  <style type="text/css">
    /*formularios*/
    div.myButton input {
      background: url(../img/enviar.png) no-repeat;
      border: none;
      cursor: pointer;
      height: 80px;
      width: 140px;
    }

    input.error {
      border: 1px solid #FF2323;
    }

    p label,
    #formulario h4 {

      display: block;
      float: left;
      font-size: 14px;
      font-style: italic;
      margin: 0 20px 0 0;
      padding: 0;
      vertical-align: middle;
    }

    #box1 #formulario form .radio {
      display: block;
      float: left;
      font-size: 12px;
      margin: 3px 0px 0px;
      padding: 0px;
      width: 50px;
    }

    #errorContainer {
      display: none;
      overflow: auto;
      background-color: #FFDDDD;
      border: 1px solid #FF2323;
      margin: 0;
      padding: 0;

    }

    #errorContainer label {
      float: none;
      width: auto;
    }

    #errorContainer ol {
      margin: 10px 0 10px 50px;
      padding: 0px;
    }

    #errorContainer p,
    #errorContainer li {
      font-size: 11px;
      line-height: 15px;
      margin: 10px 0 0 50px;
    }

    #formulario {
      background: url('../img/fondo_cuerpo.png') no-repeat bottom left white;
      border-radius: 5px;
      -moz-border-radius: 5px;
      -webkit-border-radius: 5px;
      clear: both;
      margin: 0px 15px;
      padding: 0 0 30px 0;
      width: 1070px;
    }

    #formulario #credencial {
      float: right;
      margin: 0px 40px 0px 0px;
      padding: 0;
      width: 400px;
    }

    #formulario form {
      clear: both;
      margin: 0px 0 20px 140px;
      width: 500px;
    }

    #formulario h3 {
      color: #000;
      float: left;
      font-size: 20px;
      font-style: italic;
      font-weight: normal;
      line-height: 26px;
      margin: 55px 0px 0px 150px;
      padding: 0px;
      width: 400px;
    }

    #formulario h5 {
      color: #565656;
      /*  border: solid 1px red;*/
      font-size: 11px;
      font-style: italic;
      font-weight: normal;
      margin: 0 0 10px 80px;
      padding: 0;
    }

    #formulario h5#cumple {
      margin-left: 170px;
    }

    #formulario h5#dni {
      margin-left: 95px;
    }

    #formulario h5.mail {
      margin-left: 130px;
    }

    #formulario input {
      /*  border: solid 1px green; */
      color: blue;
      font-size: 13px;

    }

    #mi_form #tab2 {
      float: left;
      margin-left: 30px;
    }

    #mi_form #tab3 {
      float: left;
      margin-left: 0px;
    }

    #mi_form h5.opciones {
      margin-left: 115px;
      width: 200px;
    }

    #mi_form form label .pregunta {
      clear: both;
      display: block;
      font-size: 13px;
      font-style: italic;
      font-weight: bold;
      margin: 10px;
      width: 400px;
    }

    #logo {
      float: right;
      margin: 0 40px 40px 0;
    }

    #mi_form p {
      margin: 0;
      padding: 0;
    }

    #localidad {
      width: 60px;
    }

    #mat {
      margin-left: 50px;
    }

    #nro {
      float: left;
      margin-right: 10px;
    }

    #piso {
      float: left;
      margin-right: 0 30px;
    }

    #promotor {
      background-color: #fef0b2;
      margin: 0;
      padding: 10px;
      width: 100%;
    }

    .doscampos input {
      margin-bottom: 0px;
      padding-bottom: 0px;
    }

    .radiolabel {
      clear: none;
      display: block;
      height: 20px;
      float: left;
      font-size: 12px;
      margin: 10px 0px 10px 20px;
      padding: 2px 1em 0 0;
      width: 40px;
    }
  </style>

  <script src="//ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>
  <script src="../js/jquery.validate.js"></script>
  <!-- recaptcha v3 -->
  <script src="https://www.google.com/recaptcha/enterprise.js?render=6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"></script>

  <script language="JavaScript" type="text/JavaScript">
    $(document).ready(function(){

        $("#selectp").change(function(event){
          var provincia = $("#selectp").find(':selected').val();
                    $("#select1").load('form_busca_localidad.php?provincia='+provincia);
  //              });
        $("#selectlocalidad").load('form_busca_localidad_todas.php?provincia='+provincia);
                });

      });

            $(document).ready(function(){
                $("#select1").change(function(event){
                    var localidad = $("#select1").find(':selected').val();
                    $("#select2").load('form_busca_distribuidores.php?localidad='+localidad);
                });
           });


</script>

  <!-- datepicker -->
  <link rel="stylesheet" href="../js/jquery-ui.min.css">
  <script src="../js/jquery-ui.min.js"></script>
  <link rel="stylesheet" href="../js/jquery-ui.theme.min.css">

  <script>
    $.datepicker.regional['es'] = {
      closeText: 'Cerrar',
      prevText: '<Ant',
      nextText: 'Sig>',
      currentText: 'Hoy',
      monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
      monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
      dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
      dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
      dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
      weekHeader: 'Sm',
      //dateFormat: 'dd/mm/yy',
      firstDay: 1,
      isRTL: false,
      showMonthAfterYear: false,
      yearSuffix: ''
    };
    $.datepicker.setDefaults($.datepicker.regional['es']);

    $(function() {
      $("#datepicker").datepicker({
        showOn: "button",
        buttonImage: "../js/images/calendar.gif",
        buttonImageOnly: true
      });
    });
  </script>
</head>

<body>

  <body>

    <section>
      <div id='box1'>
        <img src="../img/fondo_heading_formulario.png" />

        <div id='formulario'>
          <?php
          include('inc_usuario.php');
          ?>
          <h3>
            Por favor, <?= $_SESSION['s_username'] ?>, complete el formulario
            <br>
            sin omitir ning&uacute;n dato.
            <br>
            La informaci&oacute;n solicitada ser&aacute; utilizada
            <br>
            para la emisi&oacute;n de su credencial
            <br>de <strong>instalador habilitado</strong>.
          </h3>

          <figure id='credencial'>
            <img src="../img/credencial_matriculados.png" />
          </figure>

          <form id='mi_form' action="promotor_insert_matriculados.php" method="post">
            <input type='hidden' name='contacto_alta' value='<?= $_SESSION['s_username'] ?>'>
            <p>
              <label for='nombre'>Nombre</label>
              <input type="text" name="nombre" size="40" id='nombre' class="required" />
            <h5>Ej: Alberto</h5>
            </p>
            <p>
              <label for='apellido'>Apellido</label>
              <input type="text" name="apellido" id='apellido' size="40" class="required" />
            <h5>Ej: Dominguez</h5>
            </p>
            <p>
              <label>Fecha de nacimiento</label>
              <input type="text" name="dia" id='dia' size="2" class="required" />
              <input type="text" name="mes" id="mes" size="2" class="required" />
              <input type="text" name="ano" id="ano" size="4" class="required" />
            <h5 id='cumple'>12&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;03&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;1970</h5>
            </p>
            <p>
              <label for='dni' style='margin-right: 50px;'>DNI</label>
              <input type="text" name="dni" id="dni" size="40" class="required" />
            <h5 id='dni'>Ej: 22333444</h5>
            </p>
            <p class='doscampos'>
              <label>Tel&eacute;fono&nbsp;&nbsp;</label>
              <input type="text" name="prefijo_telefono" id="prefijo" size="5" />
              <input type="text" name="telefono" id="numero" size="29" />
            <h5 id='telefono'>&nbsp;&nbsp;&nbsp;0234&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;77774545</h5>
            </p>
            <p>
              <label>Celular&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <input type="text" name="prefijo_celular" id="prefijo_celular" class="required" size="5" />
              <input type="text" name="celular" id="celular" size="29" class="required" />
            <h5 id='telefono'>&nbsp;&nbsp;&nbsp;Ej: 0234&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;1565802222</h5>
            </p>
            <p>
              <label for="mail">Mail&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <input name="mail" id='mail' type="email" class="required" type="text" size="34" />
            <h5 class='mail'>Ej: gasista@hotmail.com</h5>
            </p>
            <p>
              <label for="confirmail">Confirme Mail&nbsp;</label>
              <input name="confirmail" id="confirmail" class="required" type="text" size="34" equalTo="#mail" />
            <h5 class='mail'>Ej: gasista@hotmail.com</h5>
            </p>
            <br class='clearit'><br>
            <p><label><strong>Direcci&oacute;n</strong></label></p>
            <br class='clearit'>
            <p>
              <label class='tab1'>Calle&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <input type="text" name="calle" id='calle' size="40" class="required" />
            <h5>Ej: Avellaneda</h5>
            </p>
            <p>
              <label class='tab1'>N&uacute;mero</label>
              <input type="text" name="nro" size="5" class="required" id='nro' />
              <label id='tab2'>Lote</label>
              <input type="text" name="lote" size="21" />
            <h5>326&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;15-A</h5>
            </p>
            <p>
              <label class='tab1'>Piso&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <input type="text" name="piso" size="5" id='piso' />
              <label id='tab3'>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Departamento</label>
              <input type="text" name="departamento" size="13" />
            <h5>&nbsp;Ej: 8&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;A</h5>
            </p>
            <p>
              <label class='tab1'>C&oacute;digo postal</label>
              <input type="text" name="cp" size="21" class="required" />
            <h5>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Ej: 1625</h5>
            </p>

            <p>
              <label>Provincia&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <select name="selectp" id="selectp" class="required">
                <?php include('form_busca_provincia.php') ?></select>
            </p>
            <br class="clearit" />
            <p>
              <label>Localidad&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <select name="selectlocalidad" id="selectlocalidad" class="required" id='localidad'></select>
            </p>
            <br class="clearit" />

            <p>
              <label>Gasista matriculado nro</label>
              <input type="text" name="matricula" id="matricula" size="21" class='required' />
            <h5 id='mat'>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;345632</h5>
            </p>
            <p>
              <label>Categor&iacute;a&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
              <select name="categoria" id="categoria" class='required'>
                <option value="">Seleccionar alguna opci&oacute;n</option>
                <option value="1">1&ordm;</option>
                <option value="2">2&ordm;</option>
                <option value="3">3&ordm;</option>
              </select>

            </p>
            <br class="clearit" />
            <p>
              <label>Licenciataria&nbsp;</label>
              <select name='cat_otorgada' id='cat_otorgada' class='required'>
                <option value="">Seleccionar alguna opci&oacute;n</option>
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

            </p>
            <br>
            <!-- <p class="pregunta">
              <label> <strong>&iquest;Realizó alg&uacute;n curso de capacitación espec&iacute;fico de tubos y accesorios de acero y polietileno para gas con uniones por termofusi&oacute;n?</strong>
              </label>
            </p>
            <br class="clearit" />
            <label class='radiolabel'>
              &nbsp;Si
              <input type="radio" name="capacitacion" value="si" class="required" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>
            <label class='radiolabel'>
              &nbsp;No
              <input type="radio" name="capacitacion" value="no" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>
            <br class="clearit" /><br>
            <p class="pregunta">
              <label> <strong>&iquest;Es usuario de tubos y accesorios de acero y polietileno para gas con uniones por termofusi&oacute;n?</strong>
              </label>
            </p>
            <br class="clearit" />
            <label class='radiolabel'>
              &nbsp;Si
              <input type="radio" name="termofusiona" value="si" class="required" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>
            <label class='radiolabel'>
              &nbsp;No
              <input type="radio" name="termofusiona" value="no" class="required" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>
            <br class="clearit" />  -->
            <br>
            <div id='promotor'><br>
              <p>Sólo completar si la persona tiene fecha de asistencia confirmada o asistió al curso</p><br><br>
              <p>
                <label>Fecha del curso</label>
              <p>Seleccione la fecha del curso<br>
                <input type="text" id="datepicker" name='fecha_curso_picker'>
              </p>

              <div id="select2">
              </div>

              <script language="JavaScript" type="text/JavaScript">
                $(document).ready(function(){
        $("#datepicker").change(function(event){

          var fecha_curso = $("#datepicker").val();
          var fecha_curso = fecha_curso.split("/");
          var fecha_curso= fecha_curso[2]+fecha_curso[0]+fecha_curso[1];

          $("#select2").load('form_busca_curso.php?fecha_curso='+fecha_curso);
            // $("#fecha").val(fecha_curso);
        });


    });
</script>
              </p><br>
              <p> <label class='tab1'>Realizó el curso</label></p>
              <br class='clearit'>

              <label class='radiolabel'>
                &nbsp;Si
                <input type="radio" name="asistio" value="on" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>
              <label class='radiolabel'>
                &nbsp;No
                <input type="radio" name="asistio" value="off" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>

              </p> <br class='clearit'>

              <p> <label class='tab1'>Recibió credencial</label></p>
              <br class='clearit'>
              <label class='radiolabel'>
                &nbsp;Si
                <input type="radio" name="contacto_credencial" value="si" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>
              <label class='radiolabel'>
                &nbsp;No
                <input type="radio" name="contacto_credencial" value="no" style='float:left; clear:none; margin: 2px 0 0 2px; vertical-align: middle; margin: 0px;'></label>

              </p>

              <br class="clearit" />
            </div><br><br>
            <div class="myButton">
              <button class="g-recaptcha btn btn-dark"
                data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
                data-callback='onSubmit'
                data-action='submit'>
                Enviar
              </button>
            </div>

          </form>
          <div id="errorContainer">
            <p>Por favor corrija la siguiente información</p>
       
          </div>




          <div id='logo'>
            <img src="../img/logo_fusiosgas.png" />
          </div>
          <br class="clearit" />
        </div>

        <br class="clearit" />
      </div>

    </section>
    <script type="text/javascript">
      $(function() {

        $('#mi_form').validate({
          rules: {
            nombre: "required",
            apellido: "required",
            dia: {
              required: true,
              minlength: 1,
              range: [1, 31]
            },
            mes: {
              required: true,
              minlength: 1,
              range: [1, 12]
            },
            ano: {
              required: true,
              minlength: 4
            },
            dni: {
              required: true,
              digits: true,
              rangelength: [7, 8]

            },
            prefijo_celular: {
              required: true,
              digits: true
            },
            celular: {
              required: true,
              digits: true
            },
            mail: {
              required: true,
              email: true
            },
            matricula: {
              required: true,
              digits: true,
              rangelength: [3, 20]
            },
            calle: "required",
            nro: "required",
            cp: "required",
            selectp: "required",
            selectlocalidad: "required",
            categoria: "required",
            cat_otorgada: "required",
            capacitacion: "required",
            termofusiona: "required"

          },
          messages: {
            nombre: "Ingrese su nombre",
            apellido: "Ingrese su apellido",
            dia: "Ingrese el día de su nacimiento",
            mes: "Ingrese el mes de su nacimiento",
            ano: "Ingrese el año de su nacimiento",
            dni: {
              required: "Ingrese su nro de documento",
              digits: "Ingrese sólo números por favor",
              rangelength: "Ingrese un númerp entre 7 y 8 digitos"
            },
            prefijo_celular: {
              required: "Ingrese el código de area de su nro de celular",
              digits: "Ingrese sólo números por favor"
            },
            celular: {
              required: "Ingrese su número de celular",
              digits: "Ingrese sólo números por favor"
            },
            mail: "ingrese una dirección de mail válida",
            confirmail: "la dirección de mail debe ser la misma en ambos campos",

            calle: {
              required: "Ingrese la calle donde vive"
            },
            nro: {
              required: "Ingrese nro de la calle donde vive"
            },
            cp: {
              required: "Ingrese su código postal"
            },
            selectp: {
              required: "Seleccione la provincia donde vive"
            },
            selectlocalidad: {
              required: "Seleccione la localidad donde vive"
            },
            matricula: {
              required: "Ingrese su nro de matrícula",
              rangelength: "Ingrese un numero de matricula válido",
              digits: "Ingrese un numero de matricula válido"
            },
            categoria: {
              required: "Seleccione su categoría"
            },
            cat_otorgada: {
              required: "Seleccione la licenciataria"
            },
            capacitacion: {
              required: "Responda la pregunta: Realizó algun curso de capacitación especifico de tubos y accesorios de acero y polietileno para gas con uniones por termofusion?"
            },
            termofusiona: {
              required: "Responda la pregunta:  Es usuario de tubos y accesorios de acero y polietileno para gas con uniones por termofusion?"
            }



          },
          errorContainer: $('#errorContainer'),
          errorLabelContainer: $('#errorContainer ol'),
          wrapper: 'li'
        });



      });
    </script>


    <input type="text" id="inp" name="inp" /></span>
    <div class="results"></div>
    <script>
      $(function() {
        $('#inp').keyup(function() {

          var inpval = $('#inp').val();

          $.ajax({
            type: 'POST',
            data: ({
              p: inpval
            }),
            url: 'form_busca_curso.php',
            success: function(data) {
              $('.result').html(data);

            }
          });
        });
      });
    </script>
    <script>
      function onSubmit(token) {
        document.getElementById("mi_form").submit();
      }
    </script>
  </body>
  <?php
  print_r(error_get_last())
  ?>

</html>