<?php
$host = "mysql-diadia.alwaysdata.net";
$dbname = "diadia_supermercado";
$username = "diadia_team";
$password = "Fatec2026";

$con = mysqli_connect($host, $username, $password, $dbname);

if (!$con) {
    die("Falha na conexão: " . mysqli_connect_error());
}

mysqli_set_charset($con, "utf8");