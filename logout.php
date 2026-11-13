<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Destrói todas as variáveis de sessão
$_SESSION = array();
session_destroy();

// Redireciona para a página inicial/login
header("Location: index.php"); // ou login_gestor.php
exit;
?>