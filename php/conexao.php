<?php
$host = "mysql-diadia.alwaysdata.net"; // substituir por DB_HOST que esta na .env
$dbname = "diadia_supermercado"; // substituir por DB_NAME que esta na .env
$username = "diadia_team"; // substituir por DB_USER que esta na .env
$password = "Fatec2026"; //substituir por DB_PASSWORD que esta na .env

$con = mysqli_connect($host, $username, $password, $dbname);

if (!$con) {
    die("Falha na conexão: " . mysqli_connect_error());
}

mysqli_set_charset($con, "utf8");