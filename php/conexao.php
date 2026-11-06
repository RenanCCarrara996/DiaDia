<?php
$host = "mysql-diadia.alwaysdata.net";
$dbname = "diadia_supermercado";
$username = "diadia_team";
$password = "Fatec2026";

$con = mysqli_connect($host, $username, $password, $dbname);

if (!$con) {
    $error = "Falha na conexão: " . mysqli_connect_error();
    // É recomendado usar die() ou exit() aqui para interromper o carregamento da página se o banco cair
    die($error); 
} else {
    //echo ("Conexão bem-sucedida!");
}

// CORREÇÃO: Modo procedural para definir o charset
mysqli_set_charset($con, "utf8");
?>  