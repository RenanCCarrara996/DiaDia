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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container container-lg">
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

            <table class="table-light">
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

    <footer class="admin-footer">
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>