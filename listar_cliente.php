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

// Lógica de exclusão segura do cliente e dependências (endereços e pedidos)
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);
    
    // Inicia transação para garantir a integridade de todas as tabelas envolvidas
    mysqli_begin_transaction($con);

    try {
        // 1. Remove os registros da tabela pedido vinculados ao cliente
        $sql_del_ped = "DELETE FROM pedido WHERE id_cliente = ?";
        $stmt_ped = mysqli_prepare($con, $sql_del_ped);
        mysqli_stmt_bind_param($stmt_ped, "i", $id_excluir);
        mysqli_stmt_execute($stmt_ped);
        mysqli_stmt_close($stmt_ped);

        // 2. Remove os endereços vinculados ao usuário
        $sql_del_end = "DELETE FROM endereco WHERE id_usuario = ?";
        $stmt_end = mysqli_prepare($con, $sql_del_end);
        mysqli_stmt_bind_param($stmt_end, "i", $id_excluir);
        mysqli_stmt_execute($stmt_end);
        mysqli_stmt_close($stmt_end);

        // 3. Remove o usuário cliente
        $sql_del_user = "DELETE FROM usuario WHERE id_usuario = ? AND perfil = 'cliente'";
        $stmt_user = mysqli_prepare($con, $sql_del_user);
        mysqli_stmt_bind_param($stmt_user, "i", $id_excluir);
        mysqli_stmt_execute($stmt_user);
        mysqli_stmt_close($stmt_user);

        // Confirma a transação com sucesso
        mysqli_commit($con);
        
        $mensagem = "Cliente, pedidos e endereços associados excluídos com sucesso!";
        $tipo_alerta = "sucesso";
    } catch (Exception $e) {
        // Desfaz todas as operações em caso de erro
        mysqli_rollback($con);
        $mensagem = "Erro ao excluir cliente: " . $e->getMessage();
        $tipo_alerta = "erro";
    }
}

// Busca apenas os usuários com perfil de cliente
$sql = "SELECT id_usuario, nome, email FROM usuario WHERE perfil = 'cliente' ORDER BY nome ASC";
$resultado = mysqli_query($con, $sql);
$page_name = "Listar Clientes";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Clientes - Supermercado Dia a Dia</title>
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
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 900px;
        }

        .title {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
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

        .acoes-link {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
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

        .btn-voltar-link {
            color: #a5d6a7;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            font-weight: 600;
        }

        .btn-voltar-link:hover {
            text-decoration: underline;
            color: #ffffff;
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
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Clientes Registados</h1>
            <p class="subtitle">Consulte a lista de consumidores cadastrados no sistema.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>Nome do Cliente</th>
                        <th>E-mail</th>
                        <th style="text-align: right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
                        <?php while ($cli = mysqli_fetch_assoc($resultado)): ?>
                            <tr>
                                <td>#<?= $cli['id_usuario'] ?></td>
                                <td><?= htmlspecialchars($cli['nome']) ?></td>
                                <td><?= htmlspecialchars($cli['email']) ?></td>
                                <td style="text-align: right;">
                                    <a href="listar_cliente.php?acao=excluir&id=<?= $cli['id_usuario'] ?>" class="acoes-link link-excluir" onclick="return confirm('Tem certeza que deseja excluir este cliente, seus pedidos e endereços?');">Excluir</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="sem-registros">Nenhum cliente cadastrado até ao momento.</td>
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