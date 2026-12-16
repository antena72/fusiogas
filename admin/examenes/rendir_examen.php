<?php
require_once(__DIR__ . '/examen_logica.php');
require __DIR__ . '/assets/php/error_handler.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Rendir examen</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>
<body>
    <?php include('../inc_header.php'); ?>
    <div class="container pb-5">
        <section class="p-2">
            <h3>Rendir examen</h3>

            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-<?= htmlspecialchars($tipo_alerta) ?>" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <?php if (is_array($estado) && empty($estado['finalizado'])): ?>
                <?php
                $respondidas_count = count($estado['respuestas']);
                $progreso_pct = $cantidad_preguntas > 0 ? round(($respondidas_count / $cantidad_preguntas) * 100) : 0;
                $titulo_etiqueta = !empty($estado['es_reintento'])
                    ? 'Reintento de preguntas incorrectas — ' . htmlspecialchars($estado['examen_nombre'])
                    : htmlspecialchars($estado['examen_nombre']);
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Progreso: <?= $respondidas_count ?> de <?= $cantidad_preguntas ?><?php if (!empty($estado['es_reintento'])): ?> (Total del modelo: <?= $total_preguntas_modelo ?>)<?php endif; ?></span>
                        <span><?= $progreso_pct ?>%</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" role="progressbar" style="width: <?= $progreso_pct ?>%;"></div>
                    </div>
                </div>

                <?php if ($pregunta && !empty($respuestas)): ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong><?= $titulo_etiqueta ?></strong>
                            <span class="badge bg-secondary">Pregunta <?= $indice_actual + 1 ?> de <?= $cantidad_preguntas ?></span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title mb-3"><?= htmlspecialchars($pregunta['pregunta_texto']) ?></h5>
                            <p class="text-muted small fw-semibold mb-3">
                                <?= $es_multiple ? 'Seleccionar la o las respuestas correctas' : 'Seleccionar la respuesta correcta' ?>
                            </p>

                            <form method="post" action="" id="form-pregunta">
                                <input type="hidden" name="pregunta_id" value="<?= (int)$pregunta['pregunta_id'] ?>">

                                <?php foreach ($respuestas as $respuesta):
                                    $rid = (int)$respuesta['respuesta_id'];
                                    $checked = in_array($rid, $respuestas_guardadas, true) ? 'checked' : '';
                                ?>
                                    <div class="form-check mb-2">
                                        <input
                                            class="form-check-input"
                                            type="<?= $es_multiple ? 'checkbox' : 'radio' ?>"
                                            name="respuesta_ids[]"
                                            id="respuesta_<?= $rid ?>"
                                            value="<?= $rid ?>"
                                            <?= $checked ?>
                                            <?= $es_multiple ? '' : 'required' ?>>
                                        <label class="form-check-label" for="respuesta_<?= $rid ?>">
                                            <?= htmlspecialchars($respuesta['respuesta_texto']) ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>

                                <div class="d-flex justify-content-between mt-4">
                                    <div>
                                        <?php if ($indice_actual > 0): ?>
                                            <button type="submit" name="anterior" value="1" class="btn btn-outline-secondary" formnovalidate>
                                                &laquo; Anterior
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <button type="submit" name="responder" value="1" class="btn btn-primary">
                                        <?= ($indice_actual + 1 === $cantidad_preguntas) ? (!empty($estado['es_reintento']) ? 'Finalizar reintento' : 'Finalizar examen') : 'Responder y continuar &raquo;' ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card border-warning">
                        <div class="card-body">
                            <p class="mb-3">La pregunta #<?= $indice_actual + 1 ?> no tiene opciones de respuesta disponibles en este momento.</p>
                            <form method="post" action="">
                                <button type="submit" name="saltar_pregunta" value="1" class="btn btn-warning">
                                    Saltar esta pregunta y continuar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif (is_array($estado) && !empty($estado['finalizado'])): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <strong>Resultado: <?= htmlspecialchars($estado['examen_nombre']) ?><?= !empty($estado['es_reintento']) ? ' (Reintento)' : '' ?></strong>
                    </div>
                    <div class="card-body">
                        <div class="alert <?= $aprobado ? 'alert-success' : 'alert-danger' ?> mb-3">
                            <h4 class="alert-heading mb-1">
                                <?= $aprobado ? '¡Examen aprobado!' : 'Examen no aprobado' ?>
                            </h4>
                            <p class="mb-1">
                                Puntaje obtenido: <strong><?= $porcentaje_obtenido ?>%</strong> (mínimo requerido: <?= (int)$estado['examen_aprobacion'] ?>%).
                            </p>
                            <p class="mb-0 small">
                                Correctas en el modelo: <strong><?= $correctas_totales_modelo ?></strong> ·
                                Incorrectas en el modelo: <strong><?= $incorrectas_count ?></strong> ·
                                Total del modelo: <strong><?= $total_preguntas_modelo ?></strong>
                                <?php if (!empty($estado['es_reintento'])): ?>
                                    <span class="text-muted">(En este reintento: <?= $correctas_count ?> correctas de <?= $cantidad_preguntas ?>)</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <h5 class="mt-4 mb-3">Detalle de tus respuestas</h5>
                        <div class="list-group">
                            <?php foreach ($resultados_detalle as $idx => $item):
                                $ok = ($item['es_correcta'] === 'si');
                            ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <strong><?= ($idx + 1) ?>. <?= htmlspecialchars($item['pregunta_texto']) ?></strong>
                                        <span class="badge flex-shrink-0 <?= $ok ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $ok ? 'Correcta' : 'Incorrecta' ?>
                                        </span>
                                    </div>
                                    <div class="mt-1 small">
                                        Tus respuestas: <strong><?= htmlspecialchars($item['elegida_texto']) ?></strong>
                                        <?php if (!$ok && $item['correcta_texto'] !== ''): ?>
                                            <br><span class="text-success">Opciones correctas: <strong><?= htmlspecialchars($item['correcta_texto']) ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($estado['preguntas_incorrectas_ids'])): ?>
                            <form method="post" action="" class="mt-4">
                                <button type="submit" name="reintentar_incorrectas" value="1" class="btn btn-warning w-100 py-2 fw-bold">
                                    Reintentar preguntas incorrectas (<?= count($estado['preguntas_incorrectas_ids']) ?>)
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <div id="bloque-recuperar" class="alert alert-warning d-none mb-4" role="alert">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <div>
                            <strong>Examen sin terminar detectado:</strong> <span id="nombre-examen-respaldo"></span>
                            <div class="small text-muted">Respondidas: <span id="progreso-examen-respaldo"></span></div>
                        </div>
                        <div class="d-flex gap-2">
                            <form method="post" action="" id="form-restaurar-sesion" class="m-0">
                                <input type="hidden" name="restaurar_sesion" value="1">
                                <input type="hidden" name="estado_respaldo" id="input-estado-respaldo" value="">
                                <button type="submit" class="btn btn-sm btn-warning">Retomar donde lo dejé</button>
                            </form>
                            <button type="button" id="btn-descartar-respaldo" class="btn btn-sm btn-outline-secondary">
                                Descartar
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (!empty($examenes)): ?>
                    <form method="post" action="" id="form-iniciar-examen" class="row g-2 align-items-end">
                        <div class="col-12 col-md-8">
                            <label for="examen_id" class="form-label">Selecciona un examen</label>
                            <select class="form-select" id="examen_id" name="examen_id" required>
                                <option value="">Elegir...</option>
                                <?php foreach ($examenes as $examen): ?>
                                    <option value="<?= (int)$examen['examen_id'] ?>">
                                        <?= htmlspecialchars($examen['examen_nombre']) ?> (Aprobación: <?= (int)$examen['examen_aprobacion'] ?>%)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" name="iniciar_examen" value="1" class="btn btn-primary">
                                Rendir examen
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" role="status">
                        No hay exámenes activos disponibles.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>

    <script>
        const STORAGE_ESTADO_KEY = 'maygas_examen_respaldo_' + <?= json_encode($_SESSION['s_username'] ?? 'anon') ?>;

        document.querySelectorAll('button[name="iniciar_examen"]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                localStorage.removeItem(STORAGE_ESTADO_KEY);
            });
        });

        <?php if ($limpiar_local): ?>
            localStorage.removeItem(STORAGE_ESTADO_KEY);
        <?php endif; ?>

        <?php if (is_array($estado) && empty($estado['finalizado'])): ?>
            const estadoActual = <?= json_encode($estado, JSON_UNESCAPED_UNICODE) ?>;
            localStorage.setItem(STORAGE_ESTADO_KEY, JSON.stringify(estadoActual));

            const formPregunta = document.getElementById('form-pregunta');
            if (formPregunta) {
                const preguntaId = <?= (int)($pregunta['pregunta_id'] ?? 0) ?>;

                if (estadoActual.respuestas && estadoActual.respuestas[preguntaId]) {
                    const ridsGuardados = estadoActual.respuestas[preguntaId];
                    if (Array.isArray(ridsGuardados)) {
                        ridsGuardados.forEach(function(rid) {
                            const inputElem = formPregunta.querySelector('input[name="respuesta_ids[]"][value="' + rid + '"]');
                            if (inputElem) inputElem.checked = true;
                        });
                    }
                }

                formPregunta.querySelectorAll('input[name="respuesta_ids[]"]').forEach(function(inputElem) {
                    inputElem.addEventListener('change', function() {
                        estadoActual.respuestas = estadoActual.respuestas || {};
                        let actualChecked = [];
                        formPregunta.querySelectorAll('input[name="respuesta_ids[]"]:checked').forEach(function(c) {
                            actualChecked.push(parseInt(c.value, 10));
                        });
                        estadoActual.respuestas[preguntaId] = actualChecked;
                        localStorage.setItem(STORAGE_ESTADO_KEY, JSON.stringify(estadoActual));
                    });
                });

                formPregunta.addEventListener('submit', function(e) {
                    if (!navigator.onLine) {
                        e.preventDefault();
                        alert('Sin conexión a internet. Tus respuestas quedaron guardadas en el navegador; volvé a presionar el botón cuando regrese la conexión.');
                    }
                });
            }
        <?php elseif (empty($estado)): ?>
            const respaldoRaw = localStorage.getItem(STORAGE_ESTADO_KEY);
            if (respaldoRaw) {
                try {
                    const respaldo = JSON.parse(respaldoRaw);
                    if (respaldo && !respaldo.finalizado && respaldo.examen_id && Array.isArray(respaldo.pregunta_ids) && respaldo.pregunta_ids.length > 0) {
                        const bloque = document.getElementById('bloque-recuperar');
                        const total = respaldo.pregunta_ids.length;
                        const respondidas = respaldo.respuestas ? Object.keys(respaldo.respuestas).length : 0;

                        document.getElementById('nombre-examen-respaldo').textContent = respaldo.examen_nombre || ('Examen #' + respaldo.examen_id);
                        document.getElementById('progreso-examen-respaldo').textContent = respondidas + ' de ' + total + ' preguntas';
                        document.getElementById('input-estado-respaldo').value = respaldoRaw;
                        bloque.classList.remove('d-none');

                        document.getElementById('btn-descartar-respaldo').addEventListener('click', function() {
                            localStorage.removeItem(STORAGE_ESTADO_KEY);
                            bloque.classList.add('d-none');
                        });
                    } else {
                        localStorage.removeItem(STORAGE_ESTADO_KEY);
                    }
                } catch (e) {
                    localStorage.removeItem(STORAGE_ESTADO_KEY);
                }
            }
        <?php endif; ?>
    </script>
</body>
</html>