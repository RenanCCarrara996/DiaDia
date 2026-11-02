<?php
// Ativar exibição de erros temporariamente para ajudar a debugar
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Credenciais do banco remoto (Alwaysdata)[cite: 1]
$host = "mysql-diadia.alwaysdata.net"; 
$usuario_db = "SEU_USUARIO_ALWAYSDATA";
$senha_db = "SUA_SENHA_ALWAYSDATA";
$banco = "diadia_supermercado";

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Tenta conectar ao banco remoto
    $conexao = new mysqli($host, $usuario_db, $senha_db, $banco);

    if ($conexao->connect_error) {
        die("Erro na conexão: " . $conexao->connect_error);
    }

    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha_pura = $_POST['senha'];
    $perfil = $_POST['perfil'];

    // Criptografa a senha para salvar no banco
    $senha_hash = password_hash($senha_pura, PASSWORD_DEFAULT);

    $sql = "INSERT INTO usuario (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)";
    $stmt = $conexao->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ssss", $nome, $email, $senha_hash, $perfil);
        
        if ($stmt->execute()) {
            $mensagem = "Cadastro realizado com sucesso!";
        } else {
            $mensagem = "Erro ao cadastrar: " . $stmt->error;
        }
        
        $stmt->close();
    } else {
        $mensagem = "Erro na preparação da query: " . $conexao->error;
    }

    $conexao->close();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro - Dia a Dia Supermercado</title>
</head>
<body>
    <h2>Cadastro de Usuário</h2>

    <?php if (!empty($mensagem)) : ?>
        <p><strong><?php echo $mensagem; ?></strong></p>
    <?php endif; ?>

    <!-- O action aponta para o próprio arquivo cadastro_user.php -->
    <form action="cadastro_user.php" method="POST">
        <label>Nome:</label><br>
        <input type="text" name="nome" required><br><br>

        <label>E-mail:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Senha:</label><br>
        <input type="password" name="senha" required><br><br>

        <label>Perfil:</label><br>
        <select name="perfil">
            <option value="cliente">Cliente</option>
            <option value="admin">Admin</option>
        </select><br><br>

        <button type="submit">Cadastrar</button>
    </form>

    <!-- Widget do VLibras -->
    <div vw class="enabled">
      <div vw-access-button class="active"></div>
      <div vw-plugin-wrapper>
        <div class="vw-plugin-top-wrapper"></div>
      </div>
    </div>
    <script src="https://vlibras.gov.br/app/vlibras-plugin.js"></script>
    <script>
      new window.VLibras.Widget('https://vlibras.gov.br/app');
    </script>
</body>
</html>