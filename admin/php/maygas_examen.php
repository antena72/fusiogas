<?php

function maygas_leer_examen_opcional(string $marca, string $formato, $input): ?int
{
    if (!is_string($input) && !is_int($input)) {
        throw new InvalidArgumentException('Ingresá un ID de examen válido.');
    }
    $value = trim((string) $input);
    if ($value === '') {
        return null;
    }
    if ($marca !== 'maygas' || $formato !== 'teorico') {
        throw new InvalidArgumentException('Solo se pueden vincular exámenes a cursos MAYGAS teóricos.');
    }
    $examId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($examId === false) {
        throw new InvalidArgumentException('Ingresá un ID de examen válido.');
    }
    return $examId;
}

function maygas_verificar_examen_activo(mysqli $conn, int $examId): void
{
    if ($examId < 1) {
        throw new InvalidArgumentException('Ingresá un ID de examen válido.');
    }
    $stmt = $conn->prepare("SELECT examen_id FROM maygas_examenes WHERE examen_id = ? AND examen_activo = 'si' FOR UPDATE");
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta del examen: ' . $conn->error);
    }
    $stmt->bind_param('i', $examId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el examen: ' . $message);
    }
    $result = $stmt->get_result();
    if (!$result) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo leer el examen: ' . $message);
    }
    $exam = $result->fetch_assoc();
    $stmt->close();
    if (!$exam) {
        throw new InvalidArgumentException('No se encontró un examen activo con ese ID.');
    }
}

function maygas_vincular_examen(mysqli $conn, int $courseId, int $examId): void
{
    if ($courseId < 1) {
        throw new InvalidArgumentException('El curso indicado no es válido.');
    }
    maygas_verificar_examen_activo($conn, $examId);
    $stmt = $conn->prepare(
        'INSERT INTO maygas_examen_curso (curso_id, examen_id) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE examen_id = VALUES(examen_id)'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la vinculación: ' . $conn->error);
    }
    $stmt->bind_param('ii', $courseId, $examId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo vincular el examen: ' . $message);
    }
    $stmt->close();
}

function avisoExamenConsultar(mysqli $conn, string $sql, string $type, $value): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta: ' . $conn->error);
    }
    $stmt->bind_param($type, $value);
    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo ejecutar la consulta: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    if (!$result) {
        throw new RuntimeException('No se pudo leer la consulta: ' . $stmt->error);
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

const AVISO_EXAMEN_CONSULTA_DESTINATARIOS = "SELECT m.maygas_instalador_id, m.maygas_instalador_dni, f.nombre, f.apellido, f.mail
    FROM maygas_capacitacion m
    LEFT JOIN fusiogas_capacitacion f
      ON f.id = m.maygas_instalador_id AND f.dni = m.maygas_instalador_dni
    WHERE m.maygas_curso = ? AND m.maygas_curso_calificacion = 'Aprobado'
    ORDER BY m.maygas_instalador_id";

const AVISO_EXAMEN_ASISTENCIA_DESTINATARIOS = "SELECT m.maygas_instalador_id, m.maygas_instalador_dni, f.nombre, f.apellido, f.mail
    FROM maygas_capacitacion m
    LEFT JOIN fusiogas_capacitacion f
      ON f.id = m.maygas_instalador_id AND f.dni = m.maygas_instalador_dni
    WHERE m.maygas_curso = ? AND m.maygas_asistio = 'on'
    ORDER BY m.maygas_instalador_id";

function avisoExamenUrlConfigurada(string $url): bool
{
    $parts = $url !== '' ? parse_url($url) : false;
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && is_array($parts)
        && strtolower($parts['scheme'] ?? '') === 'https'
        && !empty($parts['host'])
        && stripos($url, 'xxxx') === false;
}

function avisoExamenPrepararDestinatarios(array $enrollments): array
{
    $recipients = [];
    $invalidRecipients = [];
    $seen = [];
    foreach ($enrollments as $enrollment) {
        $installerId = (int) $enrollment['maygas_instalador_id'];
        $dni = (int) $enrollment['maygas_instalador_dni'];
        $identity = $installerId . ':' . $dni;
        if ($installerId > 0 && isset($seen[$identity])) {
            continue;
        }
        if ($installerId > 0) {
            $seen[$identity] = true;
        }
        $email = trim((string) ($enrollment['mail'] ?? ''));
        if ($installerId <= 0 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $invalidRecipients[] = $dni;
            continue;
        }
        $recipients[] = [
            'email' => $email,
            'name' => trim((string) $enrollment['nombre'] . ' ' . (string) $enrollment['apellido']),
        ];
    }

    return [$recipients, $invalidRecipients];
}

function avisoExamenControlAsistencia(
    mysqli $conn,
    string $sql,
    int $courseId,
    int $installerId,
    ?string $state = null
): int {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el registro del aviso de examen: ' . $conn->error);
    }
    if ($state === null) {
        $stmt->bind_param('ii', $courseId, $installerId);
    } else {
        $stmt->bind_param('sii', $state, $courseId, $installerId);
    }
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo guardar el registro del aviso de examen: ' . $message);
    }
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function avisoExamenEstadoAsistencia(mysqli $conn, int $courseId, int $installerId): string
{
    $stmt = $conn->prepare(
        'SELECT estado FROM maygas_aviso_examen_asistencia WHERE curso_id = ? AND instalador_id = ?'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta del aviso: ' . $conn->error);
    }
    $stmt->bind_param('ii', $courseId, $installerId);
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo consultar el aviso: ' . $message);
    }
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$row || !in_array($row['estado'], ['pendiente', 'enviando', 'enviado', 'fallido'], true)) {
        throw new RuntimeException('No se pudo verificar el estado del aviso.');
    }
    return $row['estado'];
}

function avisoExamenObtenerCurso(mysqli $conn, int $courseId): ?array
{
    $courses = avisoExamenConsultar(
        $conn,
        "SELECT c.nombre_curso_maygas, c.curso_marca, c.curso_formato,
                e.examen_id, e.examen_activo
         FROM fusiogas_cursos c
         LEFT JOIN maygas_examen_curso ec ON ec.curso_id = c.id_curso
         LEFT JOIN maygas_examenes e ON e.examen_id = ec.examen_id
         WHERE c.id_curso = ?",
        'i',
        $courseId
    );
    return $courses[0] ?? null;
}

function avisoExamenCursoTieneExamenActivo(array $course): bool
{
    return !empty($course['examen_id']) && ($course['examen_activo'] ?? null) === 'si';
}

function avisoExamenEnviarPorAsistencia(mysqli $conn, int $courseId, callable $sendMail): array
{
    $course = avisoExamenObtenerCurso($conn, $courseId);
    if (!$course || $course['curso_marca'] !== 'maygas' || $course['curso_formato'] !== 'teorico') {
        throw new InvalidArgumentException('El aviso automático solo corresponde a cursos MAYGAS teóricos.');
    }
    if (!avisoExamenCursoTieneExamenActivo($course)) {
        throw new InvalidArgumentException('Vinculá un examen activo al curso antes de enviar el aviso.');
    }
    $courseCode = trim((string) $course['nombre_curso_maygas']);
    if ($courseCode === '' || $courseCode === '0') {
        throw new InvalidArgumentException('El curso no tiene un código MAYGAS válido.');
    }
    $matches = avisoExamenConsultar(
        $conn,
        "SELECT COUNT(*) AS total FROM fusiogas_cursos
         WHERE curso_marca = 'maygas' AND nombre_curso_maygas = ?",
        's',
        $courseCode
    );
    if (!isset($matches[0]['total']) || (int) $matches[0]['total'] !== 1) {
        throw new InvalidArgumentException('El código MAYGAS no identifica un único curso; revisá los cursos antes de enviar.');
    }
    $enrollments = avisoExamenConsultar(
        $conn,
        AVISO_EXAMEN_ASISTENCIA_DESTINATARIOS,
        's',
        $courseCode
    );

    return avisoExamenProcesarAsistencia(
        $enrollments,
        $courseId,
        static function (int $installerId) use ($conn, $courseId): string {
            avisoExamenControlAsistencia(
                $conn,
                "INSERT INTO maygas_aviso_examen_asistencia (curso_id, instalador_id)
                 VALUES (?, ?) ON DUPLICATE KEY UPDATE curso_id = curso_id",
                $courseId,
                $installerId
            );
            $claimed = avisoExamenControlAsistencia(
                $conn,
                "UPDATE maygas_aviso_examen_asistencia SET estado = 'enviando'
                 WHERE curso_id = ? AND instalador_id = ? AND estado IN ('pendiente', 'fallido')",
                $courseId,
                $installerId
            );
            return $claimed === 1 ? 'adquirido' : avisoExamenEstadoAsistencia($conn, $courseId, $installerId);
        },
        static function (int $installerId, string $state) use ($conn, $courseId): void {
            $updated = avisoExamenControlAsistencia(
                $conn,
                "UPDATE maygas_aviso_examen_asistencia SET estado = ?
                 WHERE curso_id = ? AND instalador_id = ? AND estado = 'enviando'",
                $courseId,
                $installerId,
                $state
            );
            if ($updated !== 1) {
                throw new RuntimeException('No se pudo confirmar el estado del aviso; revisá el historial antes de reintentar.');
            }
        },
        $sendMail
    );
}

function avisoExamenProcesarAsistencia(
    array $enrollments,
    int $courseId,
    callable $claim,
    callable $finish,
    callable $sendMail
): array {
    $result = ['sent' => 0, 'failed' => 0, 'invalid' => 0, 'skipped' => 0, 'pending' => 0];
    $seen = [];
    $invalidInstallers = [];
    $headers = "From: arodriguez@industriassaladillo.com.ar\r\n"
        . "Reply-To: arodriguez@industriassaladillo.com.ar\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    foreach ($enrollments as $enrollment) {
        $installerId = (int) $enrollment['maygas_instalador_id'];
        if ($installerId > 0 && isset($seen[$installerId])) {
            continue;
        }
        [$recipients, $invalid] = avisoExamenPrepararDestinatarios([$enrollment]);
        if ($invalid || !$recipients) {
            if ($installerId > 0) {
                $invalidInstallers[$installerId] = true;
            } else {
                $result['invalid']++;
            }
            continue;
        }
        $seen[$installerId] = true;
        unset($invalidInstallers[$installerId]);

        $claimState = $claim($installerId);
        if ($claimState !== 'adquirido') {
            if ($claimState === 'enviado') {
                $result['skipped']++;
            } elseif (in_array($claimState, ['pendiente', 'enviando', 'fallido'], true)) {
                $result['pending']++;
            } else {
                throw new RuntimeException('El estado del aviso no es válido.');
            }
            continue;
        }
        try {
            $accepted = $sendMail(
                $recipients[0]['email'],
                'examen online Industrias Saladillo disponible',
                'Ya está disponible el examen online en el siguiente https://industriassaladillo.com.ar/certificados/login.php.',
                $headers
            );
        } catch (ValueError $exception) {
            $accepted = false;
        }
        $state = $accepted ? 'enviado' : 'fallido';
        $finish($installerId, $state);
        if ($accepted) {
            $result['sent']++;
        } else {
            $result['failed']++;
            error_log('No se pudo entregar al servidor de correo un aviso automático de examen MAYGAS para el curso ' . $courseId . '.');
        }
    }
    $result['invalid'] += count($invalidInstallers);
    return $result;
}

function avisoExamenConfirmarYEnviar(
    array &$session,
    $token,
    $confirmar,
    string $fingerprint,
    array $recipients,
    string $courseCode,
    int $courseId,
    string $url,
    callable $sendMail
): array {
    $confirmation = $session['aviso_examen_token'] ?? null;
    unset($session['aviso_examen_token']);
    if (
        !is_string($token)
        || !is_array($confirmation)
        || !isset($confirmation['token'], $confirmation['fingerprint'])
        || !is_string($confirmation['token'])
        || !is_string($confirmation['fingerprint'])
        || !hash_equals($confirmation['token'], $token)
        || !hash_equals($confirmation['fingerprint'], $fingerprint)
    ) {
        throw new InvalidArgumentException('La confirmación venció o ya fue utilizada. Volvé a revisar el envío.');
    }
    if ($confirmar !== '1') {
        throw new InvalidArgumentException('Confirmá que querés enviar el aviso a los inscriptos aprobados.');
    }
    if (!avisoExamenUrlConfigurada($url)) {
        throw new InvalidArgumentException('El envío está bloqueado hasta configurar la URL HTTPS real del examen.');
    }
    if (!$recipients) {
        throw new InvalidArgumentException('No hay inscriptos aprobados con correo válido para este curso.');
    }

    $sent = 0;
    $failed = [];
    $headers = "From: arodriguez@industriassaladillo.com.ar\r\n"
        . "Reply-To: arodriguez@industriassaladillo.com.ar\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    foreach ($recipients as $recipient) {
        $body = implode("\r\n", [
            'Hola ' . $recipient['name'] . ':',
            '',
            'Aprobaste el curso teórico MAYGAS ' . $courseCode . ' y podés rendir el examen en línea.',
            'Ingresá al mismo lugar donde descargás tus certificados:',
            $url,
            '',
            'Las instrucciones para rendir el examen se comunicarán próximamente.',
            '',
            'Industrias Saladillo',
        ]);
        try {
            $accepted = $sendMail($recipient['email'], 'Examen en línea - curso MAYGAS', $body, $headers);
        } catch (ValueError $exception) {
            $accepted = false;
        }
        if ($accepted) {
            $sent++;
        } else {
            $failed[] = $recipient['email'];
            error_log('No se pudo entregar al servidor de correo un aviso de examen MAYGAS para el curso ' . $courseId . '.');
        }
    }

    return ['sent' => $sent, 'failed' => $failed];
}
