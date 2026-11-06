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
        $erro = "Preencha todos os campos!"; // mantido por segurança extra
    } else {
        // LOGIN EXCLUSIVO DA TABELA usuario
        $sql = "SELECT * FROM usuario WHERE email = ?";

        // 1. Preparação da query no modo Procedural
        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            // 2. Passa os parâmetros (s = string) no modo Procedural
            mysqli_stmt_bind_param($stmt, "s", $email);

            // 3. Executa a query
            mysqli_stmt_execute($stmt);

            // 4. Pega o resultado da execução
            $result = mysqli_stmt_get_result($stmt);

            // 5. Verifica se o usuário existe
            if (mysqli_num_rows($result) > 0) {

                // 6. Transforma o resultado num array associativo
                $usuario = mysqli_fetch_assoc($result);

                // 7. A senha no banco É UM HASH (você usou password_hash no cadastro_user.php)
                // Portanto, PRECISA usar password_verify para comparar
                if (password_verify($senha, $usuario['senha_hash'])) {

                    $_SESSION['id_usuario'] = $usuario['id_usuario'];
                    $_SESSION['email'] = $usuario['email'];

                    header("Location: home.php");
                    exit;

                } else {
                    $erro = "Email ou senha incorretos!";
                }

            } else {
                $erro = "Email ou senha incorretos!";
            }

            // 8. Fecha a declaração proceduralmente
            mysqli_stmt_close($stmt);

        } else {
            // Tratamento de erro procedural
            $erro = "Erro na preparação da consulta: " . mysqli_error($con);
        }
    }
}
?>
<?php
$page_name = "Login";
include './header.php';
?>

<main>
    <div class="login-container">
        <h1 class="title">LOGIN</h1>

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
            <p>Ainda não tem uma conta? <a href="cadastro_user.php">Cadastre-se</a></p>
        </form>
    </div>

</main>

<?php include './footer.php'; ?>