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
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #0b4f26;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .logo-header {
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
            text-decoration: none;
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
        .dashboard-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .title {
            color: #0b4f26;
            margin-bottom: 5px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 25px;
        }
        .card-secao {
            background: #fafafa;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .card-secao h3 {
            color: #333;
            margin-top: 0;
            margin-bottom: 15px;
            border-bottom: 2px solid #0b4f26;
            padding-bottom: 8px;
        }
        .btn-acao {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-primary { background-color: #0b4f26; color: white; }
        .btn-success { background-color: #2e7d32; color: white; }
        
        footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 0.85rem;
            margin-top: 40px;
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