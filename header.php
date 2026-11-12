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
    <link rel="stylesheet" href="assets/css/style.css">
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