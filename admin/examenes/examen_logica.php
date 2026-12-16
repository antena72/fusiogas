<?php
include('../inc_login_tope.php');

if (empty($_SESSION['s_username'])) {
    header("Location: ../login.php");
    exit;
}

include_once("../datos.php");

$session_key = 'examen_en_curso';
$mensaje = $_SESSION['flash_mensaje'] ?? "";
$tipo_alerta = $_SESSION['flash_tipo'] ?? "danger";
unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);



function redirigir($msg = "", $tipo = "danger") {
    if ($msg !== "") {
        $_SESSION['flash_mensaje'] = $msg;
        $_SESSION['flash_tipo'] = $tipo;
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

function es_opcion_correcta($valor) {
    $norm = strtolower(trim((string)$valor));
    return in_array($norm, array('si', '1', 'true', 's'), true);
}

function limpiar_ids_enteros($lista) {
    if (!is_array($lista)) {
        $lista = array($lista);
    }
    $limpios = array();
    foreach ($lista as $item) {
        $val = (int)$item;
        if ($val > 0 && !in_array($val, $limpios, true)) {
            $limpios[] = $val;
        }
    }
    return $limpios;
}

function bind_dinamico($stmt, $types, $values) {
    if (empty($values)) {
        return true;
    }
    $refs = array();
    foreach ($values as $key => $val) {
        $refs[$key] = &$values[$key];
    }
    array_unshift($refs, $types);
    return call_user_func_array(array($stmt, 'bind_param'), $refs);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['restaurar_sesion']) && empty($_SESSION[$session_key])) {
    $datos = json_decode($_POST['estado_respaldo'] ?? '', true);
    if (is_array($datos) && !empty($datos['examen_id']) && !empty($datos['pregunta_ids']) && is_array($datos['pregunta_ids']) && empty($datos['finalizado'])) {
        $examen_id_rest = (int)$datos['examen_id'];
        $stmt_ex = $conn->prepare("SELECT examen_nombre, examen_aprobacion FROM maygas_examenes WHERE examen_id = ? AND examen_activo = 'si'");
        if ($stmt_ex) {
            $stmt_ex->bind_param("i", $examen_id_rest);
            $stmt_ex->execute();
            $ex_db = $stmt_ex->get_result()->fetch_assoc();
            $stmt_ex->close();

            if ($ex_db) {
                $pregunta_ids_limpios = limpiar_ids_enteros($datos['pregunta_ids']);
                $respuestas_limpias = array();
                if (isset($datos['respuestas']) && is_array($datos['respuestas'])) {
                    foreach ($datos['respuestas'] as $k => $v) {
                        $pid_k = (int)$k;
                        if (in_array($pid_k, $pregunta_ids_limpios, true)) {
                            $limpias_v = limpiar_ids_enteros($v);
                            if (!empty($limpias_v)) {
                                $respuestas_limpias[$pid_k] = $limpias_v;
                            }
                        }
                    }
                }
                if (!empty($pregunta_ids_limpios)) {
                    $idx_rest = (int)($datos['indice_actual'] ?? 0);
                    if ($idx_rest < 0 || $idx_rest >= count($pregunta_ids_limpios)) {
                        $idx_rest = 0;
                    }
                    $total_modelo_rest = (int)($datos['total_preguntas_modelo'] ?? count($pregunta_ids_limpios));

                    $_SESSION[$session_key] = array(
                        'examen_id'                    => $examen_id_rest,
                        'examen_nombre'                => $ex_db['examen_nombre'],
                        'examen_aprobacion'            => (int)$ex_db['examen_aprobacion'],
                        'total_preguntas_modelo'       => $total_modelo_rest > 0 ? $total_modelo_rest : count($pregunta_ids_limpios),
                        'estado_preguntas_modelo'      => is_array($datos['estado_preguntas_modelo'] ?? null) ? $datos['estado_preguntas_modelo'] : array(),
                        'iniciado_en'                  => $datos['iniciado_en'] ?? date('Y-m-d H:i:s'),
                        'pregunta_ids'                 => $pregunta_ids_limpios,
                        'respuestas'                   => $respuestas_limpias,
                        'opciones_incorrectas_previas' => is_array($datos['opciones_incorrectas_previas'] ?? null) ? $datos['opciones_incorrectas_previas'] : array(),
                        'indice_actual'                => $idx_rest,
                        'finalizado'                   => false,
                        'es_reintento'                 => !empty($datos['es_reintento'])
                    );
                    redirigir("Se recuperó tu progreso guardado del examen \"" . $ex_db['examen_nombre'] . "\".", "info");
                }
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['elegir_otro_examen'])) {
    unset($_SESSION[$session_key]);
    $_SESSION['limpiar_respaldo_local'] = true;
    redirigir();
}

// // Iniciar examen desde enlace en examenes.php (?examen_id=123)
// if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['examen_id']) && !isset($_POST['iniciar_examen'])) {
//     $examen_id_get = (int)$_GET['examen_id'];
//     if ($examen_id_get > 0) {
//         $_POST['iniciar_examen'] = '1';
//         $_POST['examen_id'] = $examen_id_get;
//         $_SERVER["REQUEST_METHOD"] = "POST";
//     }
// }

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['iniciar_examen'])) {
    unset($_SESSION[$session_key]);
    $_SESSION['limpiar_respaldo_local'] = true;
    $examen_id = (int)($_POST['examen_id'] ?? 0);

    $stmt_examen = $conn->prepare("SELECT examen_nombre, examen_aprobacion FROM maygas_examenes WHERE examen_id = ? AND examen_activo = 'si'");
    if (!$stmt_examen) {
        redirigir("Error en la consulta de exámenes: " . $conn->error);
    }
    $stmt_examen->bind_param("i", $examen_id);
    $stmt_examen->execute();
    $examen = $stmt_examen->get_result()->fetch_assoc();
    $stmt_examen->close();

    if (!$examen) {
        redirigir("Selecciona un examen activo válido.");
    }

    $stmt_preguntas = $conn->prepare("
        SELECT p.pregunta_id
        FROM maygas_examenes_modelo m
        INNER JOIN maygas_examen_preguntas p ON p.pregunta_id = m.modelo_pregunta_id
        INNER JOIN maygas_examen_respuestas r ON r.respuesta_pregunta_id = p.pregunta_id
        WHERE m.modelo_examen_id = ? AND p.pregunta_activo = 'si'
        GROUP BY p.pregunta_id
        ORDER BY MIN(m.modelo_pregunta_orden) ASC, p.pregunta_id ASC
    ");
    if (!$stmt_preguntas) {
        redirigir("Error en la consulta de preguntas: " . $conn->error);
    }
    $stmt_preguntas->bind_param("i", $examen_id);
    $stmt_preguntas->execute();
    $res_preg = $stmt_preguntas->get_result();

    $pregunta_ids = array();
    while ($row = $res_preg->fetch_assoc()) {
        $pregunta_ids[] = (int)$row['pregunta_id'];
    }
    $stmt_preguntas->close();

    if (empty($pregunta_ids)) {
        redirigir("Este examen no tiene preguntas activas con opciones de respuesta disponibles.");
    }

    $_SESSION[$session_key] = array(
        'examen_id'                    => $examen_id,
        'examen_nombre'                => $examen['examen_nombre'],
        'examen_aprobacion'            => (int)$examen['examen_aprobacion'],
        'total_preguntas_modelo'       => count($pregunta_ids),
        'estado_preguntas_modelo'      => array(),
        'iniciado_en'                  => date('Y-m-d H:i:s'),
        'pregunta_ids'                 => $pregunta_ids,
        'respuestas'                   => array(),
        'opciones_incorrectas_previas' => array(),
        'indice_actual'                => 0,
        'finalizado'                   => false,
        'es_reintento'                 => false
    );
    redirigir();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['reintentar_incorrectas'])) {
    $estado = $_SESSION[$session_key] ?? null;
    if (is_array($estado) && !empty($estado['preguntas_incorrectas_ids'])) {
        $incorrectas = limpiar_ids_enteros($estado['preguntas_incorrectas_ids']);
        if (!empty($incorrectas)) {
            $_SESSION[$session_key]['pregunta_ids'] = $incorrectas;
            $_SESSION[$session_key]['respuestas'] = array();
            $_SESSION[$session_key]['indice_actual'] = 0;
            $_SESSION[$session_key]['finalizado'] = false;
            $_SESSION[$session_key]['es_reintento'] = true;
        }
    }
    redirigir();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['anterior'])) {
    if (isset($_SESSION[$session_key]) && $_SESSION[$session_key]['indice_actual'] > 0) {
        $_SESSION[$session_key]['indice_actual']--;
    }
    redirigir();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['saltar_pregunta'])) {
    if (isset($_SESSION[$session_key])) {
        $estado = $_SESSION[$session_key];
        $idx = (int)$estado['indice_actual'];
        if (isset($estado['pregunta_ids'][$idx])) {
            $pid_saltar = (int)$estado['pregunta_ids'][$idx];
            array_splice($_SESSION[$session_key]['pregunta_ids'], $idx, 1);
            unset($_SESSION[$session_key]['respuestas'][$pid_saltar]);

            $nuevo_total = count($_SESSION[$session_key]['pregunta_ids']);
            if ($nuevo_total === 0) {
                unset($_SESSION[$session_key]);
                $_SESSION['limpiar_respaldo_local'] = true;
                redirigir("No quedaron preguntas disponibles en este examen.");
            } elseif ($idx >= $nuevo_total) {
                $_SESSION[$session_key]['finalizado'] = true;
            }
        }
    }
    redirigir();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['responder'])) {
    $estado = $_SESSION[$session_key] ?? null;
    if (!is_array($estado) || empty($estado['pregunta_ids'])) {
        unset($_SESSION[$session_key]);
        redirigir("La sesión del examen expiró. Selecciona un examen para comenzar.");
    }

    $pregunta_id         = (int)($_POST['pregunta_id'] ?? 0);
    $respuestas_enviadas = limpiar_ids_enteros($_POST['respuesta_ids'] ?? array());

    $indice_pregunta = array_search($pregunta_id, $estado['pregunta_ids'], true);
    if ($indice_pregunta === false) {
        redirigir("La pregunta enviada no corresponde al examen actual.");
    }
    if (empty($respuestas_enviadas)) {
        redirigir("Debes seleccionar al menos una respuesta para continuar.");
    }

    $placeholders = implode(',', array_fill(0, count($respuestas_enviadas), '?'));
    $types = 'i' . str_repeat('i', count($respuestas_enviadas));
    $params = array_merge(array($pregunta_id), $respuestas_enviadas);

    $stmt_resp = $conn->prepare("SELECT COUNT(*) AS total FROM maygas_examen_respuestas WHERE respuesta_pregunta_id = ? AND respuesta_id IN ($placeholders)");
    if (!$stmt_resp || !bind_dinamico($stmt_resp, $types, $params)) {
        redirigir("Error al validar las respuestas seleccionadas.");
    }
    $stmt_resp->execute();
    $val_result = $stmt_resp->get_result()->fetch_assoc();
    $stmt_resp->close();

    if ((int)($val_result['total'] ?? 0) !== count($respuestas_enviadas)) {
        redirigir("Una o más respuestas seleccionadas no son válidas.");
    }

    $_SESSION[$session_key]['respuestas'][$pregunta_id] = $respuestas_enviadas;

    $total = count($estado['pregunta_ids']);
    if ($indice_pregunta + 1 < $total) {
        $_SESSION[$session_key]['indice_actual'] = $indice_pregunta + 1;
    } else {
        if (count($_SESSION[$session_key]['respuestas']) === $total) {
            $_SESSION[$session_key]['finalizado'] = true;
            $_SESSION[$session_key]['finalizado_en'] = date('Y-m-d H:i:s');
            $_SESSION['limpiar_respaldo_local'] = true;
        } else {
            foreach ($estado['pregunta_ids'] as $idx => $pid) {
                if (!isset($_SESSION[$session_key]['respuestas'][$pid])) {
                    $_SESSION[$session_key]['indice_actual'] = $idx;
                    break;
                }
            }
        }
    }
    redirigir();
}

$limpiar_local = !empty($_SESSION['limpiar_respaldo_local']);
unset($_SESSION['limpiar_respaldo_local']);

$estado = $_SESSION[$session_key] ?? null;
$pregunta = null;
$respuestas = array();
$cantidad_preguntas = 0;
$total_preguntas_modelo = 0;
$indice_actual = 0;
$respuestas_guardadas = array();
$resultados_detalle = array();
$correctas_count = 0;
$correctas_totales_modelo = 0;
$incorrectas_count = 0;
$porcentaje_obtenido = 0;
$aprobado = false;
$es_multiple = false;
$examenes = array();

$estado_preguntas_modelo = is_array($estado['estado_preguntas_modelo'] ?? null)
    ? $estado['estado_preguntas_modelo']
    : array();


if (is_array($estado) && !empty($estado['pregunta_ids'])) {
    $cantidad_preguntas = count($estado['pregunta_ids']);
    $total_preguntas_modelo = (int)($estado['total_preguntas_modelo'] ?? $cantidad_preguntas);
    $indice_actual = (int)$estado['indice_actual'];
    if ($indice_actual >= $cantidad_preguntas && empty($estado['finalizado'])) {
        $indice_actual = 0;
        $_SESSION[$session_key]['indice_actual'] = 0;
    }

    if (!empty($estado['finalizado'])) {
        $ids_incorrectos_modelo = array();
        foreach ($estado_preguntas_modelo as $pid_m => $res_m) {
            if ($res_m !== 'si') {
                $ids_incorrectos_modelo[] = (int)$pid_m;
            }
        }
        $_SESSION[$session_key]['preguntas_incorrectas_ids'] = $ids_incorrectos_modelo;
        $estado = $_SESSION[$session_key];

        $nuevas_incorrectas = array();
        $opciones_incorrectas_previas = $estado['opciones_incorrectas_previas'] ?? array();
        $estado_preguntas_modelo = is_array($estado['estado_preguntas_modelo'] ?? null) ? $estado['estado_preguntas_modelo'] : array();

        $stmt_p = $conn->prepare("SELECT pregunta_texto FROM maygas_examen_preguntas WHERE pregunta_id = ?");
        $stmt_r = $conn->prepare("SELECT respuesta_id, respuesta_texto, respuesta_correcta FROM maygas_examen_respuestas WHERE respuesta_pregunta_id = ?");

        if ($stmt_p && $stmt_r) {
            foreach ($estado['pregunta_ids'] as $pid) {
                $pid = (int)$pid;
                $elegidas = limpiar_ids_enteros($estado['respuestas'][$pid] ?? array());

                $stmt_p->bind_param("i", $pid);
                $stmt_p->execute();
                $p_info = $stmt_p->get_result()->fetch_assoc();

                $stmt_r->bind_param("i", $pid);
                $stmt_r->execute();
                $todas_opciones = $stmt_r->get_result()->fetch_all(MYSQLI_ASSOC);

                $correctas_ids = array();
                $textos_elegidos = array();
                $textos_correctos = array();
                $mal_marcadas_esta_pregunta = array();

                foreach ($todas_opciones as $op) {
                    $rid_op = (int)$op['respuesta_id'];
                    $es_corr_op = es_opcion_correcta($op['respuesta_correcta']);
                    if ($es_corr_op) {
                        $correctas_ids[] = $rid_op;
                        $textos_correctos[] = $op['respuesta_texto'];
                    }
                    if (in_array($rid_op, $elegidas, true)) {
                        $textos_elegidos[] = $op['respuesta_texto'];
                        if (!$es_corr_op) {
                            $mal_marcadas_esta_pregunta[] = $rid_op;
                        }
                    }
                }

                $elegidas_orden = $elegidas;
                $correctas_orden = $correctas_ids;
                sort($elegidas_orden);
                sort($correctas_orden);
                $es_acierto = (!empty($correctas_orden) && $elegidas_orden === $correctas_orden);

                $estado_preguntas_modelo[$pid] = $es_acierto ? 'si' : 'no';

                if ($es_acierto) {
                    $correctas_count++;
                } else {
                    $nuevas_incorrectas[] = $pid;
                    if (!isset($opciones_incorrectas_previas[$pid]) || !is_array($opciones_incorrectas_previas[$pid])) {
                        $opciones_incorrectas_previas[$pid] = array();
                    }
                    $opciones_incorrectas_previas[$pid] = limpiar_ids_enteros(array_merge($opciones_incorrectas_previas[$pid], $mal_marcadas_esta_pregunta));
                }

                $resultados_detalle[] = array(
                    'pregunta_texto' => $p_info['pregunta_texto'] ?? '',
                    'elegida_texto'  => !empty($textos_elegidos) ? implode(', ', $textos_elegidos) : 'Sin responder',
                    'correcta_texto' => implode(', ', $textos_correctos),
                    'es_correcta'    => $es_acierto ? 'si' : 'no'
                );
            }
        }
        if ($stmt_p) { $stmt_p->close(); }
        if ($stmt_r) { $stmt_r->close(); }


        if (!isset($estado_preguntas_modelo) || !is_array($estado_preguntas_modelo)) {
            $estado_preguntas_modelo = array();
        }
        if (!isset($nuevas_incorrectas) || !is_array($nuevas_incorrectas)) {
            $nuevas_incorrectas = array();
        }
        if (!isset($opciones_incorrectas_previas) || !is_array($opciones_incorrectas_previas)) {
            $opciones_incorrectas_previas = array();
        }

        $ids_incorrectos_modelo = array();
        foreach ($estado_preguntas_modelo as $pid_m => $res_m) {
            if ($res_m !== 'si') {
                $ids_incorrectos_modelo[] = (int)$pid_m;
            }
        }
        if (empty($ids_incorrectos_modelo) && !empty($nuevas_incorrectas)) {
            $ids_incorrectos_modelo = limpiar_ids_enteros($nuevas_incorrectas);
        }

        $_SESSION[$session_key]['estado_preguntas_modelo'] = $estado_preguntas_modelo;
        $_SESSION[$session_key]['preguntas_incorrectas_ids'] = $ids_incorrectos_modelo;
        $_SESSION[$session_key]['opciones_incorrectas_previas'] = $opciones_incorrectas_previas;

        $correctas_totales_modelo = 0;
        foreach ($estado_preguntas_modelo as $res_val) {
            if ($res_val === 'si') {
                $correctas_totales_modelo++;
            }
        }

        $base_calculo = ($total_preguntas_modelo > 0) ? $total_preguntas_modelo : $cantidad_preguntas;
        $incorrectas_count = max(0, $base_calculo - $correctas_totales_modelo);
        $porcentaje_obtenido = ($base_calculo > 0)
            ? round(($correctas_totales_modelo / $base_calculo) * 100, 2)
            : 0;
        $aprobado = ($porcentaje_obtenido >= (int)$estado['examen_aprobacion']);

        $estado = $_SESSION[$session_key];
    } else {
        $pregunta_id = (int)$estado['pregunta_ids'][$indice_actual];
        $respuestas_guardadas = limpiar_ids_enteros($estado['respuestas'][$pregunta_id] ?? array());

        $stmt_pregunta = $conn->prepare("SELECT pregunta_id, pregunta_texto FROM maygas_examen_preguntas WHERE pregunta_id = ?");
        if ($stmt_pregunta) {
            $stmt_pregunta->bind_param("i", $pregunta_id);
            $stmt_pregunta->execute();
            $pregunta = $stmt_pregunta->get_result()->fetch_assoc();
            $stmt_pregunta->close();
        }

        if ($pregunta) {
            $stmt_todas_corr = $conn->prepare("SELECT respuesta_correcta FROM maygas_examen_respuestas WHERE respuesta_pregunta_id = ?");
            if ($stmt_todas_corr) {
                $stmt_todas_corr->bind_param("i", $pregunta_id);
                $stmt_todas_corr->execute();
                $filas_corr = $stmt_todas_corr->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt_todas_corr->close();

                $cant_correctas = 0;
                foreach ($filas_corr as $fc) {
                    if (es_opcion_correcta($fc['respuesta_correcta'])) {
                        $cant_correctas++;
                    }
                }
                $es_multiple = ($cant_correctas > 1);
            }

            $excluir_ids = limpiar_ids_enteros($estado['opciones_incorrectas_previas'][$pregunta_id] ?? array());

            if (!empty($excluir_ids)) {
                $placeholders_exc = implode(',', array_fill(0, count($excluir_ids), '?'));
                $sql_resp = "SELECT respuesta_id, respuesta_texto FROM maygas_examen_respuestas WHERE respuesta_pregunta_id = ? AND respuesta_id NOT IN ($placeholders_exc) ORDER BY RAND()";
                $stmt_respuestas = $conn->prepare($sql_resp);
                $types_exc = 'i' . str_repeat('i', count($excluir_ids));
                $params_exc = array_merge(array($pregunta_id), $excluir_ids);
                if ($stmt_respuestas && bind_dinamico($stmt_respuestas, $types_exc, $params_exc)) {
                    $stmt_respuestas->execute();
                    $respuestas = $stmt_respuestas->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt_respuestas->close();
                }
            } else {
                $stmt_respuestas = $conn->prepare("SELECT respuesta_id, respuesta_texto FROM maygas_examen_respuestas WHERE respuesta_pregunta_id = ? ORDER BY RAND()");
                if ($stmt_respuestas) {
                    $stmt_respuestas->bind_param("i", $pregunta_id);
                    $stmt_respuestas->execute();
                    $respuestas = $stmt_respuestas->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt_respuestas->close();
                }
            }
        }
    }
} else {
    $stmt_lista = $conn->prepare("SELECT examen_id, examen_nombre, examen_aprobacion FROM maygas_examenes WHERE examen_activo = 'si' ORDER BY examen_fecha DESC, examen_id DESC");
    if ($stmt_lista) {
        $stmt_lista->execute();
        $examenes = $stmt_lista->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_lista->close();
    }
}