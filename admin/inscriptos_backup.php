<?php include('login_tope.php'); ?>
<!DOCTYPE html public>
<html lang="es">

<head>
    <meta name="author" content="Ximena May">
    <title>Backups Fusiogas</title>
    <meta charset="utf-8" />
    <!-- <link rel="stylesheet" href="css/bootstrap-v5.3.0.css">
    <script src="js/jquery-3.7.1.js"></script> -->
    <?php
    include('inc_head.php');
    ?>
</head>

<body>
    <?php
    include('inc_header.php');
    ?>
    <div class="container">
        <section>
            <h3>Backups</h3>

            <table class="table">
                
                <tr>
                    <td><a class="btn btn-warning border rounded" href="inscriptos_backup_excel.php?tipo=si">Backup MATRICULADOS completo</a></td>
                    <td><a class="btn btn-warning border rounded" href="inscriptos_backup_excel.php?tipo=no">Backup NO-MATRICULADOS completo</a></td>
                </tr>

                <tr>
                    <td colspan="2">
                        
                    </td>
                </tr>

                <?php
                include('datos.php');
                ?>
                <tr>
                    <td colspan="2"></td>
                </tr>
                <tr>
                    <!-- Matriculados por año -->
                    <td colspan="2">
                        <table class="table text-center">
                            <h5>Backup por tipo y año</h5>
                            <form id="formInscriptos" action="inscriptos_backup_excel.php" method="post">
                                <tr>
                                    <td>
                                        <select class="form-control" name="tipo">
                                            <option value="">Seleccione alguna de las opciones</option>
                                            <option value="si">Matriculados</option>
                                            <option value="no">No Matriculados</option>
                                            <option value="ambos">Matriculados y No Matriculados</option>
                                        </select>
                                    </td>
                                </tr>
                                <?php
                                $año =  date("Y");
                                for ($i = $año; $i >= 2013; $i--) {
                                    echo "<tr>";
                                    echo "<td><input type='checkbox' name='year[]' value='" . $i . "' /> " . $i . "</td>";
                                    echo "</tr>";
                                }
                                ?>
                                <tr>
                                    <td><button class="btn btn-danger" type="submit">Descargar backup</button></td>
                                </tr>
                            </form>
                        </table>
                    </td>

                </tr>

                <?php
                $conn->close();
                ?>
            </table>
        </section>
    </div>

</body>

</html>