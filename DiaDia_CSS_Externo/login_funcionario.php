<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php';

$erro = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($email) || empty($senha)) {
        $erro = "Por favor, preencha todos os campos.";
    } else {
        // Busca o usuário no banco de dados
        $sql = "SELECT id_usuario, nome, email, senha_hash, perfil FROM usuario WHERE email = ?";
        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $resultado = mysqli_stmt_get_result($stmt);

            if ($user = mysqli_fetch_assoc($resultado)) {
                // Verifica a senha hash
                if (password_verify($senha, $user['senha_hash'])) {
                    // Verifica se o usuário tem permissão de funcionário/gestor/admin
                    // Ajuste os perfis conforme o seu sistema (ex: operador, entregador, gestor, admin)
                    $_SESSION['id_usuario'] = $user['id_usuario'];
                    $_SESSION['nome'] = $user['nome'];
                    $_SESSION['perfil'] = $user['perfil'];

                    // Redireciona dependendo do perfil
                    // Redireciona dependendo do perfil
                    if ($user['perfil'] === 'gestor' || $user['perfil'] === 'admin') {
                        header("Location: painel_gestor.php");
                        exit;
                    } elseif ($user['perfil'] === 'operador') {
                        header("Location: painel_operador.php");
                        exit;
                    } elseif ($user['perfil'] === 'entregador') {
                        header("Location: painel_entregador.php");
                        exit;
                    } else {
                        // Se o perfil for 'cliente', bloqueia o acesso por esta tela
                        $erro = "Acesso restrito a funcionários. Clientes devem usar o login na página principal.";

                        // Destrói a sessão que foi criada incorretamente para o cliente
                        session_unset();
                        session_destroy();
                    }
                } else {
                    $erro = "E-mail ou palavra-passe incorretos.";
                }
            } else {
                $erro = "E-mail ou palavra-passe incorretos.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $erro = "Erro interno no servidor.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login de Funcionários - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <header class="admin-header">
        <a href="index.php" class="logo-header">Supermercado Dia a Dia</a>
    </header>

    <main>
        <div class="login-func-container">
            <h1 class="title">Área do Funcionário</h1>
            <p class="subtitle">Insira as credenciais para acessar o painel.</p>

            <?php if (!empty($erro)): ?>
                <div class="erro-msg"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" placeholder="seu.email@diadia.com"
                        value="<?= htmlspecialchars($email ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" placeholder="********" required>
                </div>

                <button type="submit" class="btn-submit">Entrar no Sistema</button>
            </form>

            <a href="index.php" class="voltar-home">&larr; Voltar à Página Inicial</a>
        </div>
    </main>

    <footer class="admin-footer">
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>