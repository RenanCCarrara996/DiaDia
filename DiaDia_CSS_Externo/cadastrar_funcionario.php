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
    $perfil = trim($_POST['perfil'] ?? '');

    // Validações básicas
    if (empty($nome) || empty($email) || empty($senha) || empty($perfil)) {
        $mensagem = "Preencha todos os campos obrigatórios!";
        $tipo_alerta = "erro";
    } elseif ($perfil !== 'operador' && $perfil !== 'entregador') {
        $mensagem = "Perfil selecionado inválido!";
        $tipo_alerta = "erro";
    } else {
        // Verifica se o e-mail já existe no banco
        $sql_verifica = "SELECT id_usuario FROM usuario WHERE email = ?";
        $stmt_v = mysqli_prepare($con, $sql_verifica);
        mysqli_stmt_bind_param($stmt_v, "s", $email);
        mysqli_stmt_execute($stmt_v);
        mysqli_stmt_store_result($stmt_v);

        if (mysqli_stmt_num_rows($stmt_v) > 0) {
            $mensagem = "Este e-mail já está cadastrado no sistema!";
            $tipo_alerta = "erro";
        } else {
            // Criptografa a senha com Bcrypt
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            // Insere o novo funcionário
            $sql_insere = "INSERT INTO usuario (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)";
            $stmt_i = mysqli_prepare($con, $sql_insere);

            if ($stmt_i) {
                mysqli_stmt_bind_param($stmt_i, "ssss", $nome, $email, $senha_hash, $perfil);
                if (mysqli_stmt_execute($stmt_i)) {
                    $mensagem = "Funcionário cadastrado com sucesso!";
                    $tipo_alerta = "sucesso";
                    $nome = $email = ''; // Limpa os campos após sucesso
                } else {
                    $mensagem = "Erro ao cadastrar funcionário: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_i);
            } else {
                $mensagem = "Erro na preparação da query: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
        }
        mysqli_stmt_close($stmt_v);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Funcionário - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container container-sm">
            <h1 class="title">Cadastrar Funcionário</h1>
            <p class="subtitle">Insira as informações do novo operador ou entregador do Supermercado Dia a Dia.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" placeholder="Digite o nome do funcionário..." value="<?= htmlspecialchars($nome ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail de Acesso:</label>
                    <input type="email" id="email" name="email" placeholder="email@diadia.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" placeholder="Insira a senha..." required>
                </div>

                <div class="form-group">
                    <label for="perfil">Cargo / Perfil:</label>
                    <select id="perfil" name="perfil" required>
                        <option value="">Selecione o perfil...</option>
                        <option value="operador">Operador(a)</option>
                        <option value="entregador">Entregador(a)</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Cadastrar Funcionário</button>
            </form>
        </div>
    </main>

    <footer class="admin-footer">
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>