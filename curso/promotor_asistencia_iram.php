<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">

<?php
include_once 'inc_head.php';
?>

<body>
    <?php
    include('../admin/datos.php');

    $idCurso = 0;
    $formatoCurso = '';

    if (isset($_REQUEST['submit'])) {
        $nombre_curso = $_REQUEST['nombre_curso'];
        $nombre_curso = explode('-', $nombre_curso);
        $fecha_curso_picker = $_REQUEST['fecha_curso_picker'];
        $fecha_curso = $fecha_curso_picker;

        $fecha_curso = explode("/", $fecha_curso);
        $fecha_curso = $fecha_curso[2] . "-" . $fecha_curso[1] . "-" . $fecha_curso[0];

        $fecha_curso_cast = explode("-", $fecha_curso);
        $fecha_curso_cast = $fecha_curso_cast[1] . "-" . $fecha_curso_cast[2] . "-" . $fecha_curso_cast[0];

        $marca = $nombre_curso[1][0];
        $datosCurso = obtenerDatosCursoAsistencia($conn, $nombre_curso[0], $nombre_curso[1]);
        $idCurso = (int) ($datosCurso['id_curso'] ?? 0);
        $tipoCurso = $datosCurso['tipo'] ?? '';
        $formatoCurso = $datosCurso['formato'] ?? '';

        $titulo = crearTituloAsistencia(
            $nombre_curso[0],
            $nombre_curso[1],
            $nombre_curso[2],
            $fecha_curso_picker,
            $tipoCurso,
            $formatoCurso
        );
    } else {

        $nombre_curso[0] = $_REQUEST['curso'] ?? '';
        $nombre_curso[1] = '';
        $nombre_curso[2] = '';
        $fecha_curso_picker = '';
        $titulo = "<h5>INSCRIPTOS AL CURSO " . $nombre_curso[0] . " </h5>";

        $datosCurso = obtenerDatosCursoAsistencia($conn, $nombre_curso[0], $_REQUEST['marca'] ?? '');
        if ($datosCurso) {
            $idCurso = (int) ($datosCurso['id_curso'] ?? 0);
            $formatoCurso = $datosCurso['formato'] ?? '';
            $nombre_curso = [$datosCurso['curso'], $datosCurso['marca'], $datosCurso['promotor']];
            $fechaPartes = explode('-', (string) $datosCurso['fecha']);
            if (
                count($fechaPartes) === 3
                && checkdate((int) $fechaPartes[1], (int) $fechaPartes[2], (int) $fechaPartes[0])
            ) {
                $fecha_curso_picker = $fechaPartes[2] . '/' . $fechaPartes[1] . '/' . $fechaPartes[0];
                $titulo = crearTituloAsistencia(
                    $nombre_curso[0],
                    $nombre_curso[1],
                    $nombre_curso[2],
                    $fecha_curso_picker,
                    $datosCurso['tipo'],
                    $datosCurso['formato']
                );
            }
        }
    }
    //MARCA DETERMINA EL TIPO DE QUERY

    //si los datos llegan desde la ficha del curso

    if (!empty($_REQUEST['marca'])) {
        $marca = $_REQUEST['marca'];
        $curso = $_REQUEST['curso'];
    } else {
        //si llegan por el buscador de promotores
        $curso = $nombre_curso[0];
        $marca = $nombre_curso[1][0];
    }


    if ($marca == 'f' || $marca == 'fusiogas') {
        //FUSIOGAS
        $marcaInicial = 'f';
        $marca = 'fusiogas';
        $logo = '../img/logo_fusiogas.png';
        $rs = "SELECT 
                c.id,
                c.id AS ficha_id,
                LOWER(c.nombre) AS nombre,
                UPPER(c.apellido) AS apellido,
                c.dni,
                c.asistio,
                c.contacto_credencial,
                c.curso_calificacion,
                COUNT(d.descarga_id) AS cantidad_descarga,
                v.nombre_curso,
                v.promotor_curso,
                v.fecha_curso,
                v.auditorio_curso,
                v.curso_comercio,
                v.curso_tipo     

				FROM fusiogas_capacitacion c

                LEFT JOIN fusiogas_descarga_certificados d
                ON c.dni = d.descarga_instalador_dni

                LEFT JOIN fusiogas_cursos v
                ON c.curso = v.nombre_curso

				WHERE curso LIKE '$curso'

                GROUP BY c.id
				ORDER BY apellido";
    } else {
        //MAYGAS
        $marcaInicial = 'm';
        $marca = 'maygas';
        $logo = '../img/logo_maygas.png';
        $mostrarHorario = $formatoCurso === 'practico' && $idCurso > 0;
        $horarioSelect = '';

        if ($mostrarHorario) {
            $cursoIdSql = (int) $idCurso;
            $horarioSelect = ",
        COALESCE((
            SELECT GROUP_CONCAT(
                CONCAT(
                    TIME_FORMAT(h.horario_inicio, '%H:%i'),
                    ' - ',
                    TIME_FORMAT(h.horario_fin, '%H:%i'),
                    CASE
                        WHEN (
                            SELECT COUNT(*)
                            FROM maygas_reservas_practico r2
                            INNER JOIN maygas_horarios h2
                                ON h2.horario_id = r2.reserva_horario_id
                            WHERE r2.reserva_instalador_dni = m.maygas_instalador_dni
                                AND h2.horario_curso_id = $cursoIdSql
                                AND r2.resrva_estado = 'confirmada'
                        ) > 1 THEN ' (Duplicado)'
                        ELSE ''
                    END
                )
                ORDER BY h.horario_inicio, r.reserva_id
                SEPARATOR ', '
            )
            FROM maygas_reservas_practico r
            INNER JOIN maygas_horarios h
                ON h.horario_id = r.reserva_horario_id
            WHERE r.reserva_instalador_dni = m.maygas_instalador_dni
                AND h.horario_curso_id = $cursoIdSql
                AND r.resrva_estado = 'confirmada'
        ), 'no asignado') AS horario";
        }

        $rs = "SELECT 
        m.maygas_id,
        m.maygas_instalador_id AS id,
        m.maygas_instalador_dni AS dni,
        m.maygas_asistio AS asistio,
        m.maygas_curso_calificacion AS curso_calificacion,

        f.nombre,
        UPPER(f.apellido) AS apellido,
        f.dni,
        f.id AS ficha_id,
        COUNT(d.maygas_descarga_id) AS cantidad_descarga
        $horarioSelect

        FROM maygas_capacitacion m
        LEFT JOIN fusiogas_capacitacion f
        ON m.maygas_instalador_dni = f.dni

        LEFT JOIN maygas_descarga_certificados d
        ON m.maygas_instalador_dni = d.maygas_descarga_instalador_dni

        WHERE m.maygas_curso LIKE '$curso' 

        GROUP BY m.maygas_instalador_id
		ORDER BY f.apellido
        ";
    }
    $avisarExamenAlGuardar = $marca === 'maygas' && $formatoCurso === 'teorico' && $idCurso > 0;
    $advertenciaExamen = '';
    if ($avisarExamenAlGuardar) {
        require_once __DIR__ . '/../admin/php/maygas.php';
        require_once __DIR__ . '/../admin/php/maygas_examen.php';
        $tokenAsistencia = maygas_csrf_token();
        try {
            $cursoExamen = avisoExamenObtenerCurso($conn, $idCurso);
            if (!$cursoExamen) {
                throw new RuntimeException('No se encontró el curso al verificar su examen.');
            }
            if (!avisoExamenCursoTieneExamenActivo($cursoExamen)) {
                $advertenciaExamen = 'Este curso no tiene un examen activo asignado. La asistencia se puede guardar, pero no se enviarán avisos de examen. Contactá a un administrador para vincularlo.';
            }
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            error_log('No se pudo verificar el examen para la asistencia: ' . $exception->getMessage());
            $advertenciaExamen = 'No se pudo verificar si el curso tiene un examen activo asignado. El envío del aviso se verificará al guardar la asistencia.';
        }
    }
    ?>
    <div class="container">
        <?php
        include_once 'inc_header.php';
        ?>
    </div>
    <div class="container">
        <div class="row bg-white pb-5 justify-content-center">
            <div class="col-12 col-md-10 p-4 text-center">
                <h4>ASISTENCIA AL CURSO (IRAM)</h4>
                <?php
                echo $titulo;
                ?>
            </div>
            <div class="col-12 col-md-2 p-3">
                <div class="row justify-content-center">
                    <!-- QR -->
                    <div class="col mx-auto text-center">
                        <?php
                        //QR DEL FORMULARIO
                        $folder_path = $_SERVER['DOCUMENT_ROOT'] . '/fusiogas/qr/temp/'; // 
                        $filename = 'curso_' . $curso . '_' . $marcaInicial . '.png'; // Replace with the specific PNG filename

                        if (!file_exists($folder_path . $filename)) {
                            echo "<div class='bg-light p-2 rounded border-2 '><p>Es necesario ir a la ficha del curso para que se genere la imagen QR</p></div>";
                        } else {

                        ?>
                            <img class="img-fluid" src="/fusiogas/qr/temp/curso_<?= $curso ?>_<?= $marcaInicial ?>.png" alt="">
                            <a class="btn btn-success mt-3" href="/fusiogas/qr/temp/curso_<?= $curso ?>_<?= $marcaInicial ?>.png" download="curso_<?= $curso ?>_<?= $marcaInicial ?>.png"> Descargar QR del curso </a>
                            <br>
                            <a class="fs-6 text-break text-secondary" href="https://industriassaladillo.com.ar/fusiogas/curso/qr-form.php?c=<?= $curso ?>&m=<?= $marcaInicial ?>" target="_blanc"><u>Link al formulario del curso:</u> https://industriassaladillo.com.ar/fusiogas/curso/qr-form.php?c=<?= $curso ?>&m=<?= $marcaInicial ?></a>
                        <?php  } ?>
                        <!-- FIN QR DEL FORMULARIO -->
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <?php if ($advertenciaExamen !== ''): ?>
                        <div class="alert alert-warning" role="alert">
                            <?= htmlspecialchars($advertenciaExamen, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    $i = 0;
                    $i2 = 0;
                    $result_rs = $conn->query($rs);
                    $total_inscriptos = $result_rs->num_rows;

                    if ($result_rs->num_rows > 0) {

                    ?>
                        <table class="table table-sm small">
                            <form id='formulario' method='post' action='promotor_asistencia_insert2.php'> <!--  -->
                                <input type='hidden' name="total_inscriptos" value='<?= $total_inscriptos ?>'>
                                <input type='hidden' name='nombre_curso' value='<?= $nombre_curso[0] ?>'>
                                <input type='hidden' name='promotor' value='<?= $nombre_curso[1] ?>'>
                                <input type='hidden' name='marca' value='<?= $marca ?>'>
                                <input type='hidden' name='id_curso' value='<?= (int) $idCurso ?>'>
                                <?php if ($avisarExamenAlGuardar): ?>
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenAsistencia, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endif; ?>
                                <input type='hidden' name='fecha_curso' value='<?= $fecha_curso_picker ?>'>
                                <tr class="text-center">
                                    <th>Apellido</th>
                                    <th>Nombre</th>
                                    <th>DNI</th>
                                    <?php if (!empty($mostrarHorario)): ?>
                                        <th>Horario</th>
                                    <?php endif; ?>
                                    <th>Asistencia</th>
                                    <th>Credencial<br>entregada</th>
                                    <th>Calificación</th>
                                    <th>Cant Descargas Certificado</th>
                                </tr>

                                <?php
                                while ($row = $result_rs->fetch_assoc()) {
                                    $i++;
                                ?>
                                    <tr>
                                        <input type='hidden' name='id[<?= $i ?>]' value='<?= $row['id'] ?>'>

                                        <?php
                                        echo "<td>" . $i . " ";
                                        if (!empty($row['ficha_id'])) {
                                            echo "<a href='promotor_inscripto_ficha.php?id=" . $row['ficha_id'] . "'>" . $row['apellido'] . "</a>";
                                        } else {
                                            echo $row['apellido'];
                                        }
                                        echo "</td>";
                                        echo "<td align=\"center\"> " . ucwords($row['nombre']) . "</td>";
                                        echo "<td align=\"center\">" . $row['dni'] . "</td>";
                                        if (!empty($mostrarHorario)) {
                                            echo "<td align=\"center\">" . htmlspecialchars($row['horario'] ?? 'no asignado', ENT_QUOTES, 'UTF-8') . "</td>";
                                        }
                                        echo "<input type='hidden' name='asistio[" . $i . "]' value='off'/>";
                                        echo "<input type='hidden' name='contacto_credencial[" . $i . "]' value='off'/>";
                                        echo "<input type='hidden' name='curso_calificacion[" . $i . "]' />";
                                        ?>
                                        <td align='center'><input type='checkbox' name='asistio[<?= $i ?>]'
                                                <?php
                                                if ($row['asistio'] == "on") {
                                                    echo "checked";
                                                } ?> /></td>
                                        <td align='center'>
                                            <input type='checkbox' name='contacto_credencial[<?= $i ?>]'
                                                <?php if ($row['contacto_credencial'] == "on") {
                                                    echo "checked";
                                                } ?> />
                                        </td>
                                        <td align='center'>
                                            <select name="curso_calificacion[<?= $i ?>]" id="curso_calificacion">

                                                <option value='<?= $row['curso_calificacion'] ?>' selected='selected'><?= $row['curso_calificacion'] ?></option>

                                                <?php
                                                echo "<option value='Aprobado'>Aprobado</option>";
                                                echo "<option value='Desaprobado'>Desaprobado</option>";
                                                echo "<option value='calificar'>Calificar</option>";
                                                ?>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <?= $row['cantidad_descarga'] ?>
                                        </td>

                                <?php
                                }
                            }
                                ?>
                                    </tr>
                                    <input type="hidden" name="total_inscriptos" value='<?= $i ?>'>
                                    <tr>
                                        <td></td>
                                    </tr>
                                    <tr align='center'>
                                        <td colspan="<?= !empty($mostrarHorario) ? 8 : 7 ?>">
                                            <?php if ($avisarExamenAlGuardar): ?>
                                                <p>Se avisará por correo a quienes asistieron, una sola vez por curso y con un examen activo vinculado.</p>
                                            <?php endif; ?>
                                            <input class="btn btn-secondary" name="cargarAsistencia" type='submit' value="<?= $avisarExamenAlGuardar ? 'cargar asistencia y aviso de examen' : 'cargar asistencia' ?>">
                                        </td>
                                    </tr>

                            </form>

                        </table>
                </div>
            </div>

            <?php
            //solo ale y yo podemos ver boton de envio de credenciales
            $usuarioActual = strtolower(trim((string) ($_SESSION['s_username'] ?? '')));
            if (in_array($usuarioActual, ['rodriguez', 'may', 'rodrigueza'], true)) {
            ?>

                <div class="row justify-content-center my-5">
                    <div class="col-12 col-md-4">
                        <form id='asistencia' method='post' action='promotor_asistencia_aviso_credencial.php'>
                            <input type='hidden' name='nombre_curso' value='<?= $nombre_curso[0] ?>'>
                            <input type='hidden' name='promotor' value='<?= $nombre_curso[1] ?>'>
                            <input type='hidden' name='fecha_curso' value='<?= $fecha_curso_picker ?>'>
                            <input class="btn btn-success" type='submit' name="aviso-credencial" value='Enviar aviso de credencial disponible'>
                        </form>
                    </div>
                    <div class="col-12 col-md-6 p-2 bg-warning-light">
                        <p>Es necesario "cargar la asistencia para que los cambios se hagan efectivos en el envio de mails"</p>
                    </div>
                </div>

            <?php
            } //fin boton enviar aviso credencial
            ?>
        </div>
        <!-- mensaje -->
        <div id="mensaje" class="row bg-success text-white mb-3 p-3 mb-4 justify-content-center">
            <?php
            if (!isset($_SESSION['mensaje_color'])) {
                $color = "secondary";
            } else {
                $color = $_SESSION['mensaje_color'];
            }
            if (isset($_SESSION['mensaje'])) {

                echo '
                  <div class="row mb-2">
                    <div class="col-11"> <p id="mensaje">' . $_SESSION['mensaje'] . '</p></div>
                    <div class="col-1"> <button id="clearMessage" class="btn btn-secondary" type="button">Cerrar</button> </div>
                  </div>
                  
              ';

                unset($_SESSION['mensaje']);
            }

            ?>
        </div>
        <!-- fin mensaje -->

    </div>
    <?php
    $conn->close();
    ?>

</body>
<script language="JavaScript" type="text/JavaScript">
    $(document).ready(function(){
//borra mensaje de session
	function clearSessionVariable(variableName) {
    	$.ajax({
                    url: '../partials/session_erase.php', // Path to your PHP script
                    type: 'POST',                       // Or 'GET', but POST is generally better for modifying data
                    data: { variable_name: variableName }, // Send the variable name to be cleared
                    dataType: 'json',                   // Expect JSON response from PHP
                    success: function(response) {
                        console.log('Response:', response);
                        $('#mensaje').text(response.message);
                        if (response.status === 'success') {
                            console.log('Successfully cleared:', variableName);
                        } else {
                            console.error('Error clearing:', variableName, response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#mensaje').text('AJAX Error: ' + error);
                        console.error("AJAX Error:", status, error, xhr.responseText);
                    }
                });
            }

    // Event listener for the "Clear Message" button
    $('#clearMessage').on('click', function() {
        clearSessionVariable('mensaje'); // Pass the actual session key name
    });

});
</script>

</html>