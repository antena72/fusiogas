<?php
ob_start();
require_once 'inc_login_tope.php';
require_once 'datos.php';
require_once __DIR__ . '/php/maygas.php';

$course   = null;
$spaces   = [];
$spacesOk = false;
$slotsOk  = false;
$currentSlots = [];
$registrantsCount = null;
$error    = '';

/* ---- 1) Curso ---- */
$courseId = maygas_leer_id_curso();

if ($courseId === null) {
    http_response_code(400);
    $error = 'El curso indicado no es válido.';
} else {
    try {
        $course = maygas_obtener_curso_practico($conn, $courseId);
        if (!$course) {
            http_response_code(404);
            $error = 'No se encontró un curso Maygas práctico con ese número.';
        }
    } catch (mysqli_sql_exception | RuntimeException $e) {
        maygas_log($e->getMessage());
        $error = 'No se pudo cargar el curso. Intentá nuevamente.';
    }
}

/* ---- 2) Espacios ---- */
try {
    $spaces   = maygas_listar_espacios($conn);
    $spacesOk = true;
} catch (mysqli_sql_exception | RuntimeException $e) {
    maygas_log($e->getMessage());
    if ($error === '') {
        $error = 'No se pudieron cargar los espacios. Intentá nuevamente.';
    }
}

/* ---- 3) Token CSRF ---- */
$csrfToken = maygas_csrf_token();

/* ---- 4) Horarios e inscripciones ---- */
if ($course) {
    try {
        $currentSlots = maygas_listar_horarios_curso($conn, (int) $course['id_curso']);
        $registrantsCount = maygas_contar_inscriptos_curso_practico($conn, (int) $course['id_curso']);
        $slotsOk = true;
    } catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
        maygas_log($e->getMessage());
        if ($error === '') {
            $error = 'No se pudieron cargar las bandas o verificar las inscripciones. Intentá nuevamente.';
        }
    }
}

/* ---- 5) Procesar el formulario ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $course && $slotsOk) {
    $error = maygas_procesar_formulario($conn, (int) $course['id_curso']);

    if ($error === '') {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Location: curso.php?id_curso=' . (int) $course['id_curso']);
        exit;
    }

    try {
        $currentSlots = maygas_listar_horarios_curso($conn, (int) $course['id_curso']);
        $registrantsCount = maygas_contar_inscriptos_curso_practico($conn, (int) $course['id_curso']);
    } catch (mysqli_sql_exception | RuntimeException | InvalidArgumentException $e) {
        maygas_log($e->getMessage());
        $slotsOk = false;
        if ($error === '') {
            $error = 'No se pudieron volver a cargar las bandas del curso.';
        }
    }
}

/* ---- 6) Valores para repoblar el formulario si hubo error ---- */
$defaultSpace = $currentSlots !== []
    ? (string) $currentSlots[0]['horario_espacio_id']
    : 'nuevo';
$selectedSpace = $_POST['espacio_id'] ?? $defaultSpace;
if (!is_string($selectedSpace)) {
    $selectedSpace = $defaultSpace;
}

$existingSlotValues = [];
foreach ($currentSlots as $slot) {
    $slotId = (int) $slot['horario_id'];
    $existingSlotValues[$slotId] = [
        'inicio' => substr((string) $slot['horario_inicio'], 0, 5),
        'fin' => substr((string) $slot['horario_fin'], 0, 5),
        'cupo' => (string) $slot['horario_cupo'],
    ];
}

$newSlots = $currentSlots === [] ? [['inicio' => '', 'fin' => '', 'cupo' => '']] : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postIds = $_POST['horario_id'] ?? [];
    $postStarts = $_POST['horario_inicio'] ?? [];
    $postEnds = $_POST['horario_fin'] ?? [];
    $postCaps = $_POST['horario_cupo'] ?? [];

    if (is_array($postIds) && is_array($postStarts) && is_array($postEnds) && is_array($postCaps)) {
        $newSlots = [];
        foreach ($postStarts as $index => $postStart) {
            $postedValues = [
                'inicio' => $postStart,
                'fin' => $postEnds[$index] ?? '',
                'cupo' => $postCaps[$index] ?? '',
            ];
            $rawId = $postIds[$index] ?? '';

            if (
                (is_string($rawId) || is_int($rawId))
                && ctype_digit((string) $rawId)
                && (int) $rawId > 0
                && isset($existingSlotValues[(int) $rawId])
            ) {
                $existingSlotValues[(int) $rawId] = $postedValues;
            } elseif ($rawId === '' || $rawId === null) {
                $newSlots[] = $postedValues;
            }
        }
    }
    if ($newSlots === [] && $currentSlots === []) {
        $newSlots = [['inicio' => '', 'fin' => '', 'cupo' => '']];
    }
}

$newSpaceName = is_string($_POST['maygas_espacio_nombre'] ?? null) ? $_POST['maygas_espacio_nombre'] : '';
$newSpaceAddress = is_string($_POST['maygas_espacio_direccion'] ?? null) ? $_POST['maygas_espacio_direccion'] : '';
$newSpaceMapsUrl = is_string($_POST['maygas_espacio_maps_url'] ?? null) ? $_POST['maygas_espacio_maps_url'] : '';

/* ---- Fecha del curso ---- */
$courseDate = '';
if ($course) {
    $timestamp  = strtotime((string) $course['fecha_curso']);
    $courseDate = $timestamp ? date('d/m/Y', $timestamp) : '';
}

if (ob_get_level() > 0) {
    ob_end_flush();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Configurar curso práctico Maygas</title>
    <meta charset="UTF-8" />
    <?php include 'inc_head.php'; ?>
</head>

<body>
    <?php include 'inc_header.php'; ?>
    <main class="container">
        <div class="row bg-white justify-content-center">
            <div class="col-md-8 p-3">
                <h3 class="my-3">Espacio y horarios del curso práctico</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert" aria-live="polite">
                        <?= escaparCursoPractico($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($course): ?>
                    <p class="mb-4">
                        Curso Maygas <?= escaparCursoPractico($course['nombre_curso_maygas']) ?>
                        <?= $courseDate !== '' ? '· ' . escaparCursoPractico($courseDate) : '' ?>
                    </p>

                    <?php if (!$slotsOk): ?>
                        <div class="alert alert-danger" role="alert">
                            No se pudieron verificar los horarios e inscripciones del curso. No se habilitaron cambios.
                        </div>
                    <?php elseif ($registrantsCount > 0): ?>
                        <div class="alert alert-warning" role="alert">
                            Este curso ya tiene inscriptos, reservas o personas en lista de espera. Las bandas horarias no se pueden modificar.
                        </div>
                        <a class="btn btn-secondary" href="curso.php?id_curso=<?= (int) $courseId ?>">Volver al curso</a>
                    <?php elseif (!$spacesOk): ?>
                        <div class="alert alert-danger" role="alert">
                            No se pudo cargar la lista de espacios. Intentá nuevamente.
                        </div>
                    <?php else: ?>
                        <form method="post" action="curso_practico_nuevo.php?id_curso=<?= (int) $courseId ?>">
                            <input type="hidden" name="id_curso" value="<?= (int) $courseId ?>">
                            <input type="hidden" name="csrf_token" value="<?= escaparCursoPractico($csrfToken) ?>">

                            <fieldset class="mb-4">
                                <legend class="h5">Espacio para las nuevas bandas</legend>
                                <label class="form-label" for="espacio_id">Lugar de realización</label>
                                <select class="form-control mb-3" name="espacio_id" id="espacio_id" required>
                                    <option value="nuevo" <?= $selectedSpace === 'nuevo' ? 'selected' : '' ?>>Crear un espacio nuevo</option>
                                    <?php foreach ($spaces as $space): ?>
                                        <option
                                            value="<?= (int) $space['maygas_espacio_id'] ?>"
                                            <?= (string) $selectedSpace === (string) $space['maygas_espacio_id'] ? 'selected' : '' ?>>
                                            <?= escaparCursoPractico($space['maygas_espacio_nombre']) ?>
                                            <?= $space['maygas_espacio_direccion'] ? ' — ' . escaparCursoPractico($space['maygas_espacio_direccion']) : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <div id="nuevo-espacio" <?= $selectedSpace === 'nuevo' && $newSlots !== [] ? '' : 'hidden' ?>>
                                    <label class="form-label" for="maygas_espacio_nombre">Nombre del espacio</label>
                                    <input
                                        class="form-control mb-3"
                                        type="text"
                                        id="maygas_espacio_nombre"
                                        name="maygas_espacio_nombre"
                                        maxlength="100"
                                        value="<?= escaparCursoPractico($newSpaceName) ?>">

                                    <label class="form-label" for="maygas_espacio_direccion">Dirección</label>
                                    <input
                                        class="form-control"
                                        type="text"
                                        id="maygas_espacio_direccion"
                                        name="maygas_espacio_direccion"
                                        maxlength="255"
                                        value="<?= escaparCursoPractico($newSpaceAddress) ?>">

                                    <label class="form-label mt-3" for="maygas_espacio_maps_url">Enlace de Google Maps (opcional)</label>
                                    <input
                                        class="form-control"
                                        type="url"
                                        id="maygas_espacio_maps_url"
                                        name="maygas_espacio_maps_url"
                                        maxlength="500"
                                        placeholder="https://maps.app.goo.gl/..."
                                        value="<?= escaparCursoPractico($newSpaceMapsUrl) ?>">
                                    <div class="form-text">Pegá el enlace compartido desde Google Maps.</div>
                                </div>
                            </fieldset>

                            <fieldset>
                                <legend class="h5">Bandas horarias</legend>
                                <?php if ($currentSlots !== []): ?>
                                    <p class="text-muted">Podés cambiar el inicio, el fin y el cupo de las bandas actuales.</p>
                                    <div id="franjas-existentes" data-count="<?= count($currentSlots) ?>">
                                        <?php $lastSpaceId = null; ?>
                                        <?php foreach ($currentSlots as $slot): ?>
                                            <?php
                                            $slotId = (int) $slot['horario_id'];
                                            $spaceId = (int) $slot['horario_espacio_id'];
                                            if ($lastSpaceId !== $spaceId):
                                                $lastSpaceId = $spaceId;
                                            ?>
                                                <h6 class="mt-3 mb-2"><?= escaparCursoPractico($slot['maygas_espacio_nombre']) ?></h6>
                                            <?php endif; ?>
                                            <div class="franja franja-existente row g-2 align-items-end mb-3">
                                                <input type="hidden" name="horario_id[]" value="<?= $slotId ?>">
                                                <input type="hidden" name="horario_inicio_original[]" value="<?= escaparCursoPractico(substr((string) $slot['horario_inicio'], 0, 5)) ?>">
                                                <input type="hidden" name="horario_fin_original[]" value="<?= escaparCursoPractico(substr((string) $slot['horario_fin'], 0, 5)) ?>">
                                                <div class="col-sm-4">
                                                    <label class="form-label" for="inicio-<?= $slotId ?>">Inicio</label>
                                                    <input class="form-control" id="inicio-<?= $slotId ?>" type="time" name="horario_inicio[]" value="<?= escaparCursoPractico($existingSlotValues[$slotId]['inicio']) ?>" required>
                                                </div>
                                                <div class="col-sm-4">
                                                    <label class="form-label" for="fin-<?= $slotId ?>">Fin</label>
                                                    <input class="form-control" id="fin-<?= $slotId ?>" type="time" name="horario_fin[]" value="<?= escaparCursoPractico($existingSlotValues[$slotId]['fin']) ?>" required>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label class="form-label" for="cupo-<?= $slotId ?>">Cupo</label>
                                                    <input class="form-control" id="cupo-<?= $slotId ?>" type="number" name="horario_cupo[]" min="1" step="1" value="<?= escaparCursoPractico($existingSlotValues[$slotId]['cupo']) ?>" required>
                                                </div>
                                                <div class="col-sm-1"></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Este curso todavía no tiene bandas horarias configuradas.</p>
                                    <div id="franjas-existentes" data-count="0"></div>
                                <?php endif; ?>

                                <div class="mt-4">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <h6 class="mb-0">Agregar nuevas bandas</h6>
                                        <button class="btn btn-success" id="agregar-franja" type="button">
                                            <i class="fas fa-plus me-1" aria-hidden="true"></i>
                                            Agregar banda horaria
                                        </button>
                                    </div>
                                    <div id="franjas-nuevas" data-max-franjas="<?= MAYGAS_MAX_FRANJAS ?>">
                                        <?php foreach ($newSlots as $index => $newSlot): ?>
                                            <div class="franja franja-nueva row g-2 align-items-end mb-3">
                                                <input type="hidden" name="horario_id[]" value="">
                                                <input type="hidden" name="horario_inicio_original[]" value="">
                                                <input type="hidden" name="horario_fin_original[]" value="">
                                                <div class="col-sm-4">
                                                    <label class="form-label" for="inicio-nueva-<?= $index ?>">Inicio</label>
                                                    <input class="form-control" id="inicio-nueva-<?= $index ?>" type="time" name="horario_inicio[]" value="<?= escaparCursoPractico($newSlot['inicio']) ?>" required>
                                                </div>
                                                <div class="col-sm-4">
                                                    <label class="form-label" for="fin-nueva-<?= $index ?>">Fin</label>
                                                    <input class="form-control" id="fin-nueva-<?= $index ?>" type="time" name="horario_fin[]" value="<?= escaparCursoPractico($newSlot['fin']) ?>" required>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label class="form-label" for="cupo-nueva-<?= $index ?>">Cupo</label>
                                                    <input class="form-control" id="cupo-nueva-<?= $index ?>" type="number" name="horario_cupo[]" min="1" step="1" value="<?= escaparCursoPractico($newSlot['cupo']) ?>" required>
                                                </div>
                                                <div class="col-sm-1">
                                                    <button class="btn btn-outline-danger quitar-franja" type="button" aria-label="Quitar esta banda" title="Quitar banda">
                                                        <i class="fas fa-times" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <template id="plantilla-franja">
                                        <div class="franja franja-nueva row g-2 align-items-end mb-3">
                                            <input type="hidden" name="horario_id[]" value="">
                                            <input type="hidden" name="horario_inicio_original[]" value="">
                                            <input type="hidden" name="horario_fin_original[]" value="">
                                            <div class="col-sm-4">
                                                <label class="form-label" for="inicio-plantilla">Inicio</label>
                                                <input class="form-control" id="inicio-plantilla" type="time" name="horario_inicio[]" required>
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label" for="fin-plantilla">Fin</label>
                                                <input class="form-control" id="fin-plantilla" type="time" name="horario_fin[]" required>
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label" for="cupo-plantilla">Cupo</label>
                                                <input class="form-control" id="cupo-plantilla" type="number" name="horario_cupo[]" min="1" step="1" required>
                                            </div>
                                            <div class="col-sm-1">
                                                <button class="btn btn-outline-danger quitar-franja" type="button" aria-label="Quitar esta banda" title="Quitar banda">
                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </fieldset>

                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <button class="btn btn-success" type="submit"><?= $currentSlots !== [] ? 'Guardar cambios' : 'Guardar espacio y horarios' ?></button>
                                <a class="btn btn-secondary" href="curso.php?id_curso=<?= (int) $courseId ?>">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        const spaceSelect = document.getElementById('espacio_id');
        const newSpaceFields = document.getElementById('nuevo-espacio');
        const spaceName = document.getElementById('maygas_espacio_nombre');
        const existingSlotsContainer = document.getElementById('franjas-existentes');
        const slotsContainer = document.getElementById('franjas-nuevas');
        const addSlotButton = document.getElementById('agregar-franja');
        const slotTemplate = document.getElementById('plantilla-franja');
        let nextSlotIndex = slotsContainer ? slotsContainer.querySelectorAll('.franja-nueva').length : 0;

        function updateSpaceFields() {
            const hasNewSlots = slotsContainer && slotsContainer.querySelectorAll('.franja-nueva').length > 0;
            const isNewSpace = spaceSelect && spaceSelect.value === 'nuevo' && hasNewSlots;
            if (!newSpaceFields || !spaceName) {
                return;
            }
            newSpaceFields.hidden = !isNewSpace;
            newSpaceFields.querySelectorAll('input').forEach((input) => {
                input.disabled = !isNewSpace;
            });
            spaceName.required = isNewSpace;
        }

        if (spaceSelect) {
            spaceSelect.addEventListener('change', updateSpaceFields);
        }

        function updateRemoveButtons() {
            if (!slotsContainer || !addSlotButton) {
                return;
            }
            const buttons = slotsContainer.querySelectorAll('.quitar-franja');
            const existingCount = existingSlotsContainer
                ? existingSlotsContainer.querySelectorAll('.franja-existente').length
                : 0;
            buttons.forEach((button) => {
                button.disabled = buttons.length === 1 && existingCount === 0;
            });
            const maxSlots = Number(slotsContainer.dataset.maxFranjas);
            addSlotButton.disabled = existingCount + slotsContainer.querySelectorAll('.franja-nueva').length >= maxSlots;
            updateSpaceFields();
        }

        if (slotsContainer && addSlotButton && slotTemplate) {
            addSlotButton.addEventListener('click', () => {
                const existingCount = existingSlotsContainer
                    ? existingSlotsContainer.querySelectorAll('.franja-existente').length
                    : 0;
                const maxSlots = Number(slotsContainer.dataset.maxFranjas);
                if (existingCount + slotsContainer.querySelectorAll('.franja-nueva').length >= maxSlots) {
                    return;
                }
                const row = slotTemplate.content.firstElementChild.cloneNode(true);
                const index = nextSlotIndex++;
                [
                    ['inicio', 'horario_inicio'],
                    ['fin', 'horario_fin'],
                    ['cupo', 'horario_cupo'],
                ].forEach(([field, name]) => {
                    const input = row.querySelector(`input[name="${name}[]"]`);
                    const label = row.querySelector(`label[for="${field}-plantilla"]`);
                    input.id = `${field}-nueva-${index}`;
                    label.htmlFor = input.id;
                });
                slotsContainer.appendChild(row);
                updateRemoveButtons();
            });

            slotsContainer.addEventListener('click', (event) => {
                const button = event.target.closest('.quitar-franja');
                const existingCount = existingSlotsContainer
                    ? existingSlotsContainer.querySelectorAll('.franja-existente').length
                    : 0;
                if (
                    button
                    && (slotsContainer.querySelectorAll('.franja-nueva').length > 1 || existingCount > 0)
                ) {
                    button.closest('.franja').remove();
                    updateRemoveButtons();
                }
            });
            updateRemoveButtons();
        }
    </script>
</body>

</html>