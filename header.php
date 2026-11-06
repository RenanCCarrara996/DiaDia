<?php
require_once('./php/conexao.php');

// Só inicia a sessão se ela já não estiver iniciada por outra página
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//ainda incompleto, e não inserido nas páginas, passando por manutenção de sistema de login, e ativação após essa inserção
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_name) ? $page_name : "Página"; ?> | Dia a Dia!</title>
    <!--<link rel="stylesheet" href="assets/css/style.css">-->
    <!-- arquivo CSS externo, ativar apenas após terminar estilização oficial -->
    <!--icone da aba ainda n ta funcionando direito-->
    <link rel="icon" href="logo.jpg" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #fefefe;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem;
        }

        .logo {
            width: 180px;
            margin-bottom: 2rem;
        }

        .login-container {
            background-color: #ff7b00;
            padding: 2rem 3rem;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.08);
            max-width: 400px;
            width: 100%;
            color: #fff;
            text-align: center;
        }

        .title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .login-form {
            display: flex;
            flex-direction: column;
        }

        .input-group {
            margin-bottom: 1rem;
        }

        input {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            background-color: #fff;
            color: #333;
        }

        .login-button {
            background-color: #0057b8;
            color: #fff;
            border: none;
            padding: 0.75rem;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .login-button:hover {
            background-color: #00449e;
        }

        .erro {
            background-color: #fff;
            color: red;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .footer {
            margin-top: 2rem;
            font-size: 0.85rem;
            color: #777;
            text-align: center;
        }
    </style>

</head>

<body>
    <header class="header">
        <div class="header-left">
        </div>
        <div class="header-middle">
            <!--<div class="header-middle-top">
                <h2>Plataforma Digital</h2>
                <h1>Compras Online</h1>
            </div>-->
            <div class="header-middle-bottom" style="text-align: center;">
                <?php
                if (!isset($_SESSION["id_usuario"])) {
                    ?>
                    <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia" class="logo" size="10%">
                    <div class="title">Dia a Dia!</div>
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