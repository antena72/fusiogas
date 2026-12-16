<?php
if (isset($_SESSION['s_username'])) {
?>
<div class="row m-2">
<p class="text-uppercase small text-end m-0 mr-5 p-0">Bienvenido <strong> <?= $_SESSION['s_username']?></strong> </p>

    <ul class="nav navbar-light bg-light justify-content-end">
        <li class="nav-item ">
            <a class="nav-link text-black" href="index.php">INICIO</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-black" href="salir.php">SALIR</a>
        </li>

    </ul>
</div>


<?php


} else {
    header('Location: entrar.html');
}
