<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trava de segurança: Apenas gestores ou admins podem acessar
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_gestor.php");
    exit;
}

require_once 'php/conexao.php';

$mensagem = '';
$tipo_alerta = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $perfil = 'cliente';

    if (empty($nome) || empty($email) || empty($senha)) {
        $mensagem = "Por favor, preencha todos os campos!";
        $tipo_alerta = "erro";
    } else {
        // Verifica se o e-mail já existe
        $sql_check = "SELECT id_usuario FROM usuario WHERE email = ?";
        $stmt_c = mysqli_prepare($con, $sql_check);
        mysqli_stmt_bind_param($stmt_c, "s", $email);
        mysqli_stmt_execute($stmt_c);
        mysqli_stmt_store_result($stmt_c);

        if (mysqli_stmt_num_rows($stmt_c) > 0) {
            $mensagem = "Este e-mail já está cadastrado no sistema!";
            $tipo_alerta = "erro";
        } else {
            // Criptografa a senha com password_hash
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuario (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($con, $sql);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssss", $nome, $email, $senha_hash, $perfil);
                if (mysqli_stmt_execute($stmt)) {
                    $mensagem = "Cliente cadastrado com sucesso!";
                    $tipo_alerta = "sucesso";
                    $nome = '';
                    $email = '';
                } else {
                    $mensagem = "Erro ao cadastrar cliente: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt);
            }
        }
        mysqli_stmt_close($stmt_c);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Cliente - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Cadastrar Novo Cliente</h1>
            <p class="subtitle">Adicione um novo consumidor à plataforma.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" placeholder="Ex: Maria Silva" value="<?= htmlspecialchars($nome ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" placeholder="cliente@email.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Palavra-passe temporária:</label>
                    <input type="password" id="senha" name="senha" placeholder="********" required>
                </div>

                <button type="submit" class="btn-submit">Cadastrar Cliente</button>
            </form>

            <div style="text-align: center;">
                <a href="painel_gestor.php" class="btn-voltar-link">&larr; Voltar ao Painel do Gestor</a>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>