<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

if (empty($_SESSION['carrinho']) && $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: home.php");
    exit;
}

$id_cliente = intval($_SESSION['id_usuario']);
$taxa_entrega_loja = obter_taxa_entrega();
$mensagem = '';
$tipo_alerta = '';
$pedido_concluido = false;
$id_pedido_gerado = 0;
$status_inicial_ped = 'recebido';
$forma_pag_escolhida = '';
$total_pedido_final = 0.0;

// Busca endereços já salvos deste cliente
$enderecos_salvos = [];
$sql_busca_end = "SELECT id_endereco, logradouro, cep FROM endereco WHERE id_usuario = ? ORDER BY id_endereco DESC";
$stmt_busca_end = mysqli_prepare($con, $sql_busca_end);
if ($stmt_busca_end) {
    mysqli_stmt_bind_param($stmt_busca_end, "i", $id_cliente);
    mysqli_stmt_execute($stmt_busca_end);
    $res_busca_end = mysqli_stmt_get_result($stmt_busca_end);
    while ($row_end = mysqli_fetch_assoc($res_busca_end)) {
        $enderecos_salvos[] = $row_end;
    }
    mysqli_stmt_close($stmt_busca_end);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_SESSION['carrinho'])) {
        header("Location: home.php");
        exit;
    }

    $partes_pag = explode('|', trim($_POST['forma_pagamento'] ?? 'presencial|Dinheiro'));
    $modalidade_pag = ($partes_pag[0] === 'online') ? 'online' : 'presencial';
    $forma_pagamento = mb_substr($partes_pag[1] ?? 'Dinheiro', 0, 20, 'UTF-8');

    $prefere_delivery = trim($_POST['prefere_delivery'] ?? 'nao');
    $opcao_endereco = trim($_POST['opcao_endereco'] ?? 'novo');
    $cep_entrega = trim($_POST['cep_entrega'] ?? '');
    $rua_entrega = trim($_POST['rua_entrega'] ?? '');
    $numero_entrega = trim($_POST['numero_entrega'] ?? '');
    $bairro_entrega = trim($_POST['bairro_entrega'] ?? '');
    $complemento_entrega = trim($_POST['complemento_entrega'] ?? '');

    $erro_validacao_end = false;
    $id_endereco_gerado = null;

    if ($prefere_delivery === 'sim') {
        if ($opcao_endereco !== 'novo' && intval($opcao_endereco) > 0) {
            $id_end_escolhido = intval($opcao_endereco);
            $stmt_valida_end = mysqli_prepare($con, "SELECT id_endereco FROM endereco WHERE id_endereco = ? AND id_usuario = ? LIMIT 1");
            if ($stmt_valida_end) {
                mysqli_stmt_bind_param($stmt_valida_end, "ii", $id_end_escolhido, $id_cliente);
                mysqli_stmt_execute($stmt_valida_end);
                $res_valida_end = mysqli_stmt_get_result($stmt_valida_end);
                if ($row_v = mysqli_fetch_assoc($res_valida_end)) {
                    $id_endereco_gerado = intval($row_v['id_endereco']);
                } else {
                    $mensagem = "Endereço selecionado inválido.";
                    $tipo_alerta = "erro";
                    $erro_validacao_end = true;
                }
                mysqli_stmt_close($stmt_valida_end);
            }
        } else {
            if (empty($cep_entrega) || empty($rua_entrega) || empty($numero_entrega) || empty($bairro_entrega)) {
                $mensagem = "Por favor, preencha CEP, Rua, Número e Bairro para a entrega.";
                $tipo_alerta = "erro";
                $erro_validacao_end = true;
            }
        }
    }

    if (!$erro_validacao_end) {
        $itens_invalidos = [];
        foreach ($_SESSION['carrinho'] as $id_p => $item_c) {
            $prod_est = buscar_produto_estoque($con, $id_p);
            if ($prod_est) {
                $est_disp = intval($prod_est['qtd_estoque']);
                if ($est_disp <= 0) {
                    $itens_invalidos[] = "{$prod_est['nome_produto']} está esgotado";
                } elseif ($item_c['qtd'] > $est_disp) {
                    $itens_invalidos[] = "{$prod_est['nome_produto']} possui apenas {$est_disp} un. disponíveis (você pediu {$item_c['qtd']})";
                }
            }
        }

        if (!empty($itens_invalidos)) {
            $mensagem = "Não foi possível finalizar o pedido devido à falta de estoque: " . implode('; ', $itens_invalidos) . ". Por favor, ajuste o carrinho.";
            $tipo_alerta = "erro";
        } else {
            $resumo = calcular_resumo_carrinho($prefere_delivery === 'sim', $taxa_entrega_loja);
            $taxa_entrega = $resumo['taxa'];
            $total_geral = $resumo['total'];
            $tipo_recebimento = ($prefere_delivery === 'sim') ? 'entrega' : 'retirada';

            // Define status inicial: online aguarda webhook; presencial vai direto para fila
            $status_inicial_ped = ($modalidade_pag === 'online') ? 'aguardando_pagamento' : 'recebido';

            // 1. Endereço novo se necessário
            if ($prefere_delivery === 'sim' && $id_endereco_gerado === null) {
                $cep_limpo = substr(preg_replace('/[^0-9\-]/', '', $cep_entrega), 0, 9);
                if (strlen($cep_limpo) === 8 && strpos($cep_limpo, '-') === false) {
                    $cep_limpo = substr($cep_limpo, 0, 5) . '-' . substr($cep_limpo, 5, 3);
                }

                $endereco_formatado = "{$rua_entrega}, {$numero_entrega} - {$bairro_entrega}";
                if (!empty($complemento_entrega)) {
                    $endereco_formatado .= " ({$complemento_entrega})";
                }
                $endereco_formatado = mb_substr($endereco_formatado, 0, 150, 'UTF-8');

                $stmt_dup = mysqli_prepare($con, "SELECT id_endereco FROM endereco WHERE id_usuario = ? AND logradouro = ? AND cep = ? LIMIT 1");
                if ($stmt_dup) {
                    mysqli_stmt_bind_param($stmt_dup, "iss", $id_cliente, $endereco_formatado, $cep_limpo);
                    mysqli_stmt_execute($stmt_dup);
                    $res_dup = mysqli_stmt_get_result($stmt_dup);
                    if ($row_dup = mysqli_fetch_assoc($res_dup)) {
                        $id_endereco_gerado = intval($row_dup['id_endereco']);
                    }
                    mysqli_stmt_close($stmt_dup);
                }

                if ($id_endereco_gerado === null) {
                    $stmt_end = mysqli_prepare($con, "INSERT INTO endereco (id_usuario, logradouro, cep) VALUES (?, ?, ?)");
                    if ($stmt_end) {
                        mysqli_stmt_bind_param($stmt_end, "iss", $id_cliente, $endereco_formatado, $cep_limpo);
                        if (mysqli_stmt_execute($stmt_end)) {
                            $id_endereco_gerado = mysqli_insert_id($con);
                        }
                        mysqli_stmt_close($stmt_end);
                    }
                }
            }

            // 2. Insere o pedido na tabela 'pedido'
            $sql_pedido = "INSERT INTO pedido (id_cliente, id_operador, tipo_recebimento, status, total) VALUES (?, NULL, ?, ?, ?)";
            $stmt = mysqli_prepare($con, $sql_pedido);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "issd", $id_cliente, $tipo_recebimento, $status_inicial_ped, $total_geral);

                if (mysqli_stmt_execute($stmt)) {
                    $id_pedido_gerado = mysqli_insert_id($con);
                    $forma_pag_escolhida = $forma_pagamento;
                    $total_pedido_final = $total_geral;

                    // 3. Registra os itens e reserva estoque
                    $stmt_item = mysqli_prepare($con, "INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario, separado) VALUES (?, ?, ?, ?, 0)");
                    $stmt_baixa = mysqli_prepare($con, "UPDATE produto SET qtd_estoque = GREATEST(0, qtd_estoque - ?) WHERE id_produto = ?");

                    foreach ($_SESSION['carrinho'] as $id_prod_item => $it) {
                        $qtd_it = intval($it['qtd']);
                        $preco_it = floatval($it['preco']);

                        if ($stmt_item) {
                            mysqli_stmt_bind_param($stmt_item, "iiid", $id_pedido_gerado, $id_prod_item, $qtd_it, $preco_it);
                            mysqli_stmt_execute($stmt_item);
                        }
                        if ($stmt_baixa) {
                            mysqli_stmt_bind_param($stmt_baixa, "ii", $qtd_it, $id_prod_item);
                            mysqli_stmt_execute($stmt_baixa);
                        }
                    }
                    if ($stmt_item)
                        mysqli_stmt_close($stmt_item);
                    if ($stmt_baixa)
                        mysqli_stmt_close($stmt_baixa);

                    // 4. Registra na tabela 'pagamento'
                    $stmt_pag = mysqli_prepare($con, "INSERT INTO pagamento (id_pedido, forma, modalidade, valor, status) VALUES (?, ?, ?, ?, 'pendente')");
                    if ($stmt_pag) {
                        mysqli_stmt_bind_param($stmt_pag, "issd", $id_pedido_gerado, $forma_pagamento, $modalidade_pag, $total_geral);
                        mysqli_stmt_execute($stmt_pag);
                        mysqli_stmt_close($stmt_pag);
                    }

                    // 5. Se for delivery, cria o registro na tabela 'entrega'
                    if ($prefere_delivery === 'sim' && $id_endereco_gerado) {
                        $stmt_ent = mysqli_prepare($con, "INSERT INTO entrega (id_pedido, id_entregador, id_endereco, status_entrega, taxa_entrega) VALUES (?, NULL, ?, 'aguardando', ?)");
                        if ($stmt_ent) {
                            mysqli_stmt_bind_param($stmt_ent, "iid", $id_pedido_gerado, $id_endereco_gerado, $taxa_entrega);
                            mysqli_stmt_execute($stmt_ent);
                            mysqli_stmt_close($stmt_ent);
                        }
                    }

                    // 6. Registra status inicial no histórico
                    registrar_historico_status($con, $id_pedido_gerado, $id_cliente, $status_inicial_ped);

                    unset($_SESSION['carrinho']);
                    $pedido_concluido = true;

                    if ($status_inicial_ped === 'aguardando_pagamento') {
                        $mensagem = "Pedido #{$id_pedido_gerado} registrado! Conclua o pagamento online abaixo para liberar a separação imediatamente.";
                    } elseif ($prefere_delivery === 'sim') {
                        $mensagem = "Pedido #{$id_pedido_gerado} realizado com sucesso e enviado para separação!";
                    } else {
                        $mensagem = "Pedido #{$id_pedido_gerado} realizado com sucesso! Já está na fila de separação para retirada sem fila.";
                    }
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem = "Erro ao registrar o pedido: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$resumo_tela = calcular_resumo_carrinho(false, $taxa_entrega_loja);
$subtotal_inicial = $resumo_tela['subtotal'];
$tem_enderecos_salvos = !empty($enderecos_salvos);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido - Supermercado Dia a Dia</title>
    <script>
        const subtotalProdutos = <?= number_format($subtotal_inicial, 2, '.', '') ?>;
        const taxaEntregaLoja = <?= number_format($taxa_entrega_loja, 2, '.', '') ?>;

        function formatarMoeda(valor) {
            return 'R$ ' + valor.toFixed(2).replace('.', ',');
        }

        function toggleCamposNovoEndereco() {
            const simDelivery = document.getElementById('delivery_sim').checked;
            const radioNovo = document.getElementById('opt_end_novo');
            const usarNovo = !radioNovo || radioNovo.checked;

            const containerNovo = document.getElementById('campos-novo-endereco');
            const obrigatorios = ['cep_entrega', 'rua_entrega', 'numero_entrega', 'bairro_entrega'];

            if (simDelivery && usarNovo) {
                containerNovo.style.display = 'block';
                obrigatorios.forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.required = true;
                });
            } else {
                containerNovo.style.display = 'none';
                obrigatorios.forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.required = false;
                });
            }
        }

        function toggleEndereco() {
            const sim = document.getElementById('delivery_sim').checked;
            const blocoEndereco = document.getElementById('bloco-endereco');
            const spanTaxa = document.getElementById('valor-taxa');
            const spanTotal = document.getElementById('valor-total');

            if (sim) {
                blocoEndereco.style.display = 'block';
                spanTaxa.innerText = formatarMoeda(taxaEntregaLoja);
                spanTotal.innerText = formatarMoeda(subtotalProdutos + taxaEntregaLoja);
            } else {
                blocoEndereco.style.display = 'none';
                spanTaxa.innerText = formatarMoeda(0.00);
                spanTotal.innerText = formatarMoeda(subtotalProdutos);
            }

            toggleCamposNovoEndereco();
        }

        // Dispara o webhook simulado do gateway bancário
        function dispararWebhookSimulado(idPedido, evento) {
            const boxStatus = document.getElementById('status-gateway');
            const botoesGw = document.getElementById('botoes-gateway');
            if (botoesGw) botoesGw.style.display = 'none';
            if (boxStatus) {
                boxStatus.innerHTML = '⏳ Processando notificação do gateway bancário...';
                boxStatus.style.color = '#1565c0';
            }

            fetch('php/webhook_pagamento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    token: '<?= obter_token_webhook() ?>',
                    id_pedido: idPedido,
                    evento: evento
                })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.sucesso) {
                        const alertaTopo = document.getElementById('alerta-checkout');
                        if (alertaTopo) {
                            alertaTopo.className = 'alerta ' + (data.status === 'recebido' ? 'sucesso' : 'erro');
                            alertaTopo.innerText = data.mensagem;
                        }
                        if (boxStatus) {
                            boxStatus.innerHTML = (data.status === 'recebido')
                                ? '✅ <strong>Pagamento Confirmado!</strong> Seu pedido já entrou na fila de separação.'
                                : '❌ <strong>Pagamento Recusado.</strong> Pedido cancelado e estoque estornado.';
                            boxStatus.style.color = (data.status === 'recebido') ? '#155724' : '#721c24';
                        }
                    } else {
                        alert(data.erro || 'Erro ao processar webhook.');
                    }
                })
                .catch(() => alert('Erro de comunicação com o endpoint de webhook.'));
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

        .btn-voltar-header {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar-header:hover {
            text-decoration: underline;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            background-color: #ffffff;
        }

        .container {
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 600px;
        }

        .title {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
        }

        .alerta {
            padding: 12px;
            border-radius: 4px;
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

        .box-gateway {
            background: #ffffff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
            border: 2px solid #a5d6a7;
        }

        .box-gateway h3 {
            color: #1e4620;
            margin-bottom: 8px;
            font-size: 1.15rem;
        }

        .codigo-pix {
            background: #f4f6f4;
            border: 1px dashed #2e7d32;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 0.8rem;
            word-break: break-all;
            margin: 12px 0;
            color: #333;
        }

        .sandbox-box {
            background: #fff8e1;
            border: 1px solid #ffe082;
            border-radius: 6px;
            padding: 14px;
            margin-top: 14px;
        }

        .sandbox-box p {
            font-size: 0.82rem;
            color: #6d4c00;
            margin-bottom: 10px;
        }

        .btn-gw-ok {
            background: #2e7d32;
            color: #fff;
            border: none;
            padding: 9px 14px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            margin: 3px;
        }

        .btn-gw-err {
            background: #c62828;
            color: #fff;
            border: none;
            padding: 9px 14px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            margin: 3px;
        }

        .resumo-box {
            background-color: #ffffff;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .resumo-box h3 {
            font-size: 1.1rem;
            color: #1e4620;
            margin-bottom: 12px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
        }

        .item-linha {
            display: flex;
            justify-content: space-between;
            font-size: 0.95rem;
            margin-bottom: 8px;
            color: #444;
        }

        .total-linha {
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
            font-weight: bold;
            color: #1e4620;
            border-top: 1px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #ffffff;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 5px;
        }

        .radio-group label {
            font-weight: normal;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            color: #ffffff;
        }

        #bloco-endereco {
            display: none;
            background-color: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .lista-enderecos-salvos {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 14px;
        }

        .opcao-end-card {
            background-color: #ffffff;
            color: #333 !important;
            padding: 10px 12px;
            border-radius: 5px;
            display: flex !important;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-weight: normal !important;
            font-size: 0.9rem;
            border: 1px solid #ccc;
        }

        .opcao-end-card:hover {
            border-color: #2e7d32;
            background-color: #f1f8f1;
        }

        .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 12px;
        }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .form-group input[type="text"],
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            background-color: white;
            outline: none;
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

        .btn-voltar {
            color: #a5d6a7;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            margin-top: 5px;
            font-weight: 600;
        }

        @media (max-width: 520px) {
            .radio-group {
                flex-direction: column;
                gap: 10px;
            }

            .form-row,
            .form-row-2 {
                grid-template-columns: 1fr;
                gap: 0;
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
        <a href="carrinho.php" class="btn-voltar-header">&larr; Voltar ao Carrinho</a>
    </header>

    <main>
        <div class="container">
            <?php if ($pedido_concluido): ?>
                <h1 class="title">Estado do Pedido #<?= $id_pedido_gerado ?></h1>
                <p class="subtitle">Acompanhe o andamento da sua compra.</p>
                <div id="alerta-checkout" class="alerta sucesso"><?= htmlspecialchars($mensagem) ?></div>

                <?php if ($status_inicial_ped === 'aguardando_pagamento'): ?>
                    <div class="box-gateway">
                        <h3>Pagamento Online &mdash; <?= htmlspecialchars($forma_pag_escolhida) ?></h3>
                        <p style="font-size: 0.95rem; color: #444;">Valor a pagar:
                            <strong><?= formatar_moeda($total_pedido_final) ?></strong>
                        </p>

                        <div class="codigo-pix">
                            00020126580014BR.GOV.BCB.PIX0136DIADIA-SUPERMERCADO-PEDIDO-<?= $id_pedido_gerado ?>-5204000053039865802BR
                        </div>

                        <div id="status-gateway" style="font-size: 0.9rem; font-weight: 600; color: #e65100;">
                            ⏳ Aguardando confirmação automática do banco...
                        </div>

                        <!-- PAINEL SANDBOX DO GATEWAY (PARA DEMONSTRAÇÃO DO WEBHOOK) -->
                        <div class="sandbox-box" id="botoes-gateway">
                            <p><strong>Simulador do Gateway Bancário (Webhook):</strong><br>
                                Em produção, o banco envia esta confirmação automaticamente para
                                <code>php/webhook_pagamento.php</code>.
                            </p>
                            <button type="button" class="btn-gw-ok"
                                onclick="dispararWebhookSimulado(<?= $id_pedido_gerado ?>, 'payment.approved')">
                                ✓ Simular Pagamento Aprovado
                            </button>
                            <button type="button" class="btn-gw-err"
                                onclick="dispararWebhookSimulado(<?= $id_pedido_gerado ?>, 'payment.refused')">
                                ✕ Simular Pagamento Recusado
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <a href="perfil.php#meus-pedidos" class="btn-submit"
                    style="text-align: center; text-decoration: none; display: block; background-color: #153216;">Acompanhar
                    Meus Pedidos</a>
                <a href="home.php" class="btn-submit"
                    style="text-align: center; text-decoration: none; display: block;">Voltar à Loja</a>
            <?php else: ?>
                <h1 class="title">Finalizar Compra</h1>
                <p class="subtitle">Confirme os detalhes do seu pedido.</p>

                <?php if (!empty($mensagem)): ?>
                    <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
                <?php endif; ?>

                <div class="resumo-box">
                    <h3>Resumo do Pedido</h3>
                    <?php foreach ($_SESSION['carrinho'] as $item):
                        $subtotal = $item['preco'] * $item['qtd'];
                        ?>
                        <div class="item-linha">
                            <span><?= $item['qtd'] ?>x <?= htmlspecialchars($item['nome']) ?></span>
                            <span><?= formatar_moeda($subtotal) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="item-linha"
                        style="border-top: 1px dashed #ddd; padding-top: 8px; margin-top: 8px; color: #555;">
                        <span>Subtotal dos produtos:</span>
                        <span><?= formatar_moeda($subtotal_inicial) ?></span>
                    </div>
                    <div class="item-linha" style="color: #555;">
                        <span>Taxa de entrega:</span>
                        <span id="valor-taxa">R$ 0,00</span>
                    </div>
                    <div class="total-linha">
                        <span>Total a Pagar:</span>
                        <span id="valor-total"><?= formatar_moeda($subtotal_inicial) ?></span>
                    </div>
                </div>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Como deseja receber?</label>
                        <div class="radio-group">
                            <label><input type="radio" id="delivery_nao" name="prefere_delivery" value="nao" checked
                                    onclick="toggleEndereco()"> Retirada na loja (Grátis)</label>
                            <label><input type="radio" id="delivery_sim" name="prefere_delivery" value="sim"
                                    onclick="toggleEndereco()"> Delivery (+
                                <?= formatar_moeda($taxa_entrega_loja) ?>)</label>
                        </div>
                    </div>

                    <div id="bloco-endereco">
                        <?php if ($tem_enderecos_salvos): ?>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <label>Selecione o endereço de entrega:</label>
                                <div class="lista-enderecos-salvos">
                                    <?php foreach ($enderecos_salvos as $idx => $end): ?>
                                        <label class="opcao-end-card">
                                            <input type="radio" name="opcao_endereco" value="<?= intval($end['id_endereco']) ?>"
                                                <?= ($idx === 0) ? 'checked' : '' ?> onclick="toggleCamposNovoEndereco()">
                                            <span>
                                                <strong><?= htmlspecialchars($end['logradouro']) ?></strong>
                                                <small style="color: #666;"> (CEP: <?= htmlspecialchars($end['cep']) ?>)</small>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>

                                    <label class="opcao-end-card">
                                        <input type="radio" id="opt_end_novo" name="opcao_endereco" value="novo"
                                            onclick="toggleCamposNovoEndereco()">
                                        <span><strong>+ Cadastrar outro endereço</strong></span>
                                    </label>
                                </div>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="opcao_endereco" value="novo">
                        <?php endif; ?>

                        <div id="campos-novo-endereco" style="<?= $tem_enderecos_salvos ? 'display: none;' : '' ?>">
                            <div class="form-group">
                                <label for="cep_entrega">CEP: *</label>
                                <input type="text" id="cep_entrega" name="cep_entrega" maxlength="9"
                                    placeholder="Ex: 19900-000">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="rua_entrega">Rua / Logradouro: *</label>
                                    <input type="text" id="rua_entrega" name="rua_entrega" maxlength="90"
                                        placeholder="Ex: Rua das Flores">
                                </div>
                                <div class="form-group">
                                    <label for="numero_entrega">Número: *</label>
                                    <input type="text" id="numero_entrega" name="numero_entrega" maxlength="12"
                                        placeholder="Ex: 120">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label for="bairro_entrega">Bairro: *</label>
                                    <input type="text" id="bairro_entrega" name="bairro_entrega" maxlength="40"
                                        placeholder="Ex: Centro">
                                </div>
                                <div class="form-group">
                                    <label for="complemento_entrega">Complemento (opcional):</label>
                                    <input type="text" id="complemento_entrega" name="complemento_entrega" maxlength="30"
                                        placeholder="Ex: Apto 4, Bloco B">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="forma_pagamento">Forma e Modalidade de Pagamento:</label>
                        <select id="forma_pagamento" name="forma_pagamento" required>
                            <optgroup label="Pagamento Online (pelo site)">
                                <option value="online|PIX">PIX (Online)</option>
                                <option value="online|Cartão de Crédito">Cartão de Crédito (Online)</option>
                                <option value="online|Cartão de Débito">Cartão de Débito (Online)</option>
                            </optgroup>
                            <optgroup label="Pagamento Presencial (na Entrega ou Retirada)">
                                <option value="presencial|Cartão de Crédito">Cartão de Crédito (Maquininha)</option>
                                <option value="presencial|Cartão de Débito">Cartão de Débito (Maquininha)</option>
                                <option value="presencial|Dinheiro">Dinheiro (Presencial)</option>
                            </optgroup>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit">Confirmar e Finalizar Pedido</button>
                </form>

                <div>
                    <a href="carrinho.php" class="btn-voltar">&larr; Voltar ao Carrinho</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>