<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$msg_taxa = '';
$tipo_msg_taxa = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_taxa_entrega'])) {
    $taxa_digitada = str_replace(',', '.', trim($_POST['taxa_entrega'] ?? '0'));
    if (is_numeric($taxa_digitada) && floatval($taxa_digitada) >= 0) {
        if (salvar_taxa_entrega($taxa_digitada)) {
            $msg_taxa = "Taxa de entrega atualizada para " . formatar_moeda($taxa_digitada) . "!";
            $tipo_msg_taxa = "sucesso";
        } else {
            $msg_taxa = "Erro ao salvar a configuração da taxa.";
            $tipo_msg_taxa = "erro";
        }
    } else {
        $msg_taxa = "Informe um valor numérico válido (ex: 5,00).";
        $tipo_msg_taxa = "erro";
    }
}

$taxa_atual = obter_taxa_entrega();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Gestor - Supermercado Dia a Dia</title>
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
            font-size: 1.2rem;
            font-weight: bold;
            text-decoration: none;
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

        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            transition: background-color 0.2s;
        }

        .btn-logout:hover {
            background-color: #c9302c;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .dashboard-container {
            width: 100%;
            max-width: 900px;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .title {
            color: #ffffff;
            margin-bottom: 5px;
            font-size: 1.8rem;
            text-align: center;
        }

        .subtitle {
            color: #a5d6a7;
            margin-bottom: 30px;
            font-size: 0.95rem;
            text-align: center;
        }

        .card-secao {
            background: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .card-secao h3 {
            color: #1e4620;
            margin-top: 0;
            margin-bottom: 12px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
            font-size: 1.2rem;
        }

        .card-secao p {
            color: #555;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }

        .btn-acao {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .btn-primary {
            background-color: #1e4620;
            color: white;
        }

        .btn-primary:hover {
            background-color: #153216;
        }

        .btn-success {
            background-color: #2e7d32;
            color: white;
        }

        .btn-success:hover {
            background-color: #1b5e20;
        }

        @media (max-width: 768px) {
            .admin-header {
                padding: 12px 18px;
            }

            main {
                padding: 20px 12px;
            }

            .dashboard-container {
                padding: 20px 14px;
            }

            .title {
                font-size: 1.5rem;
            }

            .subtitle {
                font-size: 0.88rem;
                margin-bottom: 20px;
            }

            .card-secao {
                padding: 16px 14px;
            }
        }

        @media (max-width: 480px) {
            .admin-header {
                padding: 10px 14px;
            }

            .logo-header {
                font-size: 1.05rem;
            }

            .logo-header img {
                width: 32px;
                height: 32px;
            }

            .btn-logout {
                padding: 6px 12px;
                font-size: 0.82rem;
            }

            .card-secao>div {
                flex-direction: column;
                gap: 10px !important;
            }

            .btn-acao {
                width: 100%;
                text-align: center;
                padding: 11px;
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
        <a href="painel_gestor.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="logout.php" class="btn-logout">Sair / Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Painel do Gestor</h1>
            <p class="subtitle">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome'] ?? 'Gestor') ?>! Gerencie a equipe,
                as categorias, os produtos e os clientes do Supermercado Dia a Dia.</p>
            <?php if (!empty($msg_taxa)): ?>
                <div style="padding: 12px; border-radius: 5px; margin-bottom: 20px; text-align: center; font-weight: 500;
        background-color: <?= $tipo_msg_taxa === 'sucesso' ? '#d4edda' : '#f8d7da' ?>;
        color: <?= $tipo_msg_taxa === 'sucesso' ? '#155724' : '#721c24' ?>;">
                    <?= htmlspecialchars($msg_taxa) ?>
                </div>
            <?php endif; ?>

            <div class="card-secao">
                <h3>Taxa de Entrega (Delivery)</h3>
                <p>Defina o valor cobrado pelo frete nos pedidos com entrega em domicílio (atual:
                    <strong><?= formatar_moeda($taxa_atual) ?></strong>):
                </p>
                <form method="POST" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <input type="hidden" name="salvar_taxa_entrega" value="1">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <strong style="color: #1e4620;">R$</strong>
                        <input type="number" name="taxa_entrega" step="0.01" min="0" required
                            value="<?= number_format($taxa_atual, 2, '.', '') ?>"
                            style="width: 120px; padding: 9px 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 1rem;">
                    </div>
                    <button type="submit" class="btn-acao btn-success" style="border: none; cursor: pointer;">Salvar
                        Taxa</button>
                </form>
            </div>

            <div class="card-secao">
                <h3>Gestão de Pedidos</h3>
                <p>Monitore o status dos pedidos em tempo real, acompanhe separações, entregas e pagamentos:</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="gerenciar_pedidos.php" class="btn-acao btn-primary">Gerenciar Todos os Pedidos</a>
                    <a href="listar_pedidos_separacao.php" class="btn-acao btn-success">Fila de Separação</a>
                </div>
            </div>

            <div class="card-secao">
                <h3>Relatórios Gerenciais</h3>
                <p>Consulte vendas, pagamentos, estoque, entregas, ocorrências e atuação da equipe com exportação CSV ou
                    impressão:</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="relatorios.php" class="btn-acao btn-primary">Abrir Relatórios</a>
                </div>
            </div>

            <div class="card-secao">
                <h3>Gestão de Funcionários</h3>
                <p>Escolha abaixo a operação que deseja realizar com os colaboradores (Operadores e Entregadores):</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_funcionario.php" class="btn-acao btn-primary">Listar Funcionários</a>
                    <a href="cadastrar_funcionario.php" class="btn-acao btn-success">Cadastrar Novo Funcionário</a>
                </div>
            </div>

            <div class="card-secao">
                <h3>Gestão de Clientes</h3>
                <p>Visualize e adicione clientes na plataforma:</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_cliente.php" class="btn-acao btn-primary">Listar Clientes</a>
                    <a href="cadastrar_cliente.php" class="btn-acao btn-success">Cadastrar Novo Cliente</a>
                </div>
            </div>

            <div class="card-secao">
                <h3>Gestão de Categorias</h3>
                <p>Organize as seções dos produtos do supermercado:</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_categoria.php" class="btn-acao btn-primary">Listar Categorias</a>
                    <a href="cadastrar_categoria.php" class="btn-acao btn-success">Cadastrar Nova Categoria</a>
                </div>
            </div>

            <div class="card-secao">
                <h3>Gestão de Produtos e Estoque</h3>
                <p>Escolha abaixo a operação que deseja realizar com o inventário e o catálogo de produtos:</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="gerenciar_estoque.php" class="btn-acao btn-primary">Controle de Estoque</a>
                    <a href="cadastrar_produto.php" class="btn-acao btn-success">Cadastrar Novo Produto</a>
                </div>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>