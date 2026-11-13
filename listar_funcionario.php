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

// Lógica simples de exclusão de funcionário, caso acionada via GET
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);
    
    // Evita que o gestor exclua a si mesmo por segurança
    if ($id_excluir === intval($_SESSION['id_usuario'])) {
        $mensagem = "Você não pode excluir sua própria conta de gestor ativa!";
        $tipo_alerta = "erro";
    } else {
        $sql_del = "DELETE FROM usuario WHERE id_usuario = ? AND perfil IN ('operador', 'entregador')";
        $stmt_d = mysqli_prepare($con, $sql_del);
        if ($stmt_d) {
            mysqli_stmt_bind_param($stmt_d, "i", $id_excluir);
            if (mysqli_stmt_execute($stmt_d)) {
                $mensagem = "Funcionário excluído com sucesso!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Erro ao excluir funcionário: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt_d);
        }
    }
}

// Busca apenas operadores e entregadores
$sql = "SELECT id_usuario, nome, email, perfil FROM usuario WHERE perfil IN ('operador', 'entregador') ORDER BY nome ASC";
$resultado = mysqli_query($con, $sql);
$page_name = "Listar Funcionários";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Funcionários - Supermercado Dia a Dia</title>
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
            max-width: 950px;
        }

        .top-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .title {
            font-size: 1.6rem;
            color: #ffffff;
        }

        .btn-novo {
            display: inline-block;
            background-color: #2e7d32;
            color: white;
            padding: 10px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .btn-novo:hover {
            background-color: #1b5e20;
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: #ffffff;
            border-radius: 6px;
            overflow: hidden;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-operador {
            background-color: #c8e6c9;
            color: #1b5e20;
        }

        .badge-entregador {
            background-color: #fff9c4;
            color: #f57f17;
        }

        .acoes-link {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            margin-left: 10px;
        }

        .link-editar {
            color: #1e4620;
        }

        .link-editar:hover {
            text-decoration: underline;
        }

        .link-excluir {
            color: #d9534f;
        }

        .link-excluir:hover {
            text-decoration: underline;
        }

        .sem-registros {
            text-align: center;
            color: #666;
            padding: 20px;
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
            <div class="top-actions">
                <div>
                    <h1 class="title">Lista de Funcionários</h1>
                    <p style="color: #a5d6a7; margin: 5px 0 0 0; font-size: 0.9rem;">Colaboradores registados no sistema</p>
                </div>
                <a href="cadastrar_funcionario.php" class="btn-novo">+ Novo Funcionário</a>
            </div>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Cargo</th>
                        <th style="text-align: right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
                        <?php while ($func = mysqli_fetch_assoc($resultado)): ?>
                            <tr>
                                <td><?= htmlspecialchars($func['nome']) ?></td>
                                <td><?= htmlspecialchars($func['email']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $func['perfil'] ?>">
                                        <?= htmlspecialchars($func['perfil']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="editar_funcionario.php?id=<?= $func['id_usuario'] ?>" class="acoes-link link-editar">Editar</a>
                                    <a href="listar_funcionario.php?acao=excluir&id=<?= $func['id_usuario'] ?>" class="acoes-link link-excluir" onclick="return confirm('Tem certeza que deseja excluir este funcionário?');">Excluir</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="sem-registros">Nenhum funcionário cadastrado até o momento.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>