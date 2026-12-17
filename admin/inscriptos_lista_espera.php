<?php
require_once __DIR__ . '/inc_login_tope.php';
require_once __DIR__ . '/datos.php';

$sql = "SELECT
            espera.lista_espera_id,
            espera.lista_espera_alta AS fecha_espera_orden,
            espera.lista_espera_instalador_id,
            espera.lista_espera_instalador_dni,
            espera.lista_espera_curso_id,
            DATE_FORMAT(espera.lista_espera_alta, '%d/%m/%Y %H:%i') AS fecha_espera,
            inscripto.id AS ficha_id,
            inscripto.apellido,
            inscripto.nombre,
            curso.id_curso,
            curso.nombre_curso_maygas,
            DATE_FORMAT(curso.fecha_curso, '%y') AS ano_curso,
            DATE_FORMAT(curso.fecha_curso, '%d/%m/%Y') AS fecha_curso
        FROM maygas_lista_espera_practico espera
        LEFT JOIN fusiogas_capacitacion inscripto ON inscripto.id = espera.lista_espera_instalador_id
        LEFT JOIN fusiogas_cursos curso ON curso.id_curso = espera.lista_espera_curso_id
        UNION ALL
        SELECT
            espera.lista_espera_id,
            espera.lista_espera_alta AS fecha_espera_orden,
            espera.lista_espera_instalador_id,
            espera.lista_espera_instalador_dni,
            NULL AS lista_espera_curso_id,
            DATE_FORMAT(espera.lista_espera_alta, '%d/%m/%Y %H:%i') AS fecha_espera,
            inscripto.id AS ficha_id,
            inscripto.apellido,
            inscripto.nombre,
            NULL AS id_curso,
            NULL AS nombre_curso_maygas,
            NULL AS ano_curso,
            NULL AS fecha_curso
        FROM maygas_lista_espera_general espera
        LEFT JOIN fusiogas_capacitacion inscripto ON inscripto.id = espera.lista_espera_instalador_id
        ORDER BY apellido, nombre, fecha_espera_orden, lista_espera_id";

$resultado = false;
$errorListado = '';
try {
    $resultado = $conn->query($sql);
    if ($resultado === false) {
        throw new RuntimeException($conn->error);
    }
} catch (mysqli_sql_exception | RuntimeException $exception) {
    error_log('No se pudo cargar la lista de espera: ' . $exception->getMessage());
    http_response_code(500);
    $errorListado = 'No se pudo cargar la lista de espera. Intentá nuevamente.';
}

$escapar = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Inscriptos en lista de espera</title>
    <meta charset="UTF-8">
    <?php include __DIR__ . '/inc_head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/inc_header.php'; ?>
    <div class="container">
        <section class="p-2 row">
            <h3>Inscriptos en lista de espera MAYGAS</h3>
            <p class="small">Una fila por inscripción en espera, general o para un curso.</p>
            <?php if ($errorListado !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= $escapar($errorListado) ?></div>
            <?php elseif ($resultado->num_rows === 0): ?>
                <p>No hay inscriptos en lista de espera.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr class="titulos">
                                <th scope="col">Apellido</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">DNI</th>
                                <th scope="col">Curso</th>
                                <th scope="col">Fecha del curso</th>
                                <th scope="col">Fecha de espera</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php if ($row['ficha_id'] !== null): ?>
                                            <a href="inscripto_ficha.php?id=<?= (int) $row['ficha_id'] ?>"><?= $escapar(trim((string) $row['apellido']) !== '' ? $row['apellido'] : 'Sin apellido') ?></a>
                                        <?php else: ?>
                                            Ficha no disponible (ID <?= (int) $row['lista_espera_instalador_id'] ?>)
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $escapar($row['nombre']) ?></td>
                                    <td><?= $escapar($row['lista_espera_instalador_dni']) ?></td>
                                    <td>
                                        <?php if ($row['id_curso'] !== null): ?>
                                            <?= $escapar($row['ano_curso'] . '-' . number_pad($row['nombre_curso_maygas'], 4)) ?>
                                        <?php elseif ($row['lista_espera_curso_id'] === null): ?>
                                            Sin curso asignado
                                        <?php else: ?>
                                            Curso no disponible (ID <?= (int) $row['lista_espera_curso_id'] ?>)
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $escapar($row['fecha_curso'] ?? '—') ?></td>
                                    <td><?= $escapar($row['fecha_espera']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>
<?php $conn->close(); ?>
