<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'operador' && $_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_funcionario.php");
    exit;
}
require_once 'php/conexao.php';

$mensagem = '';

// Processa a atualização do estoque via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['atualizar_estoque'])) {
    $id_produto = intval($_POST['id_produto']);
    $nova_qtd = intval($_POST['qtd_estoque']);

    if ($nova_qtd >= 0) {
        $sql_upd = "UPDATE produto SET qtd_estoque = ? WHERE id_produto = ?";
        $stmt_upd = mysqli_prepare($con, $sql_upd);
        if ($stmt_upd) {
            mysqli_stmt_bind_param($stmt_upd, "ii", $nova_qtd, $id_produto);
            mysqli_stmt_execute($stmt_upd);
            $mensagem = "Estoque atualizado com sucesso!";
            mysqli_stmt_close($stmt_upd);
        }
    } else {
        $mensagem = "A quantidade não pode ser negativa.";
    }
}

// Filtro de busca via GET
$busca = trim($_GET['busca'] ?? '');
$sql_busca = "SELECT id_produto, codigo_barras, nome, qtd_estoque, preco FROM produto";
if ($busca !== '') {
    $sql_busca .= " WHERE nome LIKE ? OR codigo_barras = ?";
}

$produtos = [];
$stmt = mysqli_prepare($con, $sql_busca);
if ($stmt) {
    if ($busca !== '') {
        $termo = "%{$busca}%";
        mysqli_stmt_bind_param($stmt, "ss", $termo, $busca);
    }
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($resultado)) {
        $produtos[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Controle de Estoque - Operador</title>
   <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="admin-header">
        <a href="painel_operador.php">Voltar ao Painel</a>
        <span>Gestão de Estoque</span>
    </header>
    <div class="container">
        <h2>Atualizar Quantidades</h2>
        
        <?php if ($mensagem) echo "<div class='msg'>$mensagem</div>"; ?>

        <form method="GET" class="barra-busca">
            <input type="text" name="busca" placeholder="Buscar por nome ou código de barras..." value="<?= htmlspecialchars($busca) ?>">
            <button type="submit" class="btn btn-busca">Buscar</button>
            <a href="gerenciar_estoque.php" class="btn" style="background: #666;">Limpar</a>
        </form>

        <div class="tabela-container">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Produto</th>
                        <th>Preço</th>
                        <th>Estoque Atual</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['codigo_barras']) ?></td>
                        <td><?= htmlspecialchars($p['nome']) ?></td>
                        <td>R$ <?= number_format($p['preco'], 2, ',', '.') ?></td>
                        <td>
                            <!-- Formulário individual por linha para salvar rápido -->
                            <form method="POST" style="display:flex; gap:10px; align-items:center; margin:0;">
                                <input type="hidden" name="id_produto" value="<?= $p['id_produto'] ?>">
                                <input type="hidden" name="atualizar_estoque" value="1">
                                <input type="number" name="qtd_estoque" class="input-qtd" value="<?= $p['qtd_estoque'] ?>" min="0" required>
                                <button type="submit" class="btn btn-salvar">Salvar</button>
                            </form>
                        </td>
                        <td></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($produtos)) echo "<tr><td colspan='5'>Nenhum produto encontrado.</td></tr>"; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>