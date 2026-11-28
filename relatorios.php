<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$data_inicio = trim($_GET['data_inicio'] ?? date('Y-m-01'));
$data_fim = trim($_GET['data_fim'] ?? date('Y-m-d'));
$status_filtro = trim($_GET['status'] ?? 'todos');
$exportar = trim($_GET['exportar'] ?? '');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_inicio)) {
    $data_inicio = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_fim)) {
    $data_fim = date('Y-m-d');
}
if ($data_inicio > $data_fim) {
    $tmp = $data_inicio;
    $data_inicio = $data_fim;
    $data_fim = $tmp;
}

$dt_inicio_sql = $data_inicio . ' 00:00:00';
$dt_fim_sql = $data_fim . ' 23:59:59';

$status_validos = [
    'aguardando_pagamento',
    'recebido',
    'em_separacao',
    'pronto',
    'em_entrega',
    'retornado_loja',
    'entregue',
    'cancelado'
];

$condicoes_hist = ["hs.data_hora BETWEEN ? AND ?"];
$tipos_hist = "ss";
$params_hist = [$dt_inicio_sql, $dt_fim_sql];

if ($status_filtro !== 'todos' && in_array($status_filtro, $status_validos, true)) {
    $condicoes_hist[] = "p.status = ?";
    $tipos_hist .= "s";
    $params_hist[] = $status_filtro;
}

$where_hist = "WHERE " . implode(" AND ", $condicoes_hist);

$sql_vendas = "
    SELECT 
        p.id_pedido,
        p.tipo_recebimento,
        p.status,
        p.total,
        COALESCE(c.nome, 'Cliente Removido') AS cliente_nome,
        MIN(hs.data_hora) AS data_pedido
    FROM pedido p
    INNER JOIN historico_status hs ON hs.id_pedido = p.id_pedido
    LEFT JOIN usuario c ON p.id_cliente = c.id_usuario
    {$where_hist}
    GROUP BY p.id_pedido, p.tipo_recebimento, p.status, p.total, c.nome
    ORDER BY data_pedido DESC, p.id_pedido DESC
";

$pedidos_periodo = [];
$stmt_v = mysqli_prepare($con, $sql_vendas);
if ($stmt_v) {
    mysqli_stmt_bind_param($stmt_v, $tipos_hist, ...$params_hist);
    mysqli_stmt_execute($stmt_v);
    $res_v = mysqli_stmt_get_result($stmt_v);
    while ($row = mysqli_fetch_assoc($res_v)) {
        $pedidos_periodo[] = $row;
    }
    mysqli_stmt_close($stmt_v);
}

$total_pedidos = count($pedidos_periodo);
$faturamento_bruto = 0.0;
$faturamento_valido = 0.0;
$qtd_entrega = 0;
$qtd_retirada = 0;
$contagem_status = [];

foreach ($pedidos_periodo as $ped) {
    $val = floatval($ped['total'] ?? 0);
    $st = $ped['status'] ?? '';
    $faturamento_bruto += $val;
    if ($st !== 'cancelado') {
        $faturamento_valido += $val;
    }
    if (($ped['tipo_recebimento'] ?? '') === 'entrega') {
        $qtd_entrega++;
    } else {
        $qtd_retirada++;
    }
    $contagem_status[$st] = ($contagem_status[$st] ?? 0) + 1;
}
$ticket_medio = ($total_pedidos > 0) ? ($faturamento_valido / max(1, ($total_pedidos - ($contagem_status['cancelado'] ?? 0)))) : 0.0;

$pagamentos_resumo = [];
$sql_pag = "
    SELECT 
        COALESCE(pg.modalidade, 'nao_informado') AS modalidade,
        COALESCE(pg.forma, 'Não informado') AS forma,
        COALESCE(pg.status, 'pendente') AS status_pag,
        COUNT(pg.id_pagamento) AS qtd_pagamentos,
        COALESCE(SUM(pg.valor), 0) AS soma_valor
    FROM pagamento pg
    INNER JOIN pedido p ON p.id_pedido = pg.id_pedido
    INNER JOIN historico_status hs ON hs.id_pedido = p.id_pedido
    WHERE hs.data_hora BETWEEN ? AND ?
    GROUP BY pg.modalidade, pg.forma, pg.status
    ORDER BY modalidade ASC, forma ASC, status_pag ASC
";
$stmt_pg = mysqli_prepare($con, $sql_pag);
if ($stmt_pg) {
    mysqli_stmt_bind_param($stmt_pg, "ss", $dt_inicio_sql, $dt_fim_sql);
    mysqli_stmt_execute($stmt_pg);
    $res_pg = mysqli_stmt_get_result($stmt_pg);
    while ($r = mysqli_fetch_assoc($res_pg)) {
        $pagamentos_resumo[] = $r;
    }
    mysqli_stmt_close($stmt_pg);
}

$produtos_estoque = [];
$sql_est = "
    SELECT 
        pr.id_produto,
        pr.nome_produto,
        pr.ativo,
        COALESCE(ca.nome_categoria, 'Sem Categoria') AS categoria,
        pr.preco,
        pr.qtd_estoque,
        (pr.preco * pr.qtd_estoque) AS valor_estoque
    FROM produto pr
    LEFT JOIN categoria ca ON pr.id_categoria = ca.id_categoria
    ORDER BY pr.qtd_estoque ASC, pr.nome_produto ASC
";
$res_est = mysqli_query($con, $sql_est);
$itens_zerados = 0;
$itens_baixos = 0;
$valor_total_estoque = 0.0;

if ($res_est) {
    while ($row = mysqli_fetch_assoc($res_est)) {
        $produtos_estoque[] = $row;
        $qtd = intval($row['qtd_estoque']);
        $valor_total_estoque += floatval($row['valor_estoque'] ?? 0);
        if ($qtd <= 0) {
            $itens_zerados++;
        } elseif ($qtd <= 5) {
            $itens_baixos++;
        }
    }
}

$entregas_resumo = [];
$sql_ent = "
    SELECT 
        e.status_entrega,
        COUNT(e.id_entrega) AS qtd,
        COALESCE(SUM(e.taxa_entrega), 0) AS total_taxas
    FROM entrega e
    INNER JOIN historico_status hs ON hs.id_pedido = e.id_pedido
    WHERE hs.data_hora BETWEEN ? AND ?
    GROUP BY e.status_entrega
    ORDER BY qtd DESC
";
$stmt_ent = mysqli_prepare($con, $sql_ent);
if ($stmt_ent) {
    mysqli_stmt_bind_param($stmt_ent, "ss", $dt_inicio_sql, $dt_fim_sql);
    mysqli_stmt_execute($stmt_ent);
    $res_ent = mysqli_stmt_get_result($stmt_ent);
    while ($r = mysqli_fetch_assoc($res_ent)) {
        $entregas_resumo[] = $r;
    }
    mysqli_stmt_close($stmt_ent);
}

$ocorrencias_resumo = [];
$sql_oc = "
    SELECT 
        oc.tipo,
        COUNT(oc.id_ocorrencia) AS qtd
    FROM ocorrencia_entrega oc
    WHERE oc.data_hora BETWEEN ? AND ?
    GROUP BY oc.tipo
    ORDER BY qtd DESC
";
$stmt_oc = mysqli_prepare($con, $sql_oc);
if ($stmt_oc) {
    mysqli_stmt_bind_param($stmt_oc, "ss", $dt_inicio_sql, $dt_fim_sql);
    mysqli_stmt_execute($stmt_oc);
    $res_oc = mysqli_stmt_get_result($stmt_oc);
    while ($r = mysqli_fetch_assoc($res_oc)) {
        $ocorrencias_resumo[] = $r;
    }
    mysqli_stmt_close($stmt_oc);
}

$equipe_resumo = [];
$sql_eq = "
    SELECT 
        COALESCE(u.nome, 'Sem Responsável') AS funcionario,
        COALESCE(u.perfil, 'sistema') AS perfil,
        hs.status,
        COUNT(hs.id_historico) AS total_acoes
    FROM historico_status hs
    LEFT JOIN usuario u ON u.id_usuario = hs.id_usuario
    WHERE hs.data_hora BETWEEN ? AND ?
    GROUP BY u.id_usuario, u.nome, u.perfil, hs.status
    ORDER BY total_acoes DESC, funcionario ASC
";
$stmt_eq = mysqli_prepare($con, $sql_eq);
if ($stmt_eq) {
    mysqli_stmt_bind_param($stmt_eq, "ss", $dt_inicio_sql, $dt_fim_sql);
    mysqli_stmt_execute($stmt_eq);
    $res_eq = mysqli_stmt_get_result($stmt_eq);
    while ($r = mysqli_fetch_assoc($res_eq)) {
        $equipe_resumo[] = $r;
    }
    mysqli_stmt_close($stmt_eq);
}

if ($exportar === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="relatorio_dia_a_dia_' . $data_inicio . '_a_' . $data_fim . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');

    fputcsv($out, ['RELATORIO DE VENDAS E PEDIDOS'], ';');
    fputcsv($out, ['Pedido', 'Data', 'Cliente', 'Tipo', 'Status', 'Total (R$)'], ';');
    foreach ($pedidos_periodo as $p) {
        fputcsv($out, [
            '#' . $p['id_pedido'],
            formatar_data_hora_br($p['data_pedido'] ?? '', 'd/m/Y H:i'),
            $p['cliente_nome'],
            ($p['tipo_recebimento'] === 'entrega') ? 'Delivery' : 'Retirada',
            formatar_rotulo_status_pedido($p['status'], $p['tipo_recebimento']),
            number_format(floatval($p['total']), 2, ',', '.')
        ], ';');
    }

    fputcsv($out, [], ';');
    fputcsv($out, ['RELATORIO DE PAGAMENTOS'], ';');
    fputcsv($out, ['Modalidade', 'Forma', 'Status', 'Quantidade', 'Valor Total (R$)'], ';');
    foreach ($pagamentos_resumo as $pg) {
        fputcsv($out, [
            ucfirst($pg['modalidade']),
            $pg['forma'],
            strtoupper($pg['status_pag']),
            $pg['qtd_pagamentos'],
            number_format(floatval($pg['soma_valor']), 2, ',', '.')
        ], ';');
    }

    fputcsv($out, [], ';');
    fputcsv($out, ['RELATORIO DE ESTOQUE'], ';');
    fputcsv($out, ['ID Produto', 'Produto', 'Categoria', 'Ativo', 'Preco (R$)', 'Estoque Atual', 'Valor em Estoque (R$)'], ';');
    foreach ($produtos_estoque as $pr) {
        fputcsv($out, [
            $pr['id_produto'],
            $pr['nome_produto'],
            $pr['categoria'],
            intval($pr['ativo'] ?? 1) === 1 ? 'Sim' : 'Nao',
            number_format(floatval($pr['preco']), 2, ',', '.'),
            $pr['qtd_estoque'],
            number_format(floatval($pr['valor_estoque']), 2, ',', '.')
        ], ';');
    }

    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios Gerenciais - Supermercado Dia a Dia</title>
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

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 35px 20px;
        }

        .container {
            width: 100%;
            max-width: 1180px;
            background: #1e4620;
            padding: 32px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .container h1 {
            font-size: 1.7rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 22px;
        }

        .filtros-box {
            background: #ffffff;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 22px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }

        .campo-filtro {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .campo-filtro label {
            font-size: 0.85rem;
            font-weight: bold;
            color: #1e4620;
        }

        .campo-filtro input,
        .campo-filtro select {
            padding: 9px 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 0.92rem;
            background: #fff;
        }

        .acoes-filtro {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-left: auto;
        }

        .btn {
            padding: 9px 15px;
            border: none;
            border-radius: 5px;
            font-size: 0.88rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-verde {
            background-color: #2e7d32;
        }

        .btn-verde:hover {
            background-color: #1b5e20;
        }

        .btn-azul {
            background-color: #1565c0;
        }

        .btn-azul:hover {
            background-color: #0d47a1;
        }

        .btn-cinza {
            background-color: #555;
        }

        .btn-cinza:hover {
            background-color: #333;
        }

        .kpis-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 24px;
        }

        .kpi-card {
            background: #ffffff;
            border-radius: 8px;
            padding: 16px;
            border-left: 5px solid #2e7d32;
        }

        .kpi-titulo {
            font-size: 0.82rem;
            color: #666;
            text-transform: uppercase;
            font-weight: bold;
        }

        .kpi-valor {
            font-size: 1.45rem;
            color: #1e4620;
            font-weight: bold;
            margin-top: 4px;
        }

        .kpi-sub {
            font-size: 0.82rem;
            color: #555;
            margin-top: 4px;
        }

        .card-relatorio {
            background: #ffffff;
            border-radius: 8px;
            padding: 22px;
            margin-bottom: 22px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .card-relatorio h2 {
            font-size: 1.2rem;
            color: #1e4620;
            margin-bottom: 6px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
        }

        .card-relatorio .desc-rel {
            font-size: 0.88rem;
            color: #555;
            margin-bottom: 14px;
        }

        .tabela-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th,
        td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
            font-weight: 600;
        }

        .tag-zerado {
            background-color: #ffebee;
            color: #c62828;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: bold;
        }

        .tag-baixo {
            background-color: #fff3e0;
            color: #e65100;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: bold;
        }

        .tag-ok {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: bold;
        }

        .grid-duplo {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 20px;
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

        @media print {

            .admin-header,
            .filtros-box,
            footer {
                display: none !important;
            }

            body {
                background: #ffffff;
            }

            .container {
                background: #ffffff;
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .container h1 {
                color: #1e4620;
            }

            .subtitle {
                color: #444;
            }

            .card-relatorio,
            .kpi-card {
                box-shadow: none;
                border: 1px solid #ccc;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    <header class="admin-header">
        <a href="painel_gestor.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="painel_gestor.php" class="btn-voltar">&larr; Voltar ao Painel</a>
    </header>

    <main>
        <div class="container">
            <h1>Relatórios Operacionais e Gerenciais</h1>
            <p class="subtitle">Período analisado:
                <strong><?= htmlspecialchars(formatar_data_hora_br($dt_inicio_sql, 'd/m/Y')) ?></strong> até
                <strong><?= htmlspecialchars(formatar_data_hora_br($dt_fim_sql, 'd/m/Y')) ?></strong></p>

            <form method="GET" class="filtros-box">
                <div class="campo-filtro">
                    <label for="data_inicio">Data Inicial</label>
                    <input type="date" id="data_inicio" name="data_inicio"
                        value="<?= htmlspecialchars($data_inicio) ?>">
                </div>

                <div class="campo-filtro">
                    <label for="data_fim">Data Final</label>
                    <input type="date" id="data_fim" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>">
                </div>

                <div class="campo-filtro">
                    <label for="status">Status do Pedido</label>
                    <select id="status" name="status">
                        <option value="todos" <?= $status_filtro === 'todos' ? 'selected' : '' ?>>Todos</option>
                        <?php foreach ($status_validos as $st_opt): ?>
                            <option value="<?= $st_opt ?>" <?= $status_filtro === $st_opt ? 'selected' : '' ?>>
                                <?= htmlspecialchars(formatar_rotulo_status_pedido($st_opt, 'entrega')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="acoes-filtro">
                    <button type="submit" class="btn btn-verde">Aplicar Filtro</button>
                    <a href="relatorios.php?data_inicio=<?= urlencode($data_inicio) ?>&data_fim=<?= urlencode($data_fim) ?>&status=<?= urlencode($status_filtro) ?>&exportar=csv"
                        class="btn btn-azul">Exportar CSV</a>
                    <button type="button" onclick="window.print()" class="btn btn-cinza">Imprimir / PDF</button>
                </div>
            </form>

            <div class="kpis-grid">
                <div class="kpi-card">
                    <div class="kpi-titulo">Pedidos no Período</div>
                    <div class="kpi-valor"><?= $total_pedidos ?></div>
                    <div class="kpi-sub">Delivery: <?= $qtd_entrega ?> | Retirada: <?= $qtd_retirada ?></div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-titulo">Faturamento (Não Cancelados)</div>
                    <div class="kpi-valor"><?= formatar_moeda($faturamento_valido) ?></div>
                    <div class="kpi-sub">Bruto geral: <?= formatar_moeda($faturamento_bruto) ?></div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-titulo">Ticket Médio</div>
                    <div class="kpi-valor"><?= formatar_moeda($ticket_medio) ?></div>
                    <div class="kpi-sub">Baseado nos pedidos ativos/concluídos</div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-titulo">Alerta de Estoque</div>
                    <div class="kpi-valor"><?= $itens_zerados ?> zerados</div>
                    <div class="kpi-sub">Estoque baixo (&le; 5 un.): <?= $itens_baixos ?> itens</div>
                </div>
            </div>

            <div class="card-relatorio">
                <h2>1. Relatório de Vendas e Pedidos</h2>
                <p class="desc-rel">Listagem dos pedidos registrados no período selecionado com modalidade e situação
                    atual.</p>
                <div class="tabela-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Pedido</th>
                                <th>Data</th>
                                <th>Cliente</th>
                                <th>Tipo</th>
                                <th>Status</th>
                                <th style="text-align: right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos_periodo as $p): ?>
                                <tr>
                                    <td><strong>#<?= intval($p['id_pedido']) ?></strong></td>
                                    <td><?= htmlspecialchars(formatar_data_hora_br($p['data_pedido'] ?? '', 'd/m/Y H:i')) ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['cliente_nome']) ?></td>
                                    <td><?= ($p['tipo_recebimento'] === 'entrega') ? 'Delivery' : 'Retirada' ?></td>
                                    <td><?= htmlspecialchars(formatar_rotulo_status_pedido($p['status'], $p['tipo_recebimento'])) ?>
                                    </td>
                                    <td style="text-align: right;"><strong><?= formatar_moeda($p['total']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pedidos_periodo)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #666; padding: 20px;">Nenhum pedido
                                        encontrado no período.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-relatorio">
                <h2>2. Relatório de Pagamentos</h2>
                <p class="desc-rel">Consolidado por modalidade (online ou presencial), forma de pagamento e status.</p>
                <div class="tabela-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Modalidade</th>
                                <th>Forma</th>
                                <th>Status</th>
                                <th>Qtd.</th>
                                <th style="text-align: right;">Valor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pagamentos_resumo as $pg): ?>
                                <tr>
                                    <td><?= htmlspecialchars(ucfirst($pg['modalidade'])) ?></td>
                                    <td><?= htmlspecialchars($pg['forma']) ?></td>
                                    <td><strong><?= htmlspecialchars(strtoupper($pg['status_pag'])) ?></strong></td>
                                    <td><?= intval($pg['qtd_pagamentos']) ?></td>
                                    <td style="text-align: right;"><strong><?= formatar_moeda($pg['soma_valor']) ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pagamentos_resumo)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #666; padding: 20px;">Sem pagamentos
                                        registrados no período.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-relatorio">
                <h2>3. Relatório de Estoque e Reposição</h2>
                <p class="desc-rel">Situação atual do estoque de produtos (valor total em estoque:
                    <strong><?= formatar_moeda($valor_total_estoque) ?></strong>).</p>
                <div class="tabela-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Ativo</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Situação</th>
                                <th style="text-align: right;">Valor em Estoque</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produtos_estoque as $pr):
                                $qtd_pr = intval($pr['qtd_estoque']);
                                $ativo_pr = intval($pr['ativo'] ?? 1) === 1;
                                ?>
                                <tr>
                                    <td>#<?= intval($pr['id_produto']) ?></td>
                                    <td><strong><?= htmlspecialchars($pr['nome_produto']) ?></strong></td>
                                    <td><?= htmlspecialchars($pr['categoria']) ?></td>
                                    <td><?= $ativo_pr ? 'Sim' : 'Não' ?></td>
                                    <td><?= formatar_moeda($pr['preco']) ?></td>
                                    <td><strong><?= $qtd_pr ?></strong></td>
                                    <td>
                                        <?php if ($qtd_pr <= 0): ?>
                                            <span class="tag-zerado">Zerado</span>
                                        <?php elseif ($qtd_pr <= 5): ?>
                                            <span class="tag-baixo">Baixo</span>
                                        <?php else: ?>
                                            <span class="tag-ok">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;"><?= formatar_moeda($pr['valor_estoque']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($produtos_estoque)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: #666; padding: 20px;">Nenhum produto
                                        cadastrado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid-duplo">
                <div class="card-relatorio">
                    <h2>4. Relatório de Entregas e Ocorrências</h2>
                    <p class="desc-rel">Resumo das entregas no período e motivos de ocorrência registrados.</p>

                    <div class="tabela-wrapper" style="margin-bottom: 14px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Status da Entrega</th>
                                    <th>Qtd.</th>
                                    <th style="text-align: right;">Taxas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entregas_resumo as $er): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($er['status_entrega']) ?></td>
                                        <td><?= intval($er['qtd']) ?></td>
                                        <td style="text-align: right;"><?= formatar_moeda($er['total_taxas']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($entregas_resumo)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: #666;">Sem entregas no período.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="tabela-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Motivo da Ocorrência</th>
                                    <th style="text-align: right;">Ocorrências</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ocorrencias_resumo as $oc): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($oc['tipo']) ?></td>
                                        <td style="text-align: right;"><strong><?= intval($oc['qtd']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($ocorrencias_resumo)): ?>
                                    <tr>
                                        <td colspan="2" style="text-align: center; color: #666;">Nenhuma ocorrência no
                                            período.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-relatorio">
                    <h2>5. Relatório de Atuação da Equipe</h2>
                    <p class="desc-rel">Registro de atualizações de status efetuadas por colaboradores no período.</p>
                    <div class="tabela-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Colaborador</th>
                                    <th>Perfil</th>
                                    <th>Etapa</th>
                                    <th style="text-align: right;">Registros</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($equipe_resumo as $eq): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($eq['funcionario']) ?></td>
                                        <td><?= htmlspecialchars(ucfirst($eq['perfil'])) ?></td>
                                        <td><?= htmlspecialchars(formatar_rotulo_status_pedido($eq['status'], 'entrega')) ?>
                                        </td>
                                        <td style="text-align: right;"><strong><?= intval($eq['total_acoes']) ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($equipe_resumo)): ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: #666;">Sem movimentações no
                                            período.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>
</body>

</html>