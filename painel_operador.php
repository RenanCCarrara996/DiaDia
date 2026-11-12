<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trava de segurança: Se não for operador (ou gestor/admin que também queira acessar), expulsa para o login
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'operador' && $_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_funcionario.php");
    exit;
}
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
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .admin-header {
            background-color: #004080;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .logo-header {
            color: white;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: bold;
        }

        .logo-header:hover {
            text-decoration: underline;
        }

        .btn-logout {
            background-color: #dc3545;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .btn-logout:hover {
            background-color: #b52a37;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 40px 20px;
        }

        .dashboard-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 900px;
        }

        .title {
            font-size: 1.5rem;
            color: #004080;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #666;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .card-secao {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-secao h3 {
            font-size: 1.1rem;
            color: #004080;
            margin-bottom: 10px;
        }

        .btn-acao {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.95rem;
            transition: background 0.2s;
            color: white;
        }

        .btn-primary {
            background-color: #004080;
        }

        .btn-primary:hover {
            background-color: #003060;
        }

        .btn-success {
            background-color: #28a745;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        footer {
            text-align: center;
            padding: 15px;
            background-color: #e9ecef;
            color: #666;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

    <header class="admin-header">
        <a href="painel_operador.php" class="logo-header">Supermercado Dia a Dia</a>
        <!-- Redireciona para o arquivo de logout que fizemos na pasta php -->
        <a href="php/logout.php" class="btn-logout">Sair / Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Painel do Operador</h1>
            <p class="subtitle">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome'] ?? 'Operador') ?>! Organize as separações de pedidos e gerencie a quantidade em estoque.</p>

            <!-- Seção de Separação de Pedidos (UC09) -->
            <div class="card-secao">
                <h3>Separação de Pedidos</h3>
                <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                    Acesse a fila de pedidos pendentes para assumir a separação, marcar os itens recolhidos e liberar o pedido para entrega ou retirada.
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
                <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                    Localize produtos no catálogo para atualizar rapidamente as quantidades disponíveis, evitando vendas de itens em falta.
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