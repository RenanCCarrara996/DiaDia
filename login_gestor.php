<?php
// A sessão PRECISA iniciar aqui em cima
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
        // Busca o usuário pelo e-mail
        $sql = "SELECT * FROM usuario WHERE email = ?";
        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $usuario = mysqli_fetch_assoc($result);

                // Verifica a senha e SE O PERFIL É DE GESTOR/ADMIN
                if (password_verify($senha, $usuario['senha_hash'])) {
                    
                    if ($usuario['perfil'] === 'gestor' || $usuario['perfil'] === 'admin') {
                        // Salvando dados essenciais na Sessão
                        $_SESSION['id_usuario'] = $usuario['id_usuario'];
                        $_SESSION['email'] = $usuario['email'];
                        $_SESSION['nome'] = $usuario['nome'];
                        $_SESSION['perfil'] = $usuario['perfil'];

                        header("Location: painel_gestor.php");
                        exit;
                    } else {
                        // Se for cliente, operador ou entregador tentando logar na área do gestor
                        $erro = "Acesso negado! Esta área é restrita para gestores.";
                    }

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
$page_name = "Login Gestor";
include 'header.php';
?>

<main>
    <head>
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <div class="login-container">
        <!-- Título ajustado para a cor branca -->
        <h1 class="title" style="color: #fff;">ÁREA DO GESTOR</h1>

        <?php if ($erro): ?>
            <div class="erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form class="login-form" method="POST" action="">
            <div class="input-group">
                <input type="email" name="email" placeholder="E-mail do gestor..." value="<?= htmlspecialchars($email) ?>" required>
            </div>
            <div class="input-group">
                <input type="password" name="senha" placeholder="Senha..." required>
            </div>
            <button type="submit" class="login-button">ACESSAR PAINEL</button>
            
            <div style="margin-top: 20px; text-align: center; font-size: 0.85rem;">
                <a href="index.php" style="color: #fff; text-decoration: underline;">Voltar para o login de clientes</a>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>