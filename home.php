<?php
// A sessão começa antes de qualquer saída
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ativa exibição de erros para debug se precisar
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Puxa a conexão centralizada do projeto (a variável criada lá se chama $con)
require __DIR__ . '/php/conexao.php';

// Exemplo simples de busca ou listagem de produtos
$termo_busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

if (!empty($termo_busca)) {
    $sql = "SELECT * FROM produto WHERE nome LIKE ?";
    $stmt = $con->prepare($sql);
    $like = "%" . $termo_busca . "%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    // Lista os produtos cadastrados
    $sql = "SELECT * FROM produto LIMIT 6";
    $resultado = $con->query($sql);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Início - Dia a Dia Supermercado</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #fefefe;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 1rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .search-bar {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .banner {
            background-color: #0e7500;
            color: #fff;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .categories {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            margin-bottom: 1rem;
        }

        .cat-btn {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            cursor: pointer;
            white-space: nowrap;
        }

        .cat-btn.active {
            background-color: #2e7d32;
            color: #fff;
        }

        h3 {
            margin-bottom: 0.75rem;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .product-card {
            position: relative;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.75rem;
        }

        .price {
            color: #0e7500;
            font-weight: 600;
            margin-top: 4px;
        }

        .add-btn {
            position: absolute;
            right: 8px;
            bottom: 8px;
            width: 30px;
            height: 30px;
            border: none;
            border-radius: 50%;
            background-color: #2e7d32;
            color: #fff;
            font-size: 1.2rem;
            cursor: pointer;
        }

        .add-btn:hover {
            background-color: #1b5e20;
        }
    </style>
</head>
<body>

    <!-- Cabeçalho (Baseado na Figura 5 do PDF) -->
    <div class="header">
        <div>
            <small>Olá, Visitante</small>
            <div style="font-weight: bold; font-size: 14px;">📍 Rua das Flores, 120</div>
        </div>
        <div>👤</div>
    </div>

    <!-- Barra de Pesquisa -->
    <form method="GET" action="">
        <input type="text" name="busca" class="search-bar" placeholder="Buscar arroz, leite, frutas..." value="<?php echo htmlspecialchars($termo_busca); ?>">
    </form>

    <!-- Banner "Retire sem fila" -->
    <div class="banner">
        <strong>Retire sem fila</strong>
        <p style="margin: 5px 0 0 0; font-size: 13px;">Peça pelo app e retire no balcão da loja</p>
    </div>

    <!-- Filtros por Categoria -->
    <div class="categories">
        <button class="cat-btn active">Todos</button>
        <button class="cat-btn">Hortifrúti</button>
        <button class="cat-btn">Padaria</button>
        <button class="cat-btn">Bebidas</button>
    </div>

    <!-- Seção: Mais comprados / Produtos -->
    <h3>Mais comprados</h3>
    <div class="products-grid">
        <?php if ($resultado && $resultado->num_rows > 0): ?>
            <?php while ($produto = $resultado->fetch_assoc()): ?>
                <div class="product-card">
                    <div style="font-size: 12px; color: #888;">[foto]</div>
                    <div style="font-size: 14px; font-weight: bold;"><?php echo htmlspecialchars($produto['nome']); ?></div>
                    <div class="price">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></div>
                    <button class="add-btn">+</button>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Nenhum produto encontrado.</p>
        <?php endif; ?>
    </div>

</body>
</html>