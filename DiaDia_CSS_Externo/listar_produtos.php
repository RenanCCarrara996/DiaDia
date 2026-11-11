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

// Lógica de exclusão de produto, caso acionada via GET
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);
    
    $sql_del = "DELETE FROM produto WHERE id_produto = ?";
    $stmt_d = mysqli_prepare($con, $sql_del);
    if ($stmt_d) {
        mysqli_stmt_bind_param($stmt_d, "i", $id_excluir);
        if (mysqli_stmt_execute($stmt_d)) {
            $mensagem = "Produto excluído com sucesso!";
            $tipo_alerta = "sucesso";
        } else {
            $mensagem = "Erro ao excluir produto: " . mysqli_error($con);
            $tipo_alerta = "erro";
        }
        mysqli_stmt_close($stmt_d);
    }
}

// Busca os produtos fazendo JOIN com a tabela categoria para exibir o nome da categoria
$sql = "SELECT p.id_produto, p.nome_produto, p.preco, p.qtd_estoque, c.nome_categoria 
        FROM produto p 
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria 
        ORDER BY p.nome_produto ASC";
$resultado = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Produtos - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container container-lg">
            <h1 class="title">Inventário de Produtos</h1>
            <p class="subtitle">Consulte o catálogo de produtos e os níveis atuais de stock.</p>

            <a href="cadastrar_produto.php" class="btn-novo">+ Cadastrar Novo Produto</a>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>Nome do Produto</th>
                        <th>Categoria</th>
                        <th>Preço (R$)</th>
                        <th>Stock</th>
                        <th style="text-align: right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
                        <?php while ($prod = mysqli_fetch_assoc($resultado)): ?>
                            <tr>
                                <td>#<?= $prod['id_produto'] ?></td>
                                <td><?= htmlspecialchars($prod['nome_produto']) ?></td>
                                <td><?= htmlspecialchars($prod['nome_categoria'] ?? 'Sem Categoria') ?></td>
                                <td>R$ <?= number_format($prod['preco'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="<?= ($prod['qtd_estoque'] <= 5) ? 'estoque-baixo' : '' ?>">
                                        <?= $prod['qtd_estoque'] ?> un.
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="listar_produtos.php?acao=excluir&id=<?= $prod['id_produto'] ?>" class="acoes-link link-excluir" onclick="return confirm('Tem certeza que deseja excluir este produto?');">Excluir</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="sem-registros">Nenhum produto cadastrado até ao momento.</td>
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