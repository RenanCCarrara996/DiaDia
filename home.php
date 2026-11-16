<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

// Ativa exibição de erros para debug se precisar
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Puxa a conexão centralizada do projeto (a variável criada lá se chama $con)
require __DIR__ . '/php/conexao.php';

// Busca apenas categorias existentes no banco de dados
$sql_cats = "SELECT id_categoria, nome_categoria FROM categoria ORDER BY nome_categoria ASC";
$res_cats = mysqli_query($con, $sql_cats);

// Captura filtros da URL
$termo_busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
$cat_filtro = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;

if ($cat_filtro > 0 && !empty($termo_busca)) {
    $sql = "SELECT * FROM produto WHERE id_categoria = ? AND nome_produto LIKE ? ORDER BY nome_produto ASC";
    $stmt = mysqli_prepare($con, $sql);
    $like = "%" . $termo_busca . "%";
    mysqli_stmt_bind_param($stmt, "is", $cat_filtro, $like);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
} elseif ($cat_filtro > 0) {
    $sql = "SELECT * FROM produto WHERE id_categoria = ? ORDER BY nome_produto ASC";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $cat_filtro);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
} elseif (!empty($termo_busca)) {
    $sql = "SELECT * FROM produto WHERE nome_produto LIKE ? ORDER BY nome_produto ASC";
    $stmt = mysqli_prepare($con, $sql);
    $like = "%" . $termo_busca . "%";
    mysqli_stmt_bind_param($stmt, "s", $like);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
} else {
    $sql = "SELECT * FROM produto ORDER BY nome_produto ASC";
    $resultado = mysqli_query($con, $sql);
}

// Puxa o nome do utilizador da sessão, se existir
$nome_usuario = isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Visitante';

// Conta quantos itens diferentes estão no carrinho para exibir um badge opcional
$qtd_carrinho = isset($_SESSION['carrinho']) ? count($_SESSION['carrinho']) : 0;
$page_name = "Início - Supermercado";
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
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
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

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .btn-carrinho-topo {
            background-color: #2e7d32;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: bold;
            transition: background 0.2s;
        }

        .btn-carrinho-topo:hover {
            background-color: #1b5e20;
        }

        /* Botão de Logout customizado mantendo a estrutura original */
        .Btn {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            width: 38px;
            height: 38px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition-duration: .3s;
            box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.1);
            background-color: #d9534f;
        }

        .Btn .sign {
            width: 100%;
            transition-duration: .3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .Btn .sign svg {
            width: 16px;
        }

        .Btn .sign svg path {
            fill: white;
        }

        .Btn .text {
            position: absolute;
            right: 0%;
            width: 0%;
            opacity: 0;
            color: white;
            font-size: 0.8rem;
            font-weight: bold;
            transition-duration: .3s;
            overflow: hidden;
            white-space: nowrap;
        }

        .Btn:hover {
            width: 110px;
            border-radius: 20px;
            transition-duration: .3s;
        }

        .Btn:hover .sign {
            width: 30%;
            transition-duration: .3s;
            padding-left: 5px;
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

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .container-principal {
            width: 100%;
            max-width: 800px;
            background: #1e4620;
            /* Bloco container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .search-bar {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            margin-bottom: 20px;
            outline: none;
            transition: border-color 0.2s;
            background-color: white;
        }

        .search-bar:focus {
            border-color: #2e7d32;
        }

        .banner {
            background-color: #f1f8f1;
            border-left: 4px solid #2e7d32;
            padding: 15px;
            border-radius: 0 6px 6px 0;
            margin-bottom: 20px;
            color: #1e4620;
        }

        .categories {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .cat-btn {
            background-color: white;
            border: 1px solid #ccc;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            color: #444;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .cat-btn.active,
        .cat-btn:hover {
            background-color: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }

        h3 {
            font-size: 1.3rem;
            color: #ffffff;
            margin-bottom: 15px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 15px;
        }

        .product-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .product-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        .product-img {
            width: 100%;
            height: 130px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 8px;
            background-color: #f1f1f1;
            display: block;
        }

        .product-img-vazia {
            width: 100%;
            height: 130px;
            border-radius: 6px;
            margin-bottom: 8px;
            background-color: #f1f1f1;
            color: #999;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .price {
            font-size: 1.05rem;
            font-weight: bold;
            color: #2e7d32;
            margin: 10px 0 8px 0;
        }

        .seletor-qtd-container {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 5px;
        }

        .controle-qtd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: #f1f8f1;
            border: 1px solid #c8e6c9;
            border-radius: 6px;
            padding: 3px 6px;
        }

        .btn-step {
            width: 30px;
            height: 30px;
            background-color: #2e7d32;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s, transform 0.1s;
            user-select: none;
        }

        .btn-step:hover {
            background-color: #1b5e20;
        }

        .btn-step:active {
            transform: scale(0.90);
        }

        .qtd-display {
            font-size: 1.1rem;
            font-weight: bold;
            color: #1e4620;
            min-width: 28px;
            text-align: center;
            display: inline-block;
            transition: transform 0.15s;
        }

        .anim-pop {
            transform: scale(1.35);
            color: #2e7d32;
        }

        .btn-comprar {
            background-color: #2e7d32;
            color: white;
            border: none;
            text-align: center;
            padding: 9px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.95rem;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            display: block;
            width: 100%;
        }

        .btn-comprar:hover {
            background-color: #1b5e20;
        }

        .btn-comprar.btn-esgotado {
            background-color: #9e9e9e !important;
            cursor: not-allowed;
        }

        .badge-esgotado {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #c62828;
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
            z-index: 2;
        }

        .aviso-estoque {
            font-size: 0.78rem;
            color: #c62828;
            font-weight: 600;
            margin-top: -4px;
            margin-bottom: 6px;
        }

        .btn-comprar:active {
            transform: scale(0.98);
        }

        /* Responsividade e Fluidez Mobile */
        @media (max-width: 768px) {
            .admin-header {
                padding: 12px 18px;
                gap: 10px;
            }

            .logo-header {
                font-size: 1.1rem;
            }

            .logo-header img {
                width: 34px;
                height: 34px;
            }

            .container-principal {
                padding: 20px 14px;
                margin: 20px auto;
                border-radius: 6px;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 12px;
            }

            .product-card {
                padding: 12px;
            }

            .product-img,
            .product-img-vazia {
                height: 115px;
            }
        }

        @media (max-width: 480px) {
            .admin-header {
                flex-wrap: wrap;
                justify-content: space-between;
                padding: 10px 12px;
            }

            .admin-header>div:nth-child(2) {
                order: 3;
                width: 100%;
                align-items: flex-start !important;
                margin-top: 4px;
            }

            .header-actions {
                gap: 8px;
            }

            .btn-carrinho-topo {
                padding: 7px 11px;
                font-size: 0.82rem;
            }

            .products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .product-card {
                padding: 10px;
            }

            .product-img,
            .product-img-vazia {
                height: 100px;
            }

            .categories {
                gap: 6px;
                margin-bottom: 18px;
                -webkit-overflow-scrolling: touch;
            }

            .cat-btn {
                padding: 6px 12px;
                font-size: 0.82rem;
            }

            .btn-comprar {
                padding: 7px;
                font-size: 0.88rem;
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

    <!-- Cabeçalho padronizado -->
    <header class="admin-header">
        <a href="index.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <div style="display: flex; flex-direction: column; align-items: flex-end;">
            <small style="font-size: 0.85rem; color: #555;">Olá,
                <strong><?= htmlspecialchars($nome_usuario) ?></strong></small>
        </div>
        <div class="header-actions">
            <a href="carrinho.php" class="btn-carrinho-topo">🛒 Carrinho (<?= $qtd_carrinho ?>)</a>
            <a href="logout.php">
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
    </header>

    <main>
        <div class="container-principal">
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
                <a href="home.php" class="cat-btn <?= ($cat_filtro === 0) ? 'active' : '' ?>"
                    style="text-decoration: none;">Todos</a>
                <?php if ($res_cats && mysqli_num_rows($res_cats) > 0): ?>
                    <?php while ($cat = mysqli_fetch_assoc($res_cats)): ?>
                        <a href="home.php?categoria=<?= $cat['id_categoria'] ?>"
                            class="cat-btn <?= ($cat_filtro === intval($cat['id_categoria'])) ? 'active' : '' ?>"
                            style="text-decoration: none;">
                            <?= htmlspecialchars($cat['nome_categoria']) ?>
                        </a>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>

            <!-- Seção: Mais comprados / Produtos -->
            <h3>Mais comprados</h3>
            <div class="products-grid">
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while ($produto = $resultado->fetch_assoc()): ?>
                        <?php
                        // Suporta imagens novas (URL completa do ImgBB) e legado (arquivo local)
                        $img = $produto['imagem'];
                        if (!empty($img)) {
                            if (str_starts_with($img, 'http')) {
                                // Imagem hospedada no ImgBB — usa diretamente
                                $arquivo_img = $img;
                                $existe_img = true;
                            } else {
                                // Imagem local legada — verifica se o arquivo existe no servidor
                                $arquivo_img = 'assets/img/produtos/' . $img;
                                $existe_img = file_exists(__DIR__ . '/' . $arquivo_img);
                            }
                        } else {
                            $arquivo_img = '';
                            $existe_img = false;
                        }
                        ?>
                        <?php
                        $estoque_item = intval($produto['qtd_estoque'] ?? 0);
                        $esta_esgotado = ($estoque_item <= 0);
                        ?>
                        <div class="product-card">
                            <?php if ($esta_esgotado): ?>
                                <span class="badge-esgotado">Esgotado</span>
                            <?php endif; ?>
                            <div>
                                <?php if ($existe_img): ?>
                                    <img src="<?= htmlspecialchars($arquivo_img) ?>"
                                        alt="<?= htmlspecialchars($produto['nome_produto']) ?>" class="product-img" loading="lazy"
                                        style="<?= $esta_esgotado ? 'opacity: 0.6; filter: grayscale(80%);' : '' ?>">
                                <?php else: ?>
                                    <div class="product-img-vazia">Sem foto</div>
                                <?php endif; ?>
                                <div style="font-size: 14px; font-weight: bold; color: #333;">
                                    <?php echo htmlspecialchars($produto['nome_produto']); ?>
                                </div>
                            </div>
                            <div>
                                <div class="price">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></div>

                                <?php if ($esta_esgotado): ?>
                                    <button type="button" class="btn-comprar btn-esgotado" disabled>
                                        Indisponível
                                    </button>
                                <?php else: ?>
                                    <?php if ($estoque_item <= 5): ?>
                                        <div class="aviso-estoque">Apenas <?= $estoque_item ?> un. restantes!</div>
                                    <?php endif; ?>
                                    <!-- Seletor de quantidade com trava de estoque -->
                                    <div class="seletor-qtd-container">
                                        <div class="controle-qtd">
                                            <button type="button" class="btn-step"
                                                onclick="alterarQtd(<?= $produto['id_produto'] ?>, -1, <?= $estoque_item ?>)"
                                                title="Diminuir">-</button>
                                            <span id="qtd-val-<?= $produto['id_produto'] ?>" class="qtd-display">1</span>
                                            <button type="button" class="btn-step"
                                                onclick="alterarQtd(<?= $produto['id_produto'] ?>, 1, <?= $estoque_item ?>)"
                                                title="Aumentar">+</button>
                                        </div>
                                        <button type="button" class="btn-comprar" id="btn-comprar-<?= $produto['id_produto'] ?>"
                                            onclick="adicionarAoCarrinho(<?= $produto['id_produto'] ?>, <?= $estoque_item ?>)">
                                            Adicionar
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p
                        style="color: #666; grid-column: 1 / -1; text-align: center; padding: 20px; background: white; border-radius: 6px;">
                        Nenhum produto encontrado.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

    <script>
        const quantidades = {};

        function alterarQtd(idProduto, delta, maxEstoque) {
            if (!quantidades[idProduto]) {
                quantidades[idProduto] = 1;
            }
            let novaQtd = quantidades[idProduto] + delta;
            if (novaQtd < 1) {
                novaQtd = 1;
            }
            if (maxEstoque !== undefined && novaQtd > maxEstoque) {
                novaQtd = maxEstoque;
                alert('Limite atingido! Há apenas ' + maxEstoque + ' unidade(s) deste produto no estoque.');
            }
            quantidades[idProduto] = novaQtd;

            const elemento = document.getElementById('qtd-val-' + idProduto);
            if (elemento) {
                elemento.innerText = quantidades[idProduto];
                elemento.classList.add('anim-pop');
                setTimeout(() => elemento.classList.remove('anim-pop'), 150);
            }
        }

        function adicionarAoCarrinho(idProduto, maxEstoque) {
            const qtd = quantidades[idProduto] || 1;
            const btn = document.getElementById('btn-comprar-' + idProduto);
            const textoOriginal = 'Adicionar';

            if (maxEstoque !== undefined && qtd > maxEstoque) {
                alert('Não é possível adicionar ' + qtd + ' un. Há apenas ' + maxEstoque + ' un. em estoque.');
                return;
            }

            if (btn) {
                btn.innerText = 'Verificando...';
                btn.disabled = true;
            }

            fetch('carrinho_acao.php?ajax=1&id=' + idProduto + '&qtd=' + qtd + '&acao=adicionar')
                .then(response => response.json())
                .then(data => {
                    if (data && data.sucesso) {
                        const badgeTopo = document.querySelector('.btn-carrinho-topo');
                        if (badgeTopo) {
                            badgeTopo.innerHTML = '🛒 Carrinho (' + data.total_produtos + ')';
                        }
                        if (btn) {
                            btn.innerText = '✓ Adicionado (' + qtd + ')';
                            btn.style.backgroundColor = '#1b5e20';
                            setTimeout(() => {
                                btn.innerText = textoOriginal;
                                btn.style.backgroundColor = '';
                                btn.disabled = false;
                            }, 1200);
                        }
                    } else {
                        const erro = (data && data.erro) ? data.erro : 'Estoque insuficiente.';
                        alert(erro);
                        if (btn) {
                            btn.innerText = 'Indisponível';
                            btn.style.backgroundColor = '#c62828';
                            setTimeout(() => {
                                btn.innerText = textoOriginal;
                                btn.style.backgroundColor = '';
                                btn.disabled = false;
                            }, 2000);
                        }
                    }
                })
                .catch(() => {
                    window.location.href = 'carrinho_acao.php?id=' + idProduto + '&qtd=' + qtd;
                });
        }
    </script>
</body>

</html>