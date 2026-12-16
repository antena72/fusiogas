<?php include('inc_login_tope.php');
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <title>Actualizar Inscripto</title>
  <meta charset="UTF-8" />
  <?php
  include('inc_head.php');
  ?>
  <!-- Your code -->

</head>

<body>

  <?php
  include('inc_header.php');
  include('datos.php');

  //modificacion por globals OFF
  $id = $_REQUEST['id'];

  $query = "SELECT 
      f.id, 
      LOWER(f.nombre) AS nombre,
      UPPER(f.apellido) AS apellido,
      f.dni,
      f.nacimiento,
      f.prefijo_telefono,
      f.telefono,
      f.prefijo_celular,
      f.celular,
      f.mail,
      f.matriculado,
      f.matricula,
      f.categoria,
      f.cat_otorgada,
      f.capacitacion,
      f.termofusiona,
      f.calle,
      f.nro,
      f.lote,
      f.piso,
      f.departamento,
      f.localidad,
      f.cp,
      f.provincia,
      f.asistio,
      DATE_FORMAT(f.fecha_curso,'%d/%m/%Y') AS fecha_curso,
      f.orden,
      f.observaciones

      FROM fusiogas_capacitacion f
      
      WHERE f.id = $id ";
  $result_query = $conn->query($query);

  if ($result_query->num_rows > 0) {
    $row = $result_query->fetch_assoc();

  ?>
    <div class="container">
      <div class="row bg-white d-flex justify-content-center">
        <div class="col-md-7  p-1">
          <h3 class="my-3">ACTUALIZAR DATOS DE INSCRIPTO</h3>

          <form id="form" class="form-control" action="inscripto_grabar.php" method="post">
            <input type='hidden' name='id' value='<?= $id ?>'>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Nombre</label>
              <div class="col-sm-10">
                <input class="form-control" type="text" name="nombre" value='<?= $row['nombre'] ?>' />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Apellido</label>
              <div class="col-sm-10">
                <input class="form-control" type="text" name="apellido" value='<?= $row['apellido'] ?>' />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Fecha de nacimiento</label>
              <div class="col-sm-10">
                <input class="form-control" type="date" name='nacimiento' value='<?= $row['nacimiento'] ?>' />
              </div>

            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">DNI</label>
              <div class="col-sm-10">
                <input class="form-control" type="text" name='dni' value='<?= $row['dni'] ?>' />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Teléfono</label>
              <div class="col-sm-2">
                <input class="form-control" type="text" name="prefijo_telefono" value="<?= $row['prefijo_telefono'] ?>" placeholder="prefijo" />
              </div>
              <div class="col-sm-8">
                <input class="form-control" type="text" name="telefono" value="<?= $row['telefono'] ?>" placeholder="telefono" />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Celular</label>
              <div class="col-sm-2">
                <input class="form-control" type="text" name="prefijo_celular" value="<?= $row['prefijo_celular'] ?>" placeholder="prefijo" />
              </div>
              <div class="col-sm-8">
                <input class="form-control" type="text" name="celular" value="<?= $row['celular'] ?>" placeholder="número" />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Mail</label>
              <div class="col-sm-10">
                <input class="form-control" name="mail" value='<?= $row['mail'] ?>' type="text" />
              </div>
            </div>
            <hr>
            <label class="row"> Dirección</label>
            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Calle</label>
              <div class="col-sm-8">
                <input class="form-control" type="text" name="calle" value='<?= $row['calle'] ?>' />
              </div>
              <div class="col-sm-2">
                <input class="form-control" type="text" name="nro" size="5" value='<?= $row['nro'] ?>' placeholder="número" />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label"></label>
              <div class="col-sm-3">
                <input class="form-control" type="text" name="lote" size="5" value='<?= $row['lote'] ?>' placeholder="lote" />
              </div>
              <div class="col-sm-3">
                <input class="form-control" type="text" name="piso" size="5" id='piso' placeholder="piso" />
              </div>
              <div class="col-sm-3">
                <input class="form-control" type="text" name="departamento" value='<?= $row['departamento'] ?>' placeholder="depto" />
              </div>

            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Localidad</label>
              <div class="col-sm-10">
                <select class="form-select" name="localidad" id="localidad">
                  <?php
                  echo "<option selected>" . $row['localidad'] . "</option>";
                  include 'curso/form_busca_localidad_todas.php';
                  ?>
                </select>
                Registro cargado localidad: <?php echo $row["localidad"] ?>
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Código postal</label>
              <div class="col-sm-10">
                <input class="form-control" type="text" name="cp" value='<?= $row['cp'] ?>' />
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Provincia</label>
              <div class="col-sm-10">
                <select class="form-select" name="provincia" id="provincia">
                </select>
              </div>
            </div>
            <!-- matricula -->
            <hr>

            <div class="row mb-3 bg-warning py-2">

              <label class="col-sm-2 col-form-label">Matriculado</label>
              <div class="col-sm-10">
                <?php
                if ($row['matriculado'] == 'si') {
                  $nomatriculado = "";
                  $simatriculado = "checked";
                } else if ($row['matriculado'] == 'no') {
                  $nomatriculado = "checked";
                  $simatriculado = "";
                }
                ?>

                <div class="form-check">
                  <input class="form-check-input" type="radio" name="matriculado" value="no" <?= $nomatriculado ?>>
                  <label class="form-check-label" for="matriculado1">
                    No
                  </label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="matriculado" value="si" <?= $simatriculado ?>>
                  <label class="form-check-label" for="asistio2">
                    Si
                  </label>
                </div>

              </div>
            </div>

            <div class="row mb-3 bg-warning py-2">
              <div class="col-sm-4">
                Matrícula
                <input class="form-control" type="text" name="matricula" value='<?= $row['matricula'] ?>' placeholder="matricula" />
              </div>
              <div class="col-sm-3">
                Categoría
                <select class="form-select" name="categoria">
                  <option value='<?= $row['categoria'] ?>'><?= $row['categoria'] ?>º</option>
                  <option value=''>Seleccione categoria</option>
                  <option value="1">1&ordm;</option>
                  <option value="2">2&ordm;</option>
                  <option value="3">3&ordm;</option>
                </select>
              </div>
              <div class="col-sm-5">
                Licenciataria
                <select class="form-select" name="cat_otorgada">
                  <option value="<?= $row['cat_otorgada'] ?>"><?= $row['cat_otorgada'] ?></option>
                   <option value=''>Seleccione licenciataria</option>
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
              </div>
            </div>
            <hr>

            <div class="row mb-3 ">
              <label class="col col-form-label">Observaciones</label>
              <div class="col-sm-10">
                <textarea class="form-control" name="observaciones" rows="6" cols="50">
              <?= $row['observaciones'] ?>
            </textarea>
              </div>
            </div>

            <button id='enviar' class="g-recaptcha btn btn-secondary text-uppercase"
              data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
              data-callback='onSubmit'
              data-action='submit'>
              Actualizar los datos
            </button>


          </form>
        </div>
      </div>
    </div>
    <script>
      $(document).ready(function() {
        let provincia = '<?php echo $row["provincia"] ?>';
        let localidad = '<?php echo $row["localidad"] ?>';
        console.log(provincia + ' ' + localidad);

        init(provincia, localidad);

        function init(provincia, municipio) {
          $('#provincia').load('../curso/form_busca_provincia.php', function(response, status, xhr) {
            // console.log(response);
            $('#provincia').append('<option value="' + provincia + '" selected >' + provincia + '</option>');
            if (status == "error") {
              var msg = "Sorry but there was an error: ";
              console.log(msg);
            }
          });
          //busca municipios
          $('#localidad').load('../curso/form_localidad_todas.php?provincia=' + provincia, function(response, status, xhr) {
            $('#localidad').append('<option value="' + localidad + '" selected >' + localidad + '</option>');
            if (status == "error") {
              var msg = "Sorry but there was an error: ";
              console.log(msg);
            }
          });
        }
        //busca provincias
        $("#provincia").change(function(event) {
          console.log('cambia provincia');
          let provinciaSeleccionada = $("#provincia").find(':selected').val();
          $("#localidad").load('../curso/form_busca_localidad_todas.php?provincia=' + provinciaSeleccionada, function(response, status, xhr) {});
          if (status == "error") {
            var msg = "Sorry but there was an error: ";
            console.log(mge);
          }
        });

      });
    </script>

</body>
<script>
  function onSubmit(token) {
    document.getElementById("form").submit();
  }
</script>

</html>
<?php
  }
  $conn->close();
?>