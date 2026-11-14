<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php';

$erro = '';
$email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($email) || empty($senha)) {
        $erro = "Por favor, preencha todos os campos.";
    } else {
        // Busca o usuário no banco de dados
        $sql = "SELECT id_usuario, nome, email, senha_hash, perfil FROM usuario WHERE email = ?";
        $stmt = mysqli_prepare($con, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $resultado = mysqli_stmt_get_result($stmt);

            if ($user = mysqli_fetch_assoc($resultado)) {
                // Verifica a senha hash
                if (password_verify($senha, $user['senha_hash'])) {
                    // Verifica se o usuário tem permissão de funcionário/gestor/admin
                    $_SESSION['id_usuario'] = $user['id_usuario'];
                    $_SESSION['nome'] = $user['nome'];
                    $_SESSION['perfil'] = $user['perfil'];

                    // Redireciona dependendo do perfil
                    if ($user['perfil'] === 'gestor' || $user['perfil'] === 'admin') {
                        header("Location: painel_gestor.php");
                        exit;
                    } elseif ($user['perfil'] === 'operador') {
                        header("Location: painel_operador.php");
                        exit;
                    } elseif ($user['perfil'] === 'entregador') {
                        header("Location: painel_entregador.php");
                        exit;
                    } else {
                        // Se o perfil for 'cliente', bloqueia o acesso por esta tela
                        $erro = "Acesso restrito a funcionários. Clientes devem usar o login na página principal.";

                        // Destrói a sessão que foi criada incorretamente para o cliente
                        session_unset();
                        session_destroy();
                    }
                } else {
                    $erro = "E-mail ou palavra-passe incorretos.";
                }
            } else {
                $erro = "E-mail ou palavra-passe incorretos.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $erro = "Erro interno no servidor.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login de Funcionários - Supermercado Dia a Dia</title>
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
            font-size: 1.2rem;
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
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 420px;
        }

        .title {
            font-size: 1.5rem;
            color: #ffffff;
            margin-bottom: 5px;
            text-align: center;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
            text-align: center;
        }

        .erro-msg {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #ffffff;
        }

        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s;
            background-color: white;
        }

        .form-group input:focus {
            border-color: #2e7d32;
        }

        .btn-submit {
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
            margin-bottom: 20px;
        }

        .btn-submit:hover {
            background-color: #1b5e20;
        }

        .voltar-home {
            display: block;
            text-align: center;
            color: #a5d6a7;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .voltar-home:hover {
            text-decoration: underline;
            color: #ffffff;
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
            <h1 class="title">Área do Funcionário</h1>
            <p class="subtitle">Insira as credenciais para acessar o painel.</p>

            <?php if (!empty($erro)): ?>
                <div class="erro-msg"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" placeholder="seu.email@diadia.com"
                        value="<?= htmlspecialchars($email ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" placeholder="********" required>
                </div>

                <button type="submit" class="btn-submit">Entrar no Sistema</button>
            </form>

            <a href="index.php" class="voltar-home">&larr; Voltar à Página Inicial</a>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>