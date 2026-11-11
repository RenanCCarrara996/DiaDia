<?php
// A sessão PRECISA iniciar aqui em cima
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
$funcionario = null;

// Obtém o ID do funcionário via GET
$id_usuario = intval($_GET['id'] ?? 0);

if ($id_usuario <= 0) {
    header("Location: listar_funcionario.php");
    exit;
}

// Processamento do formulário de atualização
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $perfil = trim($_POST['perfil'] ?? '');
    $nova_senha = trim($_POST['senha'] ?? '');

    if (empty($nome) || empty($email) || empty($perfil)) {
        $mensagem = "Preencha todos os campos obrigatórios!";
        $tipo_alerta = "erro";
    } elseif ($perfil !== 'operador' && $perfil !== 'entregador') {
        $mensagem = "Perfil selecionado inválido!";
        $tipo_alerta = "erro";
    } else {
        // Verifica se o e-mail já pertence a outro usuário
        $sql_ver = "SELECT id_usuario FROM usuario WHERE email = ? AND id_usuario != ?";
        $stmt_v = mysqli_prepare($con, $sql_ver);
        mysqli_stmt_bind_param($stmt_v, "si", $email, $id_usuario);
        mysqli_stmt_execute($stmt_v);
        mysqli_stmt_store_result($stmt_v);

        if (mysqli_stmt_num_rows($stmt_v) > 0) {
            $mensagem = "Este e-mail já está em uso por outro utilizador!";
            $tipo_alerta = "erro";
        } else {
            // Atualiza com ou sem alteração de senha
            if (!empty($nova_senha)) {
                $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $sql_up = "UPDATE usuario SET nome = ?, email = ?, senha_hash = ?, perfil = ? WHERE id_usuario = ?";
                $stmt_u = mysqli_prepare($con, $sql_up);
                mysqli_stmt_bind_param($stmt_u, "ssssi", $nome, $email, $senha_hash, $perfil, $id_usuario);
            } else {
                $sql_up = "UPDATE usuario SET nome = ?, email = ?, perfil = ? WHERE id_usuario = ?";
                $stmt_u = mysqli_prepare($con, $sql_up);
                mysqli_stmt_bind_param($stmt_u, "sssi", $nome, $email, $perfil, $id_usuario);
            }

            if (mysqli_stmt_execute($stmt_u)) {
                $mensagem = "Dados do funcionário atualizados com sucesso!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Erro ao atualizar dados: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt_u);
        }
        mysqli_stmt_close($stmt_v);
    }
}

// Busca os dados atuais do funcionário para preencher o formulário
$sql_busca = "SELECT id_usuario, nome, email, perfil FROM usuario WHERE id_usuario = ? AND perfil IN ('operador', 'entregador')";
$stmt_b = mysqli_prepare($con, $sql_busca);
mysqli_stmt_bind_param($stmt_b, "i", $id_usuario);
mysqli_stmt_execute($stmt_b);
$resultado = mysqli_stmt_get_result($stmt_b);

if ($resultado && mysqli_num_rows($resultado) > 0) {
    $funcionario = mysqli_fetch_assoc($resultado);
} else {
    header("Location: listar_funcionario.php");
    exit;
}
mysqli_stmt_close($stmt_b);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Funcionário - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="listar_funcionario.php" class="btn-voltar">&larr; Voltar à Lista</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container container-sm">
            <h1 class="title">Editar Funcionário</h1>
            <p class="subtitle">Atualize as informações cadastrais do colaborador.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($funcionario['nome']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail de Acesso:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($funcionario['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Nova Senha <span style="font-weight: normal; color: #666;">(Deixe em branco para manter a atual)</span>:</label>
                    <input type="password" id="senha" name="senha" placeholder="Preencha apenas se desejar alterar...">
                </div>

                <div class="form-group">
                    <label for="perfil">Cargo / Perfil:</label>
                    <select id="perfil" name="perfil" required>
                        <option value="operador" <?= ($funcionario['perfil'] === 'operador') ? 'selected' : '' ?>>Operador(a)</option>
                        <option value="entregador" <?= ($funcionario['perfil'] === 'entregador') ? 'selected' : '' ?>>Entregador(a)</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit btn-submit-dark">Salvar Alterações</button>
            </form>
        </div>
    </main>

    <footer class="admin-footer">
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>