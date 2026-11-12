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
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .admin-header {
            background-color: #004080;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .btn-voltar {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        .btn-logout {
            background-color: #dc3545;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .btn-logout:hover {
            background-color: #b52a37;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 40px 20px;
        }

        .dashboard-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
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
            font-size: 1.5rem;
            color: #004080;
        }

        .btn-novo {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 10px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .btn-novo:hover {
            background-color: #218838;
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
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }

        th {
            background-color: #f8f9fa;
            color: #444;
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
            background-color: #cce5ff;
            color: #004080;
        }

        .badge-entregador {
            background-color: #fff3cd;
            color: #856404;
        }

        .acoes-link {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            margin-left: 10px;
        }

        .link-editar {
            color: #004080;
        }

        .link-editar:hover {
            text-decoration: underline;
        }

        .link-excluir {
            color: #dc3545;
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
            text-align: center;
            padding: 15px;
            background-color: #e9ecef;
            color: #666;
            font-size: 0.85rem;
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
            <div class="top-actions">
                <div>
                    <h1 class="title">Lista de Funcionários</h1>
                    <p style="color: #666; margin: 5px 0 0 0; font-size: 0.9rem;">Colaboradores registados no sistema</p>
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