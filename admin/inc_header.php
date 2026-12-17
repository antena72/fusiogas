<?php $path = $path ?? 'https://industriassaladillo.com.ar'; ?>
<div class="container bg-success">
	<header class="d-flex flex-wrap justify-content-between align-items-start gap-2">
		<h4>panel de control</h4>
		<?php if (isset($_SESSION['s_username'])): ?>
			<p class="small text-white text-end mt-2 mb-0">Bienvenido <strong><?= htmlspecialchars((string) $_SESSION['s_username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> - <?= htmlspecialchars((string) ($_SESSION['s_id'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
		<?php endif; ?>
	</header>

	<nav>
		<ul>
			<li><a href="https://industriassaladillo.com.ar/fusiogas/admin/"><i class="fas fa-home"></i></a></li>
			
			<li><a href="#">MATRICULADOS</a>
				<ul>
					<li><a href="https://industriassaladillo.com.ar/fusiogas/curso/promotor_form_inscripcion_matriculados.php">Inscribir nuevo</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_credenciales_matriculados.php">Imprimir credenciales</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscriptos_matriculas.php">Matrículas</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_credenciales_mat_form_rango.php">Imprimir credenciales por nro de orden</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_credenciales_reimprimir_mat_form.php">imprimir credenciales por curso</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_listado_matriculados.php?tipo=si">Listado alfabético</a></li>
				</ul>
			</li>
			<li><a href="#">NO MATRICULADOS</a>
				<ul>
					<li><a href="https://industriassaladillo.com.ar/fusiogas/curso/promotor_form_inscripcion_nomatriculados.php">Inscribir nuevo</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_credenciales_nomatriculados.php">Imprimir credenciales</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_credenciales_nomat_form_rango.php">Imprimir credenciales por nro de orden</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_credenciales_reimprimir_nomat_form.php">imprimir credenciales por curso</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/inscripto_listado_matriculados.php?tipo=no">Listado alfabético</a></li>
				</ul>
			</li>
			<li><a href="#">Promotores</a>
				<ul>
					<li><a href="<?= $path ?>/fusiogas/admin/promotores_listado.php">listado</a></li>
					<li><a href='https://industriassaladillo.com.ar/fusiogas/curso/index.php'>ver panel de promotores</a></li>
				</ul>
			</li>
			<li><a href='#'>Cursos</a>
				<ul>
					<li><a href='<?= $path ?>/fusiogas/admin/curso_nuevo.php'>Alta nuevo curso</a></li>
					<li><a href='<?= $path ?>/fusiogas/admin/cursos_listado.php?tipo=fusiogas'>Cursos Fusiogas</a></li>
					<li><a href='<?= $path ?>/fusiogas/admin/cursos_listado.php?tipo=maygas'>Cursos Maygas</a></li>
					<li><a href='<?= $path ?>/fusiogas/admin/inscriptos_lista_espera.php'>Lista de espera Maygas</a></li>
					<li><a href='<?= $path ?>/fusiogas/admin/cursos_listado.php?tipo=todos'>Todos los cursos</a></li>
					<li><a href='<?= $path ?>/fusiogas/admin/cursos_listado.php?tipo=virtual'>Cursos virtuales</a></li>
					<li><a href='<?= $path ?>/fusiogas/admin/cursos_listado.php?tipo=presencial'>Cursos presenciales</a></li>
					<li><a href='http://www.industriassaladillo.com.ar/fusiogas/form_inscripcion_video.php'>Video inicial</a></li>
				</ul>
			</li>
			<li><a href='#'>Exámenes</a>
				<ul>
					<li><a href="<?= $path ?>/fusiogas/admin/examenes/examenes.php">Exámenes</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/examenes/rendir_examen.php">Rendir</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/examenes/examen_nuevo.php">Alta examen</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/examenes/preguntas.php">Preguntas</a></li>
					<li><a href="<?= $path ?>/fusiogas/admin/examenes/pregunta_nueva.php">Alta preguntas</a></li>
				</ul>
			</li>
			<li><a href="<?= $path ?>/fusiogas/admin/inscripto_buscar_dni.php">Buscador DNI</a></li>
			<li><a href='<?= $path ?>/fusiogas/admin/inscriptos_backup.php'><span id='icon-backup'> </span>Backup</a></li>

			<li><a href='<?= $path ?>/fusiogas/admin/login_salir.php'><i class="fas fa-sign-out-alt"></i></a></li>

		</ul>
	</nav>
</div>