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
        // Insere o produto na tabela produto do banco de dados
        $sql_insere = "INSERT INTO produto (id_categoria, nome_produto, preco, qtd_estoque) VALUES (?, ?, ?, ?)";
        $stmt_i = mysqli_prepare($con, $sql_insere);

        if ($stmt_i) {
            mysqli_stmt_bind_param($stmt_i, "isdi", $id_categoria, $nome_produto, $preco, $qtd_estoque);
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

// Busca as categorias existentes para exibir no select
$sql_cat = "SELECT id_categoria, nome_categoria FROM categoria ORDER BY nome_categoria ASC";
$resultado_cat = mysqli_query($con, $sql_cat);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Produto - Supermercado Dia a Dia</title>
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
        .btn-voltar {
            color: white;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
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
            max-width: 600px;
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
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
            font-size: 0.9rem;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 0.95rem;
        }
        .btn-submit {
            background-color: #2e7d32;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
            background-color: #245f27;
        }
        .alerta {
            padding: 12px;
            border-radius: 6px;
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
        <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Cadastrar Novo Produto</h1>
            <p class="subtitle">Adicione itens ao inventário do Supermercado Dia a Dia.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nome_produto">Nome do Produto:</label>
                    <input type="text" id="nome_produto" name="nome_produto" placeholder="Ex: Arroz Branco 5kg" value="<?= htmlspecialchars($nome_produto ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoria:</label>
                    <select id="id_categoria" name="id_categoria" required>
                        <option value="">Selecione a categoria...</option>
                        <?php if ($resultado_cat && mysqli_num_rows($resultado_cat) > 0): ?>
                            <?php while ($cat = mysqli_fetch_assoc($resultado_cat)): ?>
                                <option value="<?= $cat['id_categoria'] ?>" <?= (isset($id_categoria) && $id_categoria == $cat['id_categoria']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nome_categoria']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    <small style="color: #666; display: block; margin-top: 5px;">
                        Não encontrou a categoria? Certifique-se de cadastrá-la no banco ou criaremos um atalho em breve.
                    </small>
                </div>

                <div class="form-group">
                    <label for="preco">Preço Unitário (R$):</label>
                    <input type="text" id="preco" name="preco" placeholder="Ex: 24.90" value="<?= htmlspecialchars($preco ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="qtd_estoque">Quantidade em Estoque:</label>
                    <input type="number" id="qtd_estoque" name="qtd_estoque" min="0" placeholder="Ex: 50" value="<?= htmlspecialchars($qtd_estoque ?? 0) ?>" required>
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