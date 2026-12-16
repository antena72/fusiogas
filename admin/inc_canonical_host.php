<?php
$host = strtolower((string)parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));

if ($host === 'www.industriassaladillo.com.ar') {
    $request_uri = $_SERVER['REQUEST_URI'] ?? '/';
    $status_code = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 307 : 302;
    header('Location: https://industriassaladillo.com.ar' . $request_uri, true, $status_code);
    exit;
}
