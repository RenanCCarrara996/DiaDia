<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['operador', 'gestor', 'admin']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_operador = intval($_SESSION['id_usuario']);
$id_pedido = intval($_GET['id'] ?? 0);
$mensagem = '';
$erro = '';

if ($id_pedido === 0) {
    header("Location: listar_pedidos_separacao.php");
    exit;
}

// 1. Busca os dados do pedido atual + situação do pagamento
$sql_pedido = "SELECT p.status, p.tipo_recebimento, p.id_operador,
                      pg.modalidade AS mod_pag, pg.status AS status_pag
               FROM pedido p
               LEFT JOIN pagamento pg ON p.id_pedido = pg.id_pedido
               WHERE p.id_pedido = ? LIMIT 1";
$stmt = mysqli_prepare($con, $sql_pedido);
mysqli_stmt_bind_param($stmt, "i", $id_pedido);
mysqli_stmt_execute($stmt);
$result_pedido = mysqli_stmt_get_result($stmt);
$pedido = mysqli_fetch_assoc($result_pedido);
mysqli_stmt_close($stmt);

if (!$pedido) {
    die("Pedido não encontrado.");
}

// BLOQUEIO DE SEGURANÇA: Impede separar pedido online não pago ou ainda aguardando pagamento
$pagamento_online_pendente = ($pedido['status'] === 'aguardando_pagamento')
    || ($pedido['mod_pag'] === 'online' && $pedido['status_pag'] !== 'pago');

if ($pagamento_online_pendente) {
    header("Location: listar_pedidos_separacao.php?erro_pagto=1");
    exit;
}

// 2. ASSUMIR O PEDIDO AUTOMATICAMENTE COM TRAVA DE CONCORRÊNCIA
if ($pedido['status'] === 'recebido') {
    $sql_assumir = "UPDATE pedido SET status = 'em_separacao', id_operador = ? WHERE id_pedido = ? AND status = 'recebido' AND id_operador IS NULL";
    $stmt_assumir = mysqli_prepare($con, $sql_assumir);
    mysqli_stmt_bind_param($stmt_assumir, "ii", $id_operador, $id_pedido);
    mysqli_stmt_execute($stmt_assumir);
    $assumiu = mysqli_stmt_affected_rows($stmt_assumir) > 0;
    mysqli_stmt_close($stmt_assumir);

    if ($assumiu) {
        registrar_historico_status($con, $id_pedido, $id_operador, 'em_separacao');
        $pedido['status'] = 'em_separacao';
        $pedido['id_operador'] = $id_operador;
    } else {
        header("Location: listar_pedidos_separacao.php");
        exit;
    }
} elseif ($pedido['status'] === 'em_separacao' && intval($pedido['id_operador']) !== $id_operador && !in_array($_SESSION['perfil'], ['gestor', 'admin'])) {
    header("Location: listar_pedidos_separacao.php");
    exit;
}

// 3. PROCESSA O FORMULÁRIO (SALVAR PROGRESSO OU FINALIZAR)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $itens_marcados = $_POST['itens_separados'] ?? [];

    // Zera todos os itens desse pedido
    $sql_zerar = "UPDATE item_pedido SET separado = 0 WHERE id_pedido = ?";
    $stmt_zerar = mysqli_prepare($con, $sql_zerar);
    mysqli_stmt_bind_param($stmt_zerar, "i", $id_pedido);
    mysqli_stmt_execute($stmt_zerar);
    mysqli_stmt_close($stmt_zerar);

    // Marca como 1 apenas os checkboxes enviados
    if (!empty($itens_marcados)) {
        $sql_marcar = "UPDATE item_pedido SET separado = 1 WHERE id_pedido = ? AND id_produto = ?";
        $stmt_marcar = mysqli_prepare($con, $sql_marcar);
        foreach ($itens_marcados as $id_prod) {
            $id_p = intval($id_prod);
            mysqli_stmt_bind_param($stmt_marcar, "ii", $id_pedido, $id_p);
            mysqli_stmt_execute($stmt_marcar);
        }
        mysqli_stmt_close($stmt_marcar);
    }

    $mensagem = "Progresso salvo com sucesso!";

    // Se clicou em "Finalizar Separação"
    if (isset($_POST['finalizar_pedido'])) {
        $sql_check = "SELECT COUNT(*) AS total_itens, COALESCE(SUM(separado), 0) AS total_separados FROM item_pedido WHERE id_pedido = ?";
        $stmt_check = mysqli_prepare($con, $sql_check);
        mysqli_stmt_bind_param($stmt_check, "i", $id_pedido);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);
        $check = mysqli_fetch_assoc($res_check);
        mysqli_stmt_close($stmt_check);

        if (intval($check['total_itens']) > 0 && intval($check['total_itens']) === intval($check['total_separados'])) {
            $sql_pronto = "UPDATE pedido SET status = 'pronto' WHERE id_pedido = ?";
            $stmt_pronto = mysqli_prepare($con, $sql_pronto);
            mysqli_stmt_bind_param($stmt_pronto, "i", $id_pedido);
            mysqli_stmt_execute($stmt_pronto);
            mysqli_stmt_close($stmt_pronto);

            registrar_historico_status($con, $id_pedido, $id_operador, 'pronto');

            header("Location: listar_pedidos_separacao.php");
            exit;
        } else {
            $erro = "Você não pode finalizar! Ainda há itens pendentes de separação.";
            $mensagem = '';
        }
    }
}

// 4. BUSCA A LISTA DE ITENS PARA EXIBIR NA TELA
$sql_itens = "SELECT ip.id_produto, ip.quantidade, ip.separado, pr.nome_produto 
              FROM item_pedido ip
              INNER JOIN produto pr ON ip.id_produto = pr.id_produto
              WHERE ip.id_pedido = ?
              ORDER BY pr.nome_produto ASC";
$itens = [];
$stmt_itens = mysqli_prepare($con, $sql_itens);
mysqli_stmt_bind_param($stmt_itens, "i", $id_pedido);
mysqli_stmt_execute($stmt_itens);
$result_itens = mysqli_stmt_get_result($stmt_itens);
while ($row = mysqli_fetch_assoc($result_itens)) {
    $itens[] = $row;
}
mysqli_stmt_close($stmt_itens);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checklist de Separação - Pedido #<?= $id_pedido ?></title>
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
        }

        .container {
            width: 100%;
            max-width: 900px;
            background: #1e4620;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .header-pedido {
            margin-bottom: 22px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 14px;
        }

        .header-pedido h2 {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 6px;
        }

        .header-pedido p {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-top: 3px;
        }

        .msg {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.92rem;
            text-align: center;
            font-weight: 500;
        }

        .msg-sucesso {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .msg-erro {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .tabela-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 25px;
            border-radius: 6px;
            background-color: #ffffff;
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
            font-size: 0.95rem;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
            font-weight: 600;
        }

        .item-separado {
            background-color: #e8f5e9;
        }

        .checkbox-item {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #2e7d32;
        }

        .botoes {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 20px;
        }

        .botoes-direita {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 11px 20px;
            border: none;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
            display: inline-block;
            text-align: center;
        }

        .btn-voltar {
            background-color: #6c757d;
            color: white;
        }

        .btn-voltar:hover {
            background-color: #5a6268;
        }

        .btn-salvar {
            background-color: #ffc107;
            color: #212529;
        }

        .btn-salvar:hover {
            background-color: #e0a800;
        }

        .btn-finalizar {
            background-color: #2e7d32;
            color: white;
        }

        .btn-finalizar:hover {
            background-color: #1b5e20;
        }

        @media (max-width: 600px) {
            .container {
                padding: 20px 14px;
            }

            .botoes,
            .botoes-direita {
                flex-direction: column;
                width: 100%;
            }

            .btn {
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
</head>

<body>
    <header class="admin-header">
        <a href="painel_operador.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="listar_pedidos_separacao.php" class="btn-voltar-header">&larr; Voltar para Fila</a>
    </header>

    <main>
        <div class="container">
            <div class="header-pedido">
                <h2>Checklist de Separação &mdash; Pedido #<?= $id_pedido ?></h2>
                <p><strong>Status:</strong> <?= strtoupper(str_replace('_', ' ', $pedido['status'])) ?></p>
                <p><strong>Recebimento:</strong>
                    <?= ($pedido['tipo_recebimento'] === 'entrega') ? 'DELIVERY' : 'RETIRADA NA LOJA' ?>
                </p>
            </div>

            <?php if ($mensagem): ?>
                <div class="msg msg-sucesso"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <?php if ($erro): ?>
                <div class="msg msg-erro"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="tabela-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 12%; text-align: center;">Separado</th>
                                <th style="width: 15%;">Qtd</th>
                                <th style="width: 18%;">Cód. Produto</th>
                                <th style="width: 55%;">Produto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens as $item): ?>
                                <tr class="<?= $item['separado'] ? 'item-separado' : '' ?>">
                                    <td style="text-align: center;">
                                        <input type="checkbox" name="itens_separados[]"
                                            value="<?= intval($item['id_produto']) ?>" class="checkbox-item"
                                            <?= $item['separado'] ? 'checked' : '' ?>>
                                    </td>
                                    <td style="font-weight: bold; font-size: 1.05rem;">
                                        <?= intval($item['quantidade']) ?>x
                                    </td>
                                    <td>#<?= intval($item['id_produto']) ?></td>
                                    <td><strong><?= htmlspecialchars($item['nome_produto']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="botoes">
                    <a href="listar_pedidos_separacao.php" class="btn btn-voltar">Sair sem Salvar</a>

                    <div class="botoes-direita">
                        <button type="submit" name="salvar_progresso" class="btn btn-salvar">Salvar Progresso</button>
                        <button type="submit" name="finalizar_pedido" class="btn btn-finalizar"
                            onclick="return confirm('Deseja realmente finalizar a separação? Verifique se todos os itens foram recolhidos.');">Finalizar
                            Separação</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>
</body>

</html>