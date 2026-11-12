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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            color: #333;
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 800px;
        }

        .header-carrinho {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }

        .title {
            font-size: 1.5rem;
            color: #004080;
        }

        .header-carrinho span {
            font-size: 0.95rem;
            color: #666;
            font-weight: 600;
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
            color: #444;
            font-weight: 600;
        }

        .link-remover {
            color: #dc3545;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .link-remover:hover {
            text-decoration: underline;
        }

        .total-section {
            font-size: 1.2rem;
            font-weight: bold;
            text-align: right;
            margin-bottom: 20px;
            color: #004080;
        }

        .btn-acao {
            display: block;
            width: 100%;
            background-color: #28a745;
            color: white;
            text-align: center;
            padding: 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 1rem;
            font-weight: bold;
            transition: background 0.2s;
            margin-bottom: 15px;
        }

        .btn-acao:hover {
            background-color: #218838;
        }

        .vazio {
            text-align: center;
            padding: 30px;
            font-size: 1rem;
            color: #666;
        }

        .btn-voltar {
            color: #004080;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            margin-top: 10px;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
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