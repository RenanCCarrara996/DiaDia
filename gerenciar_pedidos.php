<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_gestor = intval($_SESSION['id_usuario']);
$mensagem = '';
$tipo_alerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pedido_acao = intval($_POST['id_pedido'] ?? 0);

    // 1. Confirmar Pagamento Manualmente (Exceção) + Liberar Fila se estava aguardando pagamento
    if (isset($_POST['confirmar_pagamento']) && $id_pedido_acao > 0) {
        if (processar_aprovacao_pagamento($con, $id_pedido_acao, $id_gestor)) {
            $mensagem = "Pagamento do Pedido #{$id_pedido_acao} confirmado como PAGO!";
            $tipo_alerta = "sucesso";
        }
    }

    // 2. Cancelar Pedido e Devolver Itens ao Estoque
    elseif (isset($_POST['cancelar_pedido']) && $id_pedido_acao > 0) {
        $stmt_canc = mysqli_prepare($con, "UPDATE pedido SET status = 'cancelado' WHERE id_pedido = ? AND status NOT IN ('entregue', 'cancelado')");
        if ($stmt_canc) {
            mysqli_stmt_bind_param($stmt_canc, "i", $id_pedido_acao);
            mysqli_stmt_execute($stmt_canc);
            $cancelou = mysqli_stmt_affected_rows($stmt_canc) > 0;
            mysqli_stmt_close($stmt_canc);

            if ($cancelou) {
                $stmt_itens = mysqli_prepare($con, "SELECT id_produto, quantidade FROM item_pedido WHERE id_pedido = ?");
                if ($stmt_itens) {
                    mysqli_stmt_bind_param($stmt_itens, "i", $id_pedido_acao);
                    mysqli_stmt_execute($stmt_itens);
                    $res_it = mysqli_stmt_get_result($stmt_itens);
                    $stmt_est = mysqli_prepare($con, "UPDATE produto SET qtd_estoque = qtd_estoque + ? WHERE id_produto = ?");
                    while ($it = mysqli_fetch_assoc($res_it)) {
                        if ($stmt_est) {
                            mysqli_stmt_bind_param($stmt_est, "ii", $it['quantidade'], $it['id_produto']);
                            mysqli_stmt_execute($stmt_est);
                        }
                    }
                    if ($stmt_est)
                        mysqli_stmt_close($stmt_est);
                    mysqli_stmt_close($stmt_itens);
                }

                mysqli_query($con, "UPDATE pagamento SET status = 'cancelado' WHERE id_pedido = {$id_pedido_acao} AND status = 'pendente'");
                mysqli_query($con, "UPDATE entrega SET status_entrega = 'cancelada' WHERE id_pedido = {$id_pedido_acao} AND status_entrega <> 'entregue'");

                registrar_historico_status($con, $id_pedido_acao, $id_gestor, 'cancelado');

                $mensagem = "Pedido #{$id_pedido_acao} cancelado e itens devolvidos ao estoque.";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Não é possível cancelar um pedido já finalizado ou cancelado.";
                $tipo_alerta = "erro";
            }
        }
    }

    // 3. Liberar Reentrega (após contato com cliente)
    elseif (isset($_POST['liberar_reentrega']) && $id_pedido_acao > 0) {
        $stmt_re = mysqli_prepare($con, "UPDATE pedido SET status = 'pronto' WHERE id_pedido = ? AND status = 'retornado_loja'");
        if ($stmt_re) {
            mysqli_stmt_bind_param($stmt_re, "i", $id_pedido_acao);
            mysqli_stmt_execute($stmt_re);
            if (mysqli_stmt_affected_rows($stmt_re) > 0) {
                mysqli_query($con, "UPDATE entrega SET id_entregador = NULL, status_entrega = 'aguardando' WHERE id_pedido = {$id_pedido_acao}");
                registrar_historico_status($con, $id_pedido_acao, $id_gestor, 'pronto');
                $mensagem = "Pedido #{$id_pedido_acao} liberado novamente para entrega!";
                $tipo_alerta = "sucesso";
            }
            mysqli_stmt_close($stmt_re);
        }
    }

    // 4. Confirmar Retirada no Balcão (pedido retornado)
    elseif (isset($_POST['confirmar_retirada_loja']) && $id_pedido_acao > 0) {
        $stmt_rl = mysqli_prepare($con, "UPDATE pedido SET status = 'entregue' WHERE id_pedido = ? AND status = 'retornado_loja'");
        if ($stmt_rl) {
            mysqli_stmt_bind_param($stmt_rl, "i", $id_pedido_acao);
            mysqli_stmt_execute($stmt_rl);
            if (mysqli_stmt_affected_rows($stmt_rl) > 0) {
                mysqli_query($con, "UPDATE entrega SET status_entrega = 'entregue' WHERE id_pedido = {$id_pedido_acao}");
                mysqli_query($con, "UPDATE pagamento SET status = 'pago' WHERE id_pedido = {$id_pedido_acao} AND modalidade = 'presencial' AND status = 'pendente'");
                registrar_historico_status($con, $id_pedido_acao, $id_gestor, 'entregue');
                $mensagem = "Retirada no balcão do Pedido #{$id_pedido_acao} confirmada!";
                $tipo_alerta = "sucesso";
            }
            mysqli_stmt_close($stmt_rl);
        }
    }
}

// Filtros GET
$filtro_status = trim($_GET['status'] ?? 'todos');
$busca = trim($_GET['busca'] ?? '');
$filtro_cliente = intval($_GET['cliente'] ?? 0);

$nome_cliente_filtrado = '';
if ($filtro_cliente > 0) {
    $stmt_cli = mysqli_prepare($con, "SELECT nome FROM usuario WHERE id_usuario = ? LIMIT 1");
    if ($stmt_cli) {
        mysqli_stmt_bind_param($stmt_cli, "i", $filtro_cliente);
        mysqli_stmt_execute($stmt_cli);
        $res_cli = mysqli_stmt_get_result($stmt_cli);
        if ($rc = mysqli_fetch_assoc($res_cli)) {
            $nome_cliente_filtrado = $rc['nome'];
        }
        mysqli_stmt_close($stmt_cli);
    }
}

$condicoes = [];
$tipos = "";
$params = [];

if ($filtro_cliente > 0) {
    $condicoes[] = "p.id_cliente = ?";
    $tipos .= "i";
    $params[] = $filtro_cliente;
}

if ($filtro_status === 'com_ocorrencia') {
    $condicoes[] = "e.status_entrega = 'problema'";
} elseif ($filtro_status !== 'todos' && $filtro_status !== '') {
    $condicoes[] = "p.status = ?";
    $tipos .= "s";
    $params[] = $filtro_status;
}

if ($busca !== '') {
    if (is_numeric($busca)) {
        $condicoes[] = "(p.id_pedido = ? OR c.nome LIKE ?)";
        $tipos .= "is";
        $params[] = intval($busca);
        $params[] = "%{$busca}%";
    } else {
        $condicoes[] = "c.nome LIKE ?";
        $tipos .= "s";
        $params[] = "%{$busca}%";
    }
}

$where_sql = !empty($condicoes) ? "WHERE " . implode(" AND ", $condicoes) : "";

$sql = "SELECT p.id_pedido, p.tipo_recebimento, p.status, p.total,
               COALESCE(c.nome, 'Cliente Removido') AS cliente_nome,
               op.nome AS operador_nome,
               ent_u.nome AS entregador_nome,
               e.id_entrega, e.status_entrega, e.taxa_entrega,
               en.logradouro, en.cep,
               pg.forma AS forma_pag, pg.modalidade AS mod_pag, pg.status AS status_pag
        FROM pedido p
        LEFT JOIN usuario c ON p.id_cliente = c.id_usuario
        LEFT JOIN usuario op ON p.id_operador = op.id_usuario
        LEFT JOIN entrega e ON p.id_pedido = e.id_pedido
        LEFT JOIN endereco en ON e.id_endereco = en.id_endereco
        LEFT JOIN usuario ent_u ON e.id_entregador = ent_u.id_usuario
        LEFT JOIN pagamento pg ON p.id_pedido = pg.id_pedido
        {$where_sql}
        ORDER BY p.id_pedido DESC";

$pedidos = [];
$ids_pedidos = [];
$stmt = mysqli_prepare($con, $sql);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $tipos, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $pedidos[] = $row;
        $ids_pedidos[] = intval($row['id_pedido']);
    }
    mysqli_stmt_close($stmt);
}

$itens_por_pedido = [];
$ocorrencias_por_pedido = [];
$historico_por_pedido = [];

if (!empty($ids_pedidos)) {
    $lista_ids = implode(',', $ids_pedidos);

    $res_it = mysqli_query($con, "SELECT ip.id_pedido, ip.quantidade, ip.preco_unitario, ip.separado, pr.nome_produto
                                  FROM item_pedido ip
                                  INNER JOIN produto pr ON ip.id_produto = pr.id_produto
                                  WHERE ip.id_pedido IN ({$lista_ids})");
    if ($res_it) {
        while ($row = mysqli_fetch_assoc($res_it)) {
            $itens_por_pedido[intval($row['id_pedido'])][] = $row;
        }
    }

    $res_oc = mysqli_query($con, "SELECT e.id_pedido, oc.tipo, oc.observacao, oc.data_hora
                                  FROM ocorrencia_entrega oc
                                  INNER JOIN entrega e ON oc.id_entrega = e.id_entrega
                                  WHERE e.id_pedido IN ({$lista_ids})
                                  ORDER BY oc.data_hora ASC");
    if ($res_oc) {
        while ($row = mysqli_fetch_assoc($res_oc)) {
            $ocorrencias_por_pedido[intval($row['id_pedido'])][] = $row;
        }
    }

    $res_hs = mysqli_query($con, "SELECT hs.id_pedido, hs.status, hs.data_hora, u.nome AS resp_nome, u.perfil AS resp_perfil
                                  FROM historico_status hs
                                  LEFT JOIN usuario u ON hs.id_usuario = u.id_usuario
                                  WHERE hs.id_pedido IN ({$lista_ids})
                                  ORDER BY hs.data_hora ASC, hs.id_historico ASC");
    if ($res_hs) {
        while ($row = mysqli_fetch_assoc($res_hs)) {
            $historico_por_pedido[intval($row['id_pedido'])][] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Pedidos - Supermercado Dia a Dia</title>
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
            align-items: flex-start;
            padding: 40px 20px;
        }

        .container {
            width: 100%;
            max-width: 1220px;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .container h2 {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 22px;
        }

        .tag-cliente {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #e8f5e9;
            color: #1e4620;
            padding: 8px 14px;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .tag-cliente a {
            color: #c62828;
            text-decoration: none;
            font-weight: bold;
        }

        .alerta {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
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

        .filtros {
            display: flex;
            gap: 10px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .filtros input,
        .filtros select {
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            background: #fff;
        }

        .filtros input {
            flex: 1;
            min-width: 220px;
        }

        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-filtrar {
            background-color: #2e7d32;
            color: white;
        }

        .btn-filtrar:hover {
            background-color: #1b5e20;
        }

        .btn-limpar {
            background-color: #666;
            color: white;
        }

        .tabela-wrapper {
            width: 100%;
            overflow-x: auto;
            background-color: #ffffff;
            border-radius: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.9rem;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.76rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .st-aguardando_pagamento {
            background-color: #ffe0b2;
            color: #e65100;
        }

        .st-recebido {
            background-color: #fff9c4;
            color: #f57f17;
        }

        .st-em_separacao {
            background-color: #c8e6c9;
            color: #1b5e20;
        }

        .st-pronto {
            background-color: #e3f2fd;
            color: #0d47a1;
        }

        .st-em_entrega {
            background-color: #ede7f6;
            color: #4527a0;
        }

        .st-retornado_loja {
            background-color: #ffebee;
            color: #c62828;
        }

        .st-entregue {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .st-cancelado {
            background-color: #ffebee;
            color: #c62828;
        }

        .badge-ocorrencia {
            display: inline-block;
            margin-top: 4px;
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
        }

        .acoes-col {
            display: flex;
            flex-direction: column;
            gap: 6px;
            align-items: flex-end;
        }

        .btn-mini {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            border: none;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
        }

        .btn-detalhes {
            background-color: #1565c0;
        }

        .btn-pago {
            background-color: #2e7d32;
        }

        .btn-canc {
            background-color: #c62828;
        }

        .linha-detalhes td {
            background-color: #f9fbf9;
            padding: 18px 20px;
            border-bottom: 2px solid #c8e6c9;
        }

        .grid-detalhes {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
        }

        .box-det {
            background: #ffffff;
            border: 1px solid #dcebdc;
            border-radius: 6px;
            padding: 12px 14px;
            font-size: 0.86rem;
            line-height: 1.55;
        }

        .box-det h4 {
            color: #1e4620;
            margin-bottom: 8px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 4px;
            font-size: 0.92rem;
        }

        .box-oc-alerta {
            border-color: #f5c6cb;
            background-color: #fff8f8;
        }

        .box-oc-alerta h4 {
            color: #c62828;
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
    <script>
        function toggleDetalhes(idPedido) {
            const row = document.getElementById('detalhes-' + idPedido);
            if (row) {
                row.style.display = (row.style.display === 'table-row') ? 'none' : 'table-row';
            }
        }
    </script>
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
            <h2>Gestão Geral de Pedidos</h2>
            <p class="subtitle">Acompanhe todos os pedidos, responsáveis, linha do tempo, pagamentos e ocorrências de
                entrega.</p>

            <?php if ($filtro_cliente > 0 && $nome_cliente_filtrado !== ''): ?>
                <div class="tag-cliente">
                    <span>Exibindo pedidos de: <strong><?= htmlspecialchars($nome_cliente_filtrado) ?>
                            (#<?= $filtro_cliente ?>)</strong></span>
                    <a href="gerenciar_pedidos.php" title="Remover filtro de cliente">[Limpar filtro]</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <form method="GET" class="filtros">
                <?php if ($filtro_cliente > 0): ?>
                    <input type="hidden" name="cliente" value="<?= $filtro_cliente ?>">
                <?php endif; ?>
                <input type="text" name="busca" placeholder="Buscar por Nº do pedido ou nome do cliente..."
                    value="<?= htmlspecialchars($busca) ?>">
                <select name="status">
                    <option value="todos" <?= $filtro_status === 'todos' ? 'selected' : '' ?>>Todos os Status</option>
                    <option value="aguardando_pagamento" <?= $filtro_status === 'aguardando_pagamento' ? 'selected' : '' ?>>Aguardando Pagamento</option>
                    <option value="recebido" <?= $filtro_status === 'recebido' ? 'selected' : '' ?>>Recebido</option>
                    <option value="em_separacao" <?= $filtro_status === 'em_separacao' ? 'selected' : '' ?>>Em Separação
                    </option>
                    <option value="pronto" <?= $filtro_status === 'pronto' ? 'selected' : '' ?>>Pronto</option>
                    <option value="em_entrega" <?= $filtro_status === 'em_entrega' ? 'selected' : '' ?>>Em Entrega</option>
                    <option value="retornado_loja" <?= $filtro_status === 'retornado_loja' ? 'selected' : '' ?>>Retornado à
                        Loja</option>
                    <option value="entregue" <?= $filtro_status === 'entregue' ? 'selected' : '' ?>>Entregue / Concluído
                    </option>
                    <option value="com_ocorrencia" <?= $filtro_status === 'com_ocorrencia' ? 'selected' : '' ?>>⚠️ Com
                        Ocorrência na Entrega</option>
                    <option value="cancelado" <?= $filtro_status === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                </select>
                <button type="submit" class="btn btn-filtrar">Filtrar</button>
                <a href="gerenciar_pedidos.php" class="btn btn-limpar">Limpar</a>
            </form>

            <div class="tabela-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Equipe Responsável</th>
                            <th>Pagamento</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th style="text-align: right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos as $p):
                            $pid = intval($p['id_pedido']);
                            $ocorrencias = $ocorrencias_por_pedido[$pid] ?? [];
                            $itens_ped = $itens_por_pedido[$pid] ?? [];
                            $historico = $historico_por_pedido[$pid] ?? [];
                            $tem_oc = !empty($ocorrencias) || ($p['status_entrega'] === 'problema');
                            ?>
                            <tr>
                                <td>
                                    <strong>#<?= $pid ?></strong><br>
                                    <small
                                        style="color:#666;"><?= ($p['tipo_recebimento'] === 'entrega') ? 'Delivery' : 'Retirada' ?></small>
                                </td>
                                <td><?= htmlspecialchars($p['cliente_nome']) ?></td>
                                <td>
                                    <small><strong>Sep.:</strong>
                                        <?= ($p['status'] === 'aguardando_pagamento') ? 'Aguardando Pagto' : htmlspecialchars($p['operador_nome'] ?? 'Aguardando') ?></small><br>
                                    <?php if ($p['tipo_recebimento'] === 'entrega'): ?>
                                        <small><strong>Ent.:</strong>
                                            <?= htmlspecialchars($p['entregador_nome'] ?? 'Aguardando') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($p['forma_pag'] ?? '-') ?><br>
                                    <small
                                        style="color: <?= ($p['status_pag'] === 'pago') ? '#2e7d32' : '#d84315' ?>; font-weight: bold;">
                                        <?= ucfirst($p['mod_pag'] ?? '') ?> &bull; <?= strtoupper($p['status_pag'] ?? '') ?>
                                    </small>
                                </td>
                                <td><strong><?= formatar_moeda($p['total']) ?></strong></td>
                                <td>
                                    <span class="badge st-<?= htmlspecialchars($p['status']) ?>">
                                        <?= formatar_rotulo_status_pedido($p['status'], $p['tipo_recebimento']) ?>
                                    </span>
                                    <?php if ($tem_oc): ?>
                                        <br><span class="badge-ocorrencia">⚠️ Ocorrência (<?= count($ocorrencias) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="acoes-col">
                                        <button type="button" class="btn-mini btn-detalhes"
                                            onclick="toggleDetalhes(<?= $pid ?>)">
                                            Detalhes
                                        </button>

                                        <?php if ($p['status'] === 'retornado_loja'): ?>
                                            <form method="POST" style="margin:0;">
                                                <input type="hidden" name="id_pedido" value="<?= $pid ?>">
                                                <input type="hidden" name="liberar_reentrega" value="1">
                                                <button type="submit" class="btn-mini btn-pago">Liberar Reentrega</button>
                                            </form>
                                            <form method="POST" style="margin:0;">
                                                <input type="hidden" name="id_pedido" value="<?= $pid ?>">
                                                <input type="hidden" name="confirmar_retirada_loja" value="1">
                                                <button type="submit" class="btn-mini btn-detalhes">Retirou no Balcão</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($p['status_pag'] === 'pendente' && $p['status'] !== 'cancelado'): ?>
                                            <form method="POST" style="margin:0;">
                                                <input type="hidden" name="id_pedido" value="<?= $pid ?>">
                                                <input type="hidden" name="confirmar_pagamento" value="1">
                                                <button type="submit" class="btn-mini btn-pago">Confirmar Pago</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (!in_array($p['status'], ['entregue', 'cancelado'])): ?>
                                            <form method="POST" style="margin:0;"
                                                onsubmit="return confirm('Cancelar o Pedido #<?= $pid ?>? Os itens voltarão para o estoque.');">
                                                <input type="hidden" name="id_pedido" value="<?= $pid ?>">
                                                <input type="hidden" name="cancelar_pedido" value="1">
                                                <button type="submit" class="btn-mini btn-canc">Cancelar</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <!-- GAVETA EXPANSÍVEL DE DETALHES DO PEDIDO -->
                            <tr id="detalhes-<?= $pid ?>" class="linha-detalhes" style="display: none;">
                                <td colspan="7">
                                    <div class="grid-detalhes">
                                        <div class="box-det">
                                            <h4>🛒 Itens do Pedido</h4>
                                            <?php foreach ($itens_ped as $it): ?>
                                                <div>
                                                    <?= intval($it['quantidade']) ?>x
                                                    <strong><?= htmlspecialchars($it['nome_produto']) ?></strong>
                                                    (<?= formatar_moeda($it['preco_unitario']) ?>)
                                                    <?= $it['separado'] ? '<span style="color:#2e7d32;">✓</span>' : '' ?>
                                                </div>
                                            <?php endforeach; ?>
                                            <?php if ($p['tipo_recebimento'] === 'entrega'): ?>
                                                <div style="margin-top:8px; padding-top:6px; border-top:1px dashed #ddd;">
                                                    <strong>Endereço:</strong> <?= htmlspecialchars($p['logradouro'] ?? '-') ?>
                                                    (CEP: <?= htmlspecialchars($p['cep'] ?? '-') ?>)<br>
                                                    <strong>Frete:</strong> <?= formatar_moeda($p['taxa_entrega'] ?? 0) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="box-det">
                                            <h4>⏱️ Linha do Tempo e Responsáveis</h4>
                                            <?php if (!empty($historico)): ?>
                                                <?php foreach ($historico as $hs): ?>
                                                    <div>
                                                        <strong><?= formatar_rotulo_status_pedido($hs['status'], $p['tipo_recebimento']) ?></strong>
                                                        &mdash; <?= date('d/m/Y H:i', strtotime($hs['data_hora'])) ?>
                                                        <?php if (!empty($hs['resp_nome'])): ?>
                                                            <br><small style="color:#555;">Por:
                                                                <?= htmlspecialchars($hs['resp_nome']) ?>
                                                                (<?= ucfirst($hs['resp_perfil']) ?>)</small>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span style="color:#666;">Sem registros no histórico.</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($p['tipo_recebimento'] === 'entrega'): ?>
                                            <div class="box-det <?= !empty($ocorrencias) ? 'box-oc-alerta' : '' ?>">
                                                <h4>⚠️ Ocorrências na Entrega</h4>
                                                <?php if (!empty($ocorrencias)): ?>
                                                    <?php foreach ($ocorrencias as $oc): ?>
                                                        <div style="margin-bottom: 6px;">
                                                            <strong><?= htmlspecialchars($oc['tipo']) ?></strong>
                                                            <small
                                                                style="color:#666;">(<?= date('d/m/Y H:i', strtotime($oc['data_hora'])) ?>)</small>
                                                            <?php if (!empty($oc['observacao'])): ?>
                                                                <br><span style="color:#444;">Obs.:
                                                                    <?= htmlspecialchars($oc['observacao']) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <span style="color:#666;">Nenhuma ocorrência registrada para esta
                                                        entrega.</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($pedidos)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #666; padding: 25px;">
                                    Nenhum pedido encontrado com os filtros informados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>
</body>

</html>