<?php
require_once __DIR__ . '/inc_canonical_host.php';
session_start();// no olvidar de iniciar la secion

if (!isset($_SESSION['s_username'])) {
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$admin_position = strpos($script_name, '/admin/');
$admin_path = $admin_position === false
    ? '/fusiogas/admin'
    : substr($script_name, 0, $admin_position + strlen('/admin'));
header('Location: ' . $admin_path . '/admin_login.php');
exit;
}

?>
