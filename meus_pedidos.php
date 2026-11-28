<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_cliente = intval($_SESSION['id_usuario']);

$pedidos_cliente = [];
$sql_ped = "
    SELECT 
        p.id_pedido,
        p.tipo_recebimento,
        p.status,
        p.total,
        pg.forma AS forma_pagamento,
        pg.modalidade AS modalidade_pagamento,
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

function formatar_badge_pedido_cliente($status, $tipo_recebimento = 'entrega')
{
    $rotulo = formatar_rotulo_status_pedido($status, $tipo_recebimento);
    $mapa = [
        'aguardando_pagamento' => ['#e65100', '#ffe0b2'],
        'recebido' => ['#1976d2', '#e3f2fd'],
        'em_separacao' => ['#ef6c00', '#fff3e0'],
        'pronto' => ['#2e7d32', '#e8f5e9'],
        'em_entrega' => ['#6a1b9a', '#f3e5f5'],
        'retornado_loja' => ['#c62828', '#ffebee'],
        'entregue' => ['#1b5e20', '#c8e6c9'],
        'cancelado' => ['#c62828', '#ffebee']
    ];
    $cores = $mapa[$status] ?? ['#424242', '#eeeeee'];
    return "<span style=\"background-color: {$cores[1]}; color: {$cores[0]}; padding: 4px 10px; border-radius: 12px; font-size: 0.78rem; font-weight: bold; display: inline-block;\">" . htmlspecialchars($rotulo) . "</span>";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Pedidos - Supermercado Dia a Dia</title>
    <script>
        function simularPagamentoPedido(idPedido) {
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

        .card-secao {
            background: #ffffff;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        .card-secao h2 {
            font-size: 1.2rem;
            color: #1e4620;
            margin-bottom: 16px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
        }

        .pedido-card {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 16px;
            background-color: #fafafa;
        }

        .pedido-card:last-child {
            margin-bottom: 0;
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
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
            padding: 12px 14px;
            margin-bottom: 12px;
            font-size: 0.88rem;
        }

        .itens-pedido-lista ul {
            list-style: none;
            margin-top: 6px;
        }

        .itens-pedido-lista li {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px dashed #eee;
        }

        .itens-pedido-lista li:last-child {
            border-bottom: none;
        }

        .resumo-valores-pedido {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e0e0e0;
            font-size: 0.9rem;
            color: #333;
        }

        .linha-valor {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
        }

        .linha-valor-total {
            display: flex;
            justify-content: space-between;
            padding-top: 6px;
            margin-top: 5px;
            border-top: 1px dashed #ccc;
            font-size: 1rem;
            font-weight: bold;
            color: #1e4620;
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
            <a href="perfil.php" class="btn-nav">Minha Conta</a>
            <a href="carrinho.php" class="btn-nav">🛒 Carrinho (<?= $qtd_carrinho ?>)</a>
            <a href="logout.php" class="btn-logout">Sair</a>
        </div>
    </header>

    <main>
        <div class="container">
            <h1 class="title">Meus Pedidos</h1>
            <p class="subtitle">Acompanhe o andamento, o pagamento e o detalhamento de valores de cada compra.</p>

            <div class="card-secao">
                <h2>Histórico de Pedidos</h2>

                <?php if (!empty($pedidos_cliente)): ?>
                    <?php foreach ($pedidos_cliente as $ped):
                        $id_ped = intval($ped['id_pedido']);
                        $id_ent = intval($ped['id_entrega'] ?? 0);
                        $data_fmt = !empty($ped['data_pedido']) ? formatar_data_hora_br($ped['data_pedido'], 'd/m/Y \à\s H:i') : '-';
                        $eh_entrega = ($ped['tipo_recebimento'] === 'entrega');
                        $taxa_cobrada = $eh_entrega ? max(0.0, floatval($ped['taxa_entrega'] ?? 0)) : 0.0;
                        $total_registrado = floatval($ped['total']);
                        $status_pag_rotulo = formatar_rotulo_pagamento($ped['status_pagamento'] ?? 'pendente', $ped['modalidade_pagamento'] ?? 'presencial');

                        $itens_ped = [];
                        $subtotal_itens = 0.0;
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
                            while ($it = mysqli_fetch_assoc($res_it)) {
                                $sub_item = floatval($it['quantidade']) * floatval($it['preco_unitario']);
                                $subtotal_itens += $sub_item;
                                $it['subtotal_item'] = $sub_item;
                                $itens_ped[] = $it;
                            }
                            mysqli_stmt_close($stmt_it);
                        }

                        if ($subtotal_itens <= 0 && $total_registrado > 0) {
                            $subtotal_itens = max(0.0, $total_registrado - $taxa_cobrada);
                        }
                        ?>
                        <div class="pedido-card">
                            <div class="pedido-topo">
                                <div>
                                    <strong style="font-size: 1.05rem; color: #1e4620;">Pedido #<?= $id_ped ?></strong>
                                    <span style="color: #666; font-size: 0.85rem; margin-left: 8px;">Realizado em
                                        <?= htmlspecialchars($data_fmt) ?></span>
                                </div>
                                <div><?= formatar_badge_pedido_cliente($ped['status'], $ped['tipo_recebimento']) ?></div>
                            </div>

                            <?php if ($ped['status'] === 'aguardando_pagamento'): ?>
                                <div class="alerta-pagto-online">
                                    <strong>⏳ Pagamento Online Pendente
                                        (<?= htmlspecialchars($ped['forma_pagamento'] ?? 'Online') ?>)</strong><br>
                                    Seu pedido será liberado para separação assim que o pagamento for confirmado.
                                    <div style="margin-top: 8px;">
                                        <button type="button" onclick="simularPagamentoPedido(<?= $id_ped ?>)"
                                            style="background: #2e7d32; color: #fff; border: none; padding: 6px 12px; border-radius: 4px; font-weight: bold; cursor: pointer;">
                                            ✓ Simular Pagamento Aprovado (Gateway)
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($ped['status'] === 'retornado_loja'): ?>
                                <div class="alerta-retorno-loja">
                                    <strong>🏪 Seu pedido retornou ao Supermercado Dia a Dia!</strong><br>
                                    O pedido está guardado na loja. Você pode retirar no balcão ou falar com o mercado para combinar
                                    nova
                                    entrega<?= (($ped['status_pagamento'] ?? '') === 'pago') ? ' (pagamento já confirmado)' : '' ?>.
                                </div>
                            <?php endif; ?>

                            <?php
                            if ($id_ent > 0) {
                                $res_oc = mysqli_query($con, "SELECT tipo, observacao, data_hora FROM ocorrencia_entrega WHERE id_entrega = {$id_ent} ORDER BY data_hora ASC");
                                if ($res_oc && mysqli_num_rows($res_oc) > 0):
                                    ?>
                                    <div class="alerta-ocorrencia-cli">
                                        <strong>⚠️ Ocorrências na entrega:</strong>
                                        <ul style="margin: 6px 0 0 18px;">
                                            <?php while ($oc = mysqli_fetch_assoc($res_oc)): ?>
                                                <li style="margin-bottom: 4px;">
                                                    <strong><?= htmlspecialchars($oc['tipo']) ?></strong>
                                                    (<?= htmlspecialchars(formatar_data_hora_br($oc['data_hora'], 'd/m H:i')) ?>)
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
                                    <?= $eh_entrega ? 'Delivery em casa' : 'Retirada na loja' ?>
                                </div>
                                <div>
                                    <strong>Pagamento:</strong>
                                    <?= htmlspecialchars($ped['forma_pagamento'] ?? 'Não informado') ?>
                                    — <strong><?= htmlspecialchars($status_pag_rotulo) ?></strong>
                                </div>
                                <div>
                                    <strong>Valor Total:</strong>
                                    <span
                                        style="color: #2e7d32; font-weight: bold;"><?= formatar_moeda($total_registrado) ?></span>
                                </div>
                            </div>

                            <?php if ($eh_entrega && !empty($ped['endereco_entrega'])): ?>
                                <div style="font-size: 0.88rem; color: #444; margin-bottom: 10px;">
                                    <strong>Endereço de Entrega:</strong> <?= htmlspecialchars($ped['endereco_entrega']) ?>
                                    (CEP: <?= htmlspecialchars($ped['cep_entrega']) ?>)
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($itens_ped)): ?>
                                <div class="itens-pedido-lista">
                                    <strong>Itens e Composição do Valor:</strong>
                                    <ul>
                                        <?php foreach ($itens_ped as $it): ?>
                                            <li>
                                                <span><?= intval($it['quantidade']) ?>x
                                                    <?= htmlspecialchars($it['nome_produto']) ?></span>
                                                <span><?= formatar_moeda($it['subtotal_item']) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>

                                    <div class="resumo-valores-pedido">
                                        <div class="linha-valor">
                                            <span>Subtotal dos produtos:</span>
                                            <span><?= formatar_moeda($subtotal_itens) ?></span>
                                        </div>
                                        <div class="linha-valor">
                                            <span>Taxa de entrega <?= $eh_entrega ? '(Delivery)' : '(Retirada na loja)' ?>:</span>
                                            <span><?= $eh_entrega ? formatar_moeda($taxa_cobrada) : 'R$ 0,00 (Grátis)' ?></span>
                                        </div>
                                        <div class="linha-valor-total">
                                            <span><?= (($ped['status_pagamento'] ?? '') === 'pago') ? 'Total Pago:' : 'Total do Pedido:' ?></span>
                                            <span><?= formatar_moeda($total_registrado) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php
                            $stmt_hs = mysqli_prepare($con, "SELECT status, data_hora FROM historico_status WHERE id_pedido = ? ORDER BY data_hora ASC, id_historico ASC");
                            if ($stmt_hs) {
                                mysqli_stmt_bind_param($stmt_hs, "i", $id_ped);
                                mysqli_stmt_execute($stmt_hs);
                                $res_hs = mysqli_stmt_get_result($stmt_hs);
                                $etapas = [];
                                while ($hs = mysqli_fetch_assoc($res_hs)) {
                                    $hora_hs = formatar_data_hora_br($hs['data_hora'], 'd/m H:i');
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