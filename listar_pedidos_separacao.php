<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['operador', 'gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_operador = intval($_SESSION['id_usuario']);
$link_painel = is_gestor() ? 'painel_gestor.php' : 'painel_operador.php';
$mensagem = '';
$tipo_alerta = '';

if (isset($_GET['erro_pagto'])) {
    $mensagem = "Este pedido possui pagamento online pendente e só poderá ser separado após a confirmação do pagamento.";
    $tipo_alerta = "erro";
}

// Processa confirmação de retirada no balcão (para pedidos de retirada 'pronto' ou devolvidos 'retornado_loja')
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_retirada'])) {
    $id_pedido_ret = intval($_POST['id_pedido'] ?? 0);

    if ($id_pedido_ret > 0) {
        $stmt_upd = mysqli_prepare($con, "UPDATE pedido SET status = 'entregue' WHERE id_pedido = ? AND (status = 'retornado_loja' OR (tipo_recebimento = 'retirada' AND status = 'pronto'))");
        if ($stmt_upd) {
            mysqli_stmt_bind_param($stmt_upd, "i", $id_pedido_ret);
            mysqli_stmt_execute($stmt_upd);
            $atualizou = mysqli_stmt_affected_rows($stmt_upd) > 0;
            mysqli_stmt_close($stmt_upd);

            if ($atualizou) {
                // Se havia registro na tabela entrega (caso de pedido retornado), encerra também como 'entregue'
                $stmt_ent = mysqli_prepare($con, "UPDATE entrega SET status_entrega = 'entregue' WHERE id_pedido = ?");
                if ($stmt_ent) {
                    mysqli_stmt_bind_param($stmt_ent, "i", $id_pedido_ret);
                    mysqli_stmt_execute($stmt_ent);
                    mysqli_stmt_close($stmt_ent);
                }

                // Se o pagamento era presencial, marca como pago no ato da retirada
                $stmt_pag = mysqli_prepare($con, "UPDATE pagamento SET status = 'pago' WHERE id_pedido = ? AND modalidade = 'presencial' AND status = 'pendente'");
                if ($stmt_pag) {
                    mysqli_stmt_bind_param($stmt_pag, "i", $id_pedido_ret);
                    mysqli_stmt_execute($stmt_pag);
                    mysqli_stmt_close($stmt_pag);
                }

                registrar_historico_status($con, $id_pedido_ret, $id_operador, 'entregue');
                $mensagem = "Retirada do Pedido #{$id_pedido_ret} confirmada com sucesso!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Não foi possível confirmar a retirada deste pedido.";
                $tipo_alerta = "erro";
            }
        }
    }
}

// 1. Fila ativa: pedidos 'recebidos' (livres) ou 'em_separacao' (assumidos por este operador),
// bloqueando pagamentos online ainda não pagos
$sql_fila = "SELECT p.id_pedido, p.tipo_recebimento, p.status, p.total,
                    COALESCE(u.nome, 'Cliente Removido') AS cliente_nome,
                    pg.forma AS forma_pag, pg.modalidade AS mod_pag, pg.status AS status_pag
             FROM pedido p
             LEFT JOIN usuario u ON p.id_cliente = u.id_usuario
             LEFT JOIN pagamento pg ON p.id_pedido = pg.id_pedido
             WHERE ((p.status = 'recebido' AND p.id_operador IS NULL) 
                OR (p.status = 'em_separacao' AND p.id_operador = ?))
               AND (pg.modalidade IS NULL OR pg.modalidade = 'presencial' OR pg.status = 'pago')
             ORDER BY p.id_pedido ASC";

$pedidos_fila = [];
$stmt = mysqli_prepare($con, $sql_fila);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_operador);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $pedidos_fila[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// 2. Histórico recente do operador + pedidos retornados ao balcão para retirada
$sql_hist = "SELECT p.id_pedido, p.tipo_recebimento, p.status, p.total, COALESCE(u.nome, 'Cliente Removido') AS cliente_nome,
                    pg.forma AS forma_pag, pg.modalidade AS mod_pag, pg.status AS status_pag
             FROM pedido p
             LEFT JOIN usuario u ON p.id_cliente = u.id_usuario
             LEFT JOIN pagamento pg ON p.id_pedido = pg.id_pedido
             WHERE (p.id_operador = ? AND p.status IN ('pronto', 'retornado_loja', 'em_entrega', 'entregue'))
                OR p.status = 'retornado_loja'
             ORDER BY FIELD(p.status, 'retornado_loja', 'pronto', 'em_entrega', 'entregue'), p.id_pedido DESC
             LIMIT 25";

$pedidos_separados = [];
$stmt_h = mysqli_prepare($con, $sql_hist);
if ($stmt_h) {
    mysqli_stmt_bind_param($stmt_h, "i", $id_operador);
    mysqli_stmt_execute($stmt_h);
    $res_h = mysqli_stmt_get_result($stmt_h);
    while ($row = mysqli_fetch_assoc($res_h)) {
        $pedidos_separados[] = $row;
    }
    mysqli_stmt_close($stmt_h);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fila de Pedidos - Supermercado Dia a Dia</title>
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
            flex-direction: column;
            align-items: center;
            gap: 25px;
            padding: 40px 20px;
        }

        .container {
            width: 100%;
            max-width: 1050px;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .container h2 {
            font-size: 1.5rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 22px;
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
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.93rem;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .bg-recebido {
            background-color: #fff9c4;
            color: #f57f17;
        }

        .bg-separando {
            background-color: #c8e6c9;
            color: #1b5e20;
        }

        .bg-pronto {
            background-color: #e3f2fd;
            color: #0d47a1;
        }

        .bg-retornado {
            background-color: #ffebee;
            color: #c62828;
        }

        .bg-entrega {
            background-color: #ede7f6;
            color: #4527a0;
        }

        .bg-entregue {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .btn-acao {
            display: inline-block;
            background-color: #2e7d32;
            color: white;
            padding: 7px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-acao:hover {
            background-color: #1b5e20;
        }

        .btn-retirada {
            background-color: #1565c0;
        }

        .btn-retirada:hover {
            background-color: #0d47a1;
        }

        @media (max-width: 600px) {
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
        <a href="<?= $link_painel ?>" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="<?= $link_painel ?>" class="btn-voltar">&larr; Voltar ao Painel</a>
    </header>

    <main>
        <!-- BLOCO 1: FILA DE SEPARAÇÃO -->
        <div class="container">
            <h2>Pedidos Aguardando Separação</h2>
            <p class="subtitle">Assuma novos pedidos ou continue uma separação em andamento.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <div class="tabela-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nº Pedido</th>
                            <th>Cliente</th>
                            <th>Tipo</th>
                            <th>Pagamento</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th style="text-align: right;">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos_fila as $p): ?>
                            <tr>
                                <td><strong>#<?= intval($p['id_pedido']) ?></strong></td>
                                <td><?= htmlspecialchars($p['cliente_nome']) ?></td>
                                <td><?= ($p['tipo_recebimento'] === 'entrega') ? 'Delivery' : 'Retirada' ?></td>
                                <td>
                                    <?= htmlspecialchars($p['forma_pag'] ?? '-') ?><br>
                                    <small
                                        style="font-weight: bold; color: <?= ($p['status_pag'] === 'pago') ? '#2e7d32' : '#e65100' ?>;">
                                        <?= ($p['status_pag'] === 'pago') ? 'PAGO (ONLINE)' : 'COBRAR NA RETIRADA/ENTREGA' ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge <?= $p['status'] === 'recebido' ? 'bg-recebido' : 'bg-separando' ?>">
                                        <?= formatar_rotulo_status_pedido($p['status'], $p['tipo_recebimento']) ?>
                                    </span>
                                </td>
                                <td><?= formatar_moeda($p['total']) ?></td>
                                <td style="text-align: right;">
                                    <a href="checklist_separacao.php?id=<?= intval($p['id_pedido']) ?>" class="btn-acao">
                                        <?= $p['status'] === 'recebido' ? 'Assumir Pedido' : 'Continuar' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($pedidos_fila)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #666; padding: 25px;">
                                    Nenhum pedido pendente na fila no momento.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BLOCO 2: PEDIDOS JÁ SEPARADOS PELO OPERADOR / RETIRADA NO BALCÃO -->
        <div class="container">
            <h2>Pedidos Separados e Retiradas no Balcão</h2>
            <p class="subtitle">Acompanhe os pedidos finalizados e confirme a entrega quando o cliente retirar no balcão
                (incluindo pedidos devolvidos pela entrega).</p>

            <div class="tabela-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nº Pedido</th>
                            <th>Cliente</th>
                            <th>Recebimento</th>
                            <th>Pagamento</th>
                            <th>Status</th>
                            <th style="text-align: right;">Ação / Situação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos_separados as $ps):
                            $classe_badge = 'bg-pronto';
                            if ($ps['status'] === 'em_entrega')
                                $classe_badge = 'bg-entrega';
                            elseif ($ps['status'] === 'entregue')
                                $classe_badge = 'bg-entregue';
                            elseif ($ps['status'] === 'retornado_loja')
                                $classe_badge = 'bg-retornado';

                            $pode_retirar = ($ps['status'] === 'retornado_loja') || ($ps['status'] === 'pronto' && $ps['tipo_recebimento'] === 'retirada');
                            ?>
                            <tr>
                                <td><strong>#<?= intval($ps['id_pedido']) ?></strong></td>
                                <td><?= htmlspecialchars($ps['cliente_nome']) ?></td>
                                <td>
                                    <?= ($ps['tipo_recebimento'] === 'entrega') ? 'Delivery' : 'Retirada na Loja' ?>
                                    <?php if ($ps['status'] === 'retornado_loja'): ?>
                                        <br><small style="color:#c62828; font-weight:600;">Devolvido ao balcão</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($ps['forma_pag'] ?? '-') ?>
                                    <small style="color:#666;">(<?= ucfirst($ps['mod_pag'] ?? '') ?> -
                                        <?= strtoupper($ps['status_pag'] ?? '') ?>)</small>
                                </td>
                                <td>
                                    <span class="badge <?= $classe_badge ?>">
                                        <?= formatar_rotulo_status_pedido($ps['status'], $ps['tipo_recebimento']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <?php if ($pode_retirar): ?>
                                        <form method="POST" style="margin:0;"
                                            onsubmit="return confirm('Confirmar que o cliente retirou o pedido<?= ($ps['mod_pag'] === 'presencial' && $ps['status_pag'] === 'pendente') ? ' e realizou o pagamento de ' . formatar_moeda($ps['total']) : '' ?>?');">
                                            <input type="hidden" name="id_pedido" value="<?= intval($ps['id_pedido']) ?>">
                                            <input type="hidden" name="confirmar_retirada" value="1">
                                            <button type="submit" class="btn-acao btn-retirada">Confirmar Retirada</button>
                                        </form>
                                    <?php elseif ($ps['status'] === 'pronto' && $ps['tipo_recebimento'] === 'entrega'): ?>
                                        <span style="font-size: 0.85rem; color: #555; font-weight: 600;">Aguardando
                                            Entregador</span>
                                    <?php else: ?>
                                        <a href="checklist_separacao.php?id=<?= intval($ps['id_pedido']) ?>"
                                            style="color: #1e4620; font-weight: 600; font-size: 0.88rem; text-decoration: none;">Ver
                                            Itens</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($pedidos_separados)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #666; padding: 25px;">
                                    Você ainda não finalizou nenhuma separação.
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