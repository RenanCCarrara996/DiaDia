<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Para telas de LOGIN e CADASTRO (index.php, login_gestor.php, login_funcionario.php, cadastro_user.php)
// Se o usuário já estiver logado e acessar a URL manualmente, desconecta automaticamente.
function deslogar_se_ativo() {
    if (isset($_SESSION['id_usuario'])) {
        $_SESSION = array();
        session_destroy();
        session_start();
    }
}

// Para telas RESTRITAS (exige login + verifica o perfil permitido)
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

// Verifica se é gestor ou admin
function is_gestor() {
    return isset($_SESSION['perfil']) && in_array($_SESSION['perfil'], ['gestor', 'admin']);
}


?>