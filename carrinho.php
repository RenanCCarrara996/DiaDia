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
$page_name = "Carrinho de Compras";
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
            background-color: #ffffff;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .admin-header {
            background-color: #ffffff;
            color: #1e4620;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            width: 100%;
        }

        .logo-header {
            color: #1e4620;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-header:hover {
            color: #2e7d32;
        }

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .container {
            background: #1e4620; /* Bloco container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 800px;
        }

        .header-carrinho {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 15px;
        }

        .title {
            font-size: 1.6rem;
            color: #ffffff;
        }

        .header-carrinho span {
            font-size: 0.95rem;
            color: #a5d6a7;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: #ffffff;
            border-radius: 6px;
            overflow: hidden;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
            font-weight: 600;
        }

        .link-remover {
            color: #d9534f;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .link-remover:hover {
            text-decoration: underline;
        }

        .btn-qtd-carrinho {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            background-color: #2e7d32;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            font-size: 1rem;
            line-height: 1;
            transition: background 0.15s;
        }

        .btn-qtd-carrinho:hover {
            background-color: #1b5e20;
        }

        .resumo-pedido {
            background-color: #ffffff;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .resumo-titulo {
            font-size: 1.15rem;
            font-weight: bold;
            color: #1e4620;
            margin-bottom: 12px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 6px;
        }

        .resumo-linha {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 0.95rem;
            color: #444;
        }

        .resumo-linha.total {
            border-top: 1px solid #ddd;
            margin-top: 8px;
            padding-top: 12px;
            font-size: 1.25rem;
            font-weight: bold;
            color: #1e4620;
        }

        .btn-acao {
            display: block;
            width: 100%;
            background-color: #2e7d32;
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
            background-color: #1b5e20;
        }

        .vazio {
            text-align: center;
            padding: 30px;
            font-size: 1rem;
            color: #666;
            background: white;
            border-radius: 6px;
        }

        .btn-voltar-link {
            color: #a5d6a7;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            margin-top: 5px;
            font-weight: 600;
        }

        .btn-voltar-link:hover {
            text-decoration: underline;
            color: #ffffff;
        }

        footer {
            text-align: center !important;
            padding: 15px;
            background-color: #ffffff;
            color: #666;
            font-size: 0.85rem;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            border-top: 1px solid #eaeaea;
        }
    </style>
</head>
<body>

    <header class="admin-header">
        <a href="index.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="home.php" class="btn-voltar">&larr; Voltar à Loja</a>
    </header>

    <main>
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
                        $subtotal_produtos = 0;
                        $taxa_entrega = 3.00;
                        foreach ($_SESSION['carrinho'] as $id_produto => $item): 
                            $subtotal = $item['preco'] * $item['qtd'];
                            $subtotal_produtos += $subtotal;
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nome']) ?></td>
                                <td>R$ <?= number_format($item['preco'], 2, ',', '.') ?></td>
                                <td style="white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 8px;">
                                        <a href="carrinho_acao.php?id=<?= $id_produto ?>&acao=diminuir" class="btn-qtd-carrinho" title="Diminuir">-</a>
                                        <span style="font-weight: bold; min-width: 22px; text-align: center; display: inline-block;"><?= $item['qtd'] ?></span>
                                        <a href="carrinho_acao.php?id=<?= $id_produto ?>&acao=aumentar" class="btn-qtd-carrinho" title="Aumentar">+</a>
                                    </div>
                                </td>
                                <td>R$ <?= number_format($subtotal, 2, ',', '.') ?></td>
                                <td style="text-align: right;">
                                    <a href="carrinho.php?acao=remover&id=<?= $id_produto ?>" class="link-remover">Remover</a>
                                </td>
                            </tr>
                        <?php endforeach; 
                        $total_geral = $subtotal_produtos + $taxa_entrega;
                        ?>
                    </tbody>
                </table>

                <div class="resumo-pedido">
                    <div class="resumo-titulo">Resumo do Pedido</div>
                    <div class="resumo-linha">
                        <span>Subtotal dos produtos:</span>
                        <span>R$ <?= number_format($subtotal_produtos, 2, ',', '.') ?></span>
                    </div>
                    <div class="resumo-linha">
                        <span>Taxa de entrega:</span>
                        <span>R$ <?= number_format($taxa_entrega, 2, ',', '.') ?></span>
                    </div>
                    <div class="resumo-linha total">
                        <span>Total Geral:</span>
                        <span>R$ <?= number_format($total_geral, 2, ',', '.') ?></span>
                    </div>
                </div>

                <a href="finalizar.php" class="btn-acao">Avançar para Finalização</a>
            <?php else: ?>
                <div class="vazio">O seu carrinho está vazio.</div>
            <?php endif; ?>

            <div>
                <a href="index.php" class="btn-voltar-link">&larr; Continuar a Comprar</a>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>