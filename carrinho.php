<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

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
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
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
            background: #1e4620;
            /* Bloco container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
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

        .tabela-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 6px;
            margin-bottom: 20px;
            background-color: #ffffff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #ffffff;
        }

        th,
        td {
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

        .btn-qtd-carrinho.disabled {
            opacity: 0.35;
            cursor: not-allowed;
            pointer-events: none;
            background-color: #888;
        }

        .alerta {
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.92rem;
            text-align: center;
            font-weight: 500;
        }

        .alerta.erro {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .resumo-pedido {
            background-color: #ffffff;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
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

        /* Responsividade e Fluidez Mobile */
        @media (max-width: 768px) {
            .admin-header {
                padding: 12px 18px;
            }

            main {
                padding: 20px 12px;
            }

            .container {
                padding: 20px 14px;
            }

            th,
            td {
                padding: 10px 12px;
                font-size: 0.88rem;
            }

            .title {
                font-size: 1.35rem;
            }
        }

        @media (max-width: 480px) {
            .header-carrinho {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .btn-voltar {
                font-size: 0.88rem;
            }

            .resumo-pedido {
                padding: 15px 12px;
            }

            .resumo-linha {
                font-size: 0.9rem;
            }

            .resumo-linha.total {
                font-size: 1.15rem;
            }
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

            <?php if (isset($_SESSION['erro_carrinho'])): ?>
                <div class="alerta erro"><?= htmlspecialchars($_SESSION['erro_carrinho']) ?></div>
                <?php unset($_SESSION['erro_carrinho']); ?>
            <?php endif; ?>

            <?php
            if (!empty($_SESSION['carrinho'])):
                // Consulta o estoque atual de todos os itens presentes no carrinho
                $estoques_atuais = [];
                $ids_carrinho = array_keys($_SESSION['carrinho']);
                $ids_in = implode(',', array_map('intval', $ids_carrinho));
                $sql_est = "SELECT id_produto, qtd_estoque FROM produto WHERE id_produto IN ($ids_in)";
                $res_est = mysqli_query($con, $sql_est);
                if ($res_est) {
                    while ($r_e = mysqli_fetch_assoc($res_est)) {
                        $estoques_atuais[$r_e['id_produto']] = intval($r_e['qtd_estoque']);
                    }
                }

                $tem_problema_estoque = false;
                ?>
                <div class="tabela-wrapper">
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
                            foreach ($_SESSION['carrinho'] as $id_produto => $item):
                                $subtotal = $item['preco'] * $item['qtd'];
                                $subtotal_produtos += $subtotal;
                                $estoque_deste = $estoques_atuais[$id_produto] ?? 0;
                                $pode_aumentar = ($item['qtd'] < $estoque_deste);
                                $excede_estoque = ($item['qtd'] > $estoque_deste);
                                if ($excede_estoque || $estoque_deste <= 0) {
                                    $tem_problema_estoque = true;
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($item['nome']) ?></strong>
                                        <?php if ($estoque_deste <= 0): ?>
                                            <div style="color: #d9534f; font-size: 0.8rem; font-weight: bold;">(Produto esgotado no
                                                estoque)</div>
                                        <?php elseif ($excede_estoque): ?>
                                            <div style="color: #d9534f; font-size: 0.8rem; font-weight: bold;">(Restam apenas
                                                <?= $estoque_deste ?> un. em estoque!)
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>R$ <?= number_format($item['preco'], 2, ',', '.') ?></td>
                                    <td style="white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 8px;">
                                            <a href="carrinho_acao.php?id=<?= $id_produto ?>&acao=diminuir"
                                                class="btn-qtd-carrinho" title="Diminuir">-</a>
                                            <span
                                                style="font-weight: bold; min-width: 22px; text-align: center; display: inline-block; <?= $excede_estoque ? 'color: #d9534f;' : '' ?>"><?= $item['qtd'] ?></span>
                                            <?php if ($pode_aumentar): ?>
                                                <a href="carrinho_acao.php?id=<?= $id_produto ?>&acao=aumentar"
                                                    class="btn-qtd-carrinho" title="Aumentar">+</a>
                                            <?php else: ?>
                                                <span class="btn-qtd-carrinho disabled"
                                                    title="Estoque máximo atingido (<?= $estoque_deste ?> un.)">+</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>R$ <?= number_format($subtotal, 2, ',', '.') ?></td>
                                    <td style="text-align: right;">
                                        <a href="carrinho.php?acao=remover&id=<?= $id_produto ?>"
                                            class="link-remover">Remover</a>
                                    </td>
                                </tr>
                            <?php endforeach;
                            $total_geral = $subtotal_produtos + $taxa_entrega;
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="resumo-pedido">
                    <div class="resumo-titulo">Resumo do Carrinho</div>
                    <div class="resumo-linha">
                        <span>Taxa de entrega:</span>
                        <span style="color: #666; font-size: 0.9rem;">Calculada na finalização (Grátis para retirada)</span>
                    </div>
                    <div class="resumo-linha total">
                        <span>Subtotal dos Produtos:</span>
                        <span>R$ <?= number_format($subtotal_produtos, 2, ',', '.') ?></span>
                    </div>
                </div>

                <?php if ($tem_problema_estoque): ?>
                    <div class="alerta erro" style="margin-bottom: 15px;">
                        Alguns itens excedem o estoque disponível. Ajuste ou remova-os antes de finalizar.
                    </div>
                    <button class="btn-acao" style="background-color: #999; cursor: not-allowed;" disabled>Avançar para
                        Finalização</button>
                <?php else: ?>
                    <a href="finalizar.php" class="btn-acao">Avançar para Finalização</a>
                <?php endif; ?>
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