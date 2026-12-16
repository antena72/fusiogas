<?php include('inc_login_tope.php'); ?>
<!DOCTYPE html>
<html lang="es">

<head>
	<title>Agregar promotor</title>
	<meta charset="UTF-8" />
	<?php
	include('inc_head.php');
	?>

</head>


<body>
	<?php
	include('inc_header.php');
	?>
	<div class="container">
		<div class="row  bg-white d-flex justify-content-center mx-1">
			<div class="col-md-7  p-3">
				<h3 class="my-3">Agregar Promotor</h3>


			<form id="form" method='post' action='promotores_insert.php'>
				
					<label class="mt-3">Apellido</label>
					<input class="form-control" type='text' name='apellido'/>
					<label class="mt-3">Nombre</label>
					<input class="form-control" type='text' name='nombre' />
			
				
					<label class="mt-3">DNI</label>
					<input class="form-control" type='text' name='dni' />
			
				
					<label class="mt-3">Zona</label>
					<input class="form-control" type='text' name='zona' />
					<label class="mt-3">Función</label>
					
						<select class="form-control" name="funcion">
							<option selected>Seleccionar función</option>
							<option value="vendedor">Vendedor</option>
							<option value="post venta">Post venta</option>
							<option value="promotor">Promotor</option>
							<option value="jefe de zona">Jefe de zona</option>
							<option value="recepcion">recepcion</option>
							<option value="tecnico">tecnico</option>
							<option value="reclamos">reclamos</option>
							<option value="jefe de promocion">Jefe de promocion</option>
							<option value="taller">taller</option>
						</select>
					

						<div class="row">
						<div class="col-md-4 m-5">
						<button class="g-recaptcha btn btn-success"
						data-sitekey="6LeoNXYqAAAAACQAONI9Q2iow5gLQBIF2poZ_yq2"
						data-callback='onSubmit'
						data-action='submit'>
						Agregar Promotor
					</button>
						</div>
					</div>
					
				</form>

			</div>
		</div>
	</div>

</body>

<script>
	function onSubmit(token) {
		document.getElementById("form").submit();
	}
</script>

</html>