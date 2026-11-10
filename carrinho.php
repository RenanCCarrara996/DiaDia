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
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header-carrinho {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #0b4f26;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .title {
            color: #0b4f26;
            margin: 0;
            font-size: 1.4rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }
        th {
            background-color: #f8f9fa;
            color: #333;
        }
        .total-section {
            font-size: 1.2rem;
            font-weight: bold;
            text-align: right;
            margin-bottom: 20px;
            color: #0b4f26;
        }
        .btn-acao {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #2e7d32;
            color: white;
            text-align: center;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1rem;
            box-sizing: border-box;
        }
        .btn-acao:hover {
            background-color: #245f27;
        }
        .btn-voltar {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #0b4f26;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-voltar:hover {
            text-decoration: underline;
        }
        .link-remover {
            color: #d9534f;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.85rem;
        }
        .link-remover:hover {
            text-decoration: underline;
        }
        .vazio {
            text-align: center;
            padding: 30px;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header-carrinho">
            <h1 class="title">Carrinho de Compras</h1>
            <span>Olá, <?= htmlspecialchars($nome_usuario) ?></span>
        </div>

        <?php if (!empty($_SESSION['carrinho'])): ?>
            <table>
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

        <a href="home.php" class="btn-voltar">&larr; Continuar a Comprar</a>
    </div>

</body>
</html>