<?php
// A sessão PRECISA iniciar aqui em cima
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trava de segurança: Apenas gestores ou admins podem acessar
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_gestor.php");
    exit;
}

require_once 'php/conexao.php';

$mensagem = '';
$tipo_alerta = '';
$nome = '';
$email = '';
$perfil = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $perfil = trim($_POST['perfil'] ?? '');

    // Validações básicas
    if (empty($nome) || empty($email) || empty($senha) || empty($perfil)) {
        $mensagem = "Preencha todos os campos obrigatórios!";
        $tipo_alerta = "erro";
    } elseif ($perfil !== 'operador' && $perfil !== 'entregador') {
        $mensagem = "Perfil selecionado inválido!";
        $tipo_alerta = "erro";
    } else {
        // Verifica se o e-mail já existe no banco
        $sql_verifica = "SELECT id_usuario FROM usuario WHERE email = ?";
        $stmt_v = mysqli_prepare($con, $sql_verifica);
        mysqli_stmt_bind_param($stmt_v, "s", $email);
        mysqli_stmt_execute($stmt_v);
        mysqli_stmt_store_result($stmt_v);

        if (mysqli_stmt_num_rows($stmt_v) > 0) {
            $mensagem = "Este e-mail já está cadastrado no sistema!";
            $tipo_alerta = "erro";
        } else {
            // Criptografa a senha com Bcrypt
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            // Insere o novo funcionário
            $sql_insere = "INSERT INTO usuario (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)";
            $stmt_i = mysqli_prepare($con, $sql_insere);

            if ($stmt_i) {
                mysqli_stmt_bind_param($stmt_i, "ssss", $nome, $email, $senha_hash, $perfil);
                if (mysqli_stmt_execute($stmt_i)) {
                    $mensagem = "Funcionário cadastrado com sucesso!";
                    $tipo_alerta = "sucesso";
                    $nome = '';
                    $email = '';
                    $perfil = '';
                } else {
                    $mensagem = "Erro ao cadastrar funcionário: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_i);
            } else {
                $mensagem = "Erro na preparação da query: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
        }
        mysqli_stmt_close($stmt_v);
    }
}
$page_name = "Cadastrar Funcionário";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Funcionário - Supermercado Dia a Dia</title>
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
            justify-content: space-between;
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

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.2s;
            font-weight: bold;
        }

        .btn-logout:hover {
            background-color: #c9302c;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .dashboard-container {
            background: #1e4620; /* Container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 500px;
        }

        .title {
            font-size: 1.6rem;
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

        .alerta {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
        }

        .alerta.sucesso {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alerta.erro {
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.2s;
            background-color: white;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus {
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
            margin-bottom: 15px;
        }

        .btn-submit:hover {
            background-color: #1b5e20;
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
        <a href="painel_gestor.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <div style="display: flex; align-items: center; gap: 20px;">
            <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Cadastrar Funcionário</h1>
            <p class="subtitle">Insira as informações do novo operador ou entregador do Supermercado Dia a Dia.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" placeholder="Digite o nome do funcionário..." value="<?= htmlspecialchars($nome) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail de Acesso:</label>
                    <input type="email" id="email" name="email" placeholder="email@diadia.com" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" placeholder="Insira a senha..." required>
                </div>

                <div class="form-group">
                    <label for="perfil">Cargo / Perfil:</label>
                    <select id="perfil" name="perfil" required>
                        <option value="">Selecione o perfil...</option>
                        <option value="operador" <?= ($perfil === 'operador') ? 'selected' : '' ?>>Operador(a)</option>
                        <option value="entregador" <?= ($perfil === 'entregador') ? 'selected' : '' ?>>Entregador(a)</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Cadastrar Funcionário</button>
            </form>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>