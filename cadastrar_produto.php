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
$nome_produto = '';
$preco = '';
$id_categoria = 0;
$qtd_estoque = 0;

// Processamento do formulário de cadastro de produto
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome_produto = trim($_POST['nome_produto'] ?? '');
    $id_categoria = intval($_POST['id_categoria'] ?? 0);
    $preco = str_replace(',', '.', trim($_POST['preco'] ?? '')); // Aceita vírgula ou ponto no preço
    $qtd_estoque = intval($_POST['qtd_estoque'] ?? 0);

    // Validações básicas
    if (empty($nome_produto) || $id_categoria <= 0 || $preco === '' || $qtd_estoque < 0) {
        $mensagem = "Preencha todos os campos obrigatórios corretamente!";
        $tipo_alerta = "erro";
    } else {
        $imagem_nome = '';

        // Processamento do Upload da Imagem com Caminho Absoluto e Verificação Automática
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $extensao = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
            $imagem_nome = uniqid('prod_') . '.' . strtolower($extensao);
            
            // Caminho absoluto da pasta de produtos
            $pasta_destino = __DIR__ . '/assets/img/produtos/';

            // Se a pasta produtos não existir, cria-a automaticamente
            if (!is_dir($pasta_destino)) {
                @mkdir($pasta_destino, 0755, true);
            }

            $caminho_completo = $pasta_destino . $imagem_nome;

            if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_completo)) {
                $mensagem = "Erro ao mover o arquivo de imagem para a pasta de destino.";
                $tipo_alerta = "erro";
                $imagem_nome = '';
            }
        }

        if (empty($mensagem) || $tipo_alerta !== "erro") {
            // Insere o produto na tabela produto do banco de dados (incluindo o nome do arquivo da imagem)
            $sql_insere = "INSERT INTO produto (id_categoria, nome_produto, preco, qtd_estoque, imagem) VALUES (?, ?, ?, ?, ?)";
            $stmt_i = mysqli_prepare($con, $sql_insere);

            if ($stmt_i) {
                mysqli_stmt_bind_param($stmt_i, "isdis", $id_categoria, $nome_produto, $preco, $qtd_estoque, $imagem_nome);
                if (mysqli_stmt_execute($stmt_i)) {
                    $mensagem = "Produto cadastrado com sucesso!";
                    $tipo_alerta = "sucesso";
                    // Limpa as variáveis do formulário após o sucesso
                    $nome_produto = $preco = '';
                    $id_categoria = $qtd_estoque = 0;
                } else {
                    $mensagem = "Erro ao cadastrar produto: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_i);
            } else {
                $mensagem = "Erro na preparação da query: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
        }
    }
}

// Busca as categorias existentes para exibir no select
$sql_cat = "SELECT id_categoria, nome_categoria FROM categoria ORDER BY nome_categoria ASC";
$resultado_cat = mysqli_query($con, $sql_cat);
$page_name = "Cadastrar Produto";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Produto - Supermercado Dia a Dia</title>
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
            max-width: 500px;
        }

        .title {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 5px;
            text-align: center;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
            text-align: center;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #ffffff;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.2s;
            background-color: white;
            outline: none;
        }

        .form-group input[type="file"] {
            padding: 8px;
            background: #f9f9f9;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2e7d32;
        }

        .btn-submit {
            width: 100%;
            background-color: #2e7d32;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            margin-bottom: 15px;
        }

        .btn-submit:hover {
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
        <a href="painel_gestor.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <div style="display: flex; align-items: center; gap: 20px;">
            <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Cadastrar Novo Produto</h1>
            <p class="subtitle">Adicione itens e fotos ao inventário do Supermercado Dia a Dia.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <!-- Importante: enctype="multipart/form-data" adicionado para permitir upload de arquivos -->
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nome_produto">Nome do Produto:</label>
                    <input type="text" id="nome_produto" name="nome_produto" placeholder="Ex: Arroz Branco 5kg" value="<?= htmlspecialchars($nome_produto) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoria:</label>
                    <select id="id_categoria" name="id_categoria" required>
                        <option value="">Selecione a categoria...</option>
                        <?php if ($resultado_cat && mysqli_num_rows($resultado_cat) > 0): ?>
                            <?php while ($cat = mysqli_fetch_assoc($resultado_cat)): ?>
                                <option value="<?= $cat['id_categoria'] ?>" <?= ($id_categoria == $cat['id_categoria']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nome_categoria']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="preco">Preço Unitário (R$):</label>
                    <input type="text" id="preco" name="preco" placeholder="Ex: 24.90" value="<?= htmlspecialchars($preco) ?>" required>
                </div>

                <div class="form-group">
                    <label for="qtd_estoque">Quantidade em Estoque:</label>
                    <input type="number" id="qtd_estoque" name="qtd_estoque" min="0" placeholder="Ex: 50" value="<?= htmlspecialchars($qtd_estoque) ?>" required>
                </div>

                <div class="form-group">
                    <label for="imagem">Foto do Produto:</label>
                    <input type="file" id="imagem" name="imagem" accept="image/*">
                    <small style="color: #a5d6a7; display: block; margin-top: 5px;">
                        Formatos aceitos: JPG, PNG, WEBP.
                    </small>
                </div>

                <button type="submit" class="btn-submit">Cadastrar Produto</button>
            </form>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>