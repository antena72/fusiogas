<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Estas pruebas solo se ejecutan desde la terminal.');
}

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    throw new RuntimeException('La prueba requiere la extensión PDO SQLite.');
}

class ResultadoListaEsperaPrueba
{
    public int $num_rows;
    private int $posicion = 0;

    public function __construct(private array $filas)
    {
        $this->num_rows = count($filas);
    }

    public function fetch_assoc(): ?array
    {
        return $this->filas[$this->posicion++] ?? null;
    }
}

class ConexionListaEsperaPrueba
{
    public function __construct(private PDO $db)
    {
    }

    public function query(string $sql): ResultadoListaEsperaPrueba
    {
        try {
            return new ResultadoListaEsperaPrueba($this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new RuntimeException($exception->getMessage(), 0, $exception);
        }
    }

    public function close(): void
    {
    }
}

function comprobarListaEspera(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function number_pad($numero, $digitos)
{
    return str_pad((string) (int) $numero, $digitos, '0', STR_PAD_LEFT);
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->sqliteCreateFunction('DATE_FORMAT', static function ($fecha, $formato) {
    if ($fecha === null) {
        return null;
    }
    $formatos = ['%d/%m/%Y %H:%i' => 'd/m/Y H:i', '%d/%m/%Y' => 'd/m/Y', '%y' => 'y'];
    return (new DateTimeImmutable($fecha))->format($formatos[$formato]);
}, 2);
$db->exec('CREATE TABLE maygas_lista_espera_practico (
    lista_espera_id INTEGER PRIMARY KEY, lista_espera_curso_id INTEGER,
    lista_espera_instalador_id INTEGER, lista_espera_instalador_dni INTEGER, lista_espera_alta TEXT
)');
$db->exec('CREATE TABLE maygas_lista_espera_general (
    lista_espera_id INTEGER PRIMARY KEY, lista_espera_instalador_id INTEGER,
    lista_espera_instalador_dni INTEGER, lista_espera_alta TEXT
)');
$db->exec('CREATE TABLE fusiogas_capacitacion (id INTEGER PRIMARY KEY, apellido TEXT, nombre TEXT)');
$db->exec('CREATE TABLE fusiogas_cursos (id_curso INTEGER PRIMARY KEY, nombre_curso_maygas INTEGER, fecha_curso TEXT)');
$db->exec("INSERT INTO fusiogas_capacitacion VALUES (41, 'O''Connor <prueba>', 'Ana')");
$db->exec("INSERT INTO fusiogas_cursos VALUES (10, 7, '2026-03-21'), (11, 8, '2026-04-21')");
$db->exec("INSERT INTO maygas_lista_espera_practico VALUES
    (1, 10, 41, 123, '2026-03-01 11:30:00'),
    (2, 11, 41, 123, '2026-03-02 12:00:00'),
    (3, 99, 999, 456, '2026-03-03 13:00:00')");
$db->exec("INSERT INTO maygas_lista_espera_general VALUES (1, 41, 123, '2026-03-04 14:00:00')");

$directorio = sys_get_temp_dir() . '/fusiogas-lista-espera-' . bin2hex(random_bytes(6));
if (!mkdir($directorio)) {
    throw new RuntimeException('No se pudo crear el directorio de prueba.');
}
$archivos = ['inscriptos_lista_espera.php', 'inc_login_tope.php', 'datos.php', 'inc_head.php', 'inc_header.php'];

try {
    if (!copy(__DIR__ . '/../admin/inscriptos_lista_espera.php', $directorio . '/inscriptos_lista_espera.php')) {
        throw new RuntimeException('No se pudo copiar la página para la prueba.');
    }
    foreach (array_slice($archivos, 1) as $archivo) {
        if (file_put_contents($directorio . '/' . $archivo, '<?php') === false) {
            throw new RuntimeException('No se pudieron crear las dependencias de prueba.');
        }
    }
    $renderizar = static function () use ($directorio, $db): string {
        $conn = new ConexionListaEsperaPrueba($db);
        ob_start();
        include $directorio . '/inscriptos_lista_espera.php';
        return ob_get_clean();
    };

    $html = $renderizar();
    comprobarListaEspera(substr_count($html, 'href="inscripto_ficha.php?id=41"') === 3, 'Cada inscripción en espera debe conservar el enlace a la ficha correcta.');
    comprobarListaEspera(str_contains($html, 'O&#039;Connor &lt;prueba&gt;'), 'El apellido debe mostrarse escapado.');
    comprobarListaEspera(str_contains($html, '26-0007') && str_contains($html, '26-0008'), 'Faltan datos de los cursos en espera.');
    comprobarListaEspera(str_contains($html, '01/03/2026 11:30'), 'Falta la fecha de ingreso a la lista.');
    comprobarListaEspera(str_contains($html, 'Ficha no disponible (ID 999)') && str_contains($html, 'Curso no disponible (ID 99)'), 'No deben omitirse las referencias faltantes.');
    comprobarListaEspera(str_contains($html, 'Sin curso asignado'), 'Falta la inscripción en espera general.');
    comprobarListaEspera(str_contains($html, 'table table-striped table-hover'), 'Falta el estilo del listado.');

    $db->exec('DELETE FROM maygas_lista_espera_practico');
    $db->exec('DELETE FROM maygas_lista_espera_general');
    $html = $renderizar();
    comprobarListaEspera(str_contains($html, 'No hay inscriptos en lista de espera.'), 'Falta el mensaje para la lista vacía.');

    $db->exec('DROP TABLE maygas_lista_espera_practico');
    $html = $renderizar();
    comprobarListaEspera(str_contains($html, 'No se pudo cargar la lista de espera.') && !str_contains($html, 'No hay inscriptos en lista de espera.'), 'Un error de consulta no debe mostrarse como lista vacía.');
    echo "PASS: listado, enlaces, referencias faltantes, lista vacía y error de consulta\n";
} finally {
    foreach ($archivos as $archivo) {
        if (is_file($directorio . '/' . $archivo)) {
            unlink($directorio . '/' . $archivo);
        }
    }
    rmdir($directorio);
}
