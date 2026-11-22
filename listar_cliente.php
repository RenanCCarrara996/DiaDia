<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$mensagem = '';
$tipo_alerta = '';

// Lógica de exclusão segura mantendo os pedidos no histórico
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);

    mysqli_begin_transaction($con);

    try {
        // 1. Desvincula o cliente dos pedidos para não perder o histórico de vendas
        $stmt_ped = mysqli_prepare($con, "UPDATE pedido SET id_cliente = NULL WHERE id_cliente = ?");
        mysqli_stmt_bind_param($stmt_ped, "i", $id_excluir);
        mysqli_stmt_execute($stmt_ped);
        mysqli_stmt_close($stmt_ped);

        // 2. Remove os endereços vinculados ao usuário
        $stmt_end = mysqli_prepare($con, "DELETE FROM endereco WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt_end, "i", $id_excluir);
        mysqli_stmt_execute($stmt_end);
        mysqli_stmt_close($stmt_end);

        // 3. Remove o usuário cliente
        $stmt_user = mysqli_prepare($con, "DELETE FROM usuario WHERE id_usuario = ? AND perfil = 'cliente'");
        mysqli_stmt_bind_param($stmt_user, "i", $id_excluir);
        mysqli_stmt_execute($stmt_user);
        mysqli_stmt_close($stmt_user);

        mysqli_commit($con);

        $mensagem = "Conta do cliente excluída com sucesso! O histórico de pedidos foi preservado.";
        $tipo_alerta = "sucesso";
    } catch (Exception $e) {
        mysqli_rollback($con);
        $mensagem = "Erro ao excluir cliente: " . $e->getMessage();
        $tipo_alerta = "erro";
    }
}

// Busca clientes + resumo de pedidos realizados
$sql = "SELECT u.id_usuario, u.nome, u.email,
               COUNT(p.id_pedido) AS qtd_pedidos,
               COALESCE(SUM(CASE WHEN p.status <> 'cancelado' THEN p.total ELSE 0 END), 0) AS total_gasto
        FROM usuario u
        LEFT JOIN pedido p ON p.id_cliente = u.id_usuario
        WHERE u.perfil = 'cliente'
        GROUP BY u.id_usuario, u.nome, u.email
        ORDER BY u.nome ASC";
$resultado = mysqli_query($con, $sql);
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
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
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
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 1000px;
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

        .tabela-wrapper {
            width: 100%;
            overflow-x: auto;
            background-color: #ffffff;
            border-radius: 6px;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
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

        .acoes-wrap {
            display: inline-flex;
            gap: 14px;
            align-items: center;
        }

        .acoes-link {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .link-pedidos {
            color: #2e7d32;
        }

        .link-pedidos:hover {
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
            <h1 class="title">Clientes Registrados</h1>
            <p class="subtitle">Consulte os consumidores cadastrados e acesse o histórico de pedidos de cada um.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <div class="tabela-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Nome do Cliente</th>
                            <th>E-mail</th>
                            <th>Pedidos</th>
                            <th>Total Comprado</th>
                            <th style="text-align: right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
                            <?php while ($cli = mysqli_fetch_assoc($resultado)): ?>
                                <tr>
                                    <td>#<?= intval($cli['id_usuario']) ?></td>
                                    <td><strong><?= htmlspecialchars($cli['nome']) ?></strong></td>
                                    <td><?= htmlspecialchars($cli['email']) ?></td>
                                    <td><?= intval($cli['qtd_pedidos']) ?> pedido(s)</td>
                                    <td><?= formatar_moeda($cli['total_gasto']) ?></td>
                                    <td style="text-align: right;">
                                        <div class="acoes-wrap">
                                            <a href="gerenciar_pedidos.php?cliente=<?= intval($cli['id_usuario']) ?>"
                                                class="acoes-link link-pedidos">Ver Pedidos</a>
                                            <a href="listar_cliente.php?acao=excluir&id=<?= intval($cli['id_usuario']) ?>"
                                                class="acoes-link link-excluir"
                                                onclick="return confirm('Tem certeza que deseja excluir a conta deste cliente?');">Excluir</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="sem-registros">Nenhum cliente cadastrado até o momento.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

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