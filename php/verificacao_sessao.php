<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Para telas de LOGIN e CADASTRO (index.php, login_gestor.php, login_funcionario.php, cadastro_user.php)
// Se o usuário já estiver logado e acessar a URL manualmente, desconecta automaticamente.
function deslogar_se_ativo() {
    if (isset($_SESSION['id_usuario'])) {
        $_SESSION = array();
        session_destroy();
        session_start();
    }
}

// 2. Para telas RESTRITAS (exige login + verifica o perfil permitido)
// Exemplos de uso:
//   exigir_perfil(['cliente']);
//   exigir_perfil(['gestor', 'admin']);
//   exigir_perfil(['operador', 'gestor', 'admin']);
//   exigir_perfil(['entregador', 'gestor', 'admin']);
function exigir_perfil($perfis_permitidos = []) {
    // Se não estiver logado, expulsa para o index.php
    if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['perfil'])) {
        header("Location: index.php");
        exit;
    }

    // Se estiver logado, mas com perfil não autorizado para esta página, manda para a home correta dele
    if (!in_array($_SESSION['perfil'], $perfis_permitidos)) {
        if ($_SESSION['perfil'] === 'gestor' || $_SESSION['perfil'] === 'admin') {
            header("Location: painel_gestor.php");
        } elseif ($_SESSION['perfil'] === 'operador') {
            header("Location: painel_operador.php");
        } elseif ($_SESSION['perfil'] === 'entregador') {
            header("Location: painel_entregador.php");
        } else {
            header("Location: home.php");
        }
        exit;
    }
}
?>