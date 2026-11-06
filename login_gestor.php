<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php';

$erro = '';
$email = '';

// Se o usuário já estiver logado como gestor/admin, manda direto pro painel (sem loop)
if (isset($_SESSION['perfil']) && ($_SESSION['perfil'] === 'gestor' || $_SESSION['perfil'] === 'admin')) {
    header("Location: painel_gestor.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($email) || empty($senha)) {
        $erro = "Preencha todos os campos!";
    } else {
        $sql = "SELECT * FROM usuario WHERE email = ?";
        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $usuario = mysqli_fetch_assoc($result);

                if (password_verify($senha, $usuario['senha_hash'])) {
                    if ($usuario['perfil'] === 'gestor' || $usuario['perfil'] === 'admin') {
                        $_SESSION['id_usuario'] = $usuario['id_usuario'];
                        $_SESSION['email'] = $usuario['email'];
                        $_SESSION['nome'] = $usuario['nome'];
                        $_SESSION['perfil'] = $usuario['perfil'];

                        header("Location: painel_gestor.php");
                        exit;
                    } else {
                        $erro = "Acesso negado! Esta área é restrita para gestores.";
                    }
                } else {
                    $erro = "E-mail ou senha incorretos!";
                }
            } else {
                $erro = "E-mail ou senha incorretos!";
            }
            mysqli_stmt_close($stmt);
        } else {
            $erro = "Erro na consulta: " . mysqli_error($con);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Gestor - Supermercado Dia a Dia</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 30px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .title {
            color: #0b4f26;
            text-align: center;
            margin-bottom: 20px;
        }
        .erro {
            background-color: #ffdddd;
            color: #d32f2f;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 0.9rem;
            text-align: center;
        }
        .input-group {
            margin-bottom: 15px;
        }
        .input-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .login-button {
            width: 100%;
            background-color: #0b4f26;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
        }
        .login-button:hover {
            background-color: #08381c;
        }
        .back-link {
            text-align: center;
            margin-top: 15px;
            font-size: 0.85rem;
        }
        .back-link a {
            color: #0b4f26;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <h1 class="title">ÁREA DO GESTOR</h1>

        <?php if (!empty($erro)): ?>
            <div class="erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <input type="email" name="email" placeholder="E-mail do gestor..." value="<?= htmlspecialchars($email) ?>" required>
            </div>
            <div class="input-group">
                <input type="password" name="senha" placeholder="Senha..." required>
            </div>
            <button type="submit" class="login-button">ACESSAR PAINEL</button>
            
            <div class="back-link">
                <a href="login.php">Voltar para o login de clientes</a>
            </div>
        </form>
    </div>

</body>
</html>