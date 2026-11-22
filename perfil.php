<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_cliente = intval($_SESSION['id_usuario']);
$mensagem = '';
$tipo_alerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao_form = trim($_POST['acao_form'] ?? '');

    // 1. ATUALIZAR DADOS CADASTRAIS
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
                if ($stmt_up)
                    mysqli_stmt_close($stmt_up);
            }
        }
    }

    // 2. CADASTRAR NOVO ENDEREÇO
    elseif ($acao_form === 'adicionar_endereco') {
        $cep = trim($_POST['cep'] ?? '');
        $rua = trim($_POST['rua'] ?? '');
        $numero = trim($_POST['numero'] ?? '');
        $bairro = trim($_POST['bairro'] ?? '');
        $complemento = trim($_POST['complemento'] ?? '');

        if (empty($cep) || empty($rua) || empty($numero) || empty($bairro)) {
            $mensagem = "Preencha CEP, Rua, Número e Bairro para adicionar o endereço.";
            $tipo_alerta = "erro";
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
                if (mysqli_fetch_assoc($res_dup))
                    $ja_existe = true;
                mysqli_stmt_close($stmt_dup);
            }

            if ($ja_existe) {
                $mensagem = "Este endereço já está cadastrado na sua lista.";
                $tipo_alerta = "erro";
            } else {
                $stmt_end = mysqli_prepare($con, "INSERT INTO endereco (id_usuario, logradouro, cep) VALUES (?, ?, ?)");
                if ($stmt_end) {
                    mysqli_stmt_bind_param($stmt_end, "iss", $id_cliente, $endereco_formatado, $cep_limpo);
                    if (mysqli_stmt_execute($stmt_end)) {
                        $mensagem = "Endereço adicionado com sucesso!";
                        $tipo_alerta = "sucesso";
                    } else {
                        $mensagem = "Erro ao salvar endereço: " . mysqli_error($con);
                        $tipo_alerta = "erro";
                    }
                    mysqli_stmt_close($stmt_end);
                }
            }
        }
    }

    // 3. EXCLUIR ENDEREÇO
    elseif ($acao_form === 'excluir_endereco') {
        $id_end_excluir = intval($_POST['id_endereco'] ?? 0);
        if ($id_end_excluir > 0) {
            $em_uso_entrega = false;
            $stmt_uso = mysqli_prepare($con, "SELECT id_entrega FROM entrega WHERE id_endereco = ? LIMIT 1");
            if ($stmt_uso) {
                mysqli_stmt_bind_param($stmt_uso, "i", $id_end_excluir);
                mysqli_stmt_execute($stmt_uso);
                $res_uso = mysqli_stmt_get_result($stmt_uso);
                if (mysqli_fetch_assoc($res_uso))
                    $em_uso_entrega = true;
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

// Busca dados atuais do usuário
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

// Busca endereços salvos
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

// Busca histórico de pedidos do cliente
$pedidos_cliente = [];
$sql_ped = "
    SELECT 
        p.id_pedido,
        p.tipo_recebimento,
        p.status,
        p.total,
        pg.forma AS forma_pagamento,
        pg.status AS status_pagamento,
        e.id_entrega,
        e.status_entrega,
        e.taxa_entrega,
        en.logradouro AS endereco_entrega,
        en.cep AS cep_entrega,
        (SELECT MIN(hs.data_hora) FROM historico_status hs WHERE hs.id_pedido = p.id_pedido) AS data_pedido
    FROM pedido p
    LEFT JOIN pagamento pg ON pg.id_pedido = p.id_pedido
    LEFT JOIN entrega e ON e.id_pedido = p.id_pedido
    LEFT JOIN endereco en ON en.id_endereco = e.id_endereco
    WHERE p.id_cliente = ?
    ORDER BY p.id_pedido DESC
";
$stmt_p = mysqli_prepare($con, $sql_ped);
if ($stmt_p) {
    mysqli_stmt_bind_param($stmt_p, "i", $id_cliente);
    mysqli_stmt_execute($stmt_p);
    $res_p = mysqli_stmt_get_result($stmt_p);
    while ($row_p = mysqli_fetch_assoc($res_p)) {
        $pedidos_cliente[] = $row_p;
    }
    mysqli_stmt_close($stmt_p);
}

$resumo_carrinho = calcular_resumo_carrinho();
$qtd_carrinho = $resumo_carrinho['total_produtos'];

function formatar_badge_status($status, $tipo_recebimento = 'entrega')
{
    $rotulo_final = ($tipo_recebimento === 'retirada') ? 'Concluído' : 'Entregue';
    $mapa = [
        'aguardando_pagamento' => ['Aguardando Pagamento', '#e65100', '#ffe0b2'],
        'recebido' => ['Recebido', '#1976d2', '#e3f2fd'],
        'em_separacao' => ['Em Separação', '#ef6c00', '#fff3e0'],
        'pronto' => ['Pronto', '#2e7d32', '#e8f5e9'],
        'em_entrega' => ['Saiu para Entrega', '#6a1b9a', '#f3e5f5'],
        'retornado_loja' => ['Retornou ao Mercado', '#c62828', '#ffebee'],
        'entregue' => [$rotulo_final, '#1b5e20', '#c8e6c9'],
        'cancelado' => ['Cancelado', '#c62828', '#ffebee']
    ];
    $info = $mapa[$status] ?? [ucfirst(str_replace('_', ' ', $status)), '#424242', '#eeeeee'];
    return "<span style=\"background-color: {$info[2]}; color: {$info[1]}; padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; display: inline-block;\">{$info[0]}</span>";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil e Pedidos - Supermercado Dia a Dia</title>
    <script>
        function simularPagamentoPerfil(idPedido) {
            fetch('php/webhook_pagamento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    token: '<?= obter_token_webhook() ?>',
                    id_pedido: idPedido,
                    evento: 'payment.approved'
                })
            })
                .then(r => r.json())
                .then(d => {
                    alert(d.mensagem || d.erro);
                    location.reload();
                })
                .catch(() => alert('Erro de comunicação com o gateway de pagamento.'));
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

        .end-lista {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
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

        .pedido-card {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 16px;
            background-color: #fafafa;
        }

        .pedido-topo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 12px;
        }

        .pedido-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            font-size: 0.9rem;
            color: #444;
            margin-bottom: 12px;
        }

        .alerta-pagto-online {
            background-color: #fff8e1;
            border: 1px solid #ffe082;
            border-left: 4px solid #ef6c00;
            border-radius: 5px;
            padding: 12px 14px;
            margin-bottom: 12px;
            font-size: 0.88rem;
            color: #4e2a00;
        }

        .alerta-ocorrencia-cli {
            background-color: #fff3e0;
            border: 1px solid #ffb74d;
            border-left: 4px solid #e65100;
            border-radius: 5px;
            padding: 12px 14px;
            margin-bottom: 12px;
            font-size: 0.88rem;
            color: #4e2a00;
        }

        .alerta-retorno-loja {
            background-color: #ffebee;
            border: 1px solid #ef9a9a;
            border-left: 4px solid #c62828;
            border-radius: 5px;
            padding: 12px 14px;
            margin-bottom: 12px;
            font-size: 0.9rem;
            color: #7f0000;
            line-height: 1.5;
        }

        .itens-pedido-lista {
            background: #ffffff;
            border: 1px solid #eaeaea;
            border-radius: 5px;
            padding: 10px 12px;
            margin-bottom: 10px;
            font-size: 0.88rem;
        }

        .itens-pedido-lista ul {
            list-style: none;
            margin-top: 6px;
        }

        .itens-pedido-lista li {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px dashed #eee;
        }

        .itens-pedido-lista li:last-child {
            border-bottom: none;
        }

        .timeline-box {
            font-size: 0.82rem;
            color: #555;
            background: #f1f8f1;
            padding: 8px 12px;
            border-radius: 5px;
            border-left: 3px solid #2e7d32;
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
            <a href="carrinho.php" class="btn-nav">🛒 Carrinho (<?= $qtd_carrinho ?>)</a>
            <a href="logout.php" class="btn-logout">Sair</a>
        </div>
    </header>

    <main>
        <div class="container">
            <h1 class="title">Minha Conta</h1>
            <p class="subtitle">Gerencie seus dados pessoais, endereços de entrega e acompanhe seus pedidos.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <!-- SEÇÃO 1: DADOS CADASTRAIS -->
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

            <!-- SEÇÃO 2: MEUS ENDEREÇOS -->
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
                    <p style="color: #666; font-size: 0.92rem; margin-bottom: 16px;">Você ainda não possui endereços
                        cadastrados.</p>
                <?php endif; ?>

                <h3 style="font-size: 1rem; color: #1e4620; margin-bottom: 10px;">+ Adicionar Novo Endereço</h3>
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
                            <input type="text" id="numero" name="numero" maxlength="12" required placeholder="Ex: 120">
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

            <!-- SEÇÃO 3: HISTÓRICO DE PEDIDOS -->
            <div class="card-secao" id="meus-pedidos">
                <h2>Histórico e Acompanhamento de Pedidos</h2>

                <?php if (!empty($pedidos_cliente)): ?>
                    <?php foreach ($pedidos_cliente as $ped):
                        $id_ped = intval($ped['id_pedido']);
                        $id_ent = intval($ped['id_entrega'] ?? 0);
                        $data_fmt = !empty($ped['data_pedido']) ? date('d/m/Y \à\s H:i', strtotime($ped['data_pedido'])) : '-';
                        ?>
                        <div class="pedido-card">
                            <div class="pedido-topo">
                                <div>
                                    <strong style="font-size: 1.05rem; color: #1e4620;">Pedido #<?= $id_ped ?></strong>
                                    <span style="color: #666; font-size: 0.85rem; margin-left: 8px;">Realizado em
                                        <?= $data_fmt ?></span>
                                </div>
                                <div><?= formatar_badge_status($ped['status'], $ped['tipo_recebimento']) ?></div>
                            </div>

                            <!-- ALERTA DE PAGAMENTO ONLINE PENDENTE -->
                            <?php if ($ped['status'] === 'aguardando_pagamento'): ?>
                                <div class="alerta-pagto-online">
                                    <strong>⏳ Pagamento Online Pendente
                                        (<?= htmlspecialchars($ped['forma_pagamento'] ?? 'Online') ?>)</strong><br>
                                    Seu pedido será liberado para separação automaticamente assim que o pagamento for compensado
                                    pelo banco.
                                    <div style="margin-top: 8px;">
                                        <button type="button" onclick="simularPagamentoPerfil(<?= $id_ped ?>)"
                                            style="background: #2e7d32; color: #fff; border: none; padding: 6px 12px; border-radius: 4px; font-weight: bold; cursor: pointer;">
                                            ✓ Simular Pagamento Aprovado (Gateway)
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- AVISO DE RETORNO AO SUPERMERCADO -->
                            <?php if ($ped['status'] === 'retornado_loja'): ?>
                                <div class="alerta-retorno-loja">
                                    <strong>🏪 Seu pedido retornou ao Supermercado Dia a Dia!</strong><br>
                                    Após tentativa(s) de entrega sem sucesso, o pedido está guardado na loja. Você pode
                                    <strong>retirar diretamente no balcão</strong> ou <strong>entrar em contato com o supermercado
                                        para reagendar a
                                        reentrega</strong><?= ($ped['status_pagamento'] === 'pago') ? ' (sua taxa de entrega já está paga)' : '' ?>.
                                </div>
                            <?php endif; ?>

                            <!-- ALERTAS DE OCORRÊNCIAS REGISTRADAS PELO ENTREGADOR -->
                            <?php
                            if ($id_ent > 0) {
                                $res_oc = mysqli_query($con, "SELECT tipo, observacao, data_hora FROM ocorrencia_entrega WHERE id_entrega = {$id_ent} ORDER BY data_hora ASC");
                                if ($res_oc && mysqli_num_rows($res_oc) > 0):
                                    ?>
                                    <div class="alerta-ocorrencia-cli">
                                        <strong>⚠️ Ocorrências registradas na entrega:</strong>
                                        <ul style="margin: 6px 0 0 18px;">
                                            <?php while ($oc = mysqli_fetch_assoc($res_oc)): ?>
                                                <li style="margin-bottom: 4px;">
                                                    <strong><?= htmlspecialchars($oc['tipo']) ?></strong>
                                                    (<?= date('d/m H:i', strtotime($oc['data_hora'])) ?>)
                                                    <?php if (!empty($oc['observacao'])): ?>
                                                        &mdash; <em><?= htmlspecialchars($oc['observacao']) ?></em>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endwhile; ?>
                                        </ul>
                                    </div>
                                    <?php
                                endif;
                            }
                            ?>

                            <div class="pedido-info-grid">
                                <div>
                                    <strong>Recebimento:</strong>
                                    <?= ($ped['tipo_recebimento'] === 'entrega') ? 'Delivery em casa' : 'Retirada na loja' ?>
                                </div>
                                <div>
                                    <strong>Pagamento:</strong>
                                    <?= htmlspecialchars($ped['forma_pagamento'] ?? 'Não informado') ?>
                                    (<?= ucfirst(htmlspecialchars($ped['status_pagamento'] ?? 'pendente')) ?>)
                                </div>
                                <div>
                                    <strong>Total:</strong>
                                    <span style="color: #2e7d32; font-weight: bold;"><?= formatar_moeda($ped['total']) ?></span>
                                </div>
                            </div>

                            <?php if ($ped['tipo_recebimento'] === 'entrega' && !empty($ped['endereco_entrega'])): ?>
                                <div style="font-size: 0.88rem; color: #444; margin-bottom: 10px;">
                                    <strong>Endereço de Entrega:</strong> <?= htmlspecialchars($ped['endereco_entrega']) ?>
                                    (CEP: <?= htmlspecialchars($ped['cep_entrega']) ?>)
                                </div>
                            <?php endif; ?>

                            <!-- Lista de itens -->
                            <?php
                            $stmt_it = mysqli_prepare($con, "
                                SELECT ip.quantidade, ip.preco_unitario, pr.nome_produto 
                                FROM item_pedido ip 
                                INNER JOIN produto pr ON pr.id_produto = ip.id_produto 
                                WHERE ip.id_pedido = ?
                            ");
                            if ($stmt_it) {
                                mysqli_stmt_bind_param($stmt_it, "i", $id_ped);
                                mysqli_stmt_execute($stmt_it);
                                $res_it = mysqli_stmt_get_result($stmt_it);
                                if (mysqli_num_rows($res_it) > 0):
                                    ?>
                                    <div class="itens-pedido-lista">
                                        <strong>Itens do Pedido:</strong>
                                        <ul>
                                            <?php while ($it = mysqli_fetch_assoc($res_it)): ?>
                                                <li>
                                                    <span><?= intval($it['quantidade']) ?>x
                                                        <?= htmlspecialchars($it['nome_produto']) ?></span>
                                                    <span><?= formatar_moeda($it['quantidade'] * $it['preco_unitario']) ?></span>
                                                </li>
                                            <?php endwhile; ?>
                                        </ul>
                                    </div>
                                    <?php
                                endif;
                                mysqli_stmt_close($stmt_it);
                            }
                            ?>

                            <!-- Linha do tempo -->
                            <?php
                            $stmt_hs = mysqli_prepare($con, "SELECT status, data_hora FROM historico_status WHERE id_pedido = ? ORDER BY data_hora ASC, id_historico ASC");
                            if ($stmt_hs) {
                                mysqli_stmt_bind_param($stmt_hs, "i", $id_ped);
                                mysqli_stmt_execute($stmt_hs);
                                $res_hs = mysqli_stmt_get_result($stmt_hs);
                                $etapas = [];
                                while ($hs = mysqli_fetch_assoc($res_hs)) {
                                    $hora_hs = date('d/m H:i', strtotime($hs['data_hora']));
                                    $nome_st = formatar_rotulo_status_pedido($hs['status'], $ped['tipo_recebimento']);
                                    $etapas[] = "{$nome_st} ({$hora_hs})";
                                }
                                mysqli_stmt_close($stmt_hs);

                                if (!empty($etapas)):
                                    ?>
                                    <div class="timeline-box">
                                        <strong>Histórico:</strong> <?= htmlspecialchars(implode(' → ', $etapas)) ?>
                                    </div>
                                    <?php
                                endif;
                            }
                            ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; font-size: 0.95rem; text-align: center; padding: 20px;">
                        Você ainda não realizou nenhum pedido. <a href="home.php"
                            style="color: #2e7d32; font-weight: bold;">Ir às compras</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>