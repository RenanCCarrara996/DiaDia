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

        .admin-header a {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .admin-header a:hover {
            text-decoration: underline;
        }

        .admin-header span {
            font-size: 1rem;
            font-weight: bold;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .container h2 {
            font-size: 1.5rem;
            color: #004080;
            margin-bottom: 20px;
        }

        .msg {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .barra-busca {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .barra-busca input[type="text"] {
            flex: 1;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s;
        }

        .barra-busca input[type="text"]:focus {
            border-color: #004080;
        }

        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 4px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-busca {
            background-color: #004080;
            color: white;
        }

        .btn-busca:hover {
            background-color: #003060;
        }

        .tabela-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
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

        .input-qtd {
            width: 80px;
            padding: 6px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            outline: none;
        }

        .input-qtd:focus {
            border-color: #004080;
        }

        .btn-salvar {
            background-color: #28a745;
            color: white;
            padding: 6px 12px;
            font-size: 0.9rem;
        }

        .btn-salvar:hover {
            background-color: #218838;
        }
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
            <a href="gerenciar_estoque.php" class="btn" style="background: #666; color: white;">Limpar</a>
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
                    <?php if (empty($produtos)) echo "<tr><td colspan='5' style='text-align: center; color: #666;'>Nenhum produto encontrado.</td></tr>"; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>