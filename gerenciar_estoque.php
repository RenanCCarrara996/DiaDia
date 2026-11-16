<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['operador', 'gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$mensagem = '';
$tipo_alerta = '';

// Determina o link de retorno baseado no perfil do usuário autenticado
$link_painel = (isset($_SESSION['perfil']) && ($_SESSION['perfil'] === 'gestor' || $_SESSION['perfil'] === 'admin'))
    ? 'painel_gestor.php'
    : 'painel_operador.php';

// Processa a atualização do estoque via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['atualizar_estoque'])) {
    $id_produto = intval($_POST['id_produto']);
    $nova_qtd = intval($_POST['qtd_estoque']);

    if ($nova_qtd >= 0) {
        $sql_upd = "UPDATE produto SET qtd_estoque = ? WHERE id_produto = ?";
        $stmt_upd = mysqli_prepare($con, $sql_upd);
        if ($stmt_upd) {
            mysqli_stmt_bind_param($stmt_upd, "ii", $nova_qtd, $id_produto);
            if (mysqli_stmt_execute($stmt_upd)) {
                $mensagem = "Estoque do produto atualizado com sucesso para {$nova_qtd} unidade(s)!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Erro ao atualizar estoque: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt_upd);
        } else {
            $mensagem = "Erro na preparação da consulta: " . mysqli_error($con);
            $tipo_alerta = "erro";
        }
    } else {
        $mensagem = "A quantidade não pode ser negativa.";
        $tipo_alerta = "erro";
    }
}

// Filtro de busca via GET (busca por nome ou ID do produto)
$busca = trim($_GET['busca'] ?? '');
$sql_busca = "SELECT p.id_produto, p.nome_produto, p.qtd_estoque, p.preco, c.nome_categoria 
              FROM produto p 
              LEFT JOIN categoria c ON p.id_categoria = c.id_categoria";

if ($busca !== '') {
    if (is_numeric($busca)) {
        $sql_busca .= " WHERE p.nome_produto LIKE ? OR p.id_produto = ?";
    } else {
        $sql_busca .= " WHERE p.nome_produto LIKE ?";
    }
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
            max-width: 1050px;
            margin: 40px auto;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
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
            font-size: 0.8rem;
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
            width: 85px;
            padding: 6px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            outline: none;
            text-align: center;
        }

        .input-qtd:focus {
            border-color: #2e7d32;
        }

        .btn-salvar {
            background-color: #2e7d32;
            color: white;
            padding: 6px 14px;
            font-size: 0.9rem;
        }

        .btn-salvar:hover {
            background-color: #1b5e20;
        }

        .btn-editar-prod {
            color: #1e4620;
            font-size: 0.85rem;
            text-decoration: none;
            font-weight: 600;
            margin-left: 8px;
        }

        .btn-editar-prod:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .admin-header {
                padding: 12px 18px;
            }

            .container {
                padding: 20px 14px;
                margin: 20px auto;
            }

            th,
            td {
                padding: 10px 12px;
                font-size: 0.88rem;
            }

            .container h2 {
                font-size: 1.4rem;
            }
        }

        @media (max-width: 480px) {
            .admin-header {
                padding: 10px 14px;
            }

            .logo-header {
                font-size: 1.05rem;
            }

            .logo-header img {
                width: 32px;
                height: 32px;
            }

            .barra-busca {
                flex-direction: column;
                gap: 8px;
            }

            .btn-busca,
            .btn-limpar {
                width: 100%;
                padding: 9px;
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

    <main style="flex: 1; display: flex; justify-content: center; align-items: center; padding: 40px 20px;">
        <div class="container">
            <h2>Gestão e Controle de Estoque</h2>
            <p class="subtitle">Atualize rapidamente as quantidades disponíveis dos produtos no estoque.</p>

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
                            <th style="width: 70px;">ID</th>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Preço Unitário</th>
                            <th style="width: 280px;">Alterar Estoque</th>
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
                                        <?php if (isset($_SESSION['perfil']) && ($_SESSION['perfil'] === 'gestor' || $_SESSION['perfil'] === 'admin')): ?>
                                            <a href="editar_produto.php?id=<?= intval($p['id_produto']) ?>"
                                                class="btn-editar-prod" title="Editar cadastro completo">Editar</a>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($produtos)): ?>
                            <tr>
                                <td colspan='5' style='text-align: center; color: #666; padding: 25px; background: #fff;'>
                                    Nenhum produto encontrado.</td>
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