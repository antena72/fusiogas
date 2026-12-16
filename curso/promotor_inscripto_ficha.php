<?php
session_start();
?>

<!DOCTYPE html public>
<html lang="es">

<head>
    <title>FUSIOGAS :: cargar foto</title>
    <meta charset="utf-8" />
    <?php
    include_once 'inc_head.php';
    ?>

</head>

<body class="bg-black">

    <div class="container">

        <?php
        include_once 'inc_header.php';
        ?>

        <div class="row bg-white justify-content-center">
            <?php

            require_once '../admin/datos.php';
            require_once __DIR__ . '/../admin/php/maygas.php';

            //modificacion por globals OFF
            $id = $_REQUEST['id'];

            $row = buscarDatosCursoFusiogas($conn, $id);
            $cursoEsMaygas = strtolower(trim((string) $row['curso'])) === 'maygas';
            $cursoFusiogasAsignado = !empty($row['nombre_curso']) && !$cursoEsMaygas;
            ?>

            <div>
                <!-- datos generales del instalador -->
                <div class="row mb-2 justify-content-start">
                    <div class="col-6">
                        <h3>FICHA <?= $row['dni']; ?></h3>
                    </div>
                </div>
                <div class="row p-1">
                    <div class="col-4 col-md-2 text-center">
                        <!-- foto -->
                        <?php
                        if ($row['foto'] != 'no') {
                            echo "<img class='img-thumbnail' src='../admin/img/instaladores/thumbs/thumb_" . $row['foto'] . "' width='150px' alt='Foto de " . $row['nombre'] . "'>";
                            // echo "<p>archivo de foto: " . $row['foto'] . "</p>";
                        ?>
                            <a class="btn btn-success btn-sm text-white mt-1" href="inscripto_cargar_foto.php?dni=<?= $row['dni'].'&id='.$row['id']?> ">modificar foto</a>
                        <?php
                        } else {
                        ?>
                            <i class="fas fa-user fa-3x text-center"></i>
                            <a class="btn btn-success btn-sm mt-1 text-white" href="inscripto_cargar_foto.php?dni=<?= $row['dni'].'&id='.$row['id']?> ">Agregar foto</a>
                        <?php
                        }
                        ?>
                    </div>
                    <!-- fin foto -->
                    <!-- datos personales -->
                    <div class="col-8 col-md-10 fondoAmarilloClaro p-3">
                        <div class="row mt-3 ">
                            <div class="col-12 col-md-4">
                                <strong>Apellido:</strong> <?= $row['apellido'] ?><br>
                                <strong>Nombre:</strong> <?= ucwords($row['nombre']); ?>
                            </div>
                            <div class="col-12 col-md-4">
                                <!-- matricula fusiogas -->
                                <?php if ($row['matriculado'] == 'si') {
                                    echo "<span id='icon-matriculado'></span> MATRICULADO <span id='icon-matriculado'></span><br>Nro " . $row['matricula'] . " <br>cat: " . $row['categoria'] . "º - " . $row['cat_otorgada'];
                                } else {
                                    echo "<span id='icon-nomatriculado'></span> NO MATRICULADO <span id='icon-nomatriculado'></span>";
                                }
                                ?>
                            </div>
                            <div class="col-12 col-md-4">
                                <strong>Nro de orden</strong> <?= $row['orden'] ?>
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
                                    <strong>DNI:</strong> <?= $row['dni'] ?>
                                </div>
                                <div class="col-12 col-md-4">
                                    <strong>Nacimiento:</strong> <span class="text-nowrap"><?= $row['nacimiento'] ?></span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <strong>Inscripto:</strong> <span class="text-nowrap"><?= $row['fecha_inscripcion'] ?></span>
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
                        <?php
                        if ($row['celular']) {
                        ?>
                        <i class="fas fa-mobile-alt"></i> <strong>Celular:</strong> <?= $row['prefijo_celular'] . " " . $row['celular'] ?>
                        <a class="ml-4 btn btn-success" href="https://api.whatsapp.com/send?phone=549'<?= $row['prefijo_celular'] . $row['celular'] ?>'&text=" target="_blank" data-toggle="tooltip" data-placement="top" title="Enviar mensaje por WhatsApp"><i class="fab fa-whatsapp"></i></a>

                        <?php
                        }else{
                            echo "No hay celular registrado";
                        }

                        if ($row['telefono']) {
                        ?>
                            <br>
                            <i class="fas fa-phone-alt"></i> <strong>Teléfono: </strong><?= $row['prefijo_telefono'] . " " . $row['telefono'] ?>
                        <?php
                        }
                        ?>
                    </div>
                    <div class="col-12 col-md-5">
                        <strong><i class="fas fa-envelope"></i> Mail:</strong> <a href='mailto:<?= $row['mail'] ?>'><?= $row['mail'] ?></a>
                    </div>
                </div>
                <!-- fin datos contacto -->
                <div class="row p-3">
                    <div class="col-12 col-md-2">
                    </div>
                    <div class="col-3 col-md-6">
                        <i class="fas fa-map-marker-alt"></i> <strong>Dirección:</strong> <?= $row['calle'] . " " . $row['nro'] . "<br/>" . $row['localidad'] . " (" . $row['cp'] . ")<br/>" . $row['provincia'] ?>
                        <?php
                        if (empty($row['lote'])) {
                        } else {
                            echo "<br>lote: " . $row['lote'];
                        };
                        if (empty($row['piso'])) {
                        } else {
                            echo "<br/>piso: " . $row['piso'];
                        };
                        if (empty($row['departamento'])) {
                        } else {
                            echo "<br/>departamento: " . $row['departamento'];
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
                            <strong>Observaciones:</strong><br><?= $row['observaciones'] ?>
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
                            <a class="btn btn-sm border-success" href="promotor_contacto_editar.php?id=<?= $row['id'] . '&marca=fusiogas' ?>"><i class="fas fa-wrench"></i> EDITAR </a>
                        </div>
                        <div class="col-12 mt-2">
                            <h5 class="">CONTACTO</h5>
                            <?php echo "Inscripto por: <strong>";
                            if (!empty($row['contacto_alta'])) {
                                echo '<span class="text-nowrap">' . $row['contacto_alta'] . '</span>';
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
                                echo '<span class="text-nowrap">' . $row['contacto_fecha'] . '</span>';
                            }
                            ?>
                            <br>
                            Forma del contacto: <?= $row['contacto_forma'] ?>
                            <br>
                            Estado del contacto: <?= $row['contacto_estado'] ?>

                            <hr>
                            <h5 class="">CURSO</h5>
                            <?php if (!$cursoFusiogasAsignado) { ?>
                                No hay datos de curso para Fusiogas.
                                <br>CURSO IRAM: No hay datos
                            <?php } else { ?>
                            Fecha:
                            <?php
                            if (empty($row['fecha_curso'])) {
                                echo "Aún no fue asignado";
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
                            echo "<br>Curso: " . $row['curso'];
                            ?>
                            <br>
                            Calificación:
                            <?php
                            if ($row['curso_calificacion']) {
                                echo $row['curso_calificacion'];
                            } else {
                                echo "Aún sin calificar";
                            }

                            ?>
                            <br>
                            CURSO IRAM:
                            <?php
                            $nombre_curso = $row['ano_curso'] . number_pad($row['nombre_curso'], 4)
                                . " " . $row['promotor_curso'] . " " . $row['provincia_curso']
                                . " " . $row['fecha_curso'] . " " . $row['auditorio_curso'];
                            echo '<a class="text-success" href="promotor_asistencia_iram.php?curso=' . $row['curso'] . '&marca=f">' . $nombre_curso . '</a>';
                            ?>
                            <?php } ?>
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
                            Credencial re impresa: <?= $row['contacto_credencial_imp'] ?>
                            <?php
                            if ($row['asistio'] == 'on') {
                                echo "<br>Calificación: " . $row['curso_calificacion'];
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
                            Nombre del comercio: <?= $row['cupon_comercio'] ?>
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
                                    buscaDescargacertificados($row['dni']);
                                    ?>
                                </table>
                            </div>

                        </div>

                    </div>
                    <!-- maygas -->
                    <?php
                    //busca si hay datos de curso maygas                    
                    $maygas = buscarDatosCursoMaygas($conn, $id);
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

                        <!-- maygas -->
                        <div class="col-12 mt-2">
                            <div class="col-12  d-flex justify-content-end">
                                <a class="btn btn-sm border-success" href="promotor_contacto_editar.php?id=<?= $id . '&marca=maygas' ?>"><i class="fas fa-wrench"></i> EDITAR</a>
                            </div>
                        </div>

                        <div class="col-12 mt-2">
                            <h5 class="">CONTACTO</h5>
                            <?php echo "Inscripto por: <strong>";
                            if (!empty($maygas['contacto_alta'])) {
                                echo '<span class="text-nowrap">' . $maygas['contacto_alta'] . '</span>';
                            } else {
                                echo "se inscribió personalmente";
                            };
                            echo "</strong>"; ?>
                            <br>
                            Fecha del contacto:
                            <?php

                            if ($maygas['contacto_fecha'] == '00/00/0000') {
                                echo "Aún no ha sido contactado";
                            } else {
                                echo '<span class="text-nowrap">' . formatSqlDate($maygas['contacto_fecha']) . '</span>';
                            }
                            ?>
                            <br>
                            Forma del contacto: <?= $maygas['contacto_forma'] ?>
                            <br>
                            Estado del contacto: <?= $maygas['contacto_estado'] ?>

                            <hr>
                            <h5 class="">CURSO</h5>
                            Fecha:
                            <?php
                            if ($maygas['fecha_curso'] == null || $maygas['fecha_curso'] == '0000-00-00') {
                                echo "Aún no fue asignado";
                            } else {
                                echo '<span class="text-nowrap">' . formatSqlDate($maygas['fecha_curso']) . '</span>';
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
                                echo "<br>Curso: " . $maygas['curso'];
                            }

                            ?>
                            <br>
                            Calificación:
                            <?php
                            if ($maygas['curso_calificacion']) {
                                echo $maygas['curso_calificacion'];
                            } else {
                                echo "Aún sin calificar";
                            }

                            ?>
                            <br>
                            CURSO IRAM:
                            <?php
                            // echo "Año curso: ".$maygas['curso_ano']." - nombre: ".$maygas['nombre_curso']." - nombre maygas: ".$maygas['nombre_curso_maygas'];
                            if ($maygas['curso_marca'] == 'maygas' && $maygas['curso'] != null) {
                                $nombre_curso_maygas =  $maygas['curso_ano'] . "-" . number_pad($maygas['curso'], 4) . " " . $maygas['promotor_curso'] . " " . $maygas['provincia_curso'] .   " " . formatSqlDate($maygas['fecha_curso_iram']) . " " . $maygas['auditorio_curso'];
                            } else {
                                $nombre_curso_maygas = '';
                            }

                            if ($maygas["nombre_curso_maygas"] == '') {
                                echo "Sin curso asignado";
                            } else {
                                echo '<a class="text-success" href="promotor_asistencia_iram.php?curso=' . $maygas['curso'] . '&marca=m" />' . $nombre_curso_maygas . '</a>';
                            }

                            ?>
                            <br>
                            <?php if ($mostrarReservasPractico): ?>
                                <div class="mt-3">
                                    <h6 class="font-weight-bold">RESERVA PRÁCTICA</h6>
                                    <?php if ($errorReservasPractico !== ''): ?>
                                        <div class="alert alert-danger py-2" role="alert">
                                            <?= htmlspecialchars($errorReservasPractico, ENT_QUOTES, 'UTF-8') ?>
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
                                                <div class="border rounded p-2 mb-2 <?= $claseReserva ?>">
                                                <div><strong>Reserva:</strong> #<?= (int) $reserva['reserva_id'] ?></div>
                                                <div><strong>Estado:</strong> <?= htmlspecialchars($estadoReserva, ENT_QUOTES, 'UTF-8') ?></div>
                                                <div><strong>Fecha de reserva:</strong> <?= htmlspecialchars($reserva['reserva_alta'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div><strong>Curso:</strong> <?= htmlspecialchars($cursoReserva, ENT_QUOTES, 'UTF-8') ?></div>
                                                <div><strong>Espacio:</strong> <?= htmlspecialchars($reserva['maygas_espacio_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div>
                                                    <strong>Horario:</strong>
                                                    <?= htmlspecialchars(substr($reserva['horario_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                                    -
                                                    <?= htmlspecialchars(substr($reserva['horario_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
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
                            Nombre del comercio: <?= $maygas['cupon_comercio'] ?>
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
                                    buscaDescargacertificados($row['dni'], 'maygas');
                                    ?>
                                </table>
                            </div>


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