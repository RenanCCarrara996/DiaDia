<?php

require_once('./php/conexao.php');
session_start();

//ainda incompleto, e não inserido nas páginas, passando por manutenção de sistema de login, e ativação após essa inserção
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dia a Dia!</title>
    <link rel="stylesheet" href="assets/css/style.css"> <!-- arquivo CSS externo -->
    <!--icone da aba ainda n ta funcionando direito-->
    <link rel="icon" href="logo.jpg" type="image/x-icon">


</head>

<body>
    <header class=" header">
        <div class="header-left">
            <!-- No seu Header (Substitua o include anterior por isso) -->
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia" class="logo">


            <div class="title">Dia a Dia!</div>
        </div>
        <div class="header-middle">
            <div class="header-middle-top">
                <h2>Plataforma Digital</h2>
                <h1>Compras Online</h1>
            </div>
            <div class="header-middle-bottom">
                <?php if (!isset($_SESSION["usuario"])) { ?>
                    <form action="php/login.php" method="POST">
                        <li><a href="index.php"><button>Inicío</button></a></li>
                        <li><a href="pages/sobre.php"><button>Sobre</button></a></li>
                        <input type="email" name="email" placeholder="E-mail" required>
                        <input type="password" name="senha_hash" placeholder="Senha" required>
                        <button type="submit">Login</button>
                        <a href="pages/cadastro_user.php"><button type="button">Cadastro</button></a>
                    </form>
                <?php } else { ?>
                    <ul>
                        <li><a href="pages/home.php"><button>Inicío</button></a></li>
                        <li><a href="pages/buscar.php"><button>Buscar</button></a></li>
                        <li><a href="pages/carrinho.php"><button>Carrinho</button></a></li>
                        <li><a href="pages/pedidos.php"><button>Pedidos</button></a></li>
                        <li><a href="pages/perfil.php"><button>Perfil</button></a></li>
                        <li><a href="php/logout.php"><button color="red">Logout</button></a></li>
                    </ul>
                <?php } ?>
            </div>
        </div>
        <!--<div class="header-right">
            <img src="logo2.png" alt="logo2" class="logo2">
        </div>-->

    </header>