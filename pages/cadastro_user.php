<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

//Talvez tirar essa parte, para deixar apenas o cadastro_user ou tirar o cadastro_user e deiar apenas esse do index.php

// Puxa a conexão pronta do arquivo central do projeto
require './php/conexao.php';

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificamos se a conexão veio do arquivo externo
    if (!isset($conexao) || $conexao->connect_error) {
        die("Erro na conexão com o banco de dados.");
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