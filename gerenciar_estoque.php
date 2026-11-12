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
$tipo_alerta = '';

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
            $tipo_alerta = "sucesso";
            mysqli_stmt_close($stmt_upd);
        }
    } else {
        $mensagem = "A quantidade não pode ser negativa.";
        $tipo_alerta = "erro";
    }
}

// Filtro de busca via GET (Corrigido de 'nome' para 'nome_produto')
$busca = trim($_GET['busca'] ?? '');
$sql_busca = "SELECT id_produto, codigo_barras, nome_produto, qtd_estoque, preco FROM produto";
if ($busca !== '') {
    $sql_busca .= " WHERE nome_produto LIKE ? OR codigo_barras = ?";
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
$page_name = "Controle de Estoque";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle de Estoque - Supermercado Dia a Dia</title>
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

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            margin: 40px auto;
            background: #1e4620; /* Bloco container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .container h2 {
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
            background-color: white;
            transition: border-color 0.2s;
        }

        .barra-busca input[type="text"]:focus {
            border-color: #2e7d32;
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
            background-color: #2e7d32;
            color: white;
        }

        .btn-busca:hover {
            background-color: #1b5e20;
        }

        .btn-limpar {
            background-color: #666;
            color: white;
        }

        .btn-limpar:hover {
            background-color: #555;
        }

        .tabela-container {
            overflow-x: auto;
            background-color: white;
            border-radius: 6px;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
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

        .input-qtd {
            width: 80px;
            padding: 6px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            outline: none;
        }

        .input-qtd:focus {
            border-color: #2e7d32;
        }

        .btn-salvar {
            background-color: #2e7d32;
            color: white;
            padding: 6px 12px;
            font-size: 0.9rem;
        }

        .btn-salvar:hover {
            background-color: #1b5e20;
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
        <a href="painel_operador.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="painel_operador.php" class="btn-voltar">&larr; Voltar ao Painel</a>
    </header>

    <main style="flex: 1; display: flex; justify-content: center; align-items: center; padding: 40px 20px;">
        <div class="container">
            <h2>Controle de Estoque</h2>
            <p class="subtitle">Atualize rapidamente as quantidades disponíveis no inventário.</p>
            
            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="GET" class="barra-busca">
                <input type="text" name="busca" placeholder="Buscar por nome ou código de barras..." value="<?= htmlspecialchars($busca) ?>">
                <button type="submit" class="btn btn-busca">Buscar</button>
                <a href="gerenciar_estoque.php" class="btn btn-limpar">Limpar</a>
            </form>

            <div class="tabela-container">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Produto</th>
                            <th>Preço</th>
                            <th>Estoque Atual</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['codigo_barras'] ?? 'N/D') ?></td>
                            <td><?= htmlspecialchars($p['nome_produto']) ?></td>
                            <td>R$ <?= number_format($p['preco'], 2, ',', '.') ?></td>
                            <td>
                                <form method="POST" style="display:flex; gap:10px; align-items:center; margin:0;">
                                    <input type="hidden" name="id_produto" value="<?= $p['id_produto'] ?>">
                                    <input type="hidden" name="atualizar_estoque" value="1">
                                    <input type="number" name="qtd_estoque" class="input-qtd" value="<?= $p['qtd_estoque'] ?>" min="0" required>
                                    <button type="submit" class="btn btn-salvar">Salvar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($produtos)): ?>
                            <tr><td colspan='4' style='text-align: center; color: #666; padding: 20px; background: #fff;'>Nenhum produto encontrado.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>
</body>
</html>