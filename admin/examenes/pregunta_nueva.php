<?php
include('../inc_login_tope.php');
include_once("../datos.php");
require __DIR__ . '/assets/php/error_handler.php';

$examen_id = (int)($_REQUEST['examen_id'] ?? 0);
$mensaje = "";
$tipo_alerta = "";

// Si viene desde un examen, obtenemos sus datos y sugerimos el próximo número de orden
$examen = null;
$orden_sugerido = 1;

if ($examen_id > 0) {
    $stmt_ex = $conn->prepare("SELECT examen_id, examen_nombre FROM maygas_examenes WHERE examen_id = ?");
    $stmt_ex->bind_param("i", $examen_id);
    $stmt_ex->execute();
    $examen = $stmt_ex->get_result()->fetch_assoc();
    $stmt_ex->close();

    if ($examen) {
        $stmt_ord = $conn->prepare("SELECT COALESCE(MAX(modelo_pregunta_orden), 0) + 1 AS siguiente FROM maygas_examenes_modelo WHERE modelo_examen_id = ?");
        $stmt_ord->bind_param("i", $examen_id);
        $stmt_ord->execute();
        $row_ord = $stmt_ord->get_result()->fetch_assoc();
        $orden_sugerido = (int)($row_ord['siguiente'] ?? 1);
        $stmt_ord->close();
    } else {
        $examen_id = 0;
    }
}

// Procesar el formulario al enviar
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pregunta_texto   = trim($_POST['pregunta_texto'] ?? '');
    $pregunta_activo  = isset($_POST['pregunta_activo']) ? 'si' : 'no';
    $pregunta_usuario = $_SESSION['s_username'] ?? trim($_POST['pregunta_usuario'] ?? '');
    $pregunta_alta    = date('Y-m-d H:i:s');
    $orden_modelo     = (int)($_POST['modelo_pregunta_orden'] ?? $orden_sugerido);

    $respuestas_texto = $_POST['respuesta_texto'] ?? [];
    $correcta_idx     = $_POST['respuesta_correcta'] ?? null;

    // Filtrar respuestas que no estén vacías conservando sus índices originales
    $respuestas_validas = [];
    foreach ($respuestas_texto as $idx => $txt) {
        $txt_limpio = trim($txt);
        if ($txt_limpio !== '') {
            $respuestas_validas[$idx] = $txt_limpio;
        }
    }

    if ($pregunta_texto === '') {
        $mensaje = "El texto de la pregunta es obligatorio.";
        $tipo_alerta = "danger";
    } elseif (count($respuestas_validas) < 2) {
        $mensaje = "Debes ingresar al menos 2 opciones de respuesta.";
        $tipo_alerta = "danger";
    } elseif ($correcta_idx === null || !isset($respuestas_validas[$correcta_idx])) {
        $mensaje = "Debes marcar cuál de las respuestas ingresadas es la correcta.";
        $tipo_alerta = "danger";
    } else {
        $conn->begin_transaction();

        try {
            // 1. Insertar la pregunta en maygas_examen_preguntas
            $stmt_p = $conn->prepare("
                INSERT INTO maygas_examen_preguntas (
                    pregunta_texto, 
                    pregunta_alta, 
                    pregunta_usuario, 
                    pregunta_activo
                ) VALUES (?, ?, ?, ?)
            ");
            $stmt_p->bind_param("ssss", $pregunta_texto, $pregunta_alta, $pregunta_usuario, $pregunta_activo);
            $stmt_p->execute();
            $nueva_pregunta_id = $conn->insert_id;
            $stmt_p->close();

            // 2. Insertar las opciones en maygas_examen_respuestas
            $stmt_r = $conn->prepare("
                INSERT INTO maygas_examen_respuestas (
                    respuesta_pregunta_id, 
                    respuesta_texto, 
                    respuesta_correcta
                ) VALUES (?, ?, ?)
            ");

            foreach ($respuestas_validas as $idx => $txt_resp) {
                $es_correcta = ((string)$idx === (string)$correcta_idx) ? 'si' : 'no';
                $stmt_r->bind_param("iss", $nueva_pregunta_id, $txt_resp, $es_correcta);
                $stmt_r->execute();
            }
            $stmt_r->close();

            // 3. Si corresponde a un examen, vincularla en maygas_examenes_modelo
            if ($examen_id > 0) {
                $stmt_m = $conn->prepare("
                    INSERT INTO maygas_examenes_modelo (
                        modelo_examen_id, 
                        modelo_pregunta_id, 
                        modelo_pregunta_orden
                    ) VALUES (?, ?, ?)
                ");
                $stmt_m->bind_param("iii", $examen_id, $nueva_pregunta_id, $orden_modelo);
                $stmt_m->execute();
                $stmt_m->close();
            }

            $conn->commit();

            if ($examen_id > 0) {
                header("Location: examen.php?examen_id=" . $examen_id);
            } else {
                header("Location: preguntas.php");
            }
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $mensaje = "Error al guardar la pregunta: " . htmlspecialchars($e->getMessage());
            $tipo_alerta = "danger";
        }
    }
}

$valores_respuestas = $_POST['respuesta_texto'] ?? ['', '', '', ''];
$seleccion_correcta = $_POST['respuesta_correcta'] ?? '0';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Nueva pregunta</title>
    <meta charset="UTF-8" />
    <?php include('../inc_head.php'); ?>
</head>

<body>
    <?php include('../inc_header.php'); ?>
    <div class="container pb-5">
        <section class="p-2 row">
            <div class="d-flex justify-content-between align-items-center mb-3 ">
                <div>
                    <h3 class="mb-0">Nueva Pregunta</h3>
                    <?php if ($examen): ?>
                        <small class="text-muted">
                            Para el examen #<?= htmlspecialchars($examen['examen_id']) ?>:
                            <strong><?= htmlspecialchars($examen['examen_nombre']) ?></strong>
                        </small>
                    <?php endif; ?>
                </div>
                <div>
                    <?php if ($examen_id > 0): ?>
                        <a href="examen.php?examen_id=<?= $examen_id ?>" class="btn btn-sm btn-secondary">Volver al examen</a>
                    <?php else: ?>
                        <a href="preguntas.php" class="btn btn-sm btn-secondary">Volver a preguntas</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-<?= $tipo_alerta ?>" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <div class="row justify-content-center mb-5">
                <div class="col-12 col-md-6 p-4 border border-black rounded-3 bg-white">
                    <h4>Completar los datos de la pregunta</h4>
                    <form method="POST" action="">
                        <?php if ($examen_id > 0): ?>
                            <input type="hidden" name="examen_id" value="<?= $examen_id ?>">
                        <?php endif; ?>
                        <input type="hidden" name="pregunta_usuario" value="<?= htmlspecialchars($_SESSION['s_username'] ?? '') ?>">

                        <div class="mb-3">
                            <label for="pregunta_texto" class="form-label">Texto de la pregunta</label>
                            <textarea
                                class="form-control"
                                id="pregunta_texto"
                                name="pregunta_texto"
                                rows="2"
                                required><?= htmlspecialchars($_POST['pregunta_texto'] ?? '') ?></textarea>
                        </div>

                        <div class="row">
                            <?php if ($examen_id > 0): ?>
                                <div class="col-md-3 mb-3">
                                    <label for="modelo_pregunta_orden" class="form-label">Orden en el examen</label>
                                    <input
                                        type="number"
                                        class="form-control"
                                        id="modelo_pregunta_orden"
                                        name="modelo_pregunta_orden"
                                        min="1"
                                        value="<?= htmlspecialchars((string)($_POST['modelo_pregunta_orden'] ?? $orden_sugerido)) ?>"
                                        required />
                                </div>
                            <?php endif; ?>

                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="pregunta_activo"
                                        name="pregunta_activo"
                                        value="si"
                                        <?= (!isset($_POST['pregunta_texto']) || isset($_POST['pregunta_activo'])) ? 'checked' : '' ?> />
                                    <label class="form-check-label" for="pregunta_activo">
                                        Pregunta activa
                                    </label>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Opciones de respuesta</h5>
                            <button type="button" id="btn-agregar-opcion" class="btn btn-sm btn-outline-primary">
                                + Agregar otra opción
                            </button>
                        </div>
                        <p class="text-muted small">Escribí las opciones y seleccioná el círculo de la respuesta correcta (`si`).</p>

                        <div id="contenedor-respuestas">
                            <?php foreach ($valores_respuestas as $idx => $valor): ?>
                                <div class="input-group mb-2 fila-respuesta">
                                    <div class="input-group-text">
                                        <input
                                            class="form-check-input mt-0"
                                            type="radio"
                                            name="respuesta_correcta"
                                            value="<?= $idx ?>"
                                            aria-label="Marcar como correcta"
                                            <?= ((string)$seleccion_correcta === (string)$idx) ? 'checked' : '' ?>>
                                        <span class="ms-2 small">Correcta</span>
                                    </div>
                                    <input
                                        type="text"
                                        class="form-control"
                                        name="respuesta_texto[<?= $idx ?>]"
                                        placeholder="Texto de la respuesta..."
                                        value="<?= htmlspecialchars($valor) ?>">
                                    <button type="button" class="btn btn-outline-danger btn-quitar-opcion" title="Quitar opción">
                                        &times;
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Guardar pregunta y respuestas</button>
                            <?php if ($examen_id > 0): ?>
                                <a href="examen.php?examen_id=<?= $examen_id ?>" class="btn btn-outline-secondary">Cancelar</a>
                            <?php else: ?>
                                <a href="preguntas.php" class="btn btn-outline-secondary">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>

    <script>
        let contadorOpciones = <?= count($valores_respuestas) ?>;
        const contenedor = document.getElementById('contenedor-respuestas');

        document.getElementById('btn-agregar-opcion').addEventListener('click', function() {
            const idx = contadorOpciones++;
            const div = document.createElement('div');
            div.className = 'input-group mb-2 fila-respuesta';
            div.innerHTML = `
                <div class="input-group-text">
                    <input class="form-check-input mt-0" type="radio" name="respuesta_correcta" value="${idx}" aria-label="Marcar como correcta">
                    <span class="ms-2 small">Correcta</span>
                </div>
                <input type="text" class="form-control" name="respuesta_texto[${idx}]" placeholder="Texto de la respuesta...">
                <button type="button" class="btn btn-outline-danger btn-quitar-opcion" title="Quitar opción">&times;</button>
            `;
            contenedor.appendChild(div);
        });

        contenedor.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-quitar-opcion')) {
                const filas = contenedor.querySelectorAll('.fila-respuesta');
                if (filas.length > 2) {
                    e.target.closest('.fila-respuesta').remove();
                } else {
                    alert('Debe haber al menos 2 opciones de respuesta.');
                }
            }
        });
    </script>
</body>

</html>