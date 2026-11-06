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
    <!-- <link rel="stylesheet" href="assets/css/style.css"> -->
    <link rel="icon" href="logo.jpg" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #fefefe;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            padding: 2rem;
        }

        .header {
            width: 100%;
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .header-middle {
            width: 100%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .logo {
            width: 140px;
            height: auto;
            margin-bottom: 1rem;
            border-radius: 50%;
            object-fit: cover;
        }

        .title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #0e7500;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        /* Menu de Navegação (Logado) */
        .header-middle-bottom ul {
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            padding: 0;
        }

        .header-middle-bottom button {
            background-color: #2e7d32;
            color: #fff;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .header-middle-bottom button:hover {
            background-color: #1b5e20;
        }

        /* Estilização padrão para o formulário de login caso seja inserido aqui */
        .login-container {
            background-color: #0e7500;
            padding: 2rem 3rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            max-width: 400px;
            width: 100%;
            color: #fff;
            text-align: center;
        }

        .login-form {
            display: flex;
            flex-direction: column;
        }

        .input-group {
            margin-bottom: 1rem;
            text-align: left;
        }

        .input-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 500;
            font-size: 0.9rem;
        }

        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            background-color: #fff;
            color: #333;
        }

        .login-button {
            background-color: #2e7d32;
            color: #fff;
            border: none;
            padding: 0.75rem;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 0.5rem;
        }

        .login-button:hover {
            background-color: #1b5e20;
        }

        .erro {
            background-color: #ffe6e6;
            color: #d9534f;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 0.9rem;
            border: 1px solid #f5c6cb;
        }

        /* Rodapé: logo em cima, texto embaixo */
        .footer {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            color: #777;
            text-align: center;
            padding-top: 2rem;
            gap: 8px;
        }

        .footer-logo {
            width: 32px;
            height: auto;
            border-radius: 50%;
            object-fit: cover;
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