<?php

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
