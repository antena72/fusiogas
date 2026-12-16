<?php
session_start();
$_SESSION = array();
session_destroy();

header('Location: http://www.industriassaladillo.com.ar/fusiogas/admin/admin_login.php');
?>