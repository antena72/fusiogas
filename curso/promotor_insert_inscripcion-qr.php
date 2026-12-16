<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();
include_once '../admin/datos.php';
include_once '../admin/php/maygas_qr.php';

echo "<pre>";

if (isset($_POST)) {
    if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
        echo 'reCAPTHCA verification failed, please try again.';
    } else {
        $secret = '6LeoNXYqAAAAAO-0P8h4I5NH9mpYs1qT88jpZWzI';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify?secret=' . $secret . '&response=' . $_POST['g-recaptcha-response']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($response);

        if ($response->success) {
            $marca = $_REQUEST['marca']; // fusiogas o maygas

            if ($marca === 'maygas') {
                require_once __DIR__ . '/../admin/php/maygas.php';
                require_once __DIR__ . '/../admin/php/maygas_qr.php';

                try {
                    $courseCode = trim((string) ($_POST['curso'] ?? ''));
                    $course = maygas_qr_cargar_curso_por_codigo($conn, $courseCode);
                    if ($course === null) {
                        throw new InvalidArgumentException('El curso MAYGAS seleccionado no es válido.');
                    }

                    if ($course['curso_formato'] === 'practico') {
                        $pending = maygas_qr_validar_datos_inscripcion($_POST);
                        $pending['course_id'] = (int) $course['id_curso'];
                        $pending['course_code'] = (string) $course['nombre_curso_maygas'];
                        $_SESSION['qr_practico_pendiente'] = $pending;
                        maygas_qr_obtener_token();

                        $slots = maygas_listar_horarios_disponibles(
                            $conn,
                            (int) $course['id_curso'],
                            (int) $pending['dni']
                        );
                        $availableSlots = maygas_qr_horarios_seleccionables($slots);

                        if ($availableSlots === [] && $slots !== []) {
                            $conn->close();
                            ob_end_clean();
                            header('Location: qr-form-horario.php');
                            exit;
                        }

                        if ($slots === []) {
                            $emailSent = maygas_qr_registrar_lista_espera($conn, $pending, $course);
                            $_SESSION['qr_practico_resultado'] = [
                                'estado' => 'espera',
                                'curso' => (string) $course['nombre_curso_maygas'],
                                'fecha' => date('d/m/Y', strtotime((string) $course['fecha_curso'])),
                                'marca' => 'MAYGAS',
                                'lugar' => trim((string) $course['auditorio_curso']),
                                'provincia' => trim((string) $course['provincia_curso']),
                                'email_enviado' => $emailSent,
                            ];
                            unset($_SESSION['qr_practico_pendiente']);
                            $conn->close();
                            ob_end_clean();
                            header('Location: qr-form-practico-resultado.php');
                            exit;
                        }

                        $conn->close();
                        ob_end_clean();
                        header('Location: qr-form-horario.php');
                        exit;
                    }
                } catch (InvalidArgumentException $exception) {
                    $_SESSION['qr_practico_resultado'] = [
                        'estado' => 'error',
                        'mensaje' => $exception->getMessage(),
                        'curso' => $courseCode,
                    ];
                    $conn->close();
                    ob_end_clean();
                    header('Location: qr-form-practico-resultado.php');
                    exit;
                } catch (Throwable $exception) {
                    error_log('Error al iniciar inscripción práctica MAYGAS: ' . $exception->getMessage());
                    $_SESSION['qr_practico_resultado'] = [
                        'estado' => 'error',
                        'mensaje' => 'No se pudo iniciar la inscripción. Intentá nuevamente.',
                        'curso' => $courseCode,
                    ];
                    $conn->close();
                    ob_end_clean();
                    header('Location: qr-form-practico-resultado.php');
                    exit;
                }
            }

            if ($marca == 'fusiogas') {
                $curso = $_POST['curso'];
                $fecha_curso = buscaCurso($_POST['curso'], 'fusiogas');
            }else{
                $curso = 'maygas';
                $fecha_curso = buscaCurso($_POST['curso'], 'maygas');
            }
            
            $id = 0;
            $nombre = sanear_string($_REQUEST['nombre']);
            $apellido = sanear_string($_REQUEST['apellido']);
            $nacimiento = $_POST['ano'] . '-' . $_POST['mes'] . '-' . $_POST['dia'];

            $matriculado = $_POST['matriculado'];
            $camposMatriculado = "";
            $orden2 = 0;
            
            //si es de maygas, debe darle de alta en la base maygas_capacitacion con el nombre de curso


            if (isset($_REQUEST['dni'])) {
                $dnienviado = $_REQUEST['dni'];
                echo $dnienviado . '<br>';
            }

            //verifica si ya existe el instalador
            $rs = "SELECT id, dni
            FROM fusiogas_capacitacion
            WHERE dni LIKE '$_REQUEST[dni]' ";

            $result_rs = $conn->query($rs);

            if ($result_rs->num_rows > 0) {
                $row = $result_rs->fetch_assoc();

                $id = $row['id'];
                echo "id de inscripto existente " . $row['id'];
            } else {
                echo "no existe el inscripto";
            }

            //si existe pisa los datos que ya existían

            if ($id > 1) {

                //busca la fecha del curso para guardarla con los datos del inscripto que sirven para las dos marcas
                echo "<br> fecha del curso mysql " . $fecha_curso . "<br>";

                $sql = "UPDATE fusiogas_capacitacion SET
                fecha_inscripcion = CURDATE(),
                nombre = '$nombre',
                apellido='$apellido',
                nacimiento = '$nacimiento',
                dni='$_POST[dni]',
                prefijo_telefono= '$_POST[prefijo_telefono]',
                telefono = '$_POST[telefono]',
                prefijo_celular = '$_POST[prefijo_celular]',
                celular = '$_POST[celular]',
                mail = '$_POST[mail]',
                
                localidad = '$_POST[selectlocalidad]',
                provincia = '$_POST[selectp]',
                matriculado = '$matriculado',
                matricula = '$_POST[matricula]',
                categoria = '$_POST[categoria]',
                cat_otorgada = '$_POST[cat_otorgada]',
                termofusiona = '$_POST[termofusiona]',
                capacitacion = '$_POST[capacitacion]',
                orden = '$orden2',
                contacto_alta = '$_POST[contacto_alta]',
                curso = '$curso',
                fecha_curso = '$fecha_curso'
                WHERE id = $id
                ";

                if ($conn->query($sql) === TRUE) {
                    echo "se actualizó al instalador con curso " . $_POST['curso'];
                    $_SESSION['mensaje'] = $nombre . ' ' . $apellido . ', su inscripción al curso ' . $curso . ' se ha realizado con éxito.';
                    $_SESSION['exito'] = '<i class="fas fa-3x fa-check text-success"></i>';
                } else {
                    $_SESSION['mensaje'] = 'Error en la inscripción, por favor intente nuevamente.';
                    $_SESSION['exito'] = '<i class="fas fa-3x fa-exclamation text-danger"></i>';
                    echo "Error: " . $sql . "<br>" . $conn->error;
                }
            } else {

                //si es matriculado busca nro de orden y pone los campos correspondientes
                if ($matriculado == 'si') {
                    echo "es matriculado<br>";
                    $rs = "SELECT id, orden, dni
                    FROM fusiogas_capacitacion
                    WHERE matriculado LIKE 'si'
                    ORDER BY orden
                    DESC LIMIT 1";

                    $result_rs = $conn->query($rs);

                    if ($result_rs->num_rows > 0) {
                        $row = $result_rs->fetch_assoc();
                        $orden = $row['orden'];
                        $dni = $_POST['dni'];
                        echo "<p>" . $id . ', ' . $orden . " " . $dni . "</p>";
                        $orden2 = $orden + 1;
                    }
                    // echo $orden2;
                    $camposMatriculado = "matricula = '$_POST[matricula]',
                    categoria = '$_POST[categoria]',
                    orden = '$orden2',
                    cat_otorgada = '$_POST[cat_otorgada]',";
                } else {
                    $orden2 = null;
                }

                //

                $sql2 = "INSERT INTO fusiogas_capacitacion SET
                fecha_inscripcion = CURDATE(),
                nombre = '$nombre',
                apellido='$apellido',
                nacimiento = '$nacimiento',
                dni='$_POST[dni]',
                prefijo_telefono= '$_POST[prefijo_telefono]',
                telefono = '$_POST[telefono]',
                prefijo_celular = '$_POST[prefijo_celular]',
                celular = '$_POST[celular]',
                mail = '$_POST[mail]',
                localidad = '$_POST[selectlocalidad]',
                provincia = '$_POST[selectp]',

                matriculado = '$matriculado',
                $camposMatriculado

                termofusiona = '$_POST[termofusiona]',
                capacitacion = '$_POST[capacitacion]',

                curso = '$curso',
                fecha_curso = '$fecha_curso'
                ";

                if ($conn->query($sql2) === TRUE) {
                    echo "se agregó al instalador con curso " . $curso;
                    $_SESSION['mensaje'] = $nombre . ' ' . $apellido . ', su inscripción al curso ' . $curso . 'se ha realizado con éxito.';
                    $_SESSION['exito'] = '<i class="fas fa-3x fa-check text-success"></i>';
                } else {
                    $_SESSION['mensaje'] = 'Error en la inscripción, por favor intente nuevamente.';
                    $_SESSION['exito'] = '<i class="fas fa-3x fa-exclamation text-danger"></i>';
                    echo "Error: " . $sql2 . "<br>" . $conn->error;
                }
            }

            //Si la marca es Maygas, insertar en la bbdd de maygas_capacitacion

            if ($marca == 'maygas') {
                //verificar si existe dni en maygas capacitacion
                $curso = $_POST['curso']; //lo vuelve al valor inicial
                $existe = buscaDniInstaladorMaygas($id, $conn);

                if ($existe == 'no') {
                   $sql3 = "INSERT INTO maygas_capacitacion SET
                            maygas_instalador_id = $id, 
                            maygas_instalador_dni ='$_POST[dni]',  
                            maygas_asistio = 'off',
                            maygas_fecha_curso = '$fecha_curso',
                            maygas_curso = '$curso',
                            maygas_contacto_alta = 'formulario qr'
                            ";
                }else{
                    $sql3 = "UPDATE maygas_capacitacion SET 
                            maygas_asistio = 'off',
                            maygas_fecha_curso = '$fecha_curso',
                            maygas_curso = '$curso'
                            WHERE maygas_instalador_id = '$id' 
                            ";

                }

                if ($conn->query($sql3) === TRUE) {
                    echo "se agregó al instalador con curso " . $curso;
                    $_SESSION['mensaje'] = $nombre . ' ' . $apellido . ', su inscripción al curso ' . $curso . ' se ha realizado con éxito.';
                    $_SESSION['exito'] = '<i class="fas fa-3x fa-check text-success"></i>';
                } else {
                    $_SESSION['mensaje'] = 'Error en la inscripción, por favor intente nuevamente.';
                    $_SESSION['exito'] = '<i class="fas fa-3x fa-exclamation text-danger"></i>';
                    echo "Error: " . $sql3 . "<br>" . $conn->error;
                }
            }



            echo "Mensaje: " . $_SESSION['exito'] . ' ' . $_SESSION['mensaje'];
            $_SESSION['marca'] = $marca;
            //cierro conexión y redirijo
            $conn->close();
            header('Location: qr-form-mensaje.php');
            //fin de funciones


        } else {
            // Your code here to handle a successful verification
            echo 'reCAPTHCA verification failed, please try again.';
        }
    }
}

echo "</pre>";
ob_end_flush();
