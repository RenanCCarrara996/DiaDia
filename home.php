<?php
// Ativa exibição de erros para debug se precisar
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Puxa a conexão centralizada do projeto
require __DIR__ . '/php/conexao.php';

// Exemplo simples de busca ou listagem de produtos
$termo_busca = isset($_GET['busca']) ? $_GET['busca'] : '';

if (!empty($termo_busca)) {
    $sql = "SELECT * FROM produto WHERE nome LIKE ?";
    $stmt = $conexao->prepare($sql);
    $like = "%" . $termo_busca . "%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    // Lista os produtos cadastrados
    $sql = "SELECT * FROM produto LIMIT 6";
    $resultado = $conexao->query($sql);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Início - Dia a Dia Supermercado</title>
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
            <?php while($produto = $resultado->fetch_assoc()): ?>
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