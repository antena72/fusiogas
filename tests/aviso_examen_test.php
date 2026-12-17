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

class ResultadoAvisoPrueba extends mysqli_result
{
    private array $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function fetch_all(int $mode = MYSQLI_NUM): array
    {
        return $this->rows;
    }
}

class ConsultaAvisoPrueba extends mysqli_stmt
{
    private BaseAvisoPrueba $db;
    private string $sql;

    public function __construct(BaseAvisoPrueba $db, string $sql)
    {
        $this->db = $db;
        $this->sql = $sql;
    }

    public function bind_param($types, &...$vars): bool
    {
        return true;
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function get_result(): mysqli_result|false
    {
        if (str_contains($this->sql, 'LEFT JOIN maygas_examen_curso')) {
            return new ResultadoAvisoPrueba([$this->db->course]);
        }
        if (str_contains($this->sql, 'SELECT COUNT(*) AS total')) {
            return new ResultadoAvisoPrueba([['total' => $this->db->matches]]);
        }
        if ($this->sql === AVISO_EXAMEN_ASISTENCIA_DESTINATARIOS) {
            return new ResultadoAvisoPrueba([]);
        }
        throw new RuntimeException('Consulta inesperada en la prueba de aviso.');
    }

    public function close(): true
    {
        return true;
    }
}

class BaseAvisoPrueba extends mysqli
{
    public array $course = [
        'nombre_curso_maygas' => '42', 'curso_marca' => 'maygas',
        'curso_formato' => 'teorico', 'examen_id' => 7, 'examen_activo' => 'si',
    ];
    public int $matches = 1;

    public function __construct()
    {
    }

    public function prepare(string $query): mysqli_stmt|false
    {
        return new ConsultaAvisoPrueba($this, $query);
    }
}

class ResultadoVinculoPrueba extends mysqli_result
{
    public function __construct(private bool $active)
    {
    }

    public function fetch_assoc(): ?array
    {
        return $this->active ? ['examen_id' => 7] : null;
    }
}

class ConsultaVinculoPrueba extends mysqli_stmt
{
    private array $params = [];

    public function __construct(private BaseVinculoPrueba $db, private string $sql)
    {
    }

    public function bind_param($types, &...$vars): bool
    {
        foreach ($vars as &$value) {
            $this->params[] = &$value;
        }
        return true;
    }

    public function execute(?array $params = null): bool
    {
        if (str_starts_with($this->sql, 'INSERT INTO maygas_examen_curso')) {
            $this->db->links[$this->params[0]] = $this->params[1];
        }
        return true;
    }

    public function get_result(): mysqli_result|false
    {
        return new ResultadoVinculoPrueba(in_array($this->params[0], $this->db->activeExams, true));
    }

    public function close(): true
    {
        return true;
    }
}

class BaseVinculoPrueba extends mysqli
{
    public array $activeExams = [7, 8];
    public array $links = [];

    public function __construct()
    {
    }

    public function prepare(string $query): mysqli_stmt|false
    {
        return new ConsultaVinculoPrueba($this, $query);
    }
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

$tests['aviso automático selecciona solo asistentes del curso'] = static function (): void {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE maygas_capacitacion (maygas_instalador_id INTEGER, maygas_instalador_dni INTEGER, maygas_curso TEXT, maygas_asistio TEXT)');
    $db->exec('CREATE TABLE fusiogas_capacitacion (id INTEGER, dni INTEGER, nombre TEXT, apellido TEXT, mail TEXT)');
    $db->exec("INSERT INTO fusiogas_capacitacion VALUES
        (1, 111, 'Ana', 'Prueba', 'ana@example.test'),
        (2, 222, 'Beto', 'Prueba', 'beto@example.test'),
        (3, 333, 'Ceci', 'Prueba', 'ceci@example.test')");
    $db->exec("INSERT INTO maygas_capacitacion VALUES
        (1, 111, '42', 'on'), (2, 222, '42', 'off'), (3, 333, '43', 'on')");
    $stmt = $db->prepare(AVISO_EXAMEN_ASISTENCIA_DESTINATARIOS);
    $stmt->execute(['42']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    comprobar(count($rows) === 1 && (int) $rows[0]['maygas_instalador_id'] === 1, 'El aviso automático debe incluir solo asistentes del curso.');
};

$tests['aviso automático requiere curso teórico y examen activo'] = static function (): void {
    $db = new BaseAvisoPrueba();
    $calls = 0;
    $send = static function () use (&$calls): bool { $calls++; return true; };
    $db->course['examen_activo'] = 'no';
    rechaza(static function () use ($db, $send): void {
        avisoExamenEnviarPorAsistencia($db, 10, $send);
    }, 'examen activo');
    $db->course['examen_activo'] = 'si';
    $db->course['curso_formato'] = 'practico';
    rechaza(static function () use ($db, $send): void {
        avisoExamenEnviarPorAsistencia($db, 10, $send);
    }, 'teóricos');
    $db->course['curso_formato'] = 'teorico';
    $db->matches = 2;
    rechaza(static function () use ($db, $send): void {
        avisoExamenEnviarPorAsistencia($db, 10, $send);
    }, 'único curso');
    $db->matches = 1;
    $result = avisoExamenEnviarPorAsistencia($db, 10, $send);
    comprobar($result['sent'] === 0 && $calls === 0, 'Sin asistentes elegibles no se deben enviar correos.');
};

$tests['aviso automático evita duplicados y reintenta fallos'] = static function (): void {
    $enrollments = [
        ['maygas_instalador_id' => 1, 'maygas_instalador_dni' => 111, 'nombre' => 'Ana', 'apellido' => 'Prueba', 'mail' => 'invalido'],
        ['maygas_instalador_id' => 1, 'maygas_instalador_dni' => 111, 'nombre' => 'Ana', 'apellido' => 'Prueba', 'mail' => 'ana@example.test'],
        ['maygas_instalador_id' => 1, 'maygas_instalador_dni' => 111, 'nombre' => 'Ana', 'apellido' => 'Prueba', 'mail' => 'ana@example.test'],
        ['maygas_instalador_id' => 2, 'maygas_instalador_dni' => 222, 'nombre' => 'Beto', 'apellido' => 'Prueba', 'mail' => 'beto@example.test'],
        ['maygas_instalador_id' => 3, 'maygas_instalador_dni' => 333, 'nombre' => 'Ceci', 'apellido' => 'Prueba', 'mail' => 'invalido'],
    ];
    $states = [];
    $claim = static function (int $id) use (&$states): string {
        if (isset($states[$id]) && !in_array($states[$id], ['pendiente', 'fallido'], true)) {
            return $states[$id];
        }
        $states[$id] = 'enviando';
        return 'adquirido';
    };
    $finish = static function (int $id, string $state) use (&$states): void {
        $states[$id] = $state;
    };
    $calls = [];
    $failBeto = true;
    $send = static function ($to, $subject, $body, $headers) use (&$calls, &$failBeto): bool {
        $calls[] = compact('to', 'subject', 'body', 'headers');
        return $to !== 'beto@example.test' || !$failBeto;
    };

    $first = avisoExamenProcesarAsistencia($enrollments, 10, $claim, $finish, $send);
    comprobar($first === ['sent' => 1, 'failed' => 1, 'invalid' => 1, 'skipped' => 0, 'pending' => 0], 'El primer envío debe informar aceptados, fallidos y correos inválidos.');
    comprobar(count($calls) === 2, 'Solo se debe intentar un mensaje por instalador válido.');
    comprobar($calls[0]['subject'] === 'examen online Industrias Saladillo disponible', 'El asunto no coincide con lo solicitado.');
    comprobar($calls[0]['body'] === 'Ya está disponible el examen online en el siguiente https://industriassaladillo.com.ar/certificados/login.php.', 'El mensaje no coincide con lo solicitado.');

    $failBeto = false;
    $second = avisoExamenProcesarAsistencia($enrollments, 10, $claim, $finish, $send);
    comprobar($second === ['sent' => 1, 'failed' => 0, 'invalid' => 1, 'skipped' => 1, 'pending' => 0], 'El segundo envío debe reintentar solo el fallo.');
    comprobar(count($calls) === 3 && $calls[2]['to'] === 'beto@example.test', 'No se debe reenviar a quien ya recibió un aviso aceptado.');

    $third = avisoExamenProcesarAsistencia($enrollments, 10, $claim, $finish, $send);
    comprobar($third['sent'] === 0 && $third['skipped'] === 2 && count($calls) === 3, 'Guardar nuevamente no debe duplicar los avisos.');
};

$tests['aviso automático no reintenta un envío con resultado incierto'] = static function (): void {
    $enrollments = [['maygas_instalador_id' => 1, 'maygas_instalador_dni' => 111, 'nombre' => 'Ana', 'apellido' => 'Prueba', 'mail' => 'ana@example.test']];
    $state = null;
    $claim = static function () use (&$state): string {
        if ($state !== null) {
            return $state;
        }
        $state = 'enviando';
        return 'adquirido';
    };
    $finish = static function (): void {
        throw new RuntimeException('Fallo al registrar el resultado');
    };
    $calls = 0;
    $send = static function () use (&$calls): bool { $calls++; return true; };
    try {
        avisoExamenProcesarAsistencia($enrollments, 10, $claim, $finish, $send);
        throw new RuntimeException('No se informó el fallo de registro.');
    } catch (RuntimeException $exception) {
        comprobar($exception->getMessage() === 'Fallo al registrar el resultado', 'Debe informarse el fallo de registro.');
    }
    $result = avisoExamenProcesarAsistencia($enrollments, 10, $claim, $finish, $send);
    comprobar($result['pending'] === 1 && $calls === 1, 'Un envío incierto requiere revisión antes de reintentar.');
};

$tests['ID opcional solo para cursos MAYGAS teóricos'] = static function (): void {
    comprobar(maygas_leer_examen_opcional('maygas', 'teorico', '') === null, 'El examen debe ser opcional.');
    comprobar(maygas_leer_examen_opcional('maygas', 'teorico', ' 7 ') === 7, 'No se reconoció el ID válido.');
    foreach (['0', '-1', '1.5', 'abc', []] as $input) {
        rechaza(static function () use ($input): void {
            maygas_leer_examen_opcional('maygas', 'teorico', $input);
        }, 'ID de examen válido');
    }
    foreach ([['maygas', 'practico'], ['fusiogas', 'teorico']] as [$marca, $formato]) {
        rechaza(static function () use ($marca, $formato): void {
            maygas_leer_examen_opcional($marca, $formato, '7');
        }, 'MAYGAS teóricos');
        comprobar(maygas_leer_examen_opcional($marca, $formato, '') === null, 'Sin ID deben poder crearse otros cursos.');
    }
};

$tests['vincular requiere examen activo y permite reemplazo'] = static function (): void {
    $db = new BaseVinculoPrueba();
    maygas_vincular_examen($db, 10, 7);
    comprobar($db->links === [10 => 7], 'No se vinculó el examen activo.');
    rechaza(static function () use ($db): void {
        maygas_vincular_examen($db, 10, 9);
    }, 'examen activo');
    comprobar($db->links === [10 => 7], 'Un examen inexistente o inactivo no debe modificar el vínculo.');
    maygas_vincular_examen($db, 10, 8);
    comprobar($db->links === [10 => 8], 'No se reemplazó el vínculo.');
};

$tests['estado del examen para aviso de asistencia'] = static function (): void {
    foreach ([
        [['examen_id' => null, 'examen_activo' => null], false],
        [['examen_id' => 7, 'examen_activo' => 'no'], false],
        [['examen_id' => 7, 'examen_activo' => 'si'], true],
    ] as [$course, $expected]) {
        comprobar(avisoExamenCursoTieneExamenActivo($course) === $expected, 'El estado del examen no coincide.');
    }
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
