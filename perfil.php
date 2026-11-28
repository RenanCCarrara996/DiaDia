<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_cliente = intval($_SESSION['id_usuario']);
$mensagem = '';
$tipo_alerta = '';
$abrir_form_endereco = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao_form = trim($_POST['acao_form'] ?? '');

    if ($acao_form === 'atualizar_dados') {
        $novo_nome = trim($_POST['nome'] ?? '');
        $novo_email = trim($_POST['email'] ?? '');
        $novo_tel = trim($_POST['telefone'] ?? '');
        $nova_senha = $_POST['nova_senha'] ?? '';
        $conf_senha = $_POST['conf_senha'] ?? '';

        if (empty($novo_nome) || empty($novo_email) || empty($novo_tel)) {
            $mensagem = "Nome, e-mail e telefone são obrigatórios.";
            $tipo_alerta = "erro";
        } elseif (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
            $mensagem = "Informe um endereço de e-mail válido.";
            $tipo_alerta = "erro";
        } elseif (!empty($nova_senha) && strlen($nova_senha) < 4) {
            $mensagem = "A nova senha deve ter pelo menos 4 caracteres.";
            $tipo_alerta = "erro";
        } elseif (!empty($nova_senha) && $nova_senha !== $conf_senha) {
            $mensagem = "A confirmação da nova senha não confere.";
            $tipo_alerta = "erro";
        } else {
            $stmt_check = mysqli_prepare($con, "SELECT id_usuario FROM usuario WHERE email = ? AND id_usuario <> ? LIMIT 1");
            $email_em_uso = false;
            if ($stmt_check) {
                mysqli_stmt_bind_param($stmt_check, "si", $novo_email, $id_cliente);
                mysqli_stmt_execute($stmt_check);
                $res_check = mysqli_stmt_get_result($stmt_check);
                if (mysqli_fetch_assoc($res_check)) {
                    $email_em_uso = true;
                }
                mysqli_stmt_close($stmt_check);
            }

            if ($email_em_uso) {
                $mensagem = "Este e-mail já está sendo utilizado por outra conta.";
                $tipo_alerta = "erro";
            } else {
                if (!empty($nova_senha)) {
                    $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                    $sql_up = "UPDATE usuario SET nome = ?, email = ?, telefone = ?, senha_hash = ? WHERE id_usuario = ?";
                    $stmt_up = mysqli_prepare($con, $sql_up);
                    mysqli_stmt_bind_param($stmt_up, "ssssi", $novo_nome, $novo_email, $novo_tel, $hash, $id_cliente);
                } else {
                    $sql_up = "UPDATE usuario SET nome = ?, email = ?, telefone = ? WHERE id_usuario = ?";
                    $stmt_up = mysqli_prepare($con, $sql_up);
                    mysqli_stmt_bind_param($stmt_up, "sssi", $novo_nome, $novo_email, $novo_tel, $id_cliente);
                }

                if ($stmt_up && mysqli_stmt_execute($stmt_up)) {
                    $_SESSION['nome'] = $novo_nome;
                    $mensagem = "Dados cadastrais atualizados com sucesso!";
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem = "Erro ao atualizar os dados: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                if ($stmt_up) {
                    mysqli_stmt_close($stmt_up);
                }
            }
        }
    } elseif ($acao_form === 'adicionar_endereco') {
        $cep = trim($_POST['cep'] ?? '');
        $rua = trim($_POST['rua'] ?? '');
        $numero = trim($_POST['numero'] ?? '');
        $bairro = trim($_POST['bairro'] ?? '');
        $complemento = trim($_POST['complemento'] ?? '');

        if (empty($cep) || empty($rua) || empty($numero) || empty($bairro)) {
            $mensagem = "Preencha CEP, Rua, Número e Bairro para adicionar o endereço.";
            $tipo_alerta = "erro";
            $abrir_form_endereco = true;
        } else {
            $cep_limpo = substr(preg_replace('/[^0-9\-]/', '', $cep), 0, 9);
            if (strlen($cep_limpo) === 8 && strpos($cep_limpo, '-') === false) {
                $cep_limpo = substr($cep_limpo, 0, 5) . '-' . substr($cep_limpo, 5, 3);
            }

            $endereco_formatado = "{$rua}, {$numero} - {$bairro}";
            if (!empty($complemento)) {
                $endereco_formatado .= " ({$complemento})";
            }
            $endereco_formatado = mb_substr($endereco_formatado, 0, 150, 'UTF-8');

            $ja_existe = false;
            $stmt_dup = mysqli_prepare($con, "SELECT id_endereco FROM endereco WHERE id_usuario = ? AND logradouro = ? AND cep = ? LIMIT 1");
            if ($stmt_dup) {
                mysqli_stmt_bind_param($stmt_dup, "iss", $id_cliente, $endereco_formatado, $cep_limpo);
                mysqli_stmt_execute($stmt_dup);
                $res_dup = mysqli_stmt_get_result($stmt_dup);
                if (mysqli_fetch_assoc($res_dup)) {
                    $ja_existe = true;
                }
                mysqli_stmt_close($stmt_dup);
            }

            if ($ja_existe) {
                $mensagem = "Este endereço já está cadastrado na sua lista.";
                $tipo_alerta = "erro";
                $abrir_form_endereco = true;
            } else {
                $stmt_end = mysqli_prepare($con, "INSERT INTO endereco (id_usuario, logradouro, cep) VALUES (?, ?, ?)");
                if ($stmt_end) {
                    mysqli_stmt_bind_param($stmt_end, "iss", $id_cliente, $endereco_formatado, $cep_limpo);
                    if (mysqli_stmt_execute($stmt_end)) {
                        $mensagem = "Endereço adicionado com sucesso!";
                        $tipo_alerta = "sucesso";
                        $abrir_form_endereco = false;
                    } else {
                        $mensagem = "Erro ao salvar endereço: " . mysqli_error($con);
                        $tipo_alerta = "erro";
                        $abrir_form_endereco = true;
                    }
                    mysqli_stmt_close($stmt_end);
                }
            }
        }
    } elseif ($acao_form === 'excluir_endereco') {
        $id_end_excluir = intval($_POST['id_endereco'] ?? 0);
        if ($id_end_excluir > 0) {
            $em_uso_entrega = false;
            $stmt_uso = mysqli_prepare($con, "SELECT id_entrega FROM entrega WHERE id_endereco = ? LIMIT 1");
            if ($stmt_uso) {
                mysqli_stmt_bind_param($stmt_uso, "i", $id_end_excluir);
                mysqli_stmt_execute($stmt_uso);
                $res_uso = mysqli_stmt_get_result($stmt_uso);
                if (mysqli_fetch_assoc($res_uso)) {
                    $em_uso_entrega = true;
                }
                mysqli_stmt_close($stmt_uso);
            }

            if ($em_uso_entrega) {
                $mensagem = "Este endereço não pode ser excluído pois está vinculado a entregas anteriores.";
                $tipo_alerta = "erro";
            } else {
                $stmt_del = mysqli_prepare($con, "DELETE FROM endereco WHERE id_endereco = ? AND id_usuario = ?");
                if ($stmt_del) {
                    mysqli_stmt_bind_param($stmt_del, "ii", $id_end_excluir, $id_cliente);
                    if (mysqli_stmt_execute($stmt_del)) {
                        $mensagem = "Endereço removido.";
                        $tipo_alerta = "sucesso";
                    }
                    mysqli_stmt_close($stmt_del);
                }
            }
        }
    }
}

$usuario_atual = ['nome' => $_SESSION['nome'] ?? '', 'email' => '', 'telefone' => ''];
$stmt_u = mysqli_prepare($con, "SELECT nome, email, telefone FROM usuario WHERE id_usuario = ? LIMIT 1");
if ($stmt_u) {
    mysqli_stmt_bind_param($stmt_u, "i", $id_cliente);
    mysqli_stmt_execute($stmt_u);
    $res_u = mysqli_stmt_get_result($stmt_u);
    if ($row_u = mysqli_fetch_assoc($res_u)) {
        $usuario_atual = $row_u;
    }
    mysqli_stmt_close($stmt_u);
}

$enderecos_usuario = [];
$stmt_e = mysqli_prepare($con, "SELECT id_endereco, logradouro, cep FROM endereco WHERE id_usuario = ? ORDER BY id_endereco DESC");
if ($stmt_e) {
    mysqli_stmt_bind_param($stmt_e, "i", $id_cliente);
    mysqli_stmt_execute($stmt_e);
    $res_e = mysqli_stmt_get_result($stmt_e);
    while ($row_e = mysqli_fetch_assoc($res_e)) {
        $enderecos_usuario[] = $row_e;
    }
    mysqli_stmt_close($stmt_e);
}

$total_pedidos_cli = 0;
$stmt_tp = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM pedido WHERE id_cliente = ?");
if ($stmt_tp) {
    mysqli_stmt_bind_param($stmt_tp, "i", $id_cliente);
    mysqli_stmt_execute($stmt_tp);
    $res_tp = mysqli_stmt_get_result($stmt_tp);
    if ($row_tp = mysqli_fetch_assoc($res_tp)) {
        $total_pedidos_cli = intval($row_tp['total']);
    }
    mysqli_stmt_close($stmt_tp);
}

$resumo_carrinho = calcular_resumo_carrinho();
$qtd_carrinho = $resumo_carrinho['total_produtos'];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Conta - Supermercado Dia a Dia</title>
    <script>
        function alternarFormEndereco() {
            const box = document.getElementById('box-novo-endereco');
            const btn = document.getElementById('btn-toggle-endereco');
            if (!box || !btn) return;
            const estaVisivel = box.style.display === 'block';
            box.style.display = estaVisivel ? 'none' : 'block';
            btn.textContent = estaVisivel ? '+ Adicionar Novo Endereço' : '− Cancelar Novo Endereço';
        }
    </script>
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
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            width: 100%;
            flex-wrap: wrap;
            gap: 10px;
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

        .header-links {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-nav {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 4px;
            border: 1px solid #c8e6c9;
            background-color: #f1f8f1;
            transition: background 0.2s;
        }

        .btn-nav:hover {
            background-color: #e0f2e1;
        }

        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 7px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .btn-logout:hover {
            background-color: #c9302c;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 35px 20px;
        }

        .container {
            width: 100%;
            max-width: 900px;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .title {
            font-size: 1.7rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
        }

        .alerta {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.92rem;
            text-align: center;
            font-weight: 500;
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

        .card-secao {
            background: #ffffff;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        .card-secao h2 {
            font-size: 1.2rem;
            color: #1e4620;
            margin-bottom: 16px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
        }

        .relacao-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
            align-items: center;
        }

        .relacao-box {
            background-color: #f8fbf8;
            border: 1px solid #d8ead8;
            border-radius: 6px;
            padding: 14px;
        }

        .relacao-box strong {
            display: block;
            font-size: 1.15rem;
            color: #1e4620;
            margin-bottom: 4px;
        }

        .relacao-box span {
            font-size: 0.85rem;
            color: #555;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 14px;
        }

        .form-grid-rua {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 14px;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 0.95rem;
            outline: none;
        }

        .form-group input:focus {
            border-color: #2e7d32;
        }

        .btn-salvar {
            background-color: #2e7d32;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-salvar:hover {
            background-color: #1b5e20;
        }

        .btn-toggle-end {
            background-color: #f1f8f1;
            color: #1e4620;
            border: 1px solid #2e7d32;
            padding: 9px 16px;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-toggle-end:hover {
            background-color: #e0f2e1;
        }

        .box-novo-endereco {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px dashed #ccc;
        }

        .end-lista {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 14px;
        }

        .end-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            background-color: #f8fbf8;
            border: 1px solid #d8ead8;
            border-radius: 6px;
        }

        .btn-excluir-end {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.82rem;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-excluir-end:hover {
            background-color: #c9302c;
        }

        @media (max-width: 650px) {
            .container {
                padding: 20px 14px;
            }

            .form-grid-2,
            .form-grid-3,
            .form-grid-rua {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .end-item {
                flex-direction: column;
                align-items: flex-start;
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
        <a href="home.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <div class="header-links">
            <a href="home.php" class="btn-nav">&larr; Loja</a>
            <a href="meus_pedidos.php" class="btn-nav">Meus Pedidos</a>
            <a href="carrinho.php" class="btn-nav">🛒 Carrinho (<?= $qtd_carrinho ?>)</a>
            <a href="logout.php" class="btn-logout">Sair</a>
        </div>
    </header>

    <main>
        <div class="container">
            <h1 class="title">Minha Conta</h1>
            <p class="subtitle">Seus dados cadastrais, endereços e sua relação com o Supermercado Dia a Dia.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <div class="card-secao">
                <h2>Minha Relação com o Mercado</h2>
                <div class="relacao-grid">
                    <div class="relacao-box">
                        <strong>Cliente Ativo</strong>
                        <span>Conta vinculada ao Supermercado Dia a Dia</span>
                    </div>
                    <div class="relacao-box">
                        <strong><?= count($enderecos_usuario) ?></strong>
                        <span>Endereço(s) cadastrado(s)</span>
                    </div>
                    <div class="relacao-box">
                        <strong><?= $total_pedidos_cli ?></strong>
                        <span>Pedido(s) realizado(s) — <a href="meus_pedidos.php"
                                style="color: #2e7d32; font-weight: bold; text-decoration: none;">Ver pedidos</a></span>
                    </div>
                </div>
            </div>

            <div class="card-secao">
                <h2>Meus Dados Cadastrais</h2>
                <form method="POST" action="">
                    <input type="hidden" name="acao_form" value="atualizar_dados">

                    <div class="form-grid-3">
                        <div class="form-group">
                            <label for="nome">Nome Completo:</label>
                            <input type="text" id="nome" name="nome" required
                                value="<?= htmlspecialchars($usuario_atual['nome']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">E-mail de Acesso:</label>
                            <input type="email" id="email" name="email" required
                                value="<?= htmlspecialchars($usuario_atual['email']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="telefone">Telefone / WhatsApp:</label>
                            <input type="text" id="telefone" name="telefone" maxlength="20" required
                                placeholder="(14) 99999-9999"
                                value="<?= htmlspecialchars($usuario_atual['telefone'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="nova_senha">Nova Senha (deixe em branco para manter a atual):</label>
                            <input type="password" id="nova_senha" name="nova_senha" placeholder="Mínimo 4 caracteres">
                        </div>
                        <div class="form-group">
                            <label for="conf_senha">Confirmar Nova Senha:</label>
                            <input type="password" id="conf_senha" name="conf_senha" placeholder="Repita a nova senha">
                        </div>
                    </div>

                    <button type="submit" class="btn-salvar">Salvar Alterações</button>
                </form>
            </div>

            <div class="card-secao">
                <h2>Meus Endereços de Entrega</h2>

                <?php if (!empty($enderecos_usuario)): ?>
                    <div class="end-lista">
                        <?php foreach ($enderecos_usuario as $end): ?>
                            <div class="end-item">
                                <div>
                                    <strong><?= htmlspecialchars($end['logradouro']) ?></strong><br>
                                    <small style="color: #666;">CEP: <?= htmlspecialchars($end['cep']) ?></small>
                                </div>
                                <form method="POST" action="" onsubmit="return confirm('Deseja remover este endereço?');">
                                    <input type="hidden" name="acao_form" value="excluir_endereco">
                                    <input type="hidden" name="id_endereco" value="<?= intval($end['id_endereco']) ?>">
                                    <button type="submit" class="btn-excluir-end">Remover</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #666; font-size: 0.92rem; margin-bottom: 14px;">Você ainda não possui endereços
                        cadastrados.</p>
                <?php endif; ?>

                <button type="button" id="btn-toggle-endereco" class="btn-toggle-end" onclick="alternarFormEndereco()">
                    <?= $abrir_form_endereco ? '− Cancelar Novo Endereço' : '+ Adicionar Novo Endereço' ?>
                </button>

                <div id="box-novo-endereco" class="box-novo-endereco"
                    style="<?= $abrir_form_endereco ? 'display: block;' : 'display: none;' ?>">
                    <form method="POST" action="">
                        <input type="hidden" name="acao_form" value="adicionar_endereco">

                        <div class="form-group" style="max-width: 220px;">
                            <label for="cep">CEP: *</label>
                            <input type="text" id="cep" name="cep" maxlength="9" required placeholder="Ex: 19900-000">
                        </div>

                        <div class="form-grid-rua">
                            <div class="form-group">
                                <label for="rua">Rua / Logradouro: *</label>
                                <input type="text" id="rua" name="rua" maxlength="90" required
                                    placeholder="Ex: Rua das Flores">
                            </div>
                            <div class="form-group">
                                <label for="numero">Número: *</label>
                                <input type="text" id="numero" name="numero" maxlength="12" required
                                    placeholder="Ex: 120">
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="bairro">Bairro: *</label>
                                <input type="text" id="bairro" name="bairro" maxlength="40" required
                                    placeholder="Ex: Centro">
                            </div>
                            <div class="form-group">
                                <label for="complemento">Complemento (opcional):</label>
                                <input type="text" id="complemento" name="complemento" maxlength="30"
                                    placeholder="Ex: Apto 4">
                            </div>
                        </div>

                        <button type="submit" class="btn-salvar">Cadastrar Endereço</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>