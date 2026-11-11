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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="admin-header">
        <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </header>

    <main>
        <div class="dashboard-container container-sm">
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
                    <small class="form-hint">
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

    <footer class="admin-footer">
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>
</html>