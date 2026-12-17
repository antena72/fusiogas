<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Editar curso</title>
    <meta charset="UTF-8" />
    <?php
    include('datos.php');
    require_once __DIR__ . '/php/maygas.php';
    include_once '../qr/phpqrcode/qrlib.php';
    include('inc_head.php');
    ?>
</head>

<body>
    <?php
    include('inc_header.php');
    $id_curso = filter_var($_REQUEST['id_curso'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $mostrarQR = '';
    $horariosPractico = [];
    $direccionPractico = '';
    $mapsUrlPractico = '';
    $errorHorariosPractico = '';
    $examenAsignado = null;
    $errorExamenAsignado = '';

    $rs = "SELECT id_curso, 
        nombre_curso, 
        nombre_curso_maygas, 
        promotor_curso, 
        provincia_curso,
        DATE_FORMAT(fecha_curso,'%y-') AS ano_curso, 
        DATE_FORMAT(fecha_curso,'%d-%m-%Y') AS fecha_curso, 
        auditorio_curso, 
        curso_tipo,
        curso_formato,
        curso_marca
        FROM fusiogas_cursos
        WHERE id_curso = ?";
    $stmtCurso = $conn->prepare($rs);
    $result_rs = false;
    if ($id_curso !== false && $stmtCurso) {
        $stmtCurso->bind_param('i', $id_curso);
        if ($stmtCurso->execute()) {
            $result_rs = $stmtCurso->get_result();
        }
        $stmtCurso->close();
    }

    if ($result_rs && $result_rs->num_rows > 0) {
        $row = $result_rs->fetch_assoc();
        $estadoCurso = null;
        $errorEstadoCurso = '';
        try {
            $estadoCurso = curso_obtener_estado($conn, (int) $row['id_curso']);
        } catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $exception) {
            maygas_log($exception->getMessage());
            $errorEstadoCurso = 'No se pudo consultar el estado del curso.';
        }
        //DISTINTOS CURSOS POR MARCA    
        if ($row['curso_marca'] == 'fusiogas') {
            $curso = $row['nombre_curso'];
            $logo_marca = '../img/logo_fusiosgas.png';
            $marca = 'f';
        } else {
            $curso = $row['nombre_curso_maygas'];
            $logo_marca = '../img/logo_maygas.png';
            $marca = 'm';
        }

        if ($row['curso_marca'] === 'maygas' && $row['curso_formato'] === 'teorico') {
            try {
                $stmtExamen = $conn->prepare(
                    'SELECT ec.examen_id, e.examen_nombre
                     FROM maygas_examen_curso ec
                     LEFT JOIN maygas_examenes e ON e.examen_id = ec.examen_id
                     WHERE ec.curso_id = ?'
                );
                if (!$stmtExamen) {
                    throw new RuntimeException('No se pudo preparar la consulta: ' . $conn->error);
                }
                $stmtExamen->bind_param('i', $id_curso);
                if (!$stmtExamen->execute()) {
                    throw new RuntimeException('No se pudo consultar el examen: ' . $stmtExamen->error);
                }
                $resultadoExamen = $stmtExamen->get_result();
                if (!$resultadoExamen) {
                    throw new RuntimeException('No se pudo leer el examen: ' . $stmtExamen->error);
                }
                $examenAsignado = $resultadoExamen->fetch_assoc();
                $stmtExamen->close();
            } catch (mysqli_sql_exception | RuntimeException $exception) {
                error_log('Error al consultar el examen asignado al curso: ' . $exception->getMessage());
                $errorExamenAsignado = 'No se pudo consultar el examen asignado.';
            }
        }

        if ($row['curso_marca'] === 'maygas' && $row['curso_formato'] === 'practico') {
            $stmtHorarios = $conn->prepare(
                "SELECT e.maygas_espacio_nombre, e.maygas_espacio_direccion, e.maygas_espacio_maps_url,
                    h.horario_inicio, h.horario_fin, h.horario_cupo,
                    (SELECT COUNT(*)
                     FROM maygas_reservas_practico r
                     WHERE r.reserva_horario_id = h.horario_id
                        AND r.resrva_estado = 'confirmada') AS reservas_confirmadas
                FROM maygas_horarios h
                INNER JOIN maygas_espacios e
                    ON e.maygas_espacio_id = h.horario_espacio_id
                WHERE h.horario_curso_id = ? AND h.activo = 1
                ORDER BY e.maygas_espacio_nombre, h.horario_inicio"
            );
            if (!$stmtHorarios) {
                error_log('No se pudo preparar la consulta de horarios prácticos: ' . $conn->error);
                $errorHorariosPractico = 'No se pudieron cargar los espacios y horarios de este curso.';
            } else {
                $stmtHorarios->bind_param('i', $id_curso);
                if (!$stmtHorarios->execute()) {
                    error_log('No se pudieron consultar los horarios prácticos: ' . $stmtHorarios->error);
                    $errorHorariosPractico = 'No se pudieron cargar los espacios y horarios de este curso.';
                } else {
                    $horariosResult = $stmtHorarios->get_result();
                    if ($horariosResult === false) {
                        error_log('No se pudo leer el resultado de horarios prácticos: ' . $stmtHorarios->error);
                        $errorHorariosPractico = 'No se pudieron cargar los espacios y horarios de este curso.';
                    } else {
                        while ($horario = $horariosResult->fetch_assoc()) {
                            if ($direccionPractico === '') {
                                $direccionPractico = trim((string) ($horario['maygas_espacio_direccion'] ?? ''));
                                $direccionPractico = $direccionPractico === '' ? 'Sin dirección' : $direccionPractico;
                            }
                            if ($mapsUrlPractico === '') {
                                $mapsUrl = trim((string) ($horario['maygas_espacio_maps_url'] ?? ''));
                                $mapsUrlParts = $mapsUrl !== '' ? parse_url($mapsUrl) : false;
                                if (
                                    filter_var($mapsUrl, FILTER_VALIDATE_URL) !== false
                                    && is_array($mapsUrlParts)
                                    && strtolower($mapsUrlParts['scheme'] ?? '') === 'https'
                                ) {
                                    $mapsUrlPractico = $mapsUrl;
                                }
                            }
                            $horariosPractico[] = $horario;
                        }
                    }
                }
                $stmtHorarios->close();
            }
        }

        //verifica si ya tiene qr y sino lo crea
        $folder = "../qr/temp/";
        $filename = "curso_" . $curso . "_".$marca.".png";
        $file_path = $folder . $filename;

        // if (!file_exists($file_path)) {
        //     $presenciaArchivo =  "El archivo " . $filename . " no existe.";
        // } else {
        //     $presenciaArchivo =  "El archivo " . $filename . " existe.";
        // }
        // genera QR
        $logopath = '../qr/img/logo.png';
        $codeContents = "Industrias Saladillo";
        $url = 'https://industriassaladillo.com.ar/fusiogas/curso/qr-form.php?c=' . $curso.'&m='.$marca;
        $logo =  'https://industriassaladillo.com.ar/fusiogas/qr/img/logo.png';

        QRcode::png($url, $file_path, QR_ECLEVEL_H, 20);

        $QR = imagecreatefrompng($file_path);
        // // //START TO DRAW LOGO IN THE CENTER OF QR CODE
        $logo = imagecreatefromstring(file_get_contents($logopath));
        $QR_width = imagesx($QR);
        $QR_height = imagesy($QR);

        $logo_width = imagesx($logo);
        $logo_height = imagesy($logo);
        // //Scale logo to fit in the QR Code
        $logo_qr_width = $QR_width / 3;
        $scale = $logo_width / $logo_qr_width;
        $logo_qr_height = $logo_height / $scale;

        imagecopyresampled($QR, $logo, $QR_width / 3, $QR_height / 3, 0, 0, $logo_qr_width, $logo_qr_height, $logo_width, $logo_height);
        //save QR again with logo
        imagepng($QR, '../qr/temp/curso_' . $curso . '_' . $marca .'.png');
        //read image path, convert to base64 encoding
        $imgData = base64_encode(file_get_contents('../qr/temp/curso_' . $curso . '_' . $marca . '.png'));
        //Format the image SRC:  data:{mime};base64,{data};
        $src = 'data: ' . mime_content_type('../qr/temp/curso_' . $curso . '_'. $marca .'.png') . ';base64,' . $imgData;
        //descarga
        //Output the image in the browser
        $mostrarQR = '<div class="col"><img class="img-fluid" src="' . $src . '" style="width:300px;" ><br>';
        $mostrarQR .= '<a class="btn btn-success mt-3" href="../qr/temp/curso_' . $curso . '_'.$marca.'.png" download="curso_' . $curso . '_'.$marca.'.png" > Descargar QR del curso </a>';
        $mostrarQR .= '</div>';

        // FIN GENERA QR
    ?>

        <div class="container">
            <div class="row bg-white d-flex justify-content-center p-5">
                <!-- datos del curso -->
                <div class="col col-md-10 p-3">
                    <h3 class="my-3">Curso</h3>

                    <div class="row mb-3">
                        <div class="col">
                            <img class="mb-3" src="<?= $logo_marca; ?>" alt="">
                            <h6>Nombre de curso: <?= $row['ano_curso'].$curso ?></h6>
                            <?php if ($estadoCurso !== null): ?>
                                <h6>Estado: <span class="badge <?= $estadoCurso === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= $estadoCurso === 1 ? 'Activo' : 'Inactivo' ?></span></h6>
                            <?php else: ?>
                                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorEstadoCurso, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <h6>Promotor orador: <?= $row['promotor_curso'] ?></h6>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <h6>Provincia: <?= $row['provincia_curso'] ?></h6>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col">
                                <h6>Tipo: <?php echo $row['curso_tipo']; ?>
                                </h6>
                                <h6>Formato: <?php echo $row['curso_formato']; ?></h6>
                            </div>

                            <div class="row mb-3">
                                <div class="col">
                                    <h6>Fecha: <?= $row['fecha_curso'] ?></h6>
                                </div>
                            </div>

                            <?php if (!empty($row['auditorio_curso'])): ?>
                                <div class="row mb-3">
                                    <div class="col">
                                        <h6>Auditorio: <?= $row['auditorio_curso']; ?></h6>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if ($row['curso_marca'] === 'maygas' && $row['curso_formato'] === 'practico'): ?>
                                <div class="mt-4" role="region" aria-labelledby="horarios-practicos-titulo">
                                    <h4 class="h5 mb-3" id="horarios-practicos-titulo">Espacio y horarios prácticos</h4>
                                    <?php if (!$errorHorariosPractico && $horariosPractico): ?>
                                        <p class="text-muted mb-3">
                                            <strong>Dirección:</strong> <?= htmlspecialchars($direccionPractico, ENT_QUOTES, 'UTF-8') ?>
                                            <?php if ($mapsUrlPractico !== ''): ?>
                                                · <a class="btn btn-outline-danger" href="<?= htmlspecialchars($mapsUrlPractico, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-map-marker-alt text-danger me-1" aria-hidden="true"></i> Abrir en Google Maps</a>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($errorHorariosPractico): ?>
                                        <div class="alert alert-danger" role="alert">
                                            <?= htmlspecialchars($errorHorariosPractico, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php elseif (!$horariosPractico): ?>
                                        <p class="text-muted">Todavía no hay espacios ni horarios configurados para este curso.</p>
                                    <?php else: ?>
                                        <div id="horarios-practicos-contenedor" class="table-responsive p-2 bg-white">
                                            <table id="horarios-practicos-tabla" class="table table-striped table-bordered align-middle mb-0">
                                                <caption class="visually-hidden">Espacios, horarios, cupos y reservas confirmadas del curso práctico</caption>
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Espacio</th>
                                                        <th scope="col">Inicio</th>
                                                        <th scope="col">Fin</th>
                                                        <th scope="col">Cupo</th>
                                                        <th scope="col">Reservas confirmadas</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="small">
                                                    <?php foreach ($horariosPractico as $horario): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($horario['maygas_espacio_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                                            <td><?= htmlspecialchars(substr($horario['horario_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                                                            <td><?= htmlspecialchars(substr($horario['horario_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                                                            <td align="center"><?= (int) $horario['horario_cupo'] ?></td>
                                                            <td align="center"><?= (int) $horario['reservas_confirmadas'] ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($row['curso_marca'] === 'maygas' && $row['curso_formato'] === 'teorico' && ($errorExamenAsignado !== '' || $examenAsignado)): ?>
                                <div class="row mt-4">
                                    <div class="col">
                                        <?php if ($errorExamenAsignado !== ''): ?>
                                            <p class="alert alert-danger" role="alert"><?= htmlspecialchars($errorExamenAsignado, ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php elseif ($examenAsignado): ?>
                                            <p>Examen asignado nro <?= (int) $examenAsignado['examen_id'] ?>:
                                                <?= $examenAsignado['examen_nombre'] !== null
                                                    ? htmlspecialchars($examenAsignado['examen_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                                                    : 'examen no encontrado' ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="row mt-4">
                                <div class="col d-flex flex-wrap gap-2">
                                    <?php if ($row['curso_marca'] === 'maygas' && $row['curso_formato'] === 'teorico'): ?>
                                        <a class="btn btn-outline-primary" href="curso_examen.php?id_curso=<?= (int) $row['id_curso'] ?>">Vincular examen</a>
                                        <a class="btn btn-outline-primary" href="curso_aviso_examen.php?id_curso=<?= (int) $row['id_curso'] ?>">Avisar examen por correo</a>
                                    <?php endif; ?>
                                    <a class="btn btn-warning text-dark" href="/fusiogas/curso/promotor_asistencia_iram.php?curso=<?= $curso ?>&marca=<?= $marca ?>">Ver ASISTENCIA</a>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php
            }
                ?>
                </div>
                <!-- qr -->
                <div id="qr" class="col col-md-2">
                    <div class="row justify-content-center">
                        <div class="col mx-auto text-center">
                            <?php 
                            echo $mostrarQR; 
                            //echo $presenciaArchivo;
                            ?>
                            <br>
                            <?php if (isset($url)): ?>
                                <a class="fs-6 text-break text-secondary" href="<?= $url; ?>" target="_blanc"><u>Link al formulario del curso:</u> <?= $url; ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
</body>

</html>
<?php
$conn->close();
?>

<?php
// Enable all PHP errors
ini_set('display_errors', 1);

// Report all errors, warnings, and notices
error_reporting(E_ALL);
?>
</body>

</html>