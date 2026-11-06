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
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #0b4f26;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .logo-header {
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
            text-decoration: none;
        }
        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-logout:hover {
            background-color: #c9302c;
        }
        .dashboard-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .title {
            color: #0b4f26;
            margin-bottom: 5px;
            margin-top: 0;
        }
        .subtitle {
            color: #666;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        .btn-novo {
            display: inline-block;
            background-color: #2e7d32;
            color: white;
            padding: 10px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }
        .btn-novo:hover {
            background-color: #245f27;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }
        th {
            background-color: #0b4f26;
            color: white;
        }
        tr:hover {
            background-color: #f9f9f9;
        }
        .estoque-baixo {
            color: #d9534f;
            font-weight: bold;
        }
        .sem-registros {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
        .btn-voltar-link {
            display: inline-block;
            margin-top: 20px;
            color: #0b4f26;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-voltar-link:hover {
            text-decoration: underline;
        }
        footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 0.85rem;
            margin-top: 40px;
        }
    </style>
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="logo-header">Supermercado Dia a Dia</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Inventário de Produtos</h1>
            <p class="subtitle">Consulte o catálogo de produtos e os níveis atuais de stock.</p>

            <a href="cadastrar_produto.php" class="btn-novo">+ Cadastrar Novo Produto</a>

            <table>
                <thead>
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>Nome do Produto</th>
                        <th>Categoria</th>
                        <th>Preço (R$)</th>
                        <th>Stock</th>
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
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="sem-registros">Nenhum produto cadastrado até ao momento.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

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