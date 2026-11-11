<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php';

// Inicializa o carrinho na sessão se ainda não existir
if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = array();
}

// Lógica para remover item do carrinho via GET
if (isset($_GET['acao']) && $_GET['acao'] === 'remover' && isset($_GET['id'])) {
    $id_remover = intval($_GET['id']);
    unset($_SESSION['carrinho'][$id_remover]);
    header("Location: carrinho.php");
    exit;
}

$nome_usuario = isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Visitante';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Carrinho - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="container container-sm">
        <div class="header-carrinho">
            <h1 class="title">Carrinho de Compras</h1>
            <span>Olá, <?= htmlspecialchars($nome_usuario) ?></span>
        </div>

        <?php if (!empty($_SESSION['carrinho'])): ?>
            <table class="table-light">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Preço</th>
                        <th>Qtd</th>
                        <th>Subtotal</th>
                        <th style="text-align: right;">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_geral = 0;
                    foreach ($_SESSION['carrinho'] as $id_produto => $item): 
                        $subtotal = $item['preco'] * $item['qtd'];
                        $total_geral += $subtotal;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nome']) ?></td>
                            <td>R$ <?= number_format($item['preco'], 2, ',', '.') ?></td>
                            <td><?= $item['qtd'] ?></td>
                            <td>R$ <?= number_format($subtotal, 2, ',', '.') ?></td>
                            <td style="text-align: right;">
                                <a href="carrinho.php?acao=remover&id=<?= $id_produto ?>" class="link-remover">Remover</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="total-section">
                Total Geral: R$ <?= number_format($total_geral, 2, ',', '.') ?>
            </div>

            <a href="finalizar.php" class="btn-acao">Avançar para Finalização</a>
        <?php else: ?>
            <div class="vazio">O seu carrinho está vazio.</div>
        <?php endif; ?>

        <a href="home.php" class="btn-voltar-center">&larr; Continuar a Comprar</a>
    </div>

</body>
</html>