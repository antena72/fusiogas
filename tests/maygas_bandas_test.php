<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Estas pruebas solo se ejecutan desde la terminal.');
}

require_once __DIR__ . '/../admin/php/maygas.php';
require_once __DIR__ . '/../admin/php/autorizacion.php';

class ResultadoBandasPrueba extends mysqli_result
{
    private $row;

    public function __construct(?array $row)
    {
        $this->row = $row;
    }

    public function fetch_assoc(): array|false|null
    {
        $row = $this->row;
        $this->row = null;
        return $row;
    }
}

class ConsultaBandasPrueba extends mysqli_stmt
{
    private $db;
    private $sql;
    private $params = [];

    public function __construct(BaseBandasPrueba $db, string $sql)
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
        if (str_contains($this->sql, 'INSERT INTO maygas_horarios')) {
            $this->db->inserted[] = array_values($this->params);
        }
        if (str_contains($this->sql, 'SET curso_activo = ?')) {
            $values = array_values($this->params);
            $this->db->course['curso_activo'] = $values[0];
        } elseif (str_contains($this->sql, 'UPDATE fusiogas_cursos')) {
            $values = array_values($this->params);
            foreach (['promotor_curso', 'provincia_curso', 'fecha_curso', 'auditorio_curso', 'curso_tipo'] as $index => $field) {
                $this->db->course[$field] = $values[$index];
            }
            if (str_contains($this->sql, 'curso_formato = ?')) {
                $this->db->course['curso_formato'] = $values[5];
            }
            $this->db->updates++;
        }
        return true;
    }

    public function get_result(): mysqli_result|false
    {
        if (str_contains($this->sql, 'FROM fusiogas_usuarios')) {
            return new ResultadoBandasPrueba($this->db->adminUsername === null ? null : ['usuario_admin' => $this->db->adminUsername]);
        }
        if (str_contains($this->sql, 'information_schema.REFERENTIAL_CONSTRAINTS')) {
            return new ResultadoBandasPrueba($this->db->cascadeConstraint ? ['CONSTRAINT_NAME' => 'cascade_prueba'] : null);
        }
        if (str_contains($this->sql, 'COUNT(DISTINCT inscriptos.dni)')) {
            return new ResultadoBandasPrueba(['total' => $this->db->registrants]);
        }
        if (str_contains($this->sql, 'FROM fusiogas_cursos')) {
            return new ResultadoBandasPrueba($this->db->courseExists ? $this->db->course : null);
        }
        if (str_contains($this->sql, 'FROM maygas_espacios')) {
            return new ResultadoBandasPrueba(['maygas_espacio_id' => 2]);
        }
        if (str_contains($this->sql, 'FROM maygas_horarios h')) {
            return new ResultadoBandasPrueba($this->db->existingSlot);
        }
        throw new RuntimeException('Consulta inesperada en la prueba.');
    }

    public function close(): true
    {
        return true;
    }
}

class BaseBandasPrueba extends mysqli
{
    public $existingSlot = null;
    public $inserted = [];
    public $committed = false;
    public $rolledBack = false;
    public $registrants = 1;
    public $updates = 0;
    public $courseExists = true;
    public $adminUsername = 'admin-prueba';
    public $cascadeConstraint = false;
    public $course = [
        'id_curso' => 1,
        'nombre_curso' => '1',
        'nombre_curso_maygas' => '42',
        'curso_marca' => 'maygas',
        'curso_formato' => 'practico',
        'curso_activo' => 1,
        'promotor_curso' => 'Promotor',
        'provincia_curso' => 'Provincia',
        'fecha_curso' => '01-01-2027',
        'auditorio_curso' => 'Auditorio',
        'curso_tipo' => 'presencial',
    ];
    private $courseBefore;

    public function __construct()
    {
    }

    public function prepare(string $query): mysqli_stmt|false
    {
        return new ConsultaBandasPrueba($this, $query);
    }

    public function begin_transaction(int $flags = 0, ?string $name = null): bool
    {
        $this->courseBefore = $this->course;
        return true;
    }

    public function commit(int $flags = 0, ?string $name = null): bool
    {
        $this->committed = true;
        return true;
    }

    public function rollback(int $flags = 0, ?string $name = null): bool
    {
        $this->rolledBack = true;
        $this->inserted = [];
        $this->course = $this->courseBefore;
        return true;
    }
}

function verificarBandas(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$slot = ['inicio' => '09:00', 'fin' => '10:00', 'cupo' => 10];
$db = new BaseBandasPrueba();
maygas_agregar_franjas_curso_practico($db, 1, 2, [$slot]);
verificarBandas($db->committed && count($db->inserted) === 1, 'Un curso con inscriptos debe permitir agregar una banda.');
echo "PASS: agregar una banda con inscriptos\n";

$db = new BaseBandasPrueba();
$db->begin_transaction();
maygas_agregar_franjas_curso_practico($db, 1, 2, [$slot], false);
verificarBandas(!$db->committed && !$db->rolledBack && count($db->inserted) === 1, 'Las bandas no deben confirmar la transacción del curso.');
$db->rollback();
verificarBandas($db->inserted === [], 'La reversión del curso debe descartar las bandas.');
echo "PASS: guardar bandas en la transacción del curso\n";

$db = new BaseBandasPrueba();
$db->existingSlot = ['horario_id' => 3, 'activo' => 1, 'tiene_reservas' => 0];
$db->begin_transaction();
try {
    maygas_agregar_franjas_curso_practico($db, 1, 2, [$slot], false);
    throw new RuntimeException('Se permitió agregar una banda duplicada.');
} catch (InvalidArgumentException $exception) {
    verificarBandas(!$db->committed && !$db->rolledBack, 'El llamador debe controlar la transacción cuando ocurre un error.');
    $db->rollback();
}
echo "PASS: el llamador revierte un error de bandas\n";

$db = new BaseBandasPrueba();
try {
    maygas_eliminar_franja_curso_practico($db, 1, 3);
    throw new RuntimeException('Se permitió quitar una banda con inscriptos.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && !$db->committed, 'La eliminación rechazada debe revertirse.');
}
echo "PASS: bloquear eliminación con inscriptos\n";

foreach ([
    ['horario_id' => 3, 'activo' => 1, 'tiene_reservas' => 1],
    ['horario_id' => 3, 'activo' => 0, 'tiene_reservas' => 1],
] as $existingSlot) {
    $db = new BaseBandasPrueba();
    $db->existingSlot = $existingSlot;
    try {
        maygas_agregar_franjas_curso_practico($db, 1, 2, [$slot]);
        throw new RuntimeException('Se permitió alterar una banda existente con reservas.');
    } catch (InvalidArgumentException $exception) {
        verificarBandas($db->rolledBack && !$db->committed, 'La operación rechazada debe revertirse.');
    }
}
echo "PASS: proteger bandas existentes con reservas\n";

$_SESSION['curso_practico_csrf'] = 'token-prueba';
$general = [
    'promotor_curso' => 'Promotor',
    'provincia_curso' => 'Provincia',
    'fecha_curso' => '01-01-2027',
    'auditorio_curso' => 'Auditorio',
    'curso_tipo' => 'presencial',
    'curso_formato' => 'practico',
];
$bandas = [
    'agregar_bandas' => '1',
    'csrf_bandas' => 'token-prueba',
    'espacio_id' => '2',
    'horario_inicio' => ['09:00'],
    'horario_fin' => ['10:00'],
    'horario_cupo' => ['10'],
];

$db = new BaseBandasPrueba();
$db->registrants = 0;
verificarBandas(curso_guardar_cambios($db, 1, $general) === 'maygas' && $db->committed && $db->updates === 0, 'Sin cambios debe volver sin actualizar el curso.');
echo "PASS: continuar sin cambios\n";

$db = new BaseBandasPrueba();
$db->registrants = 0;
$cambios = array_replace($general, ['auditorio_curso' => 'Nuevo']);
curso_guardar_cambios($db, 1, array_merge($cambios, $bandas));
verificarBandas($db->committed && $db->course['auditorio_curso'] === 'Nuevo' && count($db->inserted) === 1, 'Deben guardarse el curso y la banda juntos.');
echo "PASS: guardar datos y bandas juntos\n";

$db = new BaseBandasPrueba();
curso_guardar_cambios($db, 1, array_merge(['fecha_curso' => '01-01-2027'], $bandas));
verificarBandas($db->committed && $db->updates === 0 && count($db->inserted) === 1, 'Con inscriptos debe agregar la banda sin cambiar datos generales.');
echo "PASS: guardar banda con datos generales bloqueados\n";

$db = new BaseBandasPrueba();
$db->registrants = 0;
$db->existingSlot = ['horario_id' => 3, 'activo' => 1, 'tiene_reservas' => 0];
try {
    curso_guardar_cambios($db, 1, array_merge($cambios, $bandas));
    throw new RuntimeException('Se permitió guardar una banda duplicada.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && !$db->committed && $db->course['auditorio_curso'] === 'Auditorio', 'Un error de bandas debe revertir los datos generales.');
}
echo "PASS: revertir todo cuando falla una banda\n";

$db = new BaseBandasPrueba();
try {
    curso_guardar_cambios($db, 1, $cambios);
    throw new RuntimeException('Se permitió modificar datos generales con inscriptos.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && $db->updates === 0, 'La edición general debe rechazarse si hay inscriptos.');
}
echo "PASS: rechazar cambios generales con inscriptos\n";

$db = new BaseBandasPrueba();
curso_establecer_estado($db, 1, 0);
verificarBandas($db->committed && curso_obtener_estado($db, 1) === 0, 'Un curso con inscriptos debe poder desactivarse.');
curso_establecer_estado($db, 1, 1);
verificarBandas(curso_obtener_estado($db, 1) === 1, 'El curso debe poder volver a activarse.');
echo "PASS: activar y desactivar un curso con inscriptos\n";

$db = new BaseBandasPrueba();
try {
    curso_establecer_estado($db, 1, 2);
    throw new RuntimeException('Se aceptó un estado de curso inválido.');
} catch (InvalidArgumentException $exception) {
    verificarBandas(!$db->committed && $db->course['curso_activo'] === 1, 'Un estado inválido no debe cambiar el curso.');
}

$db = new BaseBandasPrueba();
$db->courseExists = false;
try {
    curso_establecer_estado($db, 99, 0);
    throw new RuntimeException('Se aceptó un curso inexistente.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && !$db->committed, 'El curso inexistente debe rechazar y revertir el cambio.');
}
echo "PASS: rechazar estado inválido o curso inexistente\n";

$db = new BaseBandasPrueba();
verificarBandas(usuario_es_administrador($db, ['s_admin_id' => 1, 's_username' => 'admin-prueba']), 'La sesión de administrador válida debe poder borrar.');
verificarBandas(!usuario_es_administrador($db, ['s_username' => 'admin-prueba']), 'Una sesión de promotor no debe heredar permisos por coincidir el nombre.');
verificarBandas(!usuario_es_administrador($db, ['s_admin_id' => 1, 's_username' => 'otro']), 'El usuario de la sesión debe coincidir con el administrador.');
$db->adminUsername = null;
verificarBandas(!usuario_es_administrador($db, ['s_admin_id' => 1, 's_username' => 'admin-prueba']), 'Una cuenta de administrador eliminada no debe conservar permisos.');
echo "PASS: verificar permisos de administrador\n";

$_SESSION['curso_eliminar_confirmaciones'] = [];
$primeraConfirmacion = curso_crear_confirmacion_eliminar(1, 1);
$segundaConfirmacion = curso_crear_confirmacion_eliminar(1, 1);
$otroCurso = curso_crear_confirmacion_eliminar(2, 0);
verificarBandas(!curso_consumir_confirmacion_eliminar($primeraConfirmacion, 1, 0), 'No se debe aceptar una cantidad distinta.');
verificarBandas(!curso_consumir_confirmacion_eliminar($primeraConfirmacion, 2, 1), 'No se debe aceptar otro curso.');
verificarBandas(curso_consumir_confirmacion_eliminar($primeraConfirmacion, 1, 1), 'Abrir otra ficha no debe invalidar la primera confirmación.');
verificarBandas(!curso_consumir_confirmacion_eliminar($primeraConfirmacion, 1, 1), 'Una confirmación ya utilizada no debe reutilizarse.');
verificarBandas(curso_consumir_confirmacion_eliminar($segundaConfirmacion, 1, 1), 'Cada ficha debe conservar su confirmación independiente.');
verificarBandas(curso_consumir_confirmacion_eliminar($otroCurso, 2, 0), 'La confirmación de otro curso debe seguir siendo válida.');
echo "PASS: confirmaciones independientes y de un solo uso\n";

$db = new BaseBandasPrueba();
try {
    curso_eliminar_confirmado($db, 1, 0);
    throw new RuntimeException('Se permitió borrar sin confirmar la nueva cantidad de inscriptos.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && !$db->committed, 'El cambio de inscriptos debe cancelar la eliminación.');
}
echo "PASS: volver a pedir confirmación si cambian los inscriptos\n";

$db = new BaseBandasPrueba();
$db->cascadeConstraint = true;
try {
    curso_eliminar_confirmado($db, 1, 1);
    throw new RuntimeException('Se permitió un borrado con eliminación en cascada.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && !$db->committed, 'Las relaciones en cascada deben impedir la eliminación.');
}
echo "PASS: proteger registros ante eliminación en cascada\n";

foreach ([[0, 0], [1, -1]] as [$courseId, $count]) {
    $db = new BaseBandasPrueba();
    try {
        curso_eliminar_confirmado($db, $courseId, $count);
        throw new RuntimeException('Se aceptaron datos de eliminación inválidos.');
    } catch (InvalidArgumentException $exception) {
        verificarBandas(!$db->committed, 'Los datos inválidos no deben eliminar cursos.');
    }
}
$db = new BaseBandasPrueba();
$db->courseExists = false;
try {
    curso_eliminar_confirmado($db, 1, 0);
    throw new RuntimeException('Se permitió borrar un curso inexistente.');
} catch (InvalidArgumentException $exception) {
    verificarBandas($db->rolledBack && !$db->committed, 'Un curso inexistente debe cancelar la transacción.');
}
echo "PASS: rechazar eliminación inválida o curso inexistente\n";
