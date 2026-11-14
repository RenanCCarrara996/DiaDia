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
$page_name = "Login Gestor";
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Gestor - Supermercado Dia a Dia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #ffffff;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* HEADER PADRONIZADO (Branco com texto/logo em Verde Escuro) */
        .admin-header {
            background-color: #ffffff;
            color: #1e4620;
            padding: 15px 30px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            width: 100%;
        }

        .logo-header {
            color: #1e4620;
            text-decoration: none;
            font-size: 1.3rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-header:hover {
            color: #2e7d32;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .login-container {
            background: #1e4620; /* Bloco de login em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 420px;
        }

        .title {
            font-size: 1.6rem;
            color: #fff;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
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
        }

        .login-form {
            display: flex;
            flex-direction: column;
        }

        .input-group {
            margin-bottom: 15px;
        }

        .input-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            outline: none;
            background-color: white;
            transition: border-color 0.2s;
        }

        .input-group input:focus {
            border-color: #2e7d32;
        }

        .login-button {
            width: 100%;
            background-color: #2e7d32;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 5px;
        }

        .login-button:hover {
            background-color: #1b5e20;
        }

        /* Responsividade e Fluidez Mobile */
        @media (max-width: 480px) {
            .admin-header {
                padding: 12px 16px;
            }

            main {
                padding: 20px 14px;
            }

            .login-container {
                padding: 24px 18px;
            }

            .title {
                font-size: 1.35rem;
            }
        }

        /* FOOTER PERFEITAMENTE CENTRALIZADO */
        footer {
            text-align: center !important;
            padding: 15px;
            background-color: #ffffff;
            color: #666;
            font-size: 0.85rem;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            border-top: 1px solid #eaeaea;
        }
    </style>
</head>

<body>

    <header class="admin-header">
        <a href="index.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
    </header>

    <main>
        <div class="login-container">
            <h1 class="title">ÁREA DO GESTOR</h1>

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
                    <a href="index.php" style="color: #a5d6a7; text-decoration: underline;">Voltar para o login de clientes</a>
                </div>
            </form>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>