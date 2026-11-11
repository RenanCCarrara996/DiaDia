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

// Lógica de exclusão de cliente, caso acionada via GET
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);
    
    $sql_del = "DELETE FROM usuario WHERE id_usuario = ? AND perfil = 'cliente'";
    $stmt_d = mysqli_prepare($con, $sql_del);
    if ($stmt_d) {
        mysqli_stmt_bind_param($stmt_d, "i", $id_excluir);
        if (mysqli_stmt_execute($stmt_d)) {
            $mensagem = "Cliente excluído com sucesso!";
            $tipo_alerta = "sucesso";
        } else {
            $mensagem = "Erro ao excluir cliente: " . mysqli_error($con);
            $tipo_alerta = "erro";
        }
        mysqli_stmt_close($stmt_d);
    }
}

// Busca apenas os usuários com perfil de cliente
$sql = "SELECT id_usuario, nome, email FROM usuario WHERE perfil = 'cliente' ORDER BY nome ASC";
$resultado = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Clientes - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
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
                                    <a href="listar_cliente.php?acao=excluir&id=<?= $cli['id_usuario'] ?>" class="acoes-link link-excluir" onclick="return confirm('Tem certeza que deseja excluir este cliente?');">Excluir</a>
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

    <footer class="admin-footer">
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>