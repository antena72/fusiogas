<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Estas pruebas solo se ejecutan desde la terminal.');
}

require_once __DIR__ . '/../admin/php/maygas.php';
require_once __DIR__ . '/../admin/php/maygas_qr.php';

class ResultadoReservaUnica extends mysqli_result
{
    private array $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function fetch_assoc(): array|false|null
    {
        return array_shift($this->rows);
    }

    public function fetch_all(int $mode = MYSQLI_NUM): array
    {
        return $this->rows;
    }
}

class ConsultaReservaUnica extends mysqli_stmt
{
    private BaseReservaUnica $db;
    private string $sql;
    private array $params = [];

    public function __construct(BaseReservaUnica $db, string $sql)
    {
        $this->db = $db;
        $this->sql = $sql;
    }

    public function bind_param($types, &...$vars): bool
    {
        $this->params = &$vars;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        $values = array_values($this->params);
        if (str_contains($this->sql, 'UPDATE maygas_reservas_practico r')) {
            foreach ($this->db->reservations as &$reservation) {
                if ($reservation['dni'] === $values[0]
                    && $reservation['course_id'] === $values[1]
                    && $reservation['estado'] === 'confirmada'
                    && (!isset($values[2]) || $reservation['slot_id'] !== $values[2])) {
                    $reservation['estado'] = 'cancelada';
                }
            }
            unset($reservation);
        } elseif (str_contains($this->sql, 'INSERT INTO maygas_reservas_practico')) {
            if ($this->db->failInsert) {
                throw new RuntimeException('Fallo de prueba al crear la reserva.');
            }
            $this->db->reservations[] = [
                'id' => 999, 'dni' => $values[1], 'course_id' => 2,
                'slot_id' => $values[0], 'estado' => 'confirmada', 'pasado' => false,
            ];
        }
        return true;
    }

    public function get_result(): mysqli_result|false
    {
        $values = array_values($this->params);
        if (str_contains($this->sql, 'GET_LOCK(')) {
            return new ResultadoReservaUnica([['obtenido' => 1]]);
        }
        if (str_contains($this->sql, 'FROM maygas_capacitacion')) {
            return new ResultadoReservaUnica([['maygas_curso' => null, 'maygas_fecha_curso' => null]]);
        }
        if (str_contains($this->sql, 'SELECT nombre_curso_maygas, curso_formato')) {
            return new ResultadoReservaUnica([['nombre_curso_maygas' => '42', 'curso_formato' => 'practico']]);
        }
        if (str_contains($this->sql, 'SELECT r.reserva_id, h.horario_curso_id')) {
            $rows = [];
            foreach ($this->db->reservations as $reservation) {
                if ($reservation['dni'] === $values[0] && $reservation['course_id'] !== $values[1]
                    && $reservation['estado'] === 'confirmada' && !$reservation['pasado']) {
                    $rows[] = [
                        'reserva_id' => $reservation['id'],
                        'horario_curso_id' => $reservation['course_id'],
                        'nombre_curso_maygas' => '12',
                        'fecha_curso' => '01/01/2027',
                        'horario_inicio' => '09:00:00',
                        'horario_fin' => '10:00:00',
                        'maygas_espacio_nombre' => 'Espacio de prueba',
                        'maygas_espacio_direccion' => 'Dirección de prueba',
                    ];
                }
            }
            return new ResultadoReservaUnica($rows);
        }
        if (str_contains($this->sql, 'SELECT horario_cupo, horario_inicio')) {
            return new ResultadoReservaUnica([[
                'horario_cupo' => 10, 'horario_inicio' => '10:00:00', 'horario_fin' => '11:00:00',
            ]]);
        }
        if (str_contains($this->sql, 'COUNT(*) AS reservas_confirmadas')) {
            return new ResultadoReservaUnica([['reservas_confirmadas' => 0]]);
        }
        if (str_contains($this->sql, 'SELECT reserva_id')) {
            foreach ($this->db->reservations as $reservation) {
                if ($reservation['slot_id'] === $values[0] && $reservation['dni'] === $values[1]
                    && $reservation['estado'] === 'confirmada') {
                    return new ResultadoReservaUnica([['reserva_id' => $reservation['id']]]);
                }
            }
            return new ResultadoReservaUnica([]);
        }
        throw new RuntimeException('Consulta inesperada: ' . $this->sql);
    }

    public function close(): true
    {
        return true;
    }
}

class BaseReservaUnica extends mysqli
{
    public array $reservations = [
        ['id' => 101, 'dni' => 123, 'course_id' => 1, 'slot_id' => 11, 'estado' => 'confirmada', 'pasado' => false],
        ['id' => 102, 'dni' => 123, 'course_id' => 3, 'slot_id' => 31, 'estado' => 'confirmada', 'pasado' => true],
        ['id' => 103, 'dni' => 456, 'course_id' => 1, 'slot_id' => 11, 'estado' => 'confirmada', 'pasado' => false],
    ];
    public bool $failInsert = false;
    private array $before = [];

    public function __construct()
    {
    }

    public function prepare(string $query): mysqli_stmt|false
    {
        return new ConsultaReservaUnica($this, $query);
    }

    public function begin_transaction(int $flags = 0, ?string $name = null): bool
    {
        $this->before = $this->reservations;
        return true;
    }

    public function rollback(int $flags = 0, ?string $name = null): bool
    {
        $this->reservations = $this->before;
        return true;
    }
}

function verificarReservaUnica(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new BaseReservaUnica();
$otherReservations = maygas_reservas_otros_practicos($db, 123, 2);
verificarReservaUnica(count($otherReservations) === 1, 'Solo la reserva futura del instalador debe requerir confirmación.');
$token = maygas_token_cambio_reserva($otherReservations, 2);
$original = $db->reservations;

foreach ([null, 'confirmación vencida'] as $confirmation) {
    try {
        maygas_sincronizar_reserva($db, 5, 123, 2, '42', 22, null, null, $confirmation);
        throw new RuntimeException('Se aceptó el cambio sin una confirmación válida.');
    } catch (MaygasConfirmacionCambioReserva $exception) {
        verificarReservaUnica($db->reservations === $original, 'El rechazo no debe modificar reservas.');
    }
}
echo "PASS: exigir confirmación de la reserva existente\n";

$db->begin_transaction();
maygas_sincronizar_reserva($db, 5, 123, 2, '42', 22, null, null, $token);
verificarReservaUnica($db->reservations[0]['estado'] === 'cancelada', 'La reserva anterior debe cancelarse.');
verificarReservaUnica($db->reservations[1]['estado'] === 'confirmada', 'La reserva pasada debe conservarse.');
verificarReservaUnica($db->reservations[2]['estado'] === 'confirmada', 'La reserva de otra persona debe conservarse.');
verificarReservaUnica($db->reservations[3]['course_id'] === 2, 'Debe crearse la nueva reserva.');
echo "PASS: cambiar de práctico sin alterar reservas pasadas ni de terceros\n";

$db = new BaseReservaUnica();
$token = maygas_token_cambio_reserva(maygas_reservas_otros_practicos($db, 123, 2), 2);
$db->reservations[0]['id'] = 104;
try {
    maygas_sincronizar_reserva($db, 5, 123, 2, '42', 22, null, null, $token);
    throw new RuntimeException('Se aceptó una confirmación de una reserva anterior.');
} catch (MaygasConfirmacionCambioReserva $exception) {
    verificarReservaUnica($db->reservations[0]['estado'] === 'confirmada', 'La reserva modificada debe conservarse.');
}
echo "PASS: rechazar confirmación cuando cambia la reserva\n";

$db = new BaseReservaUnica();
$db->reservations[0]['estado'] = 'cancelada';
maygas_sincronizar_reserva($db, 5, 123, 2, '42', 22);
verificarReservaUnica($db->reservations[3]['course_id'] === 2, 'Una reserva cancelada o pasada no debe impedir la inscripción.');
echo "PASS: permitir inscripción sin otra reserva futura confirmada\n";

$db = new BaseReservaUnica();
$token = maygas_token_cambio_reserva(maygas_reservas_otros_practicos($db, 123, 2), 2);
$db->begin_transaction();
$db->failInsert = true;
try {
    maygas_sincronizar_reserva($db, 5, 123, 2, '42', 22, null, null, $token);
    throw new RuntimeException('No se produjo el fallo esperado.');
} catch (RuntimeException $exception) {
    verificarReservaUnica($exception->getMessage() === 'Fallo de prueba al crear la reserva.', 'Debe propagarse el fallo de inserción.');
    $db->rollback();
    verificarReservaUnica($db->reservations === $original, 'Un fallo debe permitir revertir la cancelación anterior.');
}
echo "PASS: revertir la cancelación si falla la nueva reserva\n";

class ConsultaEsperaReservaUnica extends ConsultaReservaUnica
{
    private BaseEsperaReservaUnica $db;
    private string $sql;
    private array $params = [];

    public function __construct(BaseEsperaReservaUnica $db, string $sql)
    {
        parent::__construct($db, $sql);
        $this->db = $db;
        $this->sql = $sql;
    }

    public function bind_param($types, &...$vars): bool
    {
        $this->params = &$vars;
        return parent::bind_param($types, ...$vars);
    }

    public function execute(?array $params = null): bool
    {
        if (str_contains($this->sql, 'UPDATE fusiogas_capacitacion SET')) {
            $values = array_values($this->params);
            $this->db->savedDate = $values[16];
            return true;
        }
        if (str_contains($this->sql, 'INSERT INTO maygas_lista_espera_practico')) {
            $this->db->waitlisted = true;
            return true;
        }
        if (str_contains($this->sql, 'maygas_capacitacion')) {
            throw new RuntimeException('La lista de espera no debe cambiar la asignación existente.');
        }
        return parent::execute($params);
    }

    public function get_result(): mysqli_result|false
    {
        if (str_contains($this->sql, 'SELECT id_curso, nombre_curso_maygas')) {
            return new ResultadoReservaUnica([['id_curso' => 2, 'nombre_curso_maygas' => '42']]);
        }
        if (str_contains($this->sql, 'SELECT id, fecha_curso')) {
            return new ResultadoReservaUnica([['id' => 5, 'fecha_curso' => '2027-01-01']]);
        }
        if (str_contains($this->sql, 'SELECT lista_espera_id, lista_espera_aviso_enviado')) {
            return new ResultadoReservaUnica([['lista_espera_id' => 1, 'lista_espera_aviso_enviado' => 1]]);
        }
        return parent::get_result();
    }
}

class BaseEsperaReservaUnica extends BaseReservaUnica
{
    public bool $waitlisted = false;
    public ?string $savedDate = null;

    public function prepare(string $query): mysqli_stmt|false
    {
        return new ConsultaEsperaReservaUnica($this, $query);
    }

    public function commit(int $flags = 0, ?string $name = null): bool
    {
        return true;
    }
}

$db = new BaseEsperaReservaUnica();
$data = [
    'dni' => 123, 'nombre' => 'Nombre', 'apellido' => 'Apellido', 'nacimiento' => null,
    'prefijo_telefono' => '', 'telefono' => '', 'prefijo_celular' => '', 'celular' => '',
    'mail' => '', 'selectlocalidad' => '', 'selectp' => '', 'matriculado' => 'no',
    'matricula' => '', 'categoria' => '', 'cat_otorgada' => '', 'termofusiona' => '',
    'capacitacion' => '',
];
$course = ['id_curso' => 2, 'nombre_curso_maygas' => '42', 'fecha_curso' => '2027-02-01'];
maygas_qr_registrar_lista_espera($db, $data, $course);
verificarReservaUnica($db->waitlisted, 'Debe registrarse la lista de espera.');
verificarReservaUnica($db->savedDate === '2027-01-01', 'La lista de espera debe preservar la fecha del curso reservado.');
verificarReservaUnica($db->reservations === $original, 'La lista de espera debe conservar las reservas anteriores.');
echo "PASS: la lista de espera no modifica una reserva de otro curso\n";

class ConsultaEsperaGeneralPrueba extends mysqli_stmt
{
    private array $params = [];

    public function __construct(private BaseEsperaGeneralPrueba $db)
    {
    }

    public function bind_param($types, &...$vars): bool
    {
        $this->params = &$vars;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        [$id, $dni] = array_values($this->params);
        if (isset($this->db->espera[$dni])) {
            throw new mysqli_sql_exception('DNI duplicado', 1062);
        }
        $this->db->espera[$dni] = $id;
        return true;
    }

    public function close(): true
    {
        return true;
    }
}

class BaseEsperaGeneralPrueba extends mysqli
{
    public array $espera = [];
    public array $reservas = ['reserva existente'];

    public function __construct()
    {
    }

    public function prepare(string $query): mysqli_stmt|false
    {
        verificarReservaUnica(str_contains($query, 'INSERT INTO maygas_lista_espera_general'), 'La espera general no debe modificar otras tablas.');
        return new ConsultaEsperaGeneralPrueba($this);
    }
}

$db = new BaseEsperaGeneralPrueba();
verificarReservaUnica(maygas_agregar_espera_general($db, 5, 123), 'Debe poder ingresar sin un curso asignado.');
verificarReservaUnica(!maygas_agregar_espera_general($db, 5, 123), 'Un DNI duplicado debe informarse sin crear otra entrada.');
verificarReservaUnica($db->espera === [123 => 5] && $db->reservas === ['reserva existente'], 'La espera general no debe modificar reservas.');
try {
    maygas_agregar_espera_general($db, 5, 0);
    throw new RuntimeException('Se aceptó un DNI inválido.');
} catch (InvalidArgumentException $exception) {
    verificarReservaUnica($db->espera === [123 => 5], 'Un DNI inválido no debe crear una entrada.');
}
echo "PASS: espera general sin curso, duplicados ni cambios de reservas\n";
