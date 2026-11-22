<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['operador', 'gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$is_gestor = is_gestor();
$link_painel = $is_gestor ? 'painel_gestor.php' : 'painel_operador.php';
$mensagem = '';
$tipo_alerta = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. ATUALIZAR ESTOQUE (Operador e Gestor)
    if (isset($_POST['atualizar_estoque'])) {
        $id_produto = intval($_POST['id_produto'] ?? 0);
        $nova_qtd = intval($_POST['qtd_estoque'] ?? -1);

        if ($id_produto > 0 && $nova_qtd >= 0) {
            $stmt_upd = mysqli_prepare($con, "UPDATE produto SET qtd_estoque = ? WHERE id_produto = ? AND ativo = 1");
            if ($stmt_upd) {
                mysqli_stmt_bind_param($stmt_upd, "ii", $nova_qtd, $id_produto);
                if (mysqli_stmt_execute($stmt_upd)) {
                    $mensagem = "Estoque atualizado para {$nova_qtd} unidade(s)!";
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem = "Erro ao atualizar estoque: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_upd);
            }
        } else {
            $mensagem = "A quantidade não pode ser negativa.";
            $tipo_alerta = "erro";
        }
    }

    // 2. EXCLUIR / INATIVAR PRODUTO (Exclusivo Gestor/Admin)
    elseif (isset($_POST['excluir_produto'])) {
        if (!$is_gestor) {
            $mensagem = "Acesso negado: apenas gestores podem excluir produtos.";
            $tipo_alerta = "erro";
        } else {
            $id_excluir = intval($_POST['id_produto'] ?? 0);
            if ($id_excluir > 0) {
                try {
                    $stmt_del = mysqli_prepare($con, "DELETE FROM produto WHERE id_produto = ?");
                    if ($stmt_del) {
                        mysqli_stmt_bind_param($stmt_del, "i", $id_excluir);
                        mysqli_stmt_execute($stmt_del);
                        mysqli_stmt_close($stmt_del);

                        $mensagem = "Produto removido com sucesso!";
                        $tipo_alerta = "sucesso";
                    }
                } catch (mysqli_sql_exception $e) {
                    if ($e->getCode() === 1451) {
                        $stmt_inativar = mysqli_prepare($con, "UPDATE produto SET ativo = 0, qtd_estoque = 0 WHERE id_produto = ?");
                        if ($stmt_inativar) {
                            mysqli_stmt_bind_param($stmt_inativar, "i", $id_excluir);
                            mysqli_stmt_execute($stmt_inativar);
                            mysqli_stmt_close($stmt_inativar);
                        }
                        $mensagem = "Produto inativado e removido da loja (mantido no histórico por já possuir pedidos vinculados).";
                        $tipo_alerta = "sucesso";
                    } else {
                        $mensagem = "Erro ao excluir produto: " . $e->getMessage();
                        $tipo_alerta = "erro";
                    }
                }
            }
        }
    }
}

// Busca por nome ou ID (apenas produtos ativos)
$busca = trim($_GET['busca'] ?? '');
$sql_busca = "SELECT p.id_produto, p.nome_produto, p.qtd_estoque, p.preco, c.nome_categoria 
              FROM produto p 
              LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
              WHERE p.ativo = 1";

if ($busca !== '') {
    $sql_busca .= is_numeric($busca)
        ? " AND (p.nome_produto LIKE ? OR p.id_produto = ?)"
        : " AND p.nome_produto LIKE ?";
}
$sql_busca .= " ORDER BY p.nome_produto ASC";

$produtos = [];
$stmt = mysqli_prepare($con, $sql_busca);
if ($stmt) {
    if ($busca !== '') {
        $termo = "%{$busca}%";
        if (is_numeric($busca)) {
            $id_busca = intval($busca);
            mysqli_stmt_bind_param($stmt, "si", $termo, $id_busca);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $termo);
        }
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_gestor ? 'Produtos e Estoque' : 'Controle de Estoque' ?> - Supermercado Dia a Dia</title>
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

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .container {
            width: 100%;
            max-width: 1100px;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .topo-acoes {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 22px;
        }

        .container h2 {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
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
            margin-bottom: 22px;
        }

        .barra-busca input[type="text"] {
            flex: 1;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            outline: none;
            background-color: white;
        }

        .barra-busca input[type="text"]:focus {
            border-color: #2e7d32;
        }

        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 4px;
            font-size: 0.92rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-busca,
        .btn-novo {
            background-color: #2e7d32;
            color: white;
        }

        .btn-busca:hover,
        .btn-novo:hover {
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
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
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

        .badge-estoque {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.78rem;
            font-weight: bold;
            margin-left: 6px;
        }

        .badge-baixo {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .badge-zerado {
            background-color: #b71c1c;
            color: #ffffff;
        }

        .badge-ok {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .input-qtd {
            width: 80px;
            padding: 6px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            text-align: center;
        }

        .btn-salvar {
            background-color: #2e7d32;
            color: white;
            padding: 6px 12px;
            font-size: 0.88rem;
        }

        .btn-salvar:hover {
            background-color: #1b5e20;
        }

        .acoes-gestor {
            display: inline-flex;
            gap: 12px;
            align-items: center;
        }

        .link-editar {
            color: #1e4620;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .link-editar:hover {
            text-decoration: underline;
        }

        .btn-excluir {
            background: none;
            border: none;
            color: #c62828;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            padding: 0;
        }

        .btn-excluir:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .container {
                padding: 20px 14px;
            }

            .barra-busca {
                flex-direction: column;
            }

            .btn-busca,
            .btn-limpar,
            .btn-novo {
                width: 100%;
            }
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
        <a href="<?= $link_painel ?>" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="<?= $link_painel ?>" class="btn-voltar">&larr; Voltar ao Painel</a>
    </header>

    <main>
        <div class="container">
            <div class="topo-acoes">
                <div>
                    <h2><?= $is_gestor ? 'Catálogo de Produtos e Estoque' : 'Controle de Estoque' ?></h2>
                    <p class="subtitle">
                        <?= $is_gestor
                            ? 'Gerencie o catálogo, preços e quantidades disponíveis em estoque.'
                            : 'Atualize rapidamente as quantidades disponíveis dos produtos.' ?>
                    </p>
                </div>

                <?php if ($is_gestor): ?>
                    <a href="cadastrar_produto.php" class="btn btn-novo">+ Cadastrar Novo Produto</a>
                <?php endif; ?>
            </div>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="GET" class="barra-busca">
                <input type="text" name="busca" placeholder="Buscar por nome ou ID do produto..."
                    value="<?= htmlspecialchars($busca) ?>">
                <button type="submit" class="btn btn-busca">Buscar</button>
                <a href="gerenciar_estoque.php" class="btn btn-limpar">Limpar</a>
            </form>

            <div class="tabela-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 65px;">ID</th>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Estoque</th>
                            <?php if ($is_gestor): ?>
                                <th style="text-align: right;">Ações</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $p): ?>
                            <tr>
                                <td>#<?= intval($p['id_produto']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($p['nome_produto']) ?></strong>
                                    <?php if ($p['qtd_estoque'] <= 0): ?>
                                        <span class="badge-estoque badge-zerado">Esgotado</span>
                                    <?php elseif ($p['qtd_estoque'] <= 5): ?>
                                        <span class="badge-estoque badge-baixo">Estoque Baixo</span>
                                    <?php else: ?>
                                        <span class="badge-estoque badge-ok">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['nome_categoria'] ?? 'Sem Categoria') ?></td>
                                <td><?= formatar_moeda($p['preco']) ?></td>
                                <td>
                                    <form method="POST" style="display:flex; gap:8px; align-items:center; margin:0;">
                                        <input type="hidden" name="id_produto" value="<?= intval($p['id_produto']) ?>">
                                        <input type="hidden" name="atualizar_estoque" value="1">
                                        <input type="number" name="qtd_estoque" class="input-qtd"
                                            value="<?= intval($p['qtd_estoque']) ?>" min="0" required>
                                        <button type="submit" class="btn btn-salvar">Salvar</button>
                                    </form>
                                </td>

                                <?php if ($is_gestor): ?>
                                    <td style="text-align: right;">
                                        <div class="acoes-gestor">
                                            <a href="editar_produto.php?id=<?= intval($p['id_produto']) ?>"
                                                class="link-editar">Editar</a>
                                            <form method="POST" style="margin:0;"
                                                onsubmit="return confirm('Deseja realmente excluir este produto?');">
                                                <input type="hidden" name="id_produto" value="<?= intval($p['id_produto']) ?>">
                                                <input type="hidden" name="excluir_produto" value="1">
                                                <button type="submit" class="btn-excluir">Excluir</button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($produtos)): ?>
                            <tr>
                                <td colspan="<?= $is_gestor ? 6 : 5 ?>"
                                    style="text-align: center; color: #666; padding: 25px;">
                                    Nenhum produto encontrado.
                                </td>
                            </tr>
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