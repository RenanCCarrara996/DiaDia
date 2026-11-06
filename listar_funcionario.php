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
            max-width: 950px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .top-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .title {
            color: #0b4f26;
            margin: 0;
        }
        .btn-novo {
            background-color: #2e7d32;
            color: white;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-novo:hover {
            background-color: #245f27;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }
        th {
            background-color: #f8f9fa;
            color: #333;
            font-weight: bold;
        }
        tr:hover {
            background-color: #fdfdfd;
        }
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-operador {
            background-color: #e3f2fd;
            color: #0d47a1;
        }
        .badge-entregador {
            background-color: #fff3e0;
            color: #e65100;
        }
        .acoes-link {
            margin-right: 10px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.85rem;
        }
        .link-editar { color: #0b4f26; }
        .link-editar:hover { text-decoration: underline; }
        .link-excluir { color: #d32f2f; }
        .link-excluir:hover { text-decoration: underline; }
        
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
        .sem-registros {
            text-align: center;
            padding: 30px;
            color: #666;
            font-style: italic;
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
                                    <a href="listar_funcionarios.php?acao=excluir&id=<?= $func['id_usuario'] ?>" class="acoes-link link-excluir" onclick="return confirm('Tem certeza que deseja excluir este funcionário?');">Excluir</a>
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