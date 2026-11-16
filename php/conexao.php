<?php
require_once __DIR__ . '/env.php';

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'diadia_supermercado';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';

$con = mysqli_connect($host, $username, $password, $dbname);

if (!$con) {
    die("Falha na conexão: " . mysqli_connect_error());
}

mysqli_set_charset($con, "utf8");
?>