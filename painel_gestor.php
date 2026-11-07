<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trava de segurança: Se não for gestor ou admin, expulsa para o login
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_gestor.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Gestor - Supermercado Dia a Dia</title>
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
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
        <a href="logout.php" class="btn-logout">Sair / Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Painel do Gestor</h1>
            <p class="subtitle">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome'] ?? 'Gestor') ?>! Gerencie a equipe, as categorias, os produtos e os clientes do Supermercado Dia a Dia.</p>

            <!-- Seção de Gestão de Funcionários -->
            <div class="card-secao">
                <h3>Gestão de Funcionários</h3>
                <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                    Escolha abaixo a operação que deseja realizar com os colaboradores (Operadores e Entregadores):
                </p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_funcionario.php" class="btn-acao btn-primary">Listar Funcionários</a>
                    <a href="cadastrar_funcionario.php" class="btn-acao btn-success">Cadastrar Novo Funcionário</a>
                </div>
            </div>

            <!-- Seção de Gestão de Clientes -->
            <div class="card-secao">
                <h3>Gestão de Clientes</h3>
                <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                    Visualize e adicione clientes na plataforma:
                </p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_cliente.php" class="btn-acao btn-primary">Listar Clientes</a>
                    <a href="cadastrar_cliente.php" class="btn-acao btn-success">Cadastrar Novo Cliente</a>
                </div>
            </div>

            <!-- Seção de Gestão de Categorias -->
            <div class="card-secao">
                <h3>Gestão de Categorias</h3>
                <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                    Organize as seções dos produtos do supermercado:
                </p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_categoria.php" class="btn-acao btn-primary">Listar Categorias</a>
                    <a href="cadastrar_categoria.php" class="btn-acao btn-success">Cadastrar Nova Categoria</a>
                </div>
            </div>

            <!-- Seção de Gestão de Produtos -->
            <div class="card-secao">
                <h3>Gestão de Produtos</h3>
                <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                    Escolha abaixo a operação que deseja realizar com o inventário e o catálogo de produtos:
                </p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="listar_produtos.php" class="btn-acao btn-primary">Listar Produtos</a>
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