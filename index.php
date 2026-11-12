<?php
require_once('./php/conexao.php');

// Só inicia a sessão se ela já não estiver iniciada por outra página
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_name) ? $page_name : "Página"; ?> | Dia a Dia!</title>
    <link rel="icon" href="logo.jpg" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background-color: #ffffff;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .header {
            background-color: #ffffff; /* Header branco */
            color: #1e4620; /* Texto verde */
            padding: 15px 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            width: 100%;
        }

        .header-middle {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .header-middle-bottom a {
            color: #1e4620; /* Texto verde */
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .header-middle-bottom .logo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .header-middle-bottom .title {
            font-size: 1.4rem;
            font-weight: bold;
            color: #1e4620; /* "Dia a Dia" em verde */
        }

        .header-middle-bottom ul {
            list-style: none;
            display: flex;
            gap: 15px;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }

        .header-middle-bottom ul button {
            background-color: #2e7d32; /* Botões em verde */
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }

        .header-middle-bottom ul button:hover {
            background-color: #1b5e20;
        }

        .header-middle-bottom ul li a button[style*="background-color: #d9534f;"]:hover {
            background-color: #c9302c !important;
        }

        /* Footer centralizado */
        footer {
            text-align: center;
            padding: 15px;
            background-color: #f8f9fa;
            color: #666;
            font-size: 0.85rem;
            margin-top: auto;
            width: 100%;
        }
    </style>
</head>

<body>
    <header class="header">
        <div class="header-left"></div>
        <div class="header-middle">
            <div class="header-middle-bottom" style="text-align: center;">
                <?php
                if (!isset($_SESSION["id_usuario"])) {
                    ?>
                    <a href="./index.php">
                        <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia" class="logo">
                        <div class="title">Dia a Dia!</div>
                    </a>
                <?php } else { ?>
                    <ul>
                        <li><a href="pages/home.php"><button type="button">Início</button></a></li>
                        <li><a href="pages/buscar.php"><button type="button">Buscar</button></a></li>
                        <li><a href="pages/carrinho.php"><button type="button">Carrinho</button></a></li>
                        <li><a href="pages/pedidos.php"><button type="button">Pedidos</button></a></li>
                        <li><a href="pages/perfil.php"><button type="button">Perfil</button></a></li>
                        <li><a href="php/logout.php"><button type="button"
                                        style="background-color: #d9534f;">Logout</button></a></li>
                    </ul>
                <?php } ?>
            </div>
        </div>
    </header>
</body>

</html>