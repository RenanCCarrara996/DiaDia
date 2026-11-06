<?php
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
                    $nome = $email = ''; // Limpa os campos após sucesso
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
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Funcionário - Supermercado Dia a Dia</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #0b4f26;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-voltar {
            color: white;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-logout:hover {
            background-color: #c9302c;
        }
        .dashboard-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .title {
            color: #0b4f26;
            margin-bottom: 5px;
            margin-top: 0;
        }
        .subtitle {
            color: #666;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
            font-size: 0.9rem;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 0.95rem;
        }
        .btn-submit {
            background-color: #2e7d32;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
            background-color: #245f27;
        }
        .alerta {
            padding: 12px;
            border-radius: 6px;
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
        footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 0.85rem;
            margin-top: 40px;
        }
    </style>
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
        <a href="logout.php" class="btn-logout">Logout</a>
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
                    <input type="text" id="nome" name="nome" placeholder="Digite o nome do funcionário..." value="<?= htmlspecialchars($nome ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail de Acesso:</label>
                    <input type="email" id="email" name="email" placeholder="email@diadia.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha Temporária:</label>
                    <input type="password" id="senha" name="senha" placeholder="Mínimo de caracteres seguros..." required>
                </div>

                <div class="form-group">
                    <label for="perfil">Cargo / Perfil:</label>
                    <select id="perfil" name="perfil" required>
                        <option value="">Selecione o perfil...</option>
                        <option value="operador">Operador(a)</option>
                        <option value="entregador">Entregador(a)</option>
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