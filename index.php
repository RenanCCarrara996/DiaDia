<?php
// A sessão PRECISA iniciar aqui em cima antes de tentar salvar dados nela
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php'; // Conexão com o banco (variável $con)

$erro = '';
$email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($email) || empty($senha)) {
        $erro = "Preencha todos os campos!";
    } else {
        // LOGIN EXCLUSIVO DA TABELA usuario
        $sql = "SELECT * FROM usuario WHERE email = ?";

        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $usuario = mysqli_fetch_assoc($result);

                if (password_verify($senha, $usuario['senha_hash'])) {

                    // Salvando dados essenciais na Sessão
                    $_SESSION['id_usuario'] = $usuario['id_usuario'];
                    $_SESSION['email'] = $usuario['email'];
                    $_SESSION['nome'] = $usuario['nome'];
                    $_SESSION['perfil'] = $usuario['perfil']; // cliente, gestor, operador, entregador

                    // Redirecionamento dinâmico baseado no perfil do usuário
                    if ($usuario['perfil'] === 'gestor' || $usuario['perfil'] === 'admin') {
                        header("Location: painel_gestor.php");
                    } elseif ($usuario['perfil'] === 'operador') {
                        header("Location: painel_operador.php");
                    } elseif ($usuario['perfil'] === 'entregador') {
                        header("Location: painel_entregador.php");
                    } else {
                        header("Location: home.php");
                    }
                    exit;

                } else {
                    $erro = "Email ou senha incorretos!";
                }

            } else {
                $erro = "Email ou senha incorretos!";
            }

            mysqli_stmt_close($stmt);

        } else {
            $erro = "Erro na preparação da consulta: " . mysqli_error($con);
        }
    }
}
?>
<?php
$page_name = "Login";
include 'header.php';
?>

<main>
    <head><link rel="stylesheet" href="assets/css/style.css"></head>
    <div class="login-container">
        <h1 class="title" style="color: #fff;">LOGIN</h1>

        <?php if ($erro): ?>
            <div class="erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form class="login-form" method="POST" action="">
            <div class="input-group">
                <input type="email" name="email" placeholder="Insira o email..." value="<?= htmlspecialchars($email) ?>"
                    required>
            </div>
            <div class="input-group">
                <input type="password" name="senha" placeholder="Insira a senha..." required>
            </div>
            <button type="submit" class="login-button">ENTRAR</button>

            <p style="margin-top: 15px;">Ainda não tem uma conta? <a href="cadastro_user.php">Cadastre-se</a></p>

            <!-- Links separados para Funcionários e Gestor com texto em BRANCO -->
            <div class="painel-links"
                style="margin-top: 25px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 15px; text-align: center; font-size: 0.85rem;">
                <p style="color: #fff; margin-bottom: 8px;">Acesso Restrito:</p>
                <div style="display: flex; justify-content: center; gap: 15px;">
                    <a href="login_funcionario.php"
                        style="color: #fff; text-decoration: underline; font-weight: bold;">Login Funcionários</a>
                    <a href="login_gestor.php" style="color: #fff; text-decoration: underline; font-weight: bold;">Login
                        Gestor</a>
                </div>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>