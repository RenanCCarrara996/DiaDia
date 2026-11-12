<?php
// A sessão precisa começar ANTES de qualquer saída (eco, aviso, espaço em branco).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Puxa a conexão pronta do arquivo central do projeto
require './php/conexao.php';

$mensagem = "";
$sucesso = false;
$nome = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificamos se a conexão veio do arquivo externo
    if (!isset($con) || $con->connect_error) {
        die("Erro na conexão com o banco de dados.");
    }

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha_pura = trim($_POST['senha'] ?? '');

    if (empty($nome) || empty($email) || empty($senha_pura)) {
        $mensagem = "Por favor, preencha todos os campos!";
        $sucesso = false;
    } else {
        // Criptografa a senha para salvar no banco
        $senha_hash = password_hash($senha_pura, PASSWORD_DEFAULT);

        // A coluna perfil não aceita NULL, então todo cadastro público entra como 'cliente'.
        $sql = "INSERT INTO usuario (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'cliente')";
        $stmt = $con->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sss", $nome, $email, $senha_hash);

            if ($stmt->execute()) {
                $mensagem = "Cadastro realizado com sucesso!";
                $sucesso = true;
                $nome = "";
                $email = "";
            } else {
                $mensagem = "Erro ao cadastrar: " . $stmt->error;
                $sucesso = false;
            }

            $stmt->close();
        } else {
            $mensagem = "Erro na preparação da query: " . $con->error;
            $sucesso = false;
        }

        $con->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Usuário - Supermercado Dia a Dia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        main.login-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        main.login-container h2 {
            font-size: 1.5rem;
            color: #004080;
            margin-bottom: 20px;
        }

        .login-form {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 400px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #444;
        }

        .input-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .input-group input:focus {
            outline: none;
            border-color: #004080;
        }

        .login-button {
            width: 100%;
            background-color: #004080;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            margin-bottom: 15px;
        }

        .login-button:hover {
            background-color: #003060;
        }

        .link-extra {
            text-align: center;
            font-size: 0.9rem;
            color: #666;
        }

        .link-extra a {
            color: #004080;
            text-decoration: none;
        }

        .link-extra a:hover {
            text-decoration: underline;
        }

        .sucesso {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            width: 100%;
            max-width: 400px;
        }

        .erro {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            width: 100%;
            max-width: 400px;
        }

        footer {
            text-align: center;
            padding: 15px;
            background-color: #e9ecef;
            color: #666;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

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
            <input type="text" id="nome" name="nome" placeholder="Insira o nome..." value="<?php echo htmlspecialchars($nome); ?>" required>
        </div>

        <div class="input-group">
            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" placeholder="Insira o email..." value="<?php echo htmlspecialchars($email); ?>" required>
        </div>

        <div class="input-group">
            <label for="senha">Senha:</label>
            <input type="password" id="senha" name="senha" placeholder="Insira a senha..." required>
        </div>

        <button type="submit" class="login-button">CADASTRAR</button>
        <p class="link-extra">Já tem uma conta? <a href="index.php">Faça login</a></p>
    </form>
</main>

<footer>
    Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
</footer>

</body>
</html>