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

// Processamento do formulário de cadastro de categoria
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome_categoria = trim($_POST['nome_categoria'] ?? '');

    if (empty($nome_categoria)) {
        $mensagem = "O nome da categoria não pode estar vazio!";
        $tipo_alerta = "erro";
    } else {
        // Insere a nova categoria utilizando prepared statement
        $sql = "INSERT INTO categoria (nome_categoria) VALUES (?)";
        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $nome_categoria);
            if (mysqli_stmt_execute($stmt)) {
                $mensagem = "Categoria cadastrada com sucesso!";
                $tipo_alerta = "sucesso";
                $nome_categoria = ''; // Limpa o campo após o sucesso
            } else {
                $mensagem = "Erro ao cadastrar categoria: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt);
        } else {
            $mensagem = "Erro na preparação da consulta: " . mysqli_error($con);
            $tipo_alerta = "erro";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Categoria - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Cadastrar Categoria</h1>
            <p class="subtitle">Adicione uma nova secção para organizar os produtos.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome_categoria">Nome da Categoria:</label>
                    <input type="text" id="nome_categoria" name="nome_categoria" placeholder="Ex: Hortifrúti, Bebidas, Limpeza..." value="<?= htmlspecialchars($nome_categoria ?? '') ?>" required>
                </div>

                <button type="submit" class="btn-submit">Cadastrar Categoria</button>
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