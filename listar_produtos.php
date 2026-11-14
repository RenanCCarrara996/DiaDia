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

// Processa atualização direta da quantidade de estoque pelo gestor via POST
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['atualizar_estoque'])) {
    $id_prod_upd = intval($_POST['id_produto'] ?? 0);
    $nova_qtd = intval($_POST['qtd_estoque'] ?? 0);

    if ($id_prod_upd > 0 && $nova_qtd >= 0) {
        $sql_upd = "UPDATE produto SET qtd_estoque = ? WHERE id_produto = ?";
        $stmt_u = mysqli_prepare($con, $sql_upd);
        if ($stmt_u) {
            mysqli_stmt_bind_param($stmt_u, "ii", $nova_qtd, $id_prod_upd);
            if (mysqli_stmt_execute($stmt_u)) {
                $mensagem = "Estoque do produto atualizado com sucesso para {$nova_qtd} unidade(s)!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Erro ao atualizar estoque: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt_u);
        }
    } else {
        $mensagem = "A quantidade de estoque não pode ser negativa.";
        $tipo_alerta = "erro";
    }
}

// Busca os produtos fazendo JOIN com a tabela categoria para exibir o nome da categoria
$sql = "SELECT p.id_produto, p.nome_produto, p.preco, p.qtd_estoque, c.nome_categoria 
        FROM produto p 
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria 
        ORDER BY p.nome_produto ASC";
$resultado = mysqli_query($con, $sql);
$page_name = "Listar Produtos";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Produtos - Supermercado Dia a Dia</title>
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
            background: #1e4620; /* Container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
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
            margin-bottom: 20px;
        }

        .btn-novo {
            display: inline-block;
            background-color: #2e7d32;
            color: white;
            padding: 10px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            margin-bottom: 20px;
            transition: background 0.2s;
        }

        .btn-estoque {
            display: inline-block;
            background-color: #1e4620;
            color: #ffffff;
            border: 1px solid #a5d6a7;
            padding: 10px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            margin-bottom: 20px;
            transition: all 0.2s;
        }

        .btn-estoque:hover {
            background-color: #153216;
            color: #ffffff;
        }

        .link-estoque {
            color: #2e7d32;
        }

        .link-estoque:hover {
            text-decoration: underline;
        }

        .btn-salvar-rapido {
            background-color: #2e7d32;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.82rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-salvar-rapido:hover {
            background-color: #1b5e20;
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
            -webkit-overflow-scrolling: touch;
            border-radius: 6px;
            margin-bottom: 25px;
            background-color: #ffffff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #ffffff;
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

        .estoque-baixo {
            color: #d9534f;
            font-weight: bold;
        }

        .acoes-link {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            margin-left: 10px;
        }

        .link-editar {
            color: #1e4620;
        }

        .link-editar:hover {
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

        /* Responsividade e Fluidez Mobile */
        @media (max-width: 768px) {
            .admin-header {
                padding: 12px 18px;
            }

            main {
                padding: 20px 12px;
            }

            .dashboard-container {
                padding: 20px 14px;
            }

            th, td {
                padding: 10px 12px;
                font-size: 0.88rem;
            }

            .title {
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

            .btn-logout {
                padding: 6px 12px;
                font-size: 0.82rem;
            }

            .btn-novo, .btn-estoque {
                padding: 8px 12px;
                font-size: 0.85rem;
                flex: 1 1 auto;
                text-align: center;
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
        <a href="painel_gestor.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Inventário de Produtos</h1>
            <p class="subtitle">Consulte o catálogo de produtos e os níveis atuais de estoque.</p>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px;">
                <a href="cadastrar_produto.php" class="btn-novo" style="margin-bottom: 0;">+ Cadastrar Novo Produto</a>
                <a href="gerenciar_estoque.php" class="btn-estoque" style="margin-bottom: 0;">📦 Gerenciar Estoque</a>
            </div>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <div class="tabela-wrapper">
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
                                    <form method="POST" style="display:inline-flex; gap:6px; align-items:center; margin:0;">
                                        <input type="hidden" name="id_produto" value="<?= $prod['id_produto'] ?>">
                                        <input type="hidden" name="atualizar_estoque" value="1">
                                        <input type="number" name="qtd_estoque" value="<?= $prod['qtd_estoque'] ?>" min="0" required
                                               style="width: 65px; padding: 4px 6px; border: 1px solid <?= ($prod['qtd_estoque'] <= 5) ? '#d9534f' : '#ccc' ?>; border-radius: 4px; text-align: center; font-weight: bold; <?= ($prod['qtd_estoque'] <= 5) ? 'color: #d9534f;' : '' ?>">
                                        <button type="submit" class="btn-salvar-rapido">Salvar</button>
                                    </form>
                                </td>
                                <td style="text-align: right;">
                                    <a href="gerenciar_estoque.php?busca=<?= urlencode($prod['nome_produto']) ?>" class="acoes-link link-estoque">Estoque</a>
                                    <a href="editar_produto.php?id=<?= $prod['id_produto'] ?>" class="acoes-link link-editar">Editar</a>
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