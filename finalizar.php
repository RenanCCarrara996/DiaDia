<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';

// Trava de segurança: se o carrinho estiver vazio, redireciona de volta para a home
if (empty($_SESSION['carrinho'])) {
    header("Location: home.php");
    exit;
}

$mensagem = '';
$tipo_alerta = '';
$pedido_concluido = false;

// Processa a finalização quando o formulário é enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $forma_pagamento = trim($_POST['forma_pagamento'] ?? 'Dinheiro');
    $prefere_delivery = trim($_POST['prefere_delivery'] ?? 'nao');
    $endereco_entrega = trim($_POST['endereco_entrega'] ?? '');
    $cep_entrega = trim($_POST['cep_entrega'] ?? '00000-000');
    $id_cliente = intval($_SESSION['id_usuario']);

    if ($prefere_delivery === 'sim' && empty($endereco_entrega)) {
        $mensagem = "Por favor, preencha o endereço completo para entrega.";
        $tipo_alerta = "erro";
    } else {
        // Valida se algum item do carrinho excede o estoque atual no banco
        $itens_invalidos = [];
        foreach ($_SESSION['carrinho'] as $id_p => $item_c) {
            $stmt_est = mysqli_prepare($con, "SELECT nome_produto, qtd_estoque FROM produto WHERE id_produto = ?");
            if ($stmt_est) {
                mysqli_stmt_bind_param($stmt_est, "i", $id_p);
                mysqli_stmt_execute($stmt_est);
                $res_est = mysqli_stmt_get_result($stmt_est);
                if ($prod_est = mysqli_fetch_assoc($res_est)) {
                    $est_disp = intval($prod_est['qtd_estoque']);
                    if ($est_disp <= 0) {
                        $itens_invalidos[] = "{$prod_est['nome_produto']} está esgotado";
                    } elseif ($item_c['qtd'] > $est_disp) {
                        $itens_invalidos[] = "{$prod_est['nome_produto']} possui apenas {$est_disp} un. disponíveis (você pediu {$item_c['qtd']})";
                    }
                }
                mysqli_stmt_close($stmt_est);
            }
        }

        if (!empty($itens_invalidos)) {
            $mensagem = "Não foi possível finalizar o pedido devido à falta de estoque: " . implode('; ', $itens_invalidos) . ". Por favor, ajuste o carrinho.";
            $tipo_alerta = "erro";
        } else {
            // Calcula subtotal e taxa (R$ 3,00 apenas se for entrega)
            $taxa_entrega = ($prefere_delivery === 'sim') ? 3.00 : 0.00;
            $subtotal_produtos = 0;
            foreach ($_SESSION['carrinho'] as $item) {
                $subtotal_produtos += $item['preco'] * $item['qtd'];
            }
            $total_geral = $subtotal_produtos + $taxa_entrega;
            $tipo_recebimento = ($prefere_delivery === 'sim') ? 'entrega' : 'retirada';

            // 1. Se for delivery, salva o endereço na tabela 'endereco' e captura o ID gerado
            $id_endereco_gerado = null;
            if ($prefere_delivery === 'sim' && !empty($endereco_entrega)) {
                $cep_limpo = !empty($cep_entrega) ? substr($cep_entrega, 0, 9) : '00000-000';
                $sql_end = "INSERT INTO endereco (id_usuario, logradouro, cep) VALUES (?, ?, ?)";
                $stmt_end = mysqli_prepare($con, $sql_end);
                if ($stmt_end) {
                    mysqli_stmt_bind_param($stmt_end, "iss", $id_cliente, $endereco_entrega, $cep_limpo);
                    if (mysqli_stmt_execute($stmt_end)) {
                        $id_endereco_gerado = mysqli_insert_id($con);
                    }
                    mysqli_stmt_close($stmt_end);
                }
            }

            // 2. Insere o pedido na tabela 'pedido'
            $sql_pedido = "INSERT INTO pedido (id_cliente, id_operador, tipo_recebimento, status, total) VALUES (?, NULL, ?, 'recebido', ?)";
            $stmt = mysqli_prepare($con, $sql_pedido);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "isd", $id_cliente, $tipo_recebimento, $total_geral);

                if (mysqli_stmt_execute($stmt)) {
                    $id_pedido_gerado = mysqli_insert_id($con);

                    // 3. Registra os itens na tabela 'item_pedido' e dá baixa no estoque
                    $sql_item = "INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario, separado) VALUES (?, ?, ?, ?, 0)";
                    $stmt_item = mysqli_prepare($con, $sql_item);

                    $sql_baixa = "UPDATE produto SET qtd_estoque = GREATEST(0, qtd_estoque - ?) WHERE id_produto = ?";
                    $stmt_baixa = mysqli_prepare($con, $sql_baixa);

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

                    // 4. Registra na tabela 'pagamento' com status inicial 'pendente' (CA13)
                    $modalidade_pag = ($forma_pagamento === 'Dinheiro') ? 'presencial' : 'online';
                    $sql_pag = "INSERT INTO pagamento (id_pedido, forma, modalidade, valor, status) VALUES (?, ?, ?, ?, 'pendente')";
                    $stmt_pag = mysqli_prepare($con, $sql_pag);
                    if ($stmt_pag) {
                        mysqli_stmt_bind_param($stmt_pag, "issd", $id_pedido_gerado, $forma_pagamento, $modalidade_pag, $total_geral);
                        mysqli_stmt_execute($stmt_pag);
                        mysqli_stmt_close($stmt_pag);
                    }

                    // 5. Se for delivery, cria o registro na tabela 'entrega' com status 'aguardando' (UC05)
                    if ($prefere_delivery === 'sim' && $id_endereco_gerado) {
                        $sql_ent = "INSERT INTO entrega (id_pedido, id_entregador, id_endereco, status_entrega, taxa_entrega) VALUES (?, NULL, ?, 'aguardando', ?)";
                        $stmt_ent = mysqli_prepare($con, $sql_ent);
                        if ($stmt_ent) {
                            mysqli_stmt_bind_param($stmt_ent, "iid", $id_pedido_gerado, $id_endereco_gerado, $taxa_entrega);
                            mysqli_stmt_execute($stmt_ent);
                            mysqli_stmt_close($stmt_ent);
                        }
                    }

                    // 6. Registra na tabela 'historico_status'
                    $sql_hist = "INSERT INTO historico_status (id_pedido, id_usuario, status, data_hora) VALUES (?, ?, 'recebido', NOW())";
                    $stmt_hist = mysqli_prepare($con, $sql_hist);
                    if ($stmt_hist) {
                        mysqli_stmt_bind_param($stmt_hist, "ii", $id_pedido_gerado, $id_cliente);
                        mysqli_stmt_execute($stmt_hist);
                        mysqli_stmt_close($stmt_hist);
                    }

                    unset($_SESSION['carrinho']);
                    $pedido_concluido = true;

                    if ($prefere_delivery === 'sim') {
                        $mensagem = "Pedido realizado com sucesso! O seu pedido (#{$id_pedido_gerado}) será entregue no endereço informado.";
                    } else {
                        $mensagem = "Pedido realizado com sucesso! O seu pedido (#{$id_pedido_gerado}) já está a ser preparado para retirada sem fila.";
                    }
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem = "Erro ao registrar o pedido: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt);
            } else {
                $mensagem = "Erro na preparação da consulta: " . mysqli_error($con);
                $tipo_alerta = "erro";
            }
        }
    }
}

$subtotal_inicial = 0;
if (!empty($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $item) {
        $subtotal_inicial += $item['preco'] * $item['qtd'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido - Supermercado Dia a Dia</title>
    <script>
        const subtotalProdutos = <?= number_format($subtotal_inicial, 2, '.', '') ?>;

        function formatarMoeda(valor) {
            return 'R$ ' + valor.toFixed(2).replace('.', ',');
        }

        function toggleEndereco() {
            const sim = document.getElementById('delivery_sim').checked;
            const blocoEndereco = document.getElementById('bloco-endereco');
            const campoEndereco = document.getElementById('endereco_entrega');
            const campoCep = document.getElementById('cep_entrega');
            const spanTaxa = document.getElementById('valor-taxa');
            const spanTotal = document.getElementById('valor-total');

            if (sim) {
                blocoEndereco.style.display = 'block';
                campoEndereco.required = true;
                campoCep.required = true;
                spanTaxa.innerText = formatarMoeda(3.00);
                spanTotal.innerText = formatarMoeda(subtotalProdutos + 3.00);
            } else {
                blocoEndereco.style.display = 'none';
                campoEndereco.required = false;
                campoCep.required = false;
                spanTaxa.innerText = formatarMoeda(0.00);
                spanTotal.innerText = formatarMoeda(subtotalProdutos);
            }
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
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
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
        }

        .form-group input[type="text"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            background-color: white;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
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

        .btn-voltar {
            color: #a5d6a7;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            margin-top: 5px;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
            color: #ffffff;
        }

        @media (max-width: 480px) {
            .radio-group {
                flex-direction: column;
                gap: 10px;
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
                <h1 class="title">Estado do Pedido</h1>
                <p class="subtitle">Acompanhe o andamento da sua compra.</p>
                <div class="alerta sucesso"><?= htmlspecialchars($mensagem) ?></div>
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
                            <span>R$ <?= number_format($subtotal, 2, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="item-linha"
                        style="border-top: 1px dashed #ddd; padding-top: 8px; margin-top: 8px; color: #555;">
                        <span>Subtotal dos produtos:</span>
                        <span>R$ <?= number_format($subtotal_inicial, 2, ',', '.') ?></span>
                    </div>
                    <div class="item-linha" style="color: #555;">
                        <span>Taxa de entrega:</span>
                        <span id="valor-taxa">R$ 0,00</span>
                    </div>
                    <div class="total-linha">
                        <span>Total a Pagar:</span>
                        <span id="valor-total">R$ <?= number_format($subtotal_inicial, 2, ',', '.') ?></span>
                    </div>
                </div>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Como deseja receber?</label>
                        <div class="radio-group">
                            <label><input type="radio" id="delivery_nao" name="prefere_delivery" value="nao" checked
                                    onclick="toggleEndereco()"> Retirada na loja (Grátis)</label>
                            <label><input type="radio" id="delivery_sim" name="prefere_delivery" value="sim"
                                    onclick="toggleEndereco()"> Delivery (+ R$ 3,00)</label>
                        </div>
                    </div>

                    <div id="bloco-endereco">
                        <div class="form-group">
                            <label for="cep_entrega">CEP:</label>
                            <input type="text" id="cep_entrega" name="cep_entrega" maxlength="9"
                                placeholder="Ex: 19900-000">
                        </div>
                        <div class="form-group">
                            <label for="endereco_entrega">Endereço Completo de Entrega (Rua, Número, Bairro):</label>
                            <input type="text" id="endereco_entrega" name="endereco_entrega"
                                placeholder="Ex: Rua das Flores, 120, Centro">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="forma_pagamento">Forma de Pagamento:</label>
                        <select id="forma_pagamento" name="forma_pagamento">
                            <option value="PIX">PIX (Online)</option>
                            <option value="Cartão de Crédito">Cartão de Crédito (Online)</option>
                            <option value="Cartão de Débito">Cartão de Débito (Online)</option>
                            <option value="Dinheiro">Dinheiro (Presencial)</option>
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