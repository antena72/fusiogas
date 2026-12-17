<?php
ob_start();
include('inc_login_tope.php');
$salidaLogin = ob_get_clean();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    exit('El identificador de inscripción no es válido.');
}

echo $salidaLogin;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Inscripto: ficha</title>
    <meta charset="utf-8" />
    <?php
    include('inc_head.php');
    ?>
</head>

<body>
    <?php
    include('inc_header.php');
    include('datos.php');
    require_once __DIR__ . '/php/maygas.php';
    
    $matricula = false;

    $query = "SELECT
		i.id,
		LOWER(i.nombre) AS nombre,
		UPPER(i.apellido) AS apellido,
		i.dni,
		i.foto,
		DATE_FORMAT(i.nacimiento,'%d-%m-%Y') AS nacimiento, DATE_FORMAT(i.fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
		i.prefijo_telefono,
		i.telefono,
		i.prefijo_celular,
		i.celular,
		LOWER(i.mail) AS mail,
		i.matriculado,
		i.matricula,
		i.categoria,
		i.cat_otorgada,
		i.capacitacion,
		i.termofusiona,
		i.calle,
		i.nro,
		i.lote,
		i.piso,
		i.departamento,
		i.localidad,
		i.cp,
		i.provincia,
		i.asistio,
		DATE_FORMAT(i.fecha_curso, '%d/%m/%Y') AS fecha_curso,
		i.curso,
		i.orden,
		i.contacto_alta,
		i.contacto_credencial,
		i.observaciones,
		i.contacto_forma,
		DATE_FORMAT(i.contacto_fecha,'%d/%m/%Y') AS contacto_fecha, i.contacto_estado,
		i.contacto_modificado,
		i.cupon,
		i.cupon_comercio,
		i.curso_calificacion,
		i.contacto_credencial_imp,
		c.id_curso,
		c.nombre_curso,
		DATE_FORMAT(c.fecha_curso, '%d-%m-%Y') AS fecha_curso_curso,
		c.nombre_curso,
		c.promotor_curso,
		c.provincia_curso,
		c.auditorio_curso

		FROM fusiogas_capacitacion i
			LEFT JOIN fusiogas_cursos c
			ON i.curso = c.nombre_curso

		WHERE i.id = ?
        LIMIT 1";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log('No se pudo preparar la consulta de la ficha: ' . $conn->error);
        exit('No se pudo cargar la ficha de inscripción.');
    }

    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        error_log('No se pudo ejecutar la consulta de la ficha: ' . $error);
        exit('No se pudo cargar la ficha de inscripción.');
    }

    $result_query = $stmt->get_result();
    if (!$result_query) {
        $error = $stmt->error;
        $stmt->close();
        error_log('No se pudo leer la ficha de inscripción: ' . $error);
        exit('No se pudo cargar la ficha de inscripción.');
    }
    $stmt->close();

    if ($result_query->num_rows === 0) {
        echo '<div class="container mt-4"><div class="alert alert-warning" role="alert">No se encontró la inscripción solicitada.</div></div>';
        exit;
    }

    if ($result_query->num_rows > 0) {
        $row = $result_query->fetch_assoc();
        $escapeHtml = static function ($value): string {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        $localidad = str_replace("-", " ", $row['localidad']);
        $provincia = str_replace("-", " ", $row['provincia']);
        $curso = $row['curso'];
        $curso = explode('-', $curso);
        $dni = $row['dni'];

    ?>

        <div class="d-flex justify-content-center px-4 pt-1">
            <div class="container bg-white">

                <div class="row m-2">
                    <ul class="nav navbar-light bg-light justify-content-end rounded-2">
                        <li class="nav-item">
                            <a class="nav-link text-black" href="<?= $escapeHtml('inscripto_actualizar.php?' . http_build_query(['id' => $id])) ?>"> <span id="icon-editar"> </span> EDITAR </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-black" href="<?= $escapeHtml('inscripto_eliminar.php?' . http_build_query(['id' => $id, 'documento' => $dni])) ?>"> <span id='icon-eliminar'></span> ELIMINAR</a>
                        </li>
                    </ul>
                </div>
                <!-- datos generales del instalador -->
                <div class="row mb-2 justify-content-start">
                    <div class="col-6">
                        <h3>FICHA <?= $escapeHtml($dni) ?></h3>
                    </div>
                </div>
                <div class="row p-1">
                    <div class="col-4 col-md-2 text-center">
                        <!-- foto -->
                        <?php
                        if ($row['foto'] != 'no') {
                            echo "<img class='img-thumbnail' src='" . $escapeHtml('/fusiogas/admin/img/instaladores/thumbs/thumb_' . rawurlencode((string) $row['foto'])) . "' width='150' alt='Foto de " . $escapeHtml($row['nombre']) . "'>";
                            echo "<p>archivo de foto: " . $escapeHtml($row['foto']) . "</p>";
                        ?>
                            <a class="btn btn-success btn-sm text-white mt-1" href="<?= $escapeHtml('../curso/inscripto_cargar_foto.php?' . http_build_query(['dni' => $row['dni'], 'id' => $id])) ?>">modificar foto</a>
                            <a class="btn btn-success btn-sm text-white mt-1" href="<?= $escapeHtml('inscripto_borrar_foto.php?' . http_build_query(['id' => $row['id'], 'foto' => $row['foto']])) ?>">borrar foto</a>
                        <?php
                        } else {
                        ?>
                            <i class="fas fa-user fa-3x text-center"></i>
                            <a class="btn btn-success btn-sm mt-1 text-white" href="<?= $escapeHtml('../curso/inscripto_cargar_foto.php?' . http_build_query(['dni' => $row['dni'], 'id' => $id])) ?>">Agregar foto</a>
                        <?php
                        }
                        ?>
                    </div>
                    <!-- fin foto -->
                    <!-- datos personales -->
                    <div class="col-8 col-md-10 fondoAmarilloClaro p-3">
                        <div class="row mt-3 ">
                            <div class="col-12 col-md-4">
                                <strong>Apellido:</strong> <?= $escapeHtml($row['apellido']) ?><br>
                                <strong>Nombre:</strong> <?= $escapeHtml(ucwords($row['nombre'])) ?>
                            </div>
                            <div class="col-12 col-md-4">
                                <!-- matricula fusiogas -->
                                <?php if ($row['matriculado'] == 'si') {
                                    echo "<span id='icon-matriculado'></span> MATRICULADO <span id='icon-matriculado'></span><br>Nro " . $escapeHtml($row['matricula']) . " <br>cat: " . $escapeHtml($row['categoria']) . "º - " . $escapeHtml($row['cat_otorgada']);
                                } else {
                                    echo "<span id='icon-nomatriculado'></span> NO MATRICULADO <span id='icon-nomatriculado'></span>";
                                }
                                ?>
                            </div>
                            <div class="col-12 col-md-4">
                                <strong>Nro de orden</strong> <?= $escapeHtml($row['orden']) ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 mt-2 bg-warning border-2 border-warning">
                                <!-- MATRICULA A REVISAR -->
                                <?php revisar_matricula($row['dni'], $conn, $id); ?>
                                <!-- FIN MATRICULA A REVISAR -->
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="row">
                                <div class="col-12 col-md-4">
                                    <strong>DNI:</strong> <?= $escapeHtml($row['dni']) ?>
                                </div>
                                <div class="col-12 col-md-4">
                                    <strong>Nacimiento:</strong> <span class="text-nowrap"><?= $escapeHtml($row['nacimiento']) ?></span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <strong>Inscripto:</strong> <span class="text-nowrap"><?= $escapeHtml($row['fecha_inscripcion']) ?></span>
                                </div>
                            </div>
                        </div>

                    </div>
                    <!-- fin datos personales -->

                </div>
                <!-- datos de contacto -->
                <div class="row p-3">
                    <div class="col-12 col-md-2 text-center">
                    </div>
                    <div class="col-12 col-md-5">
                        <i class="fas fa-mobile-alt"></i> <strong>Celular:</strong> <?= $escapeHtml($row['prefijo_celular'] . ' ' . $row['celular']) ?>
                        <a class="ml-4 btn btn-success" href="<?= $escapeHtml('https://api.whatsapp.com/send?' . http_build_query(['phone' => '549' . $row['prefijo_celular'] . $row['celular'], 'text' => ''])) ?>" target="_blank" rel="noopener noreferrer" data-toggle="tooltip" data-placement="top" title="Enviar mensaje por WhatsApp"><i class="fab fa-whatsapp"></i></a>

                        <?php
                        if ($row['telefono']) {
                        ?>
                            <br>
                            <i class="fas fa-phone-alt"></i> <strong>Teléfono: </strong><?= $escapeHtml($row['prefijo_telefono'] . ' ' . $row['telefono']) ?>
                        <?php
                        }
                        ?>
                    </div>
                    <div class="col-12 col-md-5">
                        <strong><i class="fas fa-envelope"></i> Mail:</strong> <a href="<?= $escapeHtml('mailto:' . $row['mail']) ?>"><?= $escapeHtml($row['mail']) ?></a>
                    </div>
                </div>
                <!-- fin datos contacto -->
                <div class="row p-3">
                    <div class="col-12 col-md-2">
                    </div>
                    <div class="col-3 col-md-6">
                        <i class="fas fa-map-marker-alt"></i> <strong>Dirección:</strong> <?= $escapeHtml($row['calle']) ?> <?= $escapeHtml($row['nro']) ?><br><?= $escapeHtml($row['localidad']) ?> (<?= $escapeHtml($row['cp']) ?>)<br><?= $escapeHtml($row['provincia']) ?>
                        <?php
                        if (empty($row['lote'])) {
                        } else {
                            echo "<br>lote: " . $escapeHtml($row['lote']);
                        };
                        if (empty($row['piso'])) {
                        } else {
                            echo "<br/>piso: " . $escapeHtml($row['piso']);
                        };
                        if (empty($row['departamento'])) {
                        } else {
                            echo "<br/>departamento: " . $escapeHtml($row['departamento']);
                        };
                        ?>
                    </div>
                </div>
                <div class="row p-3">
                    <div class="col-3 col-md-2 text-center">
                    </div>
                    <div class="col-3 col-md-10">
                        <?php
                        if ($row['observaciones']) {
                        ?>
                            <strong>Observaciones:</strong><br><?= $escapeHtml($row['observaciones']) ?>
                        <?php
                        }
                        ?>
                    </div>
                </div>
                <!-- FIN datos generales del instalador -->

                <!-- datos marcas -->
                <div class="row p-3 justify-content-around">
                    <hr>

                    <!-- fusiogas -->
                    <div class="col-12 col-md-5 p-2 border-warning">
                        <div class="col-12 mt-3 h-10 text-center">
                            <img class="img-thumbnail border-0" src="../img/logo_fusiosgas.png" alt="logo fusiogas">
                        </div>

                        <div class="col-12 d-flex justify-content-end">
                            <a class="btn btn-sm border-success" href="<?= $escapeHtml('inscripto_contacto_actualizar.php?' . http_build_query(['id' => $row['id'], 'marca' => 'fusiogas'])) ?>"><i class="fas fa-wrench"></i> EDITAR </a>
                        </div>
                        <div class="col-12 mt-2">
                            <h5 class="">CONTACTO</h5>
                            <?php 
                            echo "Inscripto por <strong>";
                            if (!empty($row['contacto_alta'])) {
                                echo '<span class="text-nowrap">' . $escapeHtml($row['contacto_alta']) . '</span>';
                            } else {
                                echo "se inscribió personalmente";
                            };
                            echo "</strong>"; ?>
                            <br>
                            Fecha del contacto:
                            <?php
                            if ($row['contacto_fecha'] == '00/00/0000') {
                                echo "Aún no ha sido contactado";
                            } else {
                                echo '<span class="text-nowrap">' . $escapeHtml($row['contacto_fecha']) . '</span>';
                            }
                            ?>
                            <br>
                            Forma del contacto: <?= $escapeHtml($row['contacto_forma']) ?>
                            <br>
                            Estado del contacto: <?= $escapeHtml($row['contacto_estado']) ?>

                            <hr>
                            <h5 class="">CURSO</h5>
                            Fecha:
                            <?php
                            if (!empty($row['fecha_curso'])) {
                                echo '<span class="text-nowrap">' . $escapeHtml($row['fecha_curso']) . '</span>';
                            };
                            ?>
                            <br>
                            Asistió:
                            <?php
                            if ($row['asistio'] == "on") {
                                echo "si";
                            } else if ($row['asistio'] == "si") {
                                echo "si";
                            } else if ($row['asistio'] == "off") {
                                echo "no";
                            } else {
                                echo "no";
                            }

                            if (!empty($row['curso'])) {
                                echo "<br>Curso: " . $escapeHtml($curso[0]);
                            }

                            ?>
                            <br>
                            Calificación:
                            <?php
                            if ($row['curso_calificacion']) {
                                echo $escapeHtml($row['curso_calificacion']);
                            } else {
                                echo "Aún sin calificar";
                            }

                            ?>
                            <br>
                            CURSO IRAM:
                            <?php
                            $nombre_curso =  substr($row['fecha_curso_curso'], -2) . "-" . number_pad($row['nombre_curso'], 4) . " " . $row['promotor_curso'] . " " . $row['provincia_curso'] .   " " . $row['fecha_curso_curso'] . " " . $row['auditorio_curso'];


                            if ($row["nombre_curso"] == '') {
                                echo "Sin curso asignado";
                            } else {
                                echo '<a class="text-success" href="' . $escapeHtml('curso.php?' . http_build_query(['id_curso' => $row['id_curso']])) . '">' . $escapeHtml($nombre_curso) . '</a>';
                            }
                            // echo $nombre_curso;

                            ?>
                            <br>
                            <hr>
                            <h5 class="">CREDENCIAL</h5>
                            Entregada:
                            <?php
                            if ($row['contacto_credencial'] == "on") {
                                echo "si";
                            } elseif ($row['contacto_credencial'] == "si") {
                                echo "si";
                            } elseif ($row['contacto_credencial'] == "off") {
                                echo "no";
                            } else {
                                echo "no";
                            }
                            ?>
                            <br>
                            Credencial re impresa: <?= $escapeHtml($row['contacto_credencial_imp']) ?>
                            <?php
                            if ($row['asistio'] == 'on') {
                                echo "<br>Calificación: " . $escapeHtml($row['curso_calificacion']);
                            }
                            ?>
                            <br>
                            Canjeó cupón promoción:
                            <?php
                            if ($row['cupon'] == "on") {
                                echo "si";
                            } elseif ($row['cupon'] == "si") {
                                echo "si";
                            } elseif ($row['cupon'] == "off") {
                                echo "no";
                            } else {
                                echo "no";
                            }
                            ?>
                            <br>
                            Nombre del comercio: <?= $escapeHtml($row['cupon_comercio']) ?>
                            <br><br>

                            <div class="col-12 mt-3">
                                <h5 class=" bg-success p-2 text-white">CERTIFICADO</h5>
                                <H5>Descargas</H5>
                                <table class="table table-striped table-success">
                                    <tr>
                                        <td class="text-center"><strong>Fecha</strong></td>
                                        <td class="text-center"><strong>Certificado</strong></td>
                                        <td class="text-center"><strong>Marca</strong></td>
                                    </tr>
                                    <?php
                                    buscaDescargacertificados($dni);
                                    ?>
                                </table>
                            </div>

                        </div>
                    <?php
                }
                    ?>
                    </div>
                    <!-- maygas -->
                    <?php
                    //busca si hay datos de curso maygas 
                                 
                    $maygas = buscarDatosCursoMaygas($conn, $id);
                    $maygas += array_fill_keys([
                        'contacto_alta', 'contacto_fecha', 'contacto_forma', 'contacto_estado',
                        'fecha_curso', 'asistio', 'curso', 'curso_calificacion', 'curso_marca',
                        'nombre_curso_maygas', 'cupon', 'cupon_comercio'
                    ], null);
                    $esperaGeneralFlash = $_SESSION['espera_general_flash'] ?? null;
                    if (is_array($esperaGeneralFlash) && ($esperaGeneralFlash['id'] ?? null) === $id) {
                        unset($_SESSION['espera_general_flash']);
                    } else {
                        $esperaGeneralFlash = null;
                    }
                    $reservasPractico = [];
                    $errorReservasPractico = '';
                    $esMaygasPractico = ($maygas['curso_marca'] ?? '') === 'maygas'
                        && ($maygas['curso_formato'] ?? '') === 'practico'
                        && (int) ($maygas['id_curso'] ?? 0) > 0;
                    $dniReserva = (int) ($maygas['dni'] ?? $row['dni'] ?? 0);

                    if ($dniReserva > 0) {
                        try {
                            $reservasPractico = maygas_listar_reservas_instalador(
                                $conn,
                                $dniReserva
                            );
                        } catch (Throwable $exception) {
                            error_log('No se pudo cargar la información de la reserva práctica: ' . $exception->getMessage());
                            if ($esMaygasPractico || !empty($maygas['maygas_id'])) {
                                $errorReservasPractico = 'No se pudo cargar la información de la reserva.';
                            }
                        }
                    }
                    $mostrarReservasPractico = $esMaygasPractico
                        || $reservasPractico !== []
                        || $errorReservasPractico !== '';
                    ?>
                    <div class="col-12 col-md-5 border-secondary">
                        <div class="col-12 mt-3 text-center">
                            <img class="img-thumbnail border-0 mt-1 mb-2" src="../img/logo_maygas.png" alt="logo maygas">
                        </div>
                        <?php if ($esperaGeneralFlash): ?>
                            <div class="alert alert-<?= $escapeHtml($esperaGeneralFlash['tipo']) ?>" role="status">
                                <?= $escapeHtml($esperaGeneralFlash['mensaje']) ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" action="inscripto_lista_espera_grabar.php" class="mb-3">
                            <input type="hidden" name="id" value="<?= (int) $id ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escapeHtml(maygas_csrf_token()) ?>">
                            <button type="submit" class="btn btn-outline-success btn-sm">Agregar a lista de espera práctica</button>
                        </form>

                        <!-- matricula maygas -->
                        <div class="col-12 mt-2">
                       

                            <div class="col-12  d-flex justify-content-end">
                                <a class="btn btn-sm border-success" href="<?= $escapeHtml('inscripto_contacto_actualizar.php?' . http_build_query(['id' => $id, 'marca' => 'maygas'])) ?>"><i class="fas fa-wrench"></i> EDITAR</a>
                            </div>

                        </div>

                        <div class="col-12 mt-2">
                            <h5 class="">CONTACTO</h5>
                            <?php echo "Inscripto por: <strong>";
                            if (!empty($maygas['contacto_alta'])) {
                                echo '<span class="text-nowrap">' . $escapeHtml($maygas['contacto_alta']) . '</span>';
                            } else {
                                echo "se inscribió personalmente";
                            };
                            echo "</strong>"; ?>
                            <br>
                            Fecha del contacto:
                            <?php
                            if (empty($maygas['contacto_fecha']) || $maygas['contacto_fecha'] == '00/00/0000' || $maygas['contacto_fecha'] == '0000-00-00') {
                                echo "Aún no ha sido contactado";
                            } else {
                                echo '<span class="text-nowrap">' . $escapeHtml(formatSqlDate($maygas['contacto_fecha'])) . '</span>';
                            }
                            ?>
                            <br>
                            Forma del contacto: <?= $escapeHtml($maygas['contacto_forma']) ?>
                            <br>
                            Estado del contacto: <?= $escapeHtml($maygas['contacto_estado']) ?>

                            <hr>
                            <h5 class="">CURSO</h5>
                            Fecha:
                            <?php
                            if ($maygas['fecha_curso'] == null || $maygas['fecha_curso'] == '0000-00-00') {
                                echo "Aún no fue asignado";
                            } else {
                                echo '<span class="text-nowrap">' . $escapeHtml(formatSqlDate($maygas['fecha_curso'])) . '</span>';
                            };
                            ?>
                            <br>
                            Asistió:
                            <?php
                            if ($maygas['asistio'] == "on") {
                                echo "si";
                            } else if ($maygas['asistio'] == "si") {
                                echo "si";
                            } else if ($maygas['asistio'] == "off") {
                                echo "no";
                            } else {
                                echo "no";
                            }

                            if (!empty($maygas['curso'])) {
                                echo "<br>Curso: " . $escapeHtml($maygas['curso']);
                            }
                            ?>
                            <br>
                            Calificación:
                            <?php
                            if ($maygas['curso_calificacion']) {
                                echo $escapeHtml($maygas['curso_calificacion']);
                                if ($maygas['curso_calificacion'] == "Aprobado") {
                                ?>
                                <a class="btn btn-success" href="#">Rendir examen</a>
                                <?php
                                }
                            } else {
                                echo "Aún sin calificar";
                            }
                            ?>
                            <br>
                            CURSO IRAM:
                            <?php
                            if ($maygas['curso_marca'] == 'maygas' && $maygas['curso'] != null) {
                                $nombre_curso_maygas =  $maygas['curso_ano'] . "-" . number_pad($maygas['curso'], 4) . " " . $maygas['promotor_curso'] . " " . $maygas['provincia_curso'] .   " " . formatSqlDate($maygas['fecha_curso']) . " " . $maygas['auditorio_curso'];
                            } else {
                                $nombre_curso_maygas = '';
                            }

                            if ($maygas["nombre_curso_maygas"] == '') {
                                echo "Sin curso asignado";
                            } else {
                                echo '<a class="text-success" href="' . $escapeHtml('curso.php?' . http_build_query(['id_curso' => $maygas['id_curso'], 'm' => $maygas['curso_marca']])) . '">' . $escapeHtml($nombre_curso_maygas) . '</a>';
                            }
                            ?>
                            <br>
                            <?php if ($mostrarReservasPractico): ?>
                                <div class="mt-3">
                                    <h6 class="font-weight-bold">RESERVA PRÁCTICA</h6>
                                    <?php if ($errorReservasPractico !== ''): ?>
                                        <div class="alert alert-danger py-2" role="alert">
                                            <?= $escapeHtml($errorReservasPractico) ?>
                                        </div>
                                    <?php elseif (!$reservasPractico): ?>
                                        <p class="mb-2">No tiene una reserva asignada.</p>
                                    <?php else:
                                        $reservasConfirmadas = array_filter(
                                            $reservasPractico,
                                            static function ($reserva) {
                                                return $reserva['resrva_estado'] === 'confirmada';
                                            }
                                        );
                                        $reservasConfirmadasPorCurso = [];
                                        foreach ($reservasConfirmadas as $reservaConfirmada) {
                                                $idCursoReserva = (int) $reservaConfirmada['horario_curso_id'];
                                                $reservasConfirmadasPorCurso[$idCursoReserva] =
                                                    ($reservasConfirmadasPorCurso[$idCursoReserva] ?? 0) + 1;
                                        }
                                        foreach ($reservasPractico as $reserva):
                                                $idCursoReserva = (int) $reserva['horario_curso_id'];
                                                $hayReservasDuplicadas = ($reservasConfirmadasPorCurso[$idCursoReserva] ?? 0) > 1;
                                                $cursoReserva = trim((string) ($reserva['nombre_curso_maygas'] ?? ''));
                                                if ($cursoReserva === '') {
                                                    $cursoReserva = 'Curso #' . $idCursoReserva;
                                                }
                                                if (!empty($reserva['fecha_curso'])) {
                                                    $cursoReserva .= ' - ' . $reserva['fecha_curso'];
                                                }
                                                $claseReserva = $reserva['resrva_estado'] === 'confirmada'
                                                    ? 'bg-success-subtle'
                                                    : 'bg-light text-muted';
                                            $estadoReserva = $reserva['resrva_estado'] === 'cancelada'
                                                ? 'Cancelada'
                                                : ($hayReservasDuplicadas ? 'Confirmada · Duplicada' : 'Confirmada');
                                    ?>
                                                <div class="border rounded p-2 mb-2 <?= $escapeHtml($claseReserva) ?>">
                                                <div><strong>Reserva:</strong> #<?= (int) $reserva['reserva_id'] ?></div>
                                                <div><strong>Estado:</strong> <?= $escapeHtml($estadoReserva) ?></div>
                                                <div><strong>Fecha de reserva:</strong> <?= $escapeHtml($reserva['reserva_alta']) ?></div>
                                                <div><strong>Curso:</strong> <?= $escapeHtml($cursoReserva) ?></div>
                                                <div><strong>Espacio:</strong> <?= $escapeHtml($reserva['maygas_espacio_nombre']) ?></div>
                                                <div>
                                                    <strong>Horario:</strong>
                                                    <?= $escapeHtml(substr($reserva['horario_inicio'], 0, 5)) ?>
                                                    -
                                                    <?= $escapeHtml(substr($reserva['horario_fin'], 0, 5)) ?>
                                                </div>
                                            </div>
                                    <?php
                                        endforeach;
                                    endif; ?>
                                </div>
                            <?php endif; ?>
                            <hr>
                            Canjeó cupón promoción:
                            <?php
                            if ($maygas['cupon'] == "on") {
                                echo "si";
                            } elseif ($maygas['cupon'] == "si") {
                                echo "si";
                            } elseif ($maygas['cupon'] == "off") {
                                echo "no";
                            } else {
                                echo "no";
                            }
                            ?>
                            <br>
                            Nombre del comercio: <?= $escapeHtml($maygas['cupon_comercio']) ?>
                            <br><br>
                            <!-- falta armar contador descarga de certificados maygas -->
                            <div class="col-12 mt-3">
                                <h5 class=" bg-success p-2 text-white">CERTIFICADO</h5>
                                <H5>Descargas</H5>
                                <table class="table table-striped table-success">
                                    <tr>
                                        <td class="text-center"><strong>Fecha</strong></td>
                                        <td class="text-center"><strong>Certificado</strong></td>
                                        <td class="text-center"><strong>Marca</strong></td>
                                    </tr>
                                    <?php
                                    buscaDescargacertificados($dni, 'maygas');
                                    ?>
                                </table>
                            </div>
                            <?php
                            //fin if si tiene datos cargados
                            // }
                            ?>

                        </div>
                    </div>

                    <!-- </article> -->
                </div>
            </div>
</body>

</html>
<?php
$conn->close();
?>