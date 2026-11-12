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
    <link rel="stylesheet" href="assets/css/style.css">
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