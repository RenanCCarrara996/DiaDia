<?php
// A sessão precisa começar ANTES de qualquer saída (eco, aviso, espaço em branco).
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
$funcionario = null;

// Obtém o ID do funcionário via GET
$id_usuario = intval($_GET['id'] ?? 0);

if ($id_usuario <= 0) {
    header("Location: listar_funcionario.php");
    exit;
}

// Processamento do formulário de atualização
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $perfil = trim($_POST['perfil'] ?? '');
    $nova_senha = trim($_POST['senha'] ?? '');

    if (empty($nome) || empty($email) || empty($perfil)) {
        $mensagem = "Preencha todos os campos obrigatórios!";
        $tipo_alerta = "erro";
    } elseif ($perfil !== 'operador' && $perfil !== 'entregador') {
        $mensagem = "Perfil selecionado inválido!";
        $tipo_alerta = "erro";
    } else {
        // Verifica se o e-mail já pertence a outro usuário
        $sql_ver = "SELECT id_usuario FROM usuario WHERE email = ? AND id_usuario != ?";
        $stmt_v = mysqli_prepare($con, $sql_ver);
        mysqli_stmt_bind_param($stmt_v, "si", $email, $id_usuario);
        mysqli_stmt_execute($stmt_v);
        mysqli_stmt_store_result($stmt_v);

        if (mysqli_stmt_num_rows($stmt_v) > 0) {
            $mensagem = "Este e-mail já está em uso por outro utilizador!";
            $tipo_alerta = "erro";
        } else {
            // Atualiza com ou sem alteração de senha
            if (!empty($nova_senha)) {
                $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $sql_up = "UPDATE usuario SET nome = ?, email = ?, senha_hash = ?, perfil = ? WHERE id_usuario = ?";
                $stmt_u = mysqli_prepare($con, $sql_up);
                mysqli_stmt_bind_param($stmt_u, "ssssi", $nome, $email, $senha_hash, $perfil, $id_usuario);
            } else {
                $sql_up = "UPDATE usuario SET nome = ?, email = ?, perfil = ? WHERE id_usuario = ?";
                $stmt_u = mysqli_prepare($con, $sql_up);
                mysqli_stmt_bind_param($stmt_u, "sssi", $nome, $email, $perfil, $id_usuario);
            }

            if (mysqli_stmt_execute($stmt_u)) {
                $mensagem = "Dados do funcionário atualizados com sucesso!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Erro ao atualizar dados: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt_u);
        }
        mysqli_stmt_close($stmt_v);
    }
}

// Busca os dados atuais do funcionário para preencher o formulário
$sql_busca = "SELECT id_usuario, nome, email, perfil FROM usuario WHERE id_usuario = ? AND perfil IN ('operador', 'entregador')";
$stmt_b = mysqli_prepare($con, $sql_busca);
mysqli_stmt_bind_param($stmt_b, "i", $id_usuario);
mysqli_stmt_execute($stmt_b);
$resultado = mysqli_stmt_get_result($stmt_b);

if ($resultado && mysqli_num_rows($resultado) > 0) {
    $funcionario = mysqli_fetch_assoc($resultado);
} else {
    header("Location: listar_funcionario.php");
    exit;
}
mysqli_stmt_close($stmt_b);
$page_name = "Editar Funcionário";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Funcionário - Supermercado Dia a Dia</title>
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
        <a href="listar_funcionario.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <div style="display: flex; align-items: center; gap: 20px;">
            <a href="listar_funcionario.php" class="btn-voltar">&larr; Voltar à Lista</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Editar Funcionário</h1>
            <p class="subtitle">Atualize as informações cadastrais do colaborador.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($funcionario['nome']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail de Acesso:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($funcionario['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="senha">Nova Senha <span style="font-weight: normal; color: #a5d6a7;">(Deixe em branco para manter a atual)</span>:</label>
                    <input type="password" id="senha" name="senha" placeholder="Preencha apenas se desejar alterar...">
                </div>

                <div class="form-group">
                    <label for="perfil">Cargo / Perfil:</label>
                    <select id="perfil" name="perfil" required>
                        <option value="operador" <?= ($funcionario['perfil'] === 'operador') ? 'selected' : '' ?>>Operador(a)</option>
                        <option value="entregador" <?= ($funcionario['perfil'] === 'entregador') ? 'selected' : '' ?>>Entregador(a)</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Salvar Alterações</button>
            </form>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>