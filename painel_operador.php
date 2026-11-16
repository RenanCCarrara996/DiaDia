<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['operador', 'gestor', 'admin']);

// Trava de segurança: Se não for operador (ou gestor/admin), expulsa para o login
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'operador' && $_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_funcionario.php");
    exit;
}
$page_name = "Painel do Operador";
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Operador - Supermercado Dia a Dia</title>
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

        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.2s;
            font-weight: bold;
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
            background: #1e4620;
            /* Bloco container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 900px;
        }

        .title {
            font-size: 1.8rem;
            color: #ffffff;
            margin-bottom: 5px;
            text-align: center;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 30px;
            line-height: 1.5;
            text-align: center;
        }

        .card-secao {
            background-color: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .card-secao h3 {
            font-size: 1.2rem;
            color: #1e4620;
            margin-top: 0;
            margin-bottom: 12px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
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
            color: white;
        }

        .btn-primary {
            background-color: #1e4620;
        }

        .btn-primary:hover {
            background-color: #153216;
        }

        .btn-success {
            background-color: #2e7d32;
        }

        .btn-success:hover {
            background-color: #1b5e20;
        }

        /* Responsividade e Fluidez Mobile */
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
        <a href="painel_operador.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <!-- Redireciona para o arquivo de logout que fizemos na pasta php -->
        <a href="logout.php" class="btn-logout">Sair / Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Painel do Operador</h1>
            <p class="subtitle">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome'] ?? 'Operador') ?>! Organize as
                separações de pedidos e gerencie a quantidade em estoque.</p>

            <!-- Seção de Separação de Pedidos (UC09) -->
            <div class="card-secao">
                <h3>Separação de Pedidos</h3>
                <p>
                    Acesse a fila de pedidos pendentes para assumir a separação, marcar os itens recolhidos e liberar o
                    pedido para entrega ou retirada.
                </p>

                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_pedidos_separacao.php" class="btn-acao btn-primary">
                        Ver Fila de Pedidos
                    </a>
                </div>
            </div>

            <!-- Seção de Controle de Estoque (UC08) -->
            <div class="card-secao">
                <h3>Controle de Estoque</h3>
                <p>
                    Localize produtos no catálogo para atualizar rapidamente as quantidades disponíveis, evitando vendas
                    de itens em falta.
                </p>

                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="gerenciar_estoque.php" class="btn-acao btn-success">
                        Atualizar Quantidades
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>