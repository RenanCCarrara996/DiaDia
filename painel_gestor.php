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
        .btn-secondary { background-color: #e0e0e0; color: #333; border: 1px solid #ccc; }
        .btn-logout {
            background-color: #d32f2f;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            display: inline-block;
        }
        .acoes-container {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>

<main>
    <div class="dashboard-container">
        <h1 class="title">Painel do Gestor</h1>
        <p class="subtitle">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome']) ?>! Gerencie a equipe e os acessos do Supermercado Dia a Dia.</p>

        <!-- Bloco de Gestão de Funcionários -->
        <div class="card-secao">
            <h3>Gestão de Funcionários</h3>
            <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                Escolha abaixo a operação que deseja realizar com os colaboradores (Operadores e Entregadores):
            </p>

            <div class="acoes-container">
                <a href="listar_funcionarios.php" class="btn-acao btn-primary">
                    Listar Funcionários
                </a>
                
                <a href="cadastrar_funcionario.php" class="btn-acao btn-success">
                    Cadastrar Novo Funcionário
                </a>
                
                <a href="listar_funcionarios.php" class="btn-acao btn-secondary">
                    Alterar Dados / Gerenciar
                </a>
            </div>
        </div>

        <!-- Botão de Logout Estilizado -->
        <div style="margin-top: 30px; text-align: left;">
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</main>

</body>
</html>