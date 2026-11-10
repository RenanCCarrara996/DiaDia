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
    $sql = "SELECT * FROM produto WHERE nome_produto LIKE ?";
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

// Puxa o nome do utilizador da sessão, se existir
$nome_usuario = isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Visitante';

// Conta quantos itens diferentes estão no carrinho para exibir um badge opcional
$qtd_carrinho = isset($_SESSION['carrinho']) ? count($_SESSION['carrinho']) : 0;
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

        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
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
            padding-bottom: 40px;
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
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
        }

        .add-btn:hover {
            background-color: #1b5e20;
        }

        .btn-carrinho-topo {
            background-color: #2e7d32;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .btn-carrinho-topo:hover {
            background-color: #245f27;
        }

        /* From Uiverse.io by vinodjangid07 */
        .Btn {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            width: 40px;
            height: 40px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition-duration: .3s;
            box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.199);
            background-color: rgb(255, 65, 65);
        }

        .sign {
            width: 100%;
            transition-duration: .3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sign svg {
            width: 15px;
        }

        .sign svg path {
            fill: white;
        }

        .text {
            position: absolute;
            right: 0%;
            width: 0%;
            opacity: 0;
            color: white;
            font-size: 1rem;
            font-weight: 600;
            transition-duration: .3s;
        }

        .Btn:hover {
            width: 110px;
            border-radius: 40px;
            transition-duration: .3s;
        }

        .Btn:hover .sign {
            width: 30%;
            transition-duration: .3s;
            padding-left: 15px;
        }

        .Btn:hover .text {
            opacity: 1;
            width: 70%;
            transition-duration: .3s;
            padding-right: 10px;
        }

        .Btn:active {
            transform: translate(2px, 2px);
        }
    </style>
</head>

<body>

    <!-- Cabeçalho (Puxa o nome do utilizador logado) -->
    <div class="header">
        <div>
            <small>Olá, <?= htmlspecialchars($nome_usuario) ?></small>
            <div style="font-weight: bold; font-size: 14px;">📍 Rua das Flores, 120</div>
        </div>
        <div class="header-actions">
            <a href="carrinho.php" class="btn-carrinho-topo">🛒 Carrinho (<?= $qtd_carrinho ?>)</a>
            <a href="php/logout.php">
                <button class="Btn" title="Logout">
                    <div class="sign"><svg viewBox="0 0 512 512">
                            <path
                                d="M377.9 105.9L500.7 228.7c7.2 7.2 11.3 17.1 11.3 27.3s-4.1 20.1-11.3 27.3L377.9 406.1c-6.4 6.4-15 9.9-24 9.9c-18.7 0-33.9-15.2-33.9-33.9l0-62.1-128 0c-17.7 0-32-14.3-32-32l0-64c0-17.7 14.3-32 32-32l128 0 0-62.1c0-18.7 15.2-33.9 33.9-33.9c9 0 17.6 3.6 24 9.9zM160 96L96 96c-17.7 0-32 14.3-32 32l0 256c0 17.7 14.3 32 32 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-64 0c-53 0-96-43-96-96L0 128C0 75 43 32 96 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32z">
                            </path>
                        </svg></div>
                    <div class="text">Sair</div>
                </button>
            </a>
        </div>
    </div>

    <!-- Barra de Pesquisa -->
    <form method="GET" action="">
        <input type="text" name="busca" class="search-bar" placeholder="Buscar arroz, leite, frutas..."
            value="<?php echo htmlspecialchars($termo_busca); ?>">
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
                    <div style="font-size: 12px; color: #888; margin-bottom: 4px;">[foto]</div>
                    <div style="font-size: 14px; font-weight: bold;"><?php echo htmlspecialchars($produto['nome_produto']); ?></div>
                    <div class="price">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></div>
                    <!-- Botão + que adiciona o produto ao carrinho -->
                    <a href="carrinho_acao.php?id=<?php echo $produto['id_produto']; ?>" class="add-btn">+</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Nenhum produto encontrado.</p>
        <?php endif; ?>
    </div>

</body>

</html>