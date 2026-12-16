<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Estas pruebas solo se ejecutan desde la terminal.');
}

require_once __DIR__ . '/../admin/php/maygas_examen.php';

function comprobar(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rechaza(callable $action, string $expected): void
{
    try {
        $action();
    } catch (InvalidArgumentException $exception) {
        comprobar(strpos($exception->getMessage(), $expected) !== false, 'Mensaje de rechazo inesperado.');
        return;
    }
    throw new RuntimeException('La operación debería haber sido rechazada.');
}

$tests = [];
$tests['selección de aprobados y datos de contacto'] = static function (): void {
    comprobar(in_array('sqlite', PDO::getAvailableDrivers(), true), 'La prueba requiere la extensión PDO SQLite.');
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE maygas_capacitacion (maygas_instalador_id INTEGER, maygas_instalador_dni INTEGER, maygas_curso TEXT, maygas_curso_calificacion TEXT)');
    $db->exec('CREATE TABLE fusiogas_capacitacion (id INTEGER, dni INTEGER, nombre TEXT, apellido TEXT, mail TEXT)');
    $db->exec("INSERT INTO fusiogas_capacitacion VALUES
        (1, 111, 'Ana', 'Prueba', ' ana@example.test '),
        (2, 222, 'Beto', 'Prueba', 'beto@example.test'),
        (3, 333, 'Ceci', 'Prueba', 'ceci@example.test'),
        (4, 444, 'Dani', 'Prueba', 'correo-invalido')");
    $db->exec("INSERT INTO maygas_capacitacion VALUES
        (1, 111, '42', 'Aprobado'), (1, 111, '42', 'Aprobado'),
        (2, 222, '42', 'Desaprobado'), (3, 333, '43', 'Aprobado'),
        (4, 444, '42', 'Aprobado'), (5, 555, '42', 'Aprobado')");
    $stmt = $db->prepare(AVISO_EXAMEN_CONSULTA_DESTINATARIOS);
    $stmt->execute(['42']);
    [$recipients, $invalid] = avisoExamenPrepararDestinatarios($stmt->fetchAll(PDO::FETCH_ASSOC));
    comprobar($recipients === [['email' => 'ana@example.test', 'name' => 'Ana Prueba']], 'Los destinatarios no corresponden a los aprobados del curso.');
    comprobar($invalid === [444, 555], 'No se informaron los contactos inválidos o inexistentes.');
};

$tests['envío individual y error parcial'] = static function (): void {
    $session = ['aviso_examen_token' => ['token' => 'valido', 'fingerprint' => 'revision']];
    $recipients = [
        ['email' => 'ana@example.test', 'name' => 'Ana Prueba'],
        ['email' => 'beto@example.test', 'name' => 'Beto Prueba'],
        ['email' => 'ceci@example.test', 'name' => 'Ceci Prueba'],
    ];
    $calls = [];
    $fakeMail = static function ($to, $subject, $body, $headers) use (&$calls): bool {
        $calls[] = compact('to', 'subject', 'body', 'headers');
        if ($to === 'ceci@example.test') {
            throw new ValueError('Error simulado');
        }
        return $to !== 'beto@example.test';
    };
    $result = avisoExamenConfirmarYEnviar($session, 'valido', '1', 'revision', $recipients, '42', 1, 'https://staging.example.test/examen', $fakeMail);
    comprobar(count($calls) === 3, 'No se intentó un envío individual por destinatario.');
    comprobar($result === ['sent' => 1, 'failed' => ['beto@example.test', 'ceci@example.test']], 'El resultado parcial no refleja los fallos.');
    comprobar(strpos($calls[0]['body'], 'Ana Prueba') !== false && strpos($calls[0]['body'], 'https://staging.example.test/examen') !== false, 'El mensaje no contiene el nombre y el enlace esperados.');
    comprobar(strpos($calls[0]['body'], 'próximamente') !== false, 'El mensaje no menciona las instrucciones pendientes.');
    comprobar(!isset($session['aviso_examen_token']), 'La confirmación no se consumió.');
};

$tests['enlace ausente o de prueba bloquea el envío'] = static function (): void {
    $recipients = [['email' => 'ana@example.test', 'name' => 'Ana']];
    foreach (['', 'http://example.test', 'https://example.test/xxxx'] as $url) {
        $session = ['aviso_examen_token' => ['token' => 'valido', 'fingerprint' => 'revision']];
        $calls = 0;
        $fakeMail = static function () use (&$calls): bool { $calls++; return true; };
        rechaza(static function () use (&$session, $recipients, $url, $fakeMail): void {
            avisoExamenConfirmarYEnviar($session, 'valido', '1', 'revision', $recipients, '42', 1, $url, $fakeMail);
        }, 'bloqueado');
        comprobar($calls === 0, 'Se intentó enviar con un enlace inválido.');
    }
};

$tests['confirmación inválida o datos modificados bloquean el envío'] = static function (): void {
    $recipients = [['email' => 'ana@example.test', 'name' => 'Ana']];
    foreach ([
        ['incorrecto', '1', 'revision', 'confirmación venció'],
        ['valido', '1', 'otra-revision', 'confirmación venció'],
        ['valido', '', 'revision', 'Confirmá'],
    ] as [$token, $confirm, $fingerprint, $expected]) {
        $session = ['aviso_examen_token' => ['token' => 'valido', 'fingerprint' => 'revision']];
        $calls = 0;
        $fakeMail = static function () use (&$calls): bool { $calls++; return true; };
        rechaza(static function () use (&$session, $token, $confirm, $fingerprint, $recipients, $fakeMail): void {
            avisoExamenConfirmarYEnviar($session, $token, $confirm, $fingerprint, $recipients, '42', 1, 'https://staging.example.test/examen', $fakeMail);
        }, $expected);
        comprobar($calls === 0, 'Se intentó enviar sin una confirmación válida.');
    }
};

$tests['una confirmación no permite reenviar'] = static function (): void {
    $session = ['aviso_examen_token' => ['token' => 'valido', 'fingerprint' => 'revision']];
    $recipients = [['email' => 'ana@example.test', 'name' => 'Ana']];
    $calls = 0;
    $fakeMail = static function () use (&$calls): bool { $calls++; return true; };
    avisoExamenConfirmarYEnviar($session, 'valido', '1', 'revision', $recipients, '42', 1, 'https://staging.example.test/examen', $fakeMail);
    rechaza(static function () use (&$session, $recipients, $fakeMail): void {
        avisoExamenConfirmarYEnviar($session, 'valido', '1', 'revision', $recipients, '42', 1, 'https://staging.example.test/examen', $fakeMail);
    }, 'confirmación venció');
    comprobar($calls === 1, 'La misma confirmación permitió repetir el envío.');
};

$tests['sin destinatarios no se envían correos'] = static function (): void {
    $session = ['aviso_examen_token' => ['token' => 'valido', 'fingerprint' => 'revision']];
    $calls = 0;
    $fakeMail = static function () use (&$calls): bool { $calls++; return true; };
    rechaza(static function () use (&$session, $fakeMail): void {
        avisoExamenConfirmarYEnviar($session, 'valido', '1', 'revision', [], '42', 1, 'https://staging.example.test/examen', $fakeMail);
    }, 'No hay inscriptos');
    comprobar($calls === 0, 'Se intentó enviar sin destinatarios.');
};

$failures = 0;
foreach ($tests as $name => $test) {
    try {
        $test();
        echo "PASS: $name\n";
    } catch (Throwable $exception) {
        $failures++;
        fwrite(STDERR, "FAIL: $name: " . $exception->getMessage() . "\n");
    }
}

exit($failures === 0 ? 0 : 1);
