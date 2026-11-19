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
require_once 'php/imgbb.php';

$mensagem = '';
$tipo_alerta = '';
$produto = null;

// Obtém o ID do produto via GET
$id_produto = intval($_GET['id'] ?? 0);

if ($id_produto <= 0) {
    header("Location: gerenciar_estoque.php");
    exit;
}

// Processamento do formulário de atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome_produto  = trim($_POST['nome_produto'] ?? '');
    $id_categoria  = intval($_POST['id_categoria'] ?? 0);
    $preco         = str_replace(',', '.', trim($_POST['preco'] ?? ''));
    $qtd_estoque   = intval($_POST['qtd_estoque'] ?? 0);
    $imagem_atual  = trim($_POST['imagem_atual'] ?? ''); // URL/valor já salvo

    if (empty($nome_produto) || $id_categoria <= 0 || $preco === '' || $qtd_estoque < 0) {
        $mensagem   = "Preencha todos os campos obrigatórios corretamente!";
        $tipo_alerta = "erro";
    } else {
        $nova_imagem_url = $imagem_atual; // Por padrão mantém a imagem atual

        // Se uma nova imagem foi enviada, faz o upload para o ImgBB
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $url_enviada = uploadImgBB($_FILES['imagem']['tmp_name']);
            if ($url_enviada) {
                $nova_imagem_url = $url_enviada;
            } else {
                $mensagem   = "Erro ao enviar a nova imagem para o servidor na nuvem.";
                $tipo_alerta = "erro";
            }
        }

        // Se o usuário marcou "remover imagem" e não enviou nova, limpa a URL
        if (isset($_POST['remover_imagem']) && empty($_FILES['imagem']['name'])) {
            $nova_imagem_url = '';
        }

        if ($tipo_alerta !== "erro") {
            $sql_up = "UPDATE produto SET nome_produto = ?, id_categoria = ?, preco = ?, qtd_estoque = ?, imagem = ? WHERE id_produto = ?";
            $stmt_u = mysqli_prepare($con, $sql_up);

            if ($stmt_u) {
                mysqli_stmt_bind_param($stmt_u, "sidisi", $nome_produto, $id_categoria, $preco, $qtd_estoque, $nova_imagem_url, $id_produto);
                if (mysqli_stmt_execute($stmt_u)) {
                    $mensagem   = "Produto atualizado com sucesso!";
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem   = "Erro ao atualizar produto: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_u);
            } else {
                $mensagem   = "Erro na preparação da query: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
        }
    }
}

// Busca os dados atuais do produto para preencher o formulário
$sql_prod = "SELECT id_produto, id_categoria, nome_produto, preco, qtd_estoque, imagem FROM produto WHERE id_produto = ?";
$stmt_b   = mysqli_prepare($con, $sql_prod);
mysqli_stmt_bind_param($stmt_b, "i", $id_produto);
mysqli_stmt_execute($stmt_b);
$res_b = mysqli_stmt_get_result($stmt_b);

if ($res_b && mysqli_num_rows($res_b) > 0) {
    $produto = mysqli_fetch_assoc($res_b);
} else {
    header("Location: gerenciar_estoque.php");
    exit;
}
mysqli_stmt_close($stmt_b);

// Busca todas as categorias para o <select>
$sql_cat     = "SELECT id_categoria, nome_categoria FROM categoria ORDER BY nome_categoria ASC";
$resultado_cat = mysqli_query($con, $sql_cat);

$page_name = "Editar Produto";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Produto - Supermercado Dia a Dia</title>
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

        .logo-header:hover { color: #2e7d32; }

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover { text-decoration: underline; }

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

        .btn-logout:hover { background-color: #c9302c; }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .dashboard-container {
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 560px;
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

        .form-group { margin-bottom: 20px; }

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
        .form-group select:focus { border-color: #2e7d32; }

        /* Preview da imagem atual */
        .imagem-atual-box {
            background-color: #f1f8f1;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .imagem-atual-box img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 6px;
            border: 2px solid #c3e6cb;
        }

        .imagem-atual-box .sem-foto {
            width: 80px;
            height: 80px;
            background-color: #ddd;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            color: #888;
        }

        .imagem-atual-box .info-img {
            flex: 1;
        }

        .imagem-atual-box .info-img p {
            font-size: 0.85rem;
            color: #1e4620;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .checkbox-remover {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: #d9534f;
            font-weight: 600;
            cursor: pointer;
        }

        .checkbox-remover input[type="checkbox"] {
            width: auto;
            padding: 0;
            cursor: pointer;
            accent-color: #d9534f;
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

        .btn-submit:hover { background-color: #1b5e20; }

        .btn-voltar-link {
            color: #a5d6a7;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            margin-top: 5px;
            font-weight: 600;
        }

        .btn-voltar-link:hover {
            text-decoration: underline;
            color: #ffffff;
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
        <a href="gerenciar_estoque.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <div style="display: flex; align-items: center; gap: 20px;">
            <a href="gerenciar_estoque.php" class="btn-voltar">&larr; Voltar ao Inventário</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Editar Produto</h1>
            <p class="subtitle">Atualize os dados e a foto do produto #<?= $id_produto ?>.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <!-- Campo oculto com a imagem atual (URL do ImgBB ou legado) -->
                <input type="hidden" name="imagem_atual" value="<?= htmlspecialchars($produto['imagem']) ?>">

                <div class="form-group">
                    <label for="nome_produto">Nome do Produto:</label>
                    <input type="text" id="nome_produto" name="nome_produto"
                           value="<?= htmlspecialchars($produto['nome_produto']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoria:</label>
                    <select id="id_categoria" name="id_categoria" required>
                        <option value="">Selecione a categoria...</option>
                        <?php if ($resultado_cat && mysqli_num_rows($resultado_cat) > 0): ?>
                            <?php while ($cat = mysqli_fetch_assoc($resultado_cat)): ?>
                                <option value="<?= $cat['id_categoria'] ?>"
                                    <?= ($produto['id_categoria'] == $cat['id_categoria']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nome_categoria']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="preco">Preço Unitário (R$):</label>
                    <input type="text" id="preco" name="preco"
                           value="<?= htmlspecialchars(number_format((float)$produto['preco'], 2, '.', '')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="qtd_estoque">Quantidade em Estoque:</label>
                    <input type="number" id="qtd_estoque" name="qtd_estoque"
                           min="0" value="<?= htmlspecialchars($produto['qtd_estoque']) ?>" required>
                </div>

                <!-- Seção de Imagem -->
                <div class="form-group">
                    <label>Foto do Produto:</label>

                    <!-- Preview da imagem atual -->
                    <div class="imagem-atual-box">
                        <?php
                        $img = $produto['imagem'];
                        // Suporta imagens novas (URL ImgBB) e legado (nome de arquivo local)
                        if (!empty($img)):
                            $src = str_starts_with($img, 'http') ? $img : 'assets/img/produtos/' . $img;
                        ?>
                            <img src="<?= htmlspecialchars($src) ?>" alt="Foto atual">
                        <?php else: ?>
                            <div class="sem-foto">Sem foto</div>
                        <?php endif; ?>
                        <div class="info-img">
                            <p>Imagem atual</p>
                            <?php if (!empty($img)): ?>
                                <label class="checkbox-remover">
                                    <input type="checkbox" name="remover_imagem" value="1">
                                    Remover imagem atual
                                </label>
                            <?php else: ?>
                                <small style="color: #888;">Nenhuma imagem cadastrada.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <input type="file" id="imagem" name="imagem" accept="image/*">
                    <small style="color: #a5d6a7; display: block; margin-top: 5px;">
                        Envie uma nova foto para substituir a atual. Formatos aceitos: JPG, PNG, WEBP.
                    </small>
                </div>

                <button type="submit" class="btn-submit">Salvar Alterações</button>
            </form>

            <div style="text-align: center;">
                <a href="gerenciar_estoque.php" class="btn-voltar-link">&larr; Cancelar e Voltar</a>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>
