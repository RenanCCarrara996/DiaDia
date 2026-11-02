<?php
// Ativar exibição de erros temporariamente para ajudar a debugar
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Credenciais da Alwaysdata para o projeto "Dia a Dia"
$host = "mysql-diadia.alwaysdata.net"; 
$usuario_db = "diadia_team";
$senha_db = "Fatec2026";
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