<?php
$servername = "localhost";
$username = "indus3";
$password = "?M+#rb_@*0!6";
$dbname = "indus3";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/* change character set to utf8 */
if (!$conn->set_charset("utf8")) {
    printf("Error loading character set utf8: %s\n", $conn->error);
}

//funciones para mostrar el titulo para cada marca en asistencia para promotores
function crearTituloAsistencia($curso, $marca, $promotor, $fechaPicker, $tipoCurso, $formatoCurso = '')
{
    $fecha = explode("/", $fechaPicker);
    if (count($fecha) !== 3) {
        return "<h5>INSCRIPTOS AL CURSO " . $curso . " </h5>";
    }

    $fechaCurso = $fecha[1] . "-" . $fecha[0] . "-" . $fecha[2];
    $tipo = $tipoCurso !== null && $tipoCurso !== ''
        ? " <br>TIPO: " . strtoupper($tipoCurso)
        : '';
    $formato = $formatoCurso !== null && $formatoCurso !== ''
        ? " <br>FORMATO: " . strtoupper($formatoCurso)
        : '';
    return "<h5>FECHA " . $fechaCurso . "  <br>NRO IRAM " . substr($fechaCurso, -2) . "-0" . $curso
        . " <br>ORADOR: " . strtoupper($promotor) . " <br>MARCA: " . strtoupper($marca) . $tipo . $formato . " </h5>";
}

function obtenerDatosCursoAsistencia($conn, $curso, $marca)
{
    if ($marca === 'f' || $marca === 'fusiogas') {
        $columnaCurso = 'nombre_curso';
    } elseif ($marca === 'm' || $marca === 'maygas') {
        $columnaCurso = 'nombre_curso_maygas';
    } else {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT id_curso, nombre_curso, nombre_curso_maygas, promotor_curso, fecha_curso, curso_marca, curso_tipo, curso_formato
            FROM fusiogas_cursos
            WHERE $columnaCurso = ?
            LIMIT 1"
    );
    if (!$stmt) {
        die('No se pudieron cargar los datos del curso.');
    }

    $stmt->bind_param('s', $curso);
    if (!$stmt->execute()) {
        die('No se pudieron cargar los datos del curso.');
    }

    $resultado = $stmt->get_result();
    if ($resultado === false) {
        die('No se pudieron cargar los datos del curso.');
    }
    $filaCurso = $resultado->fetch_assoc();
    $stmt->close();

    if (!$filaCurso) {
        return null;
    }

    return [
        'id_curso' => (int) $filaCurso['id_curso'],
        'curso' => $filaCurso['curso_marca'] === 'fusiogas'
            ? $filaCurso['nombre_curso']
            : $filaCurso['nombre_curso_maygas'],
        'marca' => $filaCurso['curso_marca'],
        'promotor' => $filaCurso['promotor_curso'],
        'fecha' => $filaCurso['fecha_curso'],
        'tipo' => $filaCurso['curso_tipo'],
        'formato' => $filaCurso['curso_formato']
    ];
}

//inserta curso en bbdd "cursos" para duplicar creado por administrador de Fusiogas / Maygas
function duplicarCurso($conn, $nombre, $marca, $forma, $promotor, $fecha, $provincia = 'no', $activo = 'no')
{
    $provincia_new = str_replace("-", " ", $provincia);
    $tituloCurso = $marca . '-' . $nombre . ' del curso duplicado desde Módulo de Fusiogas/Maygas';
    $tituloProvisorio = 'Capacitación ' . $marca . ' ' . $provincia_new;

    $sql = "INSERT INTO cursos SET
        curso_nombre = '$tituloProvisorio',
        curso_marca = '$marca',
         curso_forma = '$forma',
         curso_orador = '$promotor',
         curso_fecha = '$fecha',
         curso_activo = '$activo',
         curso_observaciones = '$tituloCurso',
         curso_usuario = 'admin',
         curso_provincia = '$provincia'
        ";

    if ($conn->query($sql) === TRUE) {
        echo "Curso duplicado con éxito.";
    } else {
        echo "Error al duplicar el curso: " . $conn->error;
    }
}

function buscaUltimoCursoMarca($marca, $conn)
{
    $rs = "SELECT id_curso, 
		MAX(nombre_curso) AS nombre_curso,
		MAX(nombre_curso_maygas) AS nombre_curso_maygas,
		curso_marca
		FROM fusiogas_cursos
		WHERE curso_marca LIKE '$marca'
		GROUP BY '$marca'
		LIMIT 1 ";

    $result_rs = $conn->query($rs);

    if ($result_rs->num_rows > 0) {
        $row = $result_rs->fetch_assoc();
        $nombre_curso = intval($row['nombre_curso']);
        $nombre_curso_maygas = intval($row['nombre_curso_maygas']);
        $nombre_curso++;
        $nombre_curso_maygas++;
    }

    if ($marca == 'fusiogas') {
        return $nombre_curso ?? null;
    } else {
        return $nombre_curso_maygas ?? null;
    }
}
//CURDATE
function curdate()
{
    return date('Y-m-d');
}

//PDF caracteres latinos
function caracteresLatinos($word)
{
    $word = str_replace("@", "%40", $word);
    $word = str_replace("`", "%60", $word);
    $word = str_replace("¢", "%A2", $word);
    $word = str_replace("£", "%A3", $word);
    $word = str_replace("¥", "%A5", $word);
    $word = str_replace("|", "%A6", $word);
    $word = str_replace("«", "%AB", $word);
    $word = str_replace("¬", "%AC", $word);
    $word = str_replace("¯", "%AD", $word);
    $word = str_replace("º", "%B0", $word);
    $word = str_replace("±", "%B1", $word);
    $word = str_replace("ª", "%B2", $word);
    $word = str_replace("µ", "%B5", $word);
    $word = str_replace("»", "%BB", $word);
    $word = str_replace("¼", "%BC", $word);
    $word = str_replace("½", "%BD", $word);
    $word = str_replace("¿", "%BF", $word);
    $word = str_replace("À", "%C0", $word);
    $word = str_replace("Á", "%C1", $word);
    $word = str_replace("Â", "%C2", $word);
    $word = str_replace("Ã", "%C3", $word);
    $word = str_replace("Ä", "%C4", $word);
    $word = str_replace("Å", "%C5", $word);
    $word = str_replace("Æ", "%C6", $word);
    $word = str_replace("Ç", "%C7", $word);
    $word = str_replace("È", "%C8", $word);
    $word = str_replace("É", "%C9", $word);
    $word = str_replace("Ê", "%CA", $word);
    $word = str_replace("Ë", "%CB", $word);
    $word = str_replace("Ì", "%CC", $word);
    $word = str_replace("Í", "%CD", $word);
    $word = str_replace("Î", "%CE", $word);
    $word = str_replace("Ï", "%CF", $word);
    $word = str_replace("Ð", "%D0", $word);
    $word = str_replace("Ñ", "%D1", $word);
    $word = str_replace("Ò", "%D2", $word);
    $word = str_replace("Ó", "%D3", $word);
    $word = str_replace("Ô", "%D4", $word);
    $word = str_replace("Õ", "%D5", $word);
    $word = str_replace("Ö", "%D6", $word);
    $word = str_replace("Ø", "%D8", $word);
    $word = str_replace("Ù", "%D9", $word);
    $word = str_replace("Ú", "%DA", $word);
    $word = str_replace("Û", "%DB", $word);
    $word = str_replace("Ü", "%DC", $word);
    $word = str_replace("Ý", "%DD", $word);
    $word = str_replace("Þ", "%DE", $word);
    $word = str_replace("ß", "%DF", $word);
    $word = str_replace("à", "%E0", $word);
    $word = str_replace("á", "%E1", $word);
    $word = str_replace("â", "%E2", $word);
    $word = str_replace("ã", "%E3", $word);
    $word = str_replace("ä", "%E4", $word);
    $word = str_replace("å", "%E5", $word);
    $word = str_replace("æ", "%E6", $word);
    $word = str_replace("ç", "%E7", $word);
    $word = str_replace("è", "%E8", $word);
    $word = str_replace("é", "%E9", $word);
    $word = str_replace("ê", "%EA", $word);
    $word = str_replace("ë", "%EB", $word);
    $word = str_replace("ì", "%EC", $word);
    $word = str_replace("í", "%ED", $word);
    $word = str_replace("î", "%EE", $word);
    $word = str_replace("ï", "%EF", $word);
    $word = str_replace("ð", "%F0", $word);
    $word = str_replace("ñ", "%F1", $word);
    $word = str_replace("ò", "%F2", $word);
    $word = str_replace("ó", "%F3", $word);
    $word = str_replace("ô", "%F4", $word);
    $word = str_replace("õ", "%F5", $word);
    $word = str_replace("ö", "%F6", $word);
    $word = str_replace("÷", "%F7", $word);
    $word = str_replace("ø", "%F8", $word);
    $word = str_replace("ù", "%F9", $word);
    $word = str_replace("ú", "%FA", $word);
    $word = str_replace("û", "%FB", $word);
    $word = str_replace("ü", "%FC", $word);
    $word = str_replace("ý", "%FD", $word);
    $word = str_replace("þ", "%FE", $word);
    $word = str_replace("ÿ", "%FF", $word);
    return $word;
}
//Fusiogas
function buscarDatosCursoFusiogas($conn, $id)
{
    $fusiogas[] = array();
    $query = "SELECT
            i.id,
            LOWER(i.nombre) AS nombre,
            UPPER(i.apellido) AS apellido,
            i.dni,
            DATE_FORMAT(i.nacimiento,'%d-%m-%Y') AS nacimiento, 
            i.foto,
            DATE_FORMAT(i.fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
            i.prefijo_telefono,
            i.telefono,
            i.prefijo_celular,
            i.celular,
            LOWER(i.mail) AS mail,
            i.matriculado,
            i.matricula,
            i.categoria,
            i.cat_otorgada,
            i.capacitacion,
            i.termofusiona,
            i.calle,
            i.nro,
            i.lote,
            i.piso,
            i.departamento,
            i.localidad,
            i.cp,
            i.provincia,
            i.asistio,
            i.fecha_curso,
            
            i.curso,
            i.orden,
            i.contacto_alta,
            i.contacto_credencial,
            i.observaciones,
            i.contacto_forma,
            i.contacto_fecha, 
            i.contacto_estado,
            i.contacto_modificado,
            i.cupon,
            i.cupon_comercio,
            i.curso_calificacion,
            i.contacto_credencial_imp,
            c.id_curso,
            c.nombre_curso,
            DATE_FORMAT(c.fecha_curso,'%y-') AS ano_curso, 
            c.promotor_curso,
            c.provincia_curso,
            c.auditorio_curso

            FROM fusiogas_capacitacion i
              LEFT JOIN fusiogas_cursos c
              ON i.curso = c.nombre_curso
              AND c.curso_marca = 'fusiogas'
            WHERE id = $id ";
    $result_query = $conn->query($query);

    if ($result_query->num_rows > 0) {
        $row = $result_query->fetch_assoc();

        $fusiogas = [
            'nombre' => $row['nombre'],
            'apellido' => $row['apellido'],
            'dni' => $row['dni'],
            'id' => $row['id'],
            'orden' => $row['orden'],
            'nacimiento' => $row['nacimiento'],
            'foto' => $row['foto'],
            'celular' => $row['celular'],
            'prefijo_telefono' => $row['prefijo_telefono'],
            'telefono' => $row['telefono'],
            'mail' => $row['mail'],
            'calle' => $row['calle'],
            'nro' => $row['nro'],
            'lote' => $row['lote'],
            'piso' => $row['piso'],
            'departamento' => $row['departamento'],
            'localidad' => $row['localidad'],
            'cp' => $row['cp'],
            'provincia' => $row['provincia'],
            'fecha_inscripcion' => $row['fecha_inscripcion'],
            'instalador_id' => $row['instalador_id'],
            'instalador_dni' => $row['instalador_dni'],
            'matriculado' => $row['matriculado'],
            'matricula' => $row['matricula'],
            'categoria' => $row['categoria'],
            'cat_otorgada' => $row['cat_otorgada'],
            'asistio' => $row['asistio'],
            'ano_curso' => $row['ano_curso'],
            'fecha_curso' => $row['fecha_curso'],
            'nombre_curso' => $row['nombre_curso'],
            'provincia_curso' => $row['provincia_curso'],
            'auditorio_curso' => $row['auditorio_curso'],
            'promotor_curso' => $row['promotor_curso'],
            'curso' => $row['curso'],
            'curso_calificacion' => $row['curso_calificacion'],
            'contacto_forma' => $row['contacto_forma'],
            'contacto_fecha' => $row['contacto_fecha'],
            'contacto_estado' => $row['contacto_estado'],
            'contacto_alta' => $row['contacto_alta'],
            'contacto_modificado' => $row['contacto_modificado'],
            'cupon' => $row['cupon'],
            'cupon_comercio' => $row['cupon_comercio']
        ];

        return $fusiogas;
    }
}

function buscarDatosCursoFusiogasMini($conn, $id)
{
    $fusiogas_mini[] = array();
    $query = "SELECT
            i.id,
            LOWER(i.nombre) AS nombre,
            UPPER(i.apellido) AS apellido,
            i.dni,
            DATE_FORMAT(i.nacimiento,'%d-%m-%Y') AS nacimiento, 
            i.foto,
            DATE_FORMAT(i.fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
            i.prefijo_telefono,
            i.telefono,
            i.prefijo_celular,
            i.celular,
            LOWER(i.mail) AS mail,
            i.matriculado,
            i.matricula,
            i.categoria,
            i.cat_otorgada,
            i.capacitacion,
            i.termofusiona,
            i.calle,
            i.nro,
            i.lote,
            i.piso,
            i.departamento,
            i.localidad,
            i.cp,
            i.provincia,
            i.asistio,
            i.fecha_curso,
            i.curso,
            i.orden,
            i.contacto_alta,
            i.contacto_credencial,
            i.observaciones

            FROM fusiogas_capacitacion i

            WHERE id = $id ";
    $result_query = $conn->query($query);

    if ($result_query->num_rows > 0) {
        $row = $result_query->fetch_assoc();

        $fusiogas_mini = [
            'nombre' => $row['nombre'],
            'apellido' => $row['apellido'],
            'dni' => $row['dni'],
            'id' => $row['id'],
            'celular' => $row['celular'],
        ];

        return $fusiogas_mini;
    }
}

//MAYGAS
function buscaDniInstaladorMaygas($id, $conn)
{
    $existe = 'no';
    $rs = "SELECT * FROM maygas_capacitacion WHERE maygas_instalador_id = '$id' ";
    $result = $conn->query($rs);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (empty($row['id'])) {
            $existe = 'si';
        }
    }
    return $existe;
}

function buscarDatosCursoMaygas($conn, $id)
{
    $maygas[] = array();
    $query = "SELECT
                            m.maygas_id,
                            m.maygas_instalador_id,
                            
                            m.maygas_asistio,
                            m.maygas_fecha_curso,
                            m.maygas_curso,
                            m.maygas_curso_calificacion,
                            m.maygas_contacto_forma,
                            m.maygas_contacto_fecha,
                            m.maygas_contacto_estado,
                            m.maygas_contacto_alta,
                            m.maygas_contacto_modificado,
                            m.maygas_cupon,
                            m.maygas_cupon_comercio,
                            m.maygas_observaciones,
                                                                            
                            i.id,
                            i.dni,
                            i.nombre,
                            i.apellido,
                            DATE_FORMAT(i.nacimiento,'%d-%m-%Y') AS nacimiento, 
                            i.foto,
                            DATE_FORMAT(i.fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
                            i.prefijo_telefono,
                            i.telefono,
                            i.prefijo_celular,
                            i.celular,
                            LOWER(i.mail) AS mail,

                           	c.id_curso,
		                    c.nombre_curso_maygas,
                           	c.fecha_curso AS fecha_curso_iram,
		                    c.promotor_curso,
		                    c.provincia_curso,
		                    c.auditorio_curso,
                            c.curso_marca,
                            c.curso_tipo,
		                    c.curso_formato,
                            DATE_FORMAT(c.fecha_curso, '%y') AS curso_ano

                        FROM fusiogas_capacitacion i

                        INNER JOIN maygas_capacitacion m
                            ON m.maygas_instalador_dni = i.dni
                            
                        LEFT JOIN fusiogas_cursos c
                            ON m.maygas_curso = c.nombre_curso_maygas
                            AND c.curso_marca = 'maygas'

                        WHERE i.id = $id
                        ";
    $result_query = $conn->query($query);
    //   m.maygas_instalador_id,
    //   m.maygas_instalador_dni,
    if ($result_query->num_rows > 0) {
        $row = $result_query->fetch_assoc();

        $maygas = [
            'nombre' => $row['nombre'],
            'apellido' => $row['apellido'],
            'nacimiento' => $row['nacimiento'],
            'foto' => $row['foto'],
            'fecha_inscripcion' => $row['fecha_inscripcion'],
            'prefijo_telefono' => $row['prefijo_telefono'],
            'telefono' => $row['telefono'],
            'prefijo_celular' => $row['prefijo_celular'],
            'celular' => $row['celular'],
            'mail' => $row['mail'],
            'dni' => $row['dni'],
            'id' => $row['id'],
            // 'instalador_id' => $row['id'],
            // 'instalador_dni' => $row['dni'],
            'maygas_id' => $row['maygas_id'],
            'asistio' => $row['maygas_asistio'],
            'fecha_curso' => $row['maygas_fecha_curso'],
            'curso' => $row['maygas_curso'],
            'curso_calificacion' => $row['maygas_curso_calificacion'],
            'contacto_forma' => $row['maygas_contacto_forma'],
            'contacto_fecha' => $row['maygas_contacto_fecha'],
            'contacto_estado' => $row['maygas_contacto_estado'],
            'contacto_alta' => $row['maygas_contacto_alta'],
            'contacto_modificado' => $row['maygas_contacto_modificado'],
            'cupon' => $row['maygas_cupon'],
            'cupon_comercio' => $row['maygas_cupon_comercio'],

            'id_curso' => $row['id_curso'],
            'curso_tipo' => $row['curso_tipo'],
            'curso_formato' => $row['curso_formato'],
            'nombre_curso' => $row['nombre_curso_maygas'],
            'nombre_curso_maygas' => $row['nombre_curso_maygas'],
            'fecha_curso_iram' => $row['fecha_curso_iram'],
            'promotor_curso' => $row['promotor_curso'],
            'provincia_curso' => $row['provincia_curso'],
            'auditorio_curso' => $row['auditorio_curso'],
            'curso_marca' => $row['curso_marca'],
            'curso_ano' => $row['curso_ano'],
            'observaciones' => $row['maygas_observaciones']
        ];
    } else {
        $maygas = [
            'error' => 'No se encontraron datos de capacitación Maygas para este instalador.'
        ];
    }

    if ($conn->query($query) != TRUE) {
        $error =  "Error: " . $query . "<br>" . $conn->error;
        $maygas['error_detail'] = $error;
    }

    return $maygas;
}
//todos los asistentes a curso Maygas
// function buscarDatosCursoMaygas($conn, $id)
// {
//     $maygas[] = array();
//     $query = "SELECT
//                             m.maygas_id,
//                             m.maygas_instalador_id,

//                             m.maygas_asistio,
//                             m.maygas_fecha_curso,
//                             m.maygas_curso,
//                             m.maygas_curso_calificacion,
//                             m.maygas_contacto_forma,
//                             m.maygas_contacto_fecha,
//                             m.maygas_contacto_estado,
//                             m.maygas_contacto_alta,
//                             m.maygas_contacto_modificado,
//                             m.maygas_cupon,
//                             m.maygas_cupon_comercio,
//                             m.maygas_observaciones,

//                             i.id,
//                             i.dni,
//                             i.nombre,
//                             i.apellido,
//                             DATE_FORMAT(i.nacimiento,'%d-%m-%Y') AS nacimiento, 
//                             i.foto,
//                             DATE_FORMAT(i.fecha_inscripcion,'%d-%m-%Y') AS fecha_inscripcion,
//                             i.prefijo_telefono,
//                             i.telefono,
//                             i.prefijo_celular,
//                             i.celular,
//                             LOWER(i.mail) AS mail,

//                            	c.id_curso,
// 		                    c.nombre_curso_maygas,
// 		                    c.fecha_curso,
// 		                    c.promotor_curso,
// 		                    c.provincia_curso,
// 		                    c.auditorio_curso,
//                             c.curso_marca,
//                             c.curso_tipo,
//                             DATE_FORMAT(c.fecha_curso, '%y') AS curso_ano

//                         FROM maygas_capacitacion m

//                         LEFT JOIN fusiogas_capacitacion i
//                             ON m.maygas_instalador_id = i.id

//                         LEFT JOIN fusiogas_cursos c
//                             ON m.maygas_instalador_id = i.id

//                         WHERE maygas_instalador_id = $id 
//                         AND c.curso_marca LIKE 'maygas'
//                         ";
//     $result_query = $conn->query($query);
//     //   m.maygas_instalador_id,
//     //   m.maygas_instalador_dni,
//     if ($result_query->num_rows > 0) {
//         $row = $result_query->fetch_assoc();

//         $maygas = [
//             'nombre' => $row['nombre'],
//             'apellido' => $row['apellido'],
//             'nacimiento' => $row['nacimiento'],
//             'foto' => $row['foto'],
//             'fecha_inscripcion' => $row['fecha_inscripcion'],
//             'prefijo_telefono' => $row['prefijo_telefono'],
//             'telefono' => $row['telefono'],
//             'prefijo_celular' => $row['prefijo_celular'],
//             'celular' => $row['celular'],
//             'mail' => $row['mail'],
//             'dni' => $row['dni'],
//             'id' => $row['id'],
//             // 'instalador_id' => $row['id'],
//             // 'instalador_dni' => $row['dni'],
//             'maygas_id' => $row['maygas_id'],
//             'asistio' => $row['maygas_asistio'],
//             'fecha_curso' => $row['maygas_fecha_curso'],
//             'curso' => $row['maygas_curso'],
//             'curso_calificacion' => $row['maygas_curso_calificacion'],
//             'contacto_forma' => $row['maygas_contacto_forma'],
//             'contacto_fecha' => $row['maygas_contacto_fecha'],
//             'contacto_estado' => $row['maygas_contacto_estado'],
//             'contacto_alta' => $row['maygas_contacto_alta'],
//             'contacto_modificado' => $row['maygas_contacto_modificado'],
//             'cupon' => $row['maygas_cupon'],
//             'cupon_comercio' => $row['maygas_cupon_comercio'],

//             'id_curso' => $row['id_curso'],
//             'curso' => $row['maygas_curso'],
//             'curso_tipo' => $row['curso_tipo'],
//             'nombre_curso' => $row['nombre_curso_maygas'],
//             'nombre_curso_maygas' => $row['nombre_curso_maygas'],
//             // 'fecha_curso' => $row['fecha_curso'],
//             'promotor_curso' => $row['promotor_curso'],
//             'provincia_curso' => $row['provincia_curso'],
//             'auditorio_curso' => $row['auditorio_curso'],
//             'curso_marca' => $row['curso_marca'],
//             'curso_ano' => $row['curso_ano'],
//             'observaciones' => $row['maygas_observaciones']
//         ];
//     } else {
//         $maygas = [
//             'error' => 'No se encontraron datos de capacitación Maygas para este instalador.'
//         ];
//     }

//     if ($conn->query($query) != TRUE) {
//         $error =  "Error: " . $query . "<br>" . $conn->error;
//         $maygas['error_detail'] = $error;
//     }

//     return $maygas;
// }

function number_pad($number, $n)
{
    return str_pad((int) $number, $n, "0", STR_PAD_LEFT);
}

//Formato de fecha de sql a castellano
function formatSqlDate($sqlDate)
{
    if (empty($sqlDate) || $sqlDate == '0000-00-00') {
        return "N/A";
    }

    $date = new DateTime($sqlDate);
    return $date->format('d-m-Y');
}

//FORMULARIOS radio
function radio_checked($valor_bd, $value, $name)
{
    if ($valor_bd == $value) {
        echo "<input type='radio' name='" . $name . "' value='" . $value . "' checked >";
    } else {
        echo "<input type='radio' name='" . $name . "' value='" . $value . "'>";
    }
    echo "<label class='form-check-label'>" . strtoupper($value) . "</label>";
}

//no la usé al final
function buscaDniInstalador($documento)
{
    $servername = "localhost";
    $username = "indus3";
    $password = "?M+#rb_@*0!6";
    $dbname = "indus3";

    $conn = new mysqli($servername, $username, $password, $dbname);

    $rs = "SELECT id, nombre, apellido, dni, matriculado, DATE_FORMAT(fecha_inscripcion,'%d-%m-%Y')  AS fecha_inscripcion
    FROM fusiogas_capacitacion WHERE dni = '$documento' ";

    $result = $conn->query($rs);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if (empty($row['id'])) {
            echo "<h6>No hay resultados</h6>";
        } else {
            echo "<h6>" . $row['apellido'] . ", " . $row['nombre'] . "</h6>";
        }
    }
    $conn->close();
}
function buscaCurso($nombre_curso, $marca)
{

    global $conn;
    $curso = '';
    // $xs = "SELECT id_curso, nombre_curso, fecha_curso 
    // FROM fusiogas_cursos WHERE nombre_curso = $nombre_curso ";

    if ($marca == 'fusiogas') {
        $curso = 'nombre_curso';
    } elseif ($marca == 'maygas') {
        $curso = 'nombre_curso_maygas';
    }

    $xs = "SELECT id_curso, $curso, fecha_curso 
    FROM fusiogas_cursos WHERE $curso = $nombre_curso ";

    $resultCurso = $conn->query($xs);

    if ($resultCurso->num_rows > 0) {
        $rowCurso = $resultCurso->fetch_assoc();
        $fecha = date('Y-m-d', strtotime($rowCurso['fecha_curso']));
    }

    return $fecha ?? null;
}
//cuenta descarga de certificados Fusiogas
function buscaDescargacertificados($dni, $marca = 'fusiogas')
{
    global $conn;
    $escapeHtml = static function ($value): string {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    $xs = "SELECT descarga_id, descarga_instalador_dni, descarga_fecha, descarga_tipo, descarga_instalador_id, descarga_marca
    FROM fusiogas_descarga_certificados 
    WHERE descarga_instalador_dni = $dni 
    AND descarga_marca LIKE '$marca'
    ORDER BY descarga_fecha DESC
    ";

    $result_query = $conn->query($xs);

    if ($result_query->num_rows > 0) {
        $tipos_count = [];
        while ($row = $result_query->fetch_assoc()) {
            $fecha = date('d-m-Y H:i:s', strtotime($row['descarga_fecha']));

            echo '<tr>';
            echo '<td>' . $escapeHtml($fecha) . '</td>';
            echo '<td>' . $escapeHtml($row['descarga_tipo']) . '</td>';
            echo '<td>' . $escapeHtml($row['descarga_marca']) . '</td>';
            echo '</tr>';
            $tipo = $row['descarga_tipo'];
            if (!isset($tipos_count[$tipo])) {
                $tipos_count[$tipo] = 0;
            }
            $tipos_count[$tipo]++;
        }
        echo '<tr><td colspan="3"> </td></tr>';
        echo '<tr><td class="text-center" colspan="2">Totales por tipo</td><td></td></tr>';
        foreach ($tipos_count as $tipo => $cantidad) {
            echo '<tr>';
            echo '<td colspan="1">' . $escapeHtml($tipo) . '</td>';
            echo '<td colspan="1">' . $escapeHtml($cantidad) . '</td>';
            echo '<td colspan="1"></td>';
            echo '</tr>';
        }
    }
}

function buscaDescargacertificadosBackup(int $dni, $marca = 'fusiogas')
{
    global $conn;
    $cantidad = 0;

    $xs = "SELECT COUNT(*) as cantidad
    FROM fusiogas_descarga_certificados 
    WHERE descarga_instalador_dni = $dni 
    AND descarga_marca LIKE '$marca' ";

    $result_query = $conn->query($xs);

    if ($result_query->num_rows > 0) {
        $row = $result_query->fetch_assoc();
        $cantidad = $row['cantidad'];
    }
    return $cantidad;
}

function mostrarRoot()
{
    return $_SERVER['HTTP_HOST'];
}

function sanear_string($string)
{

    //$string = trim($string);

    $string = str_replace(
        array('á', 'à', 'ä', 'â', 'ª', 'Á', 'À', 'Â', 'Ä'),
        array('a', 'a', 'a', 'a', 'a', 'A', 'A', 'A', 'A'),
        $string
    );

    $string = str_replace(
        array('é', 'è', 'ë', 'ê', 'É', 'È', 'Ê', 'Ë'),
        array('e', 'e', 'e', 'e', 'E', 'E', 'E', 'E'),
        $string
    );

    $string = str_replace(
        array('í', 'ì', 'ï', 'î', 'Í', 'Ì', 'Ï', 'Î'),
        array('i', 'i', 'i', 'i', 'I', 'I', 'I', 'I'),
        $string
    );

    $string = str_replace(
        array('ó', 'ò', 'ö', 'ô', 'Ó', 'Ò', 'Ö', 'Ô'),
        array('o', 'o', 'o', 'o', 'O', 'O', 'O', 'O'),
        $string
    );

    $string = str_replace(
        array('ú', 'ù', 'ü', 'û', 'Ú', 'Ù', 'Û', 'Ü'),
        array('u', 'u', 'u', 'u', 'U', 'U', 'U', 'U'),
        $string
    );

    $string = str_replace(
        array('ñ', 'Ñ', 'ç', 'Ç'),
        array('n', 'N', 'c', 'C',),
        $string
    );

    return $string;
}

function revisar_matricula(int $documento, object $conn, int $id)
{
    //busca registro con el nro de dni, muestra última carga
    $query = "SELECT * 
    FROM fusiogas_matriculas_revisar 
    WHERE documento = $documento 
    ORDER BY id_matricula DESC LIMIT 1";

    $result_query = $conn->query($query);

    if ($result_query->num_rows > 0) {
        $row = $result_query->fetch_assoc();
        $matricula = true;
    }
    //si encuentra un registro y no fue actualizado
    if (!empty($matricula) && empty($row['matricula_aprobada'])) {
        $escapeHtml = static function ($value): string {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $actualizarUrl = 'inc_matriculas.php?' . http_build_query([
            'actualizar' => 'si',
            'id' => $row['id_matricula'],
            'id_instalador' => $id,
            'matricula' => $row['matricula_nro'],
            'categoria' => $row['matricula_cat'],
            'cat_otorgada' => $row['matricula_cat_otorgada'],
            'documento' => $row['documento'],
        ]);
        $borrarUrl = 'inc_matriculas.php?' . http_build_query([
            'borrar' => 'si',
            'id' => $row['id_matricula'],
            'id_instalador' => $id,
        ]);

        echo "<tr><td></td></tr>";
        echo "<tr>";
        echo "<td>";
        echo "<p><strong>REVISAR MATRÍCULA</strong></p>";
        echo "</td>";
        echo "<td><p>Los siguientes datos de matrícula se cargaron a través del formulario de Cursos virtuales.</p><br></td>";
        echo "<td class='pl-3'>";
        echo "<p><strong>Matrícula nro:</strong> " . $escapeHtml($row['matricula_nro']) . " </p>";
        echo "<p><strong>Matrícula Categoría:</strong> " . $escapeHtml($row['matricula_cat']) . "º</p>";
        echo "<p><strong>Licenciataria:</strong> " . $escapeHtml($row['matricula_cat_otorgada']) . "</p>";
        echo "</td>";
        echo "<td align='center'><a class='btn btn-primary m-2' href='" . $escapeHtml($actualizarUrl) . "'>Reemplazar los datos anteriores por los nuevos</a> 

            <a class='btn btn-danger m-2' href='" . $escapeHtml($borrarUrl) . "'>Eliminar nuevos datos</a></td>";
        echo "</tr>";
    }
}

#####  funcion que detecta si la foto tiene la metadata correcta #####
#####  Resuelve el problema de la rotación de la foto cuando se sube con celulares #####
function get_exif_data_from_upload(array $file)
{
    if (!isset($file['error'], $file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $allowed_types = [
        'image/jpeg',
        'image/tiff',
        'image/png',
    ];

    $file_type = @mime_content_type($file['tmp_name']);

    if (!in_array($file_type, $allowed_types, true)) {
        return false;
    }

    $exif_data = @exif_read_data($file['tmp_name'], 'ANY_TAG', true);

    if ($exif_data === false) {
        return false;
    }

    return $exif_data;
}

//funcion para rotar imagen

function rotate_uploaded_image(array $file, int $rotation_angle)
{
    if (!isset($file['error'], $file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    $tmp_name = $file['tmp_name'];

    // 2. Determine image type and create an image resource
    $image_info = getimagesize($tmp_name);
    if ($image_info === false) {
        return false;
    }

    $mime_type = $image_info['mime'];
    $source_image = null;

    if ($mime_type === 'image/jpeg' || $mime_type === 'image/jpg') {
        $source_image = @imagecreatefromjpeg($tmp_name);
    } elseif ($mime_type === 'image/png') {
        $source_image = @imagecreatefrompng($tmp_name);
        imagealphablending($source_image, false);
        imagesavealpha($source_image, true);
    } else {
        return false;
    }

    if ($source_image === false) {
        return false;
    }

    $transparent_color = imagecolorallocatealpha($source_image, 0, 0, 0, 127);

    $rotated_image = imagerotate($source_image, $rotation_angle, $transparent_color);

    if ($rotated_image === false) {
        imagedestroy($source_image);
        return false; // Rotation failed
    }

    // Cleanup the original resource
    imagedestroy($source_image);

    // 5. Save the rotated image back to the temporary file path
    $save_success = false;
    if ($mime_type === 'image/jpeg' || $mime_type === 'image/jpg') {
        $save_success = imagejpeg($rotated_image, $tmp_name, 90);
    } elseif ($mime_type === 'image/png') {
        imagesavealpha($rotated_image, true);
        $save_success = imagepng($rotated_image, $tmp_name, 9);
    }

    // 6. Clean up the rotated image resource
    imagedestroy($rotated_image);

    return $save_success;
}

#####  This function will proportionally resize image #####
function normal_resize_image($source, $destination, $image_type, $max_size, $image_width, $image_height, $quality)
{

    if ($image_width <= 0 || $image_height <= 0) {
        return false;
    } //return false if nothing to resize

    //do not resize if image is smaller than max size
    if ($image_width <= $max_size && $image_height <= $max_size) {
        if (save_image($source, $destination, $image_type, $quality)) {
            return true;
        }
    }

    //Construct a proportional size of new image
    $image_scale    = min($max_size / $image_width, $max_size / $image_height);
    $new_width      = ceil($image_scale * $image_width);
    $new_height     = ceil($image_scale * $image_height);

    $new_canvas     = imagecreatetruecolor($new_width, $new_height); //Create a new true color image

    //Copy and resize part of an image with resampling
    if (imagecopyresampled($new_canvas, $source, 0, 0, 0, 0, $new_width, $new_height, $image_width, $image_height)) {
        save_image($new_canvas, $destination, $image_type, $quality); //save resized image
    }

    return true;
}

function crop_image_square_jpeg($source, $destination, $image_type, $square_size, $image_width, $image_height, $quality)
{
    if ($image_width <= 0 || $image_height <= 0) {
        return false;
    }

    if ($image_width > $image_height) {
        $y_offset = 0;
        $x_offset = ($image_width - $image_height) / 2;
        $s_size     = $image_width - ($x_offset * 2);
    } else {
        $x_offset = 0;
        $y_offset = ($image_height - $image_width) / 2;
        $s_size = $image_height - ($y_offset * 2);
    }
    $new_canvas = imagecreatetruecolor($square_size, $square_size);

    if (imagecopyresampled($new_canvas, $source, 0, 0, $x_offset, $y_offset, $square_size, $square_size, $s_size, $s_size)) {
        save_image($new_canvas, $destination, $image_type, $quality);
    }

    return true;
}

function crop_image_square($source, $destination, $image_type, $square_size, $image_width, $image_height, $quality)
{
    if ($image_width <= 0 || $image_height <= 0) {
        return false;
    } //return false if nothing to resize

    if ($image_width > $image_height) {
        $y_offset = 0;
        $x_offset = ($image_width - $image_height) / 2;
        $s_size     = $image_width - ($x_offset * 2);
    } else {
        $x_offset = 0;
        $y_offset = ($image_height - $image_width) / 2;
        $s_size = $image_height - ($y_offset * 2);
    }
    $new_canvas = imagecreatetruecolor($square_size, $square_size); //Create a new true color image


    //Copy and resize part of an image with resampling
    if (imagecopyresampled($new_canvas, $source, 0, 0, $x_offset, $y_offset, $square_size, $square_size, $s_size, $s_size)) {
        save_image($new_canvas, $destination, $image_type, $quality);
    }

    return true;
}

##### Saves image resource to file #####
function save_image($source, $destination, $image_type, $quality)
{
    switch (strtolower($image_type)) {
        case 'image/png':
            imagepng($source, $destination);
            return true;
        case 'image/gif':
            imagegif($source, $destination);
            return true;
        case 'image/jpeg':
            imagejpeg($source, $destination, $quality);
            return true;
        default:
            return false;
    }
}

function xmlentities($string)
{
    return str_replace(array('&', '"', "'", '<', '>', '�'), array('&amp;', '&quot;', '&apos;', '&lt;', '&gt;', '&apos;'), $string);
}

/////// EXAMEN MAYGAS //////////
