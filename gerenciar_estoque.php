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
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 30px; background-color: #0b4f26; }
        .admin-header a { color: white; text-decoration: none; font-weight: bold; }
        .container { max-width: 900px; margin: 30px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .barra-busca { display: flex; gap: 10px; margin-bottom: 20px; }
        .barra-busca input { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .btn { padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; color: white; font-weight: bold; text-decoration: none; }
        .btn-busca { background-color: #0b4f26; }
        .btn-salvar { background-color: #2e7d32; padding: 6px 12px; }
        
        /* Container com rolagem para a tabela */
        .tabela-container {
            max-height: 400px; /* Altura limite para gerar rolagem */
            overflow-y: auto; 
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        table { width: 100%; border-collapse: collapse; }
        thead th { background-color: #f1f1f1; position: sticky; top: 0; padding: 12px; text-align: left; border-bottom: 2px solid #ccc; z-index: 1; }
        tbody td { padding: 12px; border-bottom: 1px solid #eee; }
        .input-qtd { width: 70px; padding: 5px; text-align: center; }
        .msg { padding: 10px; background: #d4edda; color: #155724; border-radius: 4px; margin-bottom: 15px; }
    </style>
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