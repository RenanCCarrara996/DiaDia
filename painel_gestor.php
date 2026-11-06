<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trava de segurança: Se não for gestor ou admin, expulsa para o login
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_gestor.php");
    exit;
}

$page_name = "Painel do Gestor";
include 'header.php';
?>

<main>
    <div class="dashboard-container" style="max-width: 900px; margin: 30px auto; padding: 20px;">
        <h1 style="color: #0b4f26; margin-bottom: 5px;">Painel do Gestor</h1>
        <p style="color: #666; margin-bottom: 25px;">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome']) ?>! Gerencie a equipe e os acessos do Supermercado Dia a Dia.</p>

        <!-- Bloco de Gestão de Funcionários -->
        <div class="card-secao" style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h3 style="color: #333; margin-bottom: 15px; border-bottom: 2px solid #0b4f26; padding-bottom: 8px;">Gestão de Funcionários</h3>
            <p style="color: #555; margin-bottom: 20px; font-size: 0.95rem;">
                Escolha abaixo a operação que deseja realizar com os colaboradores (Operadores e Entregadores):
            </p>

            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="listar_funcionarios.php" style="background-color: #0b4f26; color: white; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.9rem;">
                    Listar Funcionários
                </a>
                
                <a href="cadastrar_funcionario.php" style="background-color: #2e7d32; color: white; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.9rem;">
                    Cadastrar Novo Funcionário
                </a>
                
                <a href="listar_funcionarios.php" style="background-color: #f0f0f0; color: #333; border: 1px solid #ccc; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.9rem;">
                    Alterar Dados / Gerenciar
                </a>
            </div>
        </div>

        <div style="margin-top: 30px; text-align: left;">
            <a href="logout.php" style="color: #d32f2f; text-decoration: none; font-weight: bold; font-size: 0.9rem;">Sair da Conta (Logout)</a>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>