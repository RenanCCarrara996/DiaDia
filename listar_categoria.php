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

// Lógica de exclusão de categoria, caso acionada via GET
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);
    
    // Verifica se existem produtos associados a esta categoria antes de excluir
    $sql_check = "SELECT COUNT(*) as total FROM produto WHERE id_categoria = ?";
    $stmt_c = mysqli_prepare($con, $sql_check);
    if ($stmt_c) {
        mysqli_stmt_bind_param($stmt_c, "i", $id_excluir);
        mysqli_stmt_execute($stmt_c);
        $res_c = mysqli_stmt_get_result($stmt_c);
        $row_c = mysqli_fetch_assoc($res_c);
        mysqli_stmt_close($stmt_c);

        if ($row_c['total'] > 0) {
            $mensagem = "Não é possível excluir esta categoria porque existem produtos associados a ela!";
            $tipo_alerta = "erro";
        } else {
            $sql_del = "DELETE FROM categoria WHERE id_categoria = ?";
            $stmt_d = mysqli_prepare($con, $sql_del);
            if ($stmt_d) {
                mysqli_stmt_bind_param($stmt_d, "i", $id_excluir);
                if (mysqli_stmt_execute($stmt_d)) {
                    $mensagem = "Categoria excluída com sucesso!";
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem = "Erro ao excluir categoria: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_d);
            }
        }
    }
}

// Busca todas as categorias cadastradas
$sql = "SELECT id_categoria, nome_categoria FROM categoria ORDER BY nome_categoria ASC";
$resultado = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Categorias - Supermercado Dia a Dia</title>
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

        .logo-header {
            color: white;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: bold;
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
            max-width: 800px;
        }

        .title {
            font-size: 1.5rem;
            color: #004080;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #666;
            margin-bottom: 20px;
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
            margin-bottom: 20px;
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
            margin-bottom: 25px;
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

        .acoes-link {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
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

        .btn-voltar-link {
            color: #004080;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            font-weight: 600;
        }

        .btn-voltar-link:hover {
            text-decoration: underline;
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
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Categorias Cadastradas</h1>
            <p class="subtitle">Visualize e controle as seções de produtos do supermercado.</p>

            <a href="cadastrar_categoria.php" class="btn-novo">+ Cadastrar Nova Categoria</a>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Nome da Categoria</th>
                        <th style="text-align: right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
                        <?php while ($cat = mysqli_fetch_assoc($resultado)): ?>
                            <tr>
                                <td>#<?= $cat['id_categoria'] ?></td>
                                <td><?= htmlspecialchars($cat['nome_categoria']) ?></td>
                                <td style="text-align: right;">
                                    <a href="listar_categoria.php?acao=excluir&id=<?= $cat['id_categoria'] ?>" class="acoes-link link-excluir" onclick="return confirm('Tem certeza que deseja excluir esta categoria?');">Excluir</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="sem-registros">Nenhuma categoria cadastrada até ao momento.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div>
                <a href="painel_gestor.php" class="btn-voltar-link">&larr; Voltar ao Painel do Gestor</a>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>