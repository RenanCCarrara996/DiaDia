<?php
// A sessão precisa começar ANTES de qualquer saída (eco, aviso, espaço em branco).
// Isso resolve o "session_start(): Session cannot be started after headers have already been sent".
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

//Talvez tirar essa parte, para deixar apenas o cadastro_user ou tirar o cadastro_user e deiar apenas esse do index.php

// Puxa a conexão pronta do arquivo central do projeto
require './php/conexao.php';

$mensagem = "";
$sucesso = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificamos se a conexão veio do arquivo externo - MENSAGEM ESTÁ SENDO EXIBIDA AO TENTAR CADASTRAR
    if (!isset($con) || $con->connect_error) {
        die("Erro na conexão com o banco de dados.");
    }

    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha_pura = $_POST['senha'];

    // Criptografa a senha para salvar no banco
    $senha_hash = password_hash($senha_pura, PASSWORD_DEFAULT);

    // A coluna perfil não aceita NULL, então todo cadastro público entra como 'cliente'.
    // (admin só deve ser definido direto no banco)
    $sql = "INSERT INTO usuario (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'cliente')";
    $stmt = $con->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sss", $nome, $email, $senha_hash);

        if ($stmt->execute()) {
            $mensagem = "Cadastro realizado com sucesso!";
            $sucesso = true;
        } else {
            $mensagem = "Erro ao cadastrar: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $mensagem = "Erro na preparação da query: " . $con->error;
    }

    $con->close();
}
?>
<?php $page_name = "Cadastro";
include './header.php';
?>

<style>
    .login-container h2 {
        margin-bottom: 1.5rem;
        font-size: 1.4rem;
    }

    .login-container a {
        color: #fff;
        font-weight: 600;
        text-decoration: underline;
    }

    .login-container p.link-extra {
        margin-top: 1rem;
        font-size: 0.9rem;
    }

    .sucesso {
        background-color: #e6ffe9;
        color: #1b5e20;
        border-radius: 6px;
        padding: 10px;
        margin-bottom: 15px;
        font-weight: 600;
        font-size: 0.9rem;
        border: 1px solid #b7e4c0;
    }
</style>

<main class="login-container">
    <h2>Cadastro de Usuário</h2>

    <?php if (!empty($mensagem)) { ?>
        <div class="<?php echo $sucesso ? 'sucesso' : 'erro'; ?>">
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php } ?>

    <form action="cadastro_user.php" method="POST" class="login-form">
        <div class="input-group">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" placeholder="Insira o nome..." required>
        </div>

        <div class="input-group">
            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" placeholder="Insira o email..." required>
        </div>

        <div class="input-group">
            <label for="senha">Senha:</label>
            <input type="password" id="senha" name="senha" placeholder="Insira a senha..." required>
        </div>

        <button type="submit" class="login-button">CADASTRAR</button>
        <p class="link-extra">Já tem uma conta? <a href="index.php">Faça login</a></p>
    </form>
</main>

<?php include './footer.php'; ?>