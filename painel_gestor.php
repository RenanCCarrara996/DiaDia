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
   <link rel="stylesheet" href="assets/css/style.css">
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