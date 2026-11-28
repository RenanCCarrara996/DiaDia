<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['entregador', 'gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_entregador = intval($_SESSION['id_usuario']);
$mensagem = '';
$tipo_alerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = trim($_POST['acao'] ?? '');
    $id_entrega = intval($_POST['id_entrega'] ?? 0);
    $id_pedido = intval($_POST['id_pedido'] ?? 0);

    if ($acao === 'iniciar_entrega' && $id_entrega > 0 && $id_pedido > 0) {
        $sql_ass = "UPDATE entrega SET id_entregador = ?, status_entrega = 'em_rota' WHERE id_entrega = ? AND id_entregador IS NULL";
        $stmt_ass = mysqli_prepare($con, $sql_ass);
        if ($stmt_ass) {
            mysqli_stmt_bind_param($stmt_ass, "ii", $id_entregador, $id_entrega);
            mysqli_stmt_execute($stmt_ass);

            if (mysqli_stmt_affected_rows($stmt_ass) > 0) {
                $stmt_ped = mysqli_prepare($con, "UPDATE pedido SET status = 'em_entrega' WHERE id_pedido = ?");
                if ($stmt_ped) {
                    mysqli_stmt_bind_param($stmt_ped, "i", $id_pedido);
                    mysqli_stmt_execute($stmt_ped);
                    mysqli_stmt_close($stmt_ped);
                }

                registrar_historico_status($con, $id_pedido, $id_entregador, 'em_entrega');
                $mensagem = "Você assumiu a entrega do Pedido #{$id_pedido}. Boa rota!";
                $tipo_alerta = "sucesso";
            } else {
                $mensagem = "Esta entrega já foi assumida por outro entregador.";
                $tipo_alerta = "erro";
            }
            mysqli_stmt_close($stmt_ass);
        }
    } elseif ($acao === 'nova_tentativa' && $id_entrega > 0 && $id_pedido > 0) {
        $stmt_nt = mysqli_prepare($con, "UPDATE entrega SET status_entrega = 'em_rota' WHERE id_entrega = ? AND id_entregador = ? AND status_entrega = 'problema'");
        if ($stmt_nt) {
            mysqli_stmt_bind_param($stmt_nt, "ii", $id_entrega, $id_entregador);
            if (mysqli_stmt_execute($stmt_nt) && mysqli_stmt_affected_rows($stmt_nt) > 0) {
                registrar_historico_status($con, $id_pedido, $id_entregador, 'nova_tentativa_entrega');
                $mensagem = "2ª tentativa iniciada para o Pedido #{$id_pedido}!";
                $tipo_alerta = "sucesso";
            }
            mysqli_stmt_close($stmt_nt);
        }
    } elseif ($acao === 'devolver_mercado' && $id_entrega > 0 && $id_pedido > 0) {
        $stmt_dev = mysqli_prepare($con, "UPDATE entrega SET status_entrega = 'devolvido_loja' WHERE id_entrega = ? AND id_entregador = ?");
        if ($stmt_dev) {
            mysqli_stmt_bind_param($stmt_dev, "ii", $id_entrega, $id_entregador);
            if (mysqli_stmt_execute($stmt_dev) && mysqli_stmt_affected_rows($stmt_dev) > 0) {
                $stmt_ped = mysqli_prepare($con, "UPDATE pedido SET status = 'retornado_loja' WHERE id_pedido = ?");
                if ($stmt_ped) {
                    mysqli_stmt_bind_param($stmt_ped, "i", $id_pedido);
                    mysqli_stmt_execute($stmt_ped);
                    mysqli_stmt_close($stmt_ped);
                }
                registrar_historico_status($con, $id_pedido, $id_entregador, 'retornado_loja');
                $mensagem = "Pedido #{$id_pedido} devolvido ao supermercado.";
                $tipo_alerta = "sucesso";
            }
            mysqli_stmt_close($stmt_dev);
        }
    } elseif ($acao === 'concluir_entrega' && $id_entrega > 0 && $id_pedido > 0) {
        $pagamento_recebido = isset($_POST['pagamento_recebido']) && $_POST['pagamento_recebido'] === '1';
        $forma_ajustada = trim($_POST['forma_pagamento_ajustada'] ?? '');

        $stmt_pg_info = mysqli_prepare($con, "SELECT forma, modalidade, status FROM pagamento WHERE id_pedido = ? LIMIT 1");
        $forma_atual = '';
        $mod_pag = 'presencial';
        $st_pag = 'pendente';
        if ($stmt_pg_info) {
            mysqli_stmt_bind_param($stmt_pg_info, "i", $id_pedido);
            mysqli_stmt_execute($stmt_pg_info);
            $res_pg_info = mysqli_stmt_get_result($stmt_pg_info);
            if ($rpg = mysqli_fetch_assoc($res_pg_info)) {
                $forma_atual = $rpg['forma'] ?? '';
                $mod_pag = $rpg['modalidade'] ?? 'presencial';
                $st_pag = $rpg['status'] ?? 'pendente';
            }
            mysqli_stmt_close($stmt_pg_info);
        }

        $formas_validas = ['Dinheiro', 'Cartão Débito', 'Cartão Crédito', 'PIX na Entrega'];
        $nova_forma = in_array($forma_ajustada, $formas_validas, true) ? $forma_ajustada : $forma_atual;

        if ($mod_pag === 'presencial' && $st_pag === 'pendente' && !$pagamento_recebido) {
            $mensagem = "Confirme o pagamento do Pedido #{$id_pedido} antes de liberar a compra.";
            $tipo_alerta = "erro";
        } else {
            $sql_conc = "UPDATE entrega SET status_entrega = 'entregue' WHERE id_entrega = ? AND id_entregador = ?";
            $stmt_conc = mysqli_prepare($con, $sql_conc);
            if ($stmt_conc) {
                mysqli_stmt_bind_param($stmt_conc, "ii", $id_entrega, $id_entregador);
                if (mysqli_stmt_execute($stmt_conc) && mysqli_stmt_affected_rows($stmt_conc) > 0) {
                    $stmt_ped = mysqli_prepare($con, "UPDATE pedido SET status = 'entregue' WHERE id_pedido = ?");
                    if ($stmt_ped) {
                        mysqli_stmt_bind_param($stmt_ped, "i", $id_pedido);
                        mysqli_stmt_execute($stmt_ped);
                        mysqli_stmt_close($stmt_ped);
                    }

                    if ($pagamento_recebido) {
                        if (!empty($nova_forma) && $nova_forma !== $forma_atual) {
                            $stmt_pag = mysqli_prepare($con, "UPDATE pagamento SET status = 'pago', forma = ? WHERE id_pedido = ? AND modalidade = 'presencial'");
                            if ($stmt_pag) {
                                mysqli_stmt_bind_param($stmt_pag, "si", $nova_forma, $id_pedido);
                                mysqli_stmt_execute($stmt_pag);
                                mysqli_stmt_close($stmt_pag);
                            }
                        } else {
                            $stmt_pag = mysqli_prepare($con, "UPDATE pagamento SET status = 'pago' WHERE id_pedido = ? AND modalidade = 'presencial' AND status = 'pendente'");
                            if ($stmt_pag) {
                                mysqli_stmt_bind_param($stmt_pag, "i", $id_pedido);
                                mysqli_stmt_execute($stmt_pag);
                                mysqli_stmt_close($stmt_pag);
                            }
                        }
                    }

                    registrar_historico_status($con, $id_pedido, $id_entregador, 'entregue');
                    $mensagem = "Entrega do Pedido #{$id_pedido} concluída com sucesso!";
                    $tipo_alerta = "sucesso";
                }
                mysqli_stmt_close($stmt_conc);
            }
        }
    } elseif ($acao === 'registrar_ocorrencia' && $id_entrega > 0 && $id_pedido > 0) {
        $tipo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 30, 'UTF-8');
        $observacao = trim($_POST['observacao'] ?? '');

        if (empty($tipo)) {
            $mensagem = "Selecione o motivo da ocorrência antes de registrar.";
            $tipo_alerta = "erro";
        } else {
            $sql_oc = "INSERT INTO ocorrencia_entrega (id_entrega, tipo, observacao, data_hora) VALUES (?, ?, ?, NOW())";
            $stmt_oc = mysqli_prepare($con, $sql_oc);
            if ($stmt_oc) {
                mysqli_stmt_bind_param($stmt_oc, "iss", $id_entrega, $tipo, $observacao);
                if (mysqli_stmt_execute($stmt_oc)) {
                    $qtd_oc = 1;
                    $res_cnt = mysqli_query($con, "SELECT COUNT(*) AS total FROM ocorrencia_entrega WHERE id_entrega = {$id_entrega}");
                    if ($res_cnt && $rc = mysqli_fetch_assoc($res_cnt)) {
                        $qtd_oc = intval($rc['total']);
                    }

                    if ($qtd_oc >= 2) {
                        mysqli_query($con, "UPDATE entrega SET status_entrega = 'devolvido_loja' WHERE id_entrega = {$id_entrega}");
                        mysqli_query($con, "UPDATE pedido SET status = 'retornado_loja' WHERE id_pedido = {$id_pedido}");
                        registrar_historico_status($con, $id_pedido, $id_entregador, 'retornado_loja');
                        $mensagem = "2ª ocorrência registrada! O Pedido #{$id_pedido} deve retornar ao supermercado e o cliente já foi notificado.";
                    } else {
                        mysqli_query($con, "UPDATE entrega SET status_entrega = 'problema' WHERE id_entrega = {$id_entrega}");
                        registrar_historico_status($con, $id_pedido, $id_entregador, 'ocorrencia_entrega');
                        $mensagem = "1ª ocorrência registrada para o Pedido #{$id_pedido}. Você pode tentar novamente ou devolver o pedido à loja.";
                    }
                    $tipo_alerta = "sucesso";
                } else {
                    $mensagem = "Erro ao registrar ocorrência: " . mysqli_error($con);
                    $tipo_alerta = "erro";
                }
                mysqli_stmt_close($stmt_oc);
            }
        }
    }
}

$minhas_rotas = [];
$sql_rotas = "
    SELECT 
        e.id_entrega, e.id_pedido, e.taxa_entrega, e.status_entrega,
        p.total,
        u.nome AS nome_cliente, u.telefone AS tel_cliente,
        en.logradouro, en.cep,
        pg.forma AS forma_pagamento, pg.modalidade, pg.status AS status_pagamento,
        (SELECT COUNT(*) FROM ocorrencia_entrega oe WHERE oe.id_entrega = e.id_entrega) AS qtd_ocorrencias
    FROM entrega e
    INNER JOIN pedido p ON p.id_pedido = e.id_pedido
    INNER JOIN usuario u ON u.id_usuario = p.id_cliente
    INNER JOIN endereco en ON en.id_endereco = e.id_endereco
    LEFT JOIN pagamento pg ON pg.id_pedido = p.id_pedido
    WHERE e.id_entregador = ? AND e.status_entrega IN ('em_rota', 'problema')
    ORDER BY e.id_entrega ASC
";
$stmt_rotas = mysqli_prepare($con, $sql_rotas);
if ($stmt_rotas) {
    mysqli_stmt_bind_param($stmt_rotas, "i", $id_entregador);
    mysqli_stmt_execute($stmt_rotas);
    $res_rotas = mysqli_stmt_get_result($stmt_rotas);
    while ($r = mysqli_fetch_assoc($res_rotas)) {
        $minhas_rotas[] = $r;
    }
    mysqli_stmt_close($stmt_rotas);
}

$entregas_disponiveis = [];
$sql_disp = "
    SELECT 
        e.id_entrega, e.id_pedido, e.taxa_entrega,
        p.total, p.status AS status_pedido,
        u.nome AS nome_cliente, u.telefone AS tel_cliente,
        en.logradouro, en.cep,
        pg.forma AS forma_pagamento, pg.modalidade
    FROM entrega e
    INNER JOIN pedido p ON p.id_pedido = e.id_pedido
    INNER JOIN usuario u ON u.id_usuario = p.id_cliente
    INNER JOIN endereco en ON en.id_endereco = e.id_endereco
    LEFT JOIN pagamento pg ON pg.id_pedido = p.id_pedido
    WHERE e.id_entregador IS NULL 
      AND e.status_entrega = 'aguardando'
      AND p.status = 'pronto'
    ORDER BY e.id_entrega ASC
";
$res_disp = mysqli_query($con, $sql_disp);
if ($res_disp) {
    while ($d = mysqli_fetch_assoc($res_disp)) {
        $entregas_disponiveis[] = $d;
    }
}

$historico_entregador = [];
$sql_hist_ent = "
    SELECT 
        e.id_entrega, e.id_pedido, e.status_entrega, e.taxa_entrega,
        u.nome AS nome_cliente,
        en.logradouro
    FROM entrega e
    INNER JOIN pedido p ON p.id_pedido = e.id_pedido
    INNER JOIN usuario u ON u.id_usuario = p.id_cliente
    INNER JOIN endereco en ON en.id_endereco = e.id_endereco
    WHERE e.id_entregador = ? AND e.status_entrega IN ('entregue', 'devolvido_loja')
    ORDER BY e.id_entrega DESC
    LIMIT 10
";
$stmt_he = mysqli_prepare($con, $sql_hist_ent);
if ($stmt_he) {
    mysqli_stmt_bind_param($stmt_he, "i", $id_entregador);
    mysqli_stmt_execute($stmt_he);
    $res_he = mysqli_stmt_get_result($stmt_he);
    while ($h = mysqli_fetch_assoc($res_he)) {
        $historico_entregador[] = $h;
    }
    mysqli_stmt_close($stmt_he);
}

function limpar_telefone_link($tel)
{
    return preg_replace('/\D/', '', (string) $tel);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Entregador - Supermercado Dia a Dia</title>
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

        .btn-logout {
            background-color: #d9534f;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: bold;
            transition: background 0.2s;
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

        .dashboard-container {
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 900px;
        }

        .title {
            font-size: 1.8rem;
            color: #ffffff;
            margin-bottom: 5px;
            text-align: center;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
            text-align: center;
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
            background-color: #ffffff;
            border-radius: 8px;
            padding: 22px;
            margin-bottom: 22px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .card-secao h3 {
            font-size: 1.2rem;
            color: #1e4620;
            margin-bottom: 14px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 8px;
        }

        .entrega-item {
            border: 1px solid #dcebdc;
            background-color: #f9fcf9;
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 14px;
        }

        .entrega-item.item-problema {
            border-color: #f5c6cb;
            background-color: #fff9f9;
        }

        .entrega-item:last-child {
            margin-bottom: 0;
        }

        .entrega-topo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #ccc;
        }

        .badge-rota {
            background-color: #f3e5f5;
            color: #6a1b9a;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-problema {
            background-color: #ffebee;
            color: #c62828;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-pronto {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .entrega-detalhes {
            font-size: 0.92rem;
            color: #333;
            line-height: 1.65;
            margin-bottom: 14px;
        }

        .contato-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin: 6px 0;
        }

        .btn-contato {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.82rem;
            font-weight: bold;
            text-decoration: none;
            color: #fff;
        }

        .btn-ligar {
            background-color: #1565c0;
        }

        .btn-whats {
            background-color: #25d366;
            color: #0b3d1e;
        }

        .aviso-cobranca {
            display: block;
            background-color: #fff3e0;
            color: #5d2c00;
            border: 1px solid #ffcc80;
            padding: 10px 12px;
            border-radius: 5px;
            font-size: 0.88rem;
            margin-top: 8px;
        }

        .ajuste-pagto-linha {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
        }

        .ajuste-pagto-linha select {
            padding: 6px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.88rem;
            background: #fff;
        }

        .check-pagto-label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            cursor: pointer;
            color: #1e4620;
            font-weight: bold;
        }

        .acoes-entrega {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-acao {
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: bold;
            cursor: pointer;
            color: #ffffff;
            transition: background 0.2s;
        }

        .btn-success {
            background-color: #2e7d32;
        }

        .btn-success:hover {
            background-color: #1b5e20;
        }

        .btn-primary {
            background-color: #1565c0;
        }

        .btn-primary:hover {
            background-color: #0d47a1;
        }

        .btn-warning {
            background-color: #ef6c00;
        }

        .btn-warning:hover {
            background-color: #e65100;
        }

        .btn-danger {
            background-color: #c62828;
        }

        .btn-danger:hover {
            background-color: #8e0000;
        }

        .box-ocorrencia {
            display: none;
            margin-top: 14px;
            padding: 14px;
            background-color: #fff8f6;
            border: 1px solid #f5c6cb;
            border-radius: 6px;
        }

        .box-ocorrencia select,
        .box-ocorrencia input[type="text"] {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            margin-top: 5px;
            margin-bottom: 10px;
            font-size: 0.9rem;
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
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
        }

        @media (max-width: 600px) {
            .dashboard-container {
                padding: 20px 14px;
            }

            .acoes-entrega form,
            .acoes-entrega button {
                width: 100%;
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
    <script>
        function toggleOcorrencia(idEntrega) {
            const box = document.getElementById('box-oc-' + idEntrega);
            if (box) {
                box.style.display = (box.style.display === 'block') ? 'none' : 'block';
            }
        }
    </script>
</head>

<body>

    <header class="admin-header">
        <a href="painel_entregador.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="logout.php" class="btn-logout">Sair / Logout</a>
    </header>

    <main>
        <div class="dashboard-container">
            <h1 class="title">Painel do Entregador</h1>
            <p class="subtitle">Bem-vindo(a), <?= htmlspecialchars($_SESSION['nome'] ?? 'Entregador') ?>! Gerencie suas
                rotas e entregas.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <div class="card-secao">
                <h3>Minhas Entregas em Andamento (<?= count($minhas_rotas) ?>)</h3>

                <?php if (!empty($minhas_rotas)): ?>
                    <?php foreach ($minhas_rotas as $rota):
                        $tel_num = limpar_telefone_link($rota['tel_cliente'] ?? '');
                        $eh_problema = ($rota['status_entrega'] === 'problema');
                        $qtd_oc = intval($rota['qtd_ocorrencias']);
                        $exige_confirm_pag = (($rota['modalidade'] ?? '') === 'presencial' && ($rota['status_pagamento'] ?? '') === 'pendente');
                        $forma_atual_item = $rota['forma_pagamento'] ?? 'Dinheiro';
                        ?>
                        <div class="entrega-item <?= $eh_problema ? 'item-problema' : '' ?>">
                            <div class="entrega-topo">
                                <strong>Pedido #<?= intval($rota['id_pedido']) ?> &mdash; Cliente:
                                    <?= htmlspecialchars($rota['nome_cliente']) ?></strong>
                                <?php if ($eh_problema): ?>
                                    <span class="badge-problema">1ª Tentativa Frustrada</span>
                                <?php elseif ($qtd_oc > 0): ?>
                                    <span class="badge-rota">Em Rota (2ª Tentativa)</span>
                                <?php else: ?>
                                    <span class="badge-rota">Em Rota de Entrega</span>
                                <?php endif; ?>
                            </div>

                            <div class="entrega-detalhes">
                                <div><strong>Endereço:</strong> <?= htmlspecialchars($rota['logradouro']) ?> (CEP:
                                    <?= htmlspecialchars($rota['cep']) ?>)</div>

                                <div class="contato-bar">
                                    <strong>Contato do Cliente:</strong>
                                    <?php if (!empty($tel_num)): ?>
                                        <span><?= htmlspecialchars($rota['tel_cliente']) ?></span>
                                        <a href="tel:<?= $tel_num ?>" class="btn-contato btn-ligar">Ligar</a>
                                        <a href="https://wa.me/55<?= $tel_num ?>" target="_blank"
                                            class="btn-contato btn-whats">WhatsApp</a>
                                    <?php else: ?>
                                        <span style="color:#777;">Não cadastrado</span>
                                    <?php endif; ?>
                                </div>

                                <div><strong>Pagamento:</strong>
                                    <?= htmlspecialchars($rota['forma_pagamento'] ?? 'Não informado') ?> |
                                    <strong>Total:</strong> <?= formatar_moeda($rota['total']) ?></div>

                                <?php if ($exige_confirm_pag): ?>
                                    <div class="aviso-cobranca">
                                        <strong>Cobrar na entrega:</strong> <?= formatar_moeda($rota['total']) ?>
                                        (<?= htmlspecialchars($forma_atual_item) ?>)
                                        <div class="ajuste-pagto-linha">
                                            <label for="forma-aj-<?= intval($rota['id_entrega']) ?>"><strong>Forma
                                                    recebida:</strong></label>
                                            <select id="forma-aj-<?= intval($rota['id_entrega']) ?>" name="forma_pagamento_ajustada"
                                                form="form-conc-<?= intval($rota['id_entrega']) ?>">
                                                <?php foreach (['Dinheiro', 'Cartão Débito', 'Cartão Crédito', 'PIX na Entrega'] as $op_f): ?>
                                                    <option value="<?= $op_f ?>" <?= ($forma_atual_item === $op_f) ? 'selected' : '' ?>>
                                                        <?= $op_f ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <label class="check-pagto-label">
                                            <input type="checkbox" name="pagamento_recebido" value="1"
                                                form="form-conc-<?= intval($rota['id_entrega']) ?>">
                                            Confirmo que o pagamento foi realizado e ajustado
                                        </label>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="acoes-entrega">
                                <?php if ($eh_problema): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="acao" value="nova_tentativa">
                                        <input type="hidden" name="id_entrega" value="<?= intval($rota['id_entrega']) ?>">
                                        <input type="hidden" name="id_pedido" value="<?= intval($rota['id_pedido']) ?>">
                                        <button type="submit" class="btn-acao btn-primary">Iniciar 2ª Tentativa</button>
                                    </form>

                                    <form method="POST" action=""
                                        onsubmit="return confirm('Devolver o Pedido #<?= intval($rota['id_pedido']) ?> ao supermercado?');">
                                        <input type="hidden" name="acao" value="devolver_mercado">
                                        <input type="hidden" name="id_entrega" value="<?= intval($rota['id_entrega']) ?>">
                                        <input type="hidden" name="id_pedido" value="<?= intval($rota['id_pedido']) ?>">
                                        <button type="submit" class="btn-acao btn-danger">Devolver ao Mercado</button>
                                    </form>
                                <?php else: ?>
                                    <form id="form-conc-<?= intval($rota['id_entrega']) ?>" method="POST" action=""
                                        onsubmit="return confirm('Confirmar que o Pedido #<?= intval($rota['id_pedido']) ?> foi entregue ao cliente?');">
                                        <input type="hidden" name="acao" value="concluir_entrega">
                                        <input type="hidden" name="id_entrega" value="<?= intval($rota['id_entrega']) ?>">
                                        <input type="hidden" name="id_pedido" value="<?= intval($rota['id_pedido']) ?>">
                                        <button type="submit" class="btn-acao btn-success">Confirmar Entrega Concluída</button>
                                    </form>

                                    <button type="button" class="btn-acao btn-warning"
                                        onclick="toggleOcorrencia(<?= intval($rota['id_entrega']) ?>)">
                                        Registrar Ocorrência <?= ($qtd_oc >= 1) ? '(2ª Tentativa - Devolverá à Loja)' : '' ?>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div id="box-oc-<?= intval($rota['id_entrega']) ?>" class="box-ocorrencia">
                                <form method="POST" action="">
                                    <input type="hidden" name="acao" value="registrar_ocorrencia">
                                    <input type="hidden" name="id_entrega" value="<?= intval($rota['id_entrega']) ?>">
                                    <input type="hidden" name="id_pedido" value="<?= intval($rota['id_pedido']) ?>">

                                    <label style="font-size: 0.88rem; font-weight: bold; color: #721c24;">Motivo da Ocorrência:
                                        *</label>
                                    <select name="motivo" required>
                                        <option value="">-- Selecione o motivo --</option>
                                        <option value="Cliente ausente no local">Cliente ausente no local</option>
                                        <option value="Endereço não localizado">Endereço não localizado</option>
                                        <option value="Recusa no recebimento">Recusa no recebimento</option>
                                        <option value="Problema no pagamento">Problema no pagamento</option>
                                        <option value="Imprevisto no trajeto">Imprevisto no trajeto</option>
                                    </select>

                                    <label style="font-size: 0.88rem; font-weight: bold; color: #721c24;">Observação para o
                                        cliente e gerência (opcional):</label>
                                    <input type="text" name="observacao" maxlength="150"
                                        placeholder="Ex: Tentativa feita às 15h30, interfone não atendeu">

                                    <button type="submit" class="btn-acao btn-warning" style="width: 100%;">Salvar
                                        Ocorrência</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; font-size: 0.92rem;">Você não possui nenhuma entrega em andamento no momento.</p>
                <?php endif; ?>
            </div>

            <div class="card-secao">
                <h3>Disponíveis para Retirada na Loja (<?= count($entregas_disponiveis) ?>)</h3>
                <p style="color: #555; font-size: 0.88rem; margin-bottom: 14px;">Pedidos já separados pelo operador e
                    prontos para sair para entrega.</p>

                <?php if (!empty($entregas_disponiveis)): ?>
                    <?php foreach ($entregas_disponiveis as $disp): ?>
                        <div class="entrega-item">
                            <div class="entrega-topo">
                                <strong>Pedido #<?= intval($disp['id_pedido']) ?> &mdash; Cliente:
                                    <?= htmlspecialchars($disp['nome_cliente']) ?></strong>
                                <span class="badge-pronto">Pronto para Sair</span>
                            </div>

                            <div class="entrega-detalhes">
                                <div><strong>Destino:</strong> <?= htmlspecialchars($disp['logradouro']) ?> (CEP:
                                    <?= htmlspecialchars($disp['cep']) ?>)</div>
                                <div><strong>Taxa de Entrega:</strong> <?= formatar_moeda($disp['taxa_entrega']) ?> |
                                    <strong>Total Pedido:</strong> <?= formatar_moeda($disp['total']) ?>
                                    (<?= htmlspecialchars($disp['forma_pagamento'] ?? '') ?>)</div>
                            </div>

                            <form method="POST" action="">
                                <input type="hidden" name="acao" value="iniciar_entrega">
                                <input type="hidden" name="id_entrega" value="<?= intval($disp['id_entrega']) ?>">
                                <input type="hidden" name="id_pedido" value="<?= intval($disp['id_pedido']) ?>">
                                <button type="submit" class="btn-acao btn-success">Assumir e Iniciar Entrega</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; font-size: 0.92rem;">Nenhum pedido pronto aguardando entregador no momento.</p>
                <?php endif; ?>
            </div>

            <div class="card-secao">
                <h3>Minhas Últimas Entregas</h3>
                <?php if (!empty($historico_entregador)): ?>
                    <div class="tabela-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    <th>Cliente</th>
                                    <th>Endereço</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historico_entregador as $h): ?>
                                    <tr>
                                        <td><strong>#<?= intval($h['id_pedido']) ?></strong></td>
                                        <td><?= htmlspecialchars($h['nome_cliente']) ?></td>
                                        <td><?= htmlspecialchars($h['logradouro']) ?></td>
                                        <td>
                                            <?php if ($h['status_entrega'] === 'entregue'): ?>
                                                <span style="color: #2e7d32; font-weight: bold;">Entregue</span>
                                            <?php else: ?>
                                                <span style="color: #c62828; font-weight: bold;">Devolvido à Loja</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #666; font-size: 0.92rem;">Nenhuma entrega finalizada ainda.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>

</body>

</html>