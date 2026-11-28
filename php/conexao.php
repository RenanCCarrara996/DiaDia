<?php
require_once __DIR__ . '/env.php';

date_default_timezone_set('America/Sao_Paulo');

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'diadia_supermercado';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';

$con = mysqli_connect($host, $username, $password, $dbname);

if (!$con) {
    die("Falha na conexão: " . mysqli_connect_error());
}

mysqli_set_charset($con, "utf8mb4");
mysqli_query($con, "SET time_zone = '-03:00'");
?>