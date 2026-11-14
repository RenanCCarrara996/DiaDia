<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'operador' && $_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_funcionario.php");
    exit;
}

require_once 'php/conexao.php';

$id_operador = $_SESSION['id_usuario'];
$id_pedido = intval($_GET['id'] ?? 0);
$mensagem = '';
$erro = '';

if ($id_pedido === 0) {
    header("Location: listar_pedidos_separacao.php");
    exit;
}

// 1. Busca os dados do pedido atual
$sql_pedido = "SELECT status, tipo_recebimento FROM pedido WHERE id_pedido = ?";
$stmt = mysqli_prepare($con, $sql_pedido);
mysqli_stmt_bind_param($stmt, "i", $id_pedido);
mysqli_stmt_execute($stmt);
$result_pedido = mysqli_stmt_get_result($stmt);
$pedido = mysqli_fetch_assoc($result_pedido);
mysqli_stmt_close($stmt);

if (!$pedido) {
    die("Pedido não encontrado.");
}

// 2. ASSUMIR O PEDIDO AUTOMATICAMENTE (UC09) - Usando id_operador
if ($pedido['status'] === 'recebido') {
    // Muda o status e vincula o operador na coluna correta (id_operador)
    $sql_assumir = "UPDATE pedido SET status = 'em separação', id_operador = ? WHERE id_pedido = ?";
    $stmt_assumir = mysqli_prepare($con, $sql_assumir);
    mysqli_stmt_bind_param($stmt_assumir, "ii", $id_operador, $id_pedido);
    mysqli_stmt_execute($stmt_assumir);
    mysqli_stmt_close($stmt_assumir);

    // Grava no Histórico de Status
    $sql_hist = "INSERT INTO historico_status (id_pedido, status, data_hora) VALUES (?, 'em separação', NOW())";
    $stmt_hist = mysqli_prepare($con, $sql_hist);
    mysqli_stmt_bind_param($stmt_hist, "i", $id_pedido);
    mysqli_stmt_execute($stmt_hist);
    mysqli_stmt_close($stmt_hist);

    $pedido['status'] = 'em separação'; // Atualiza a variável para a tela
}

// 3. PROCESSA O FORMULÁRIO (SALVAR PROGRESSO OU FINALIZAR)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Array com os IDs dos produtos que foram marcados no checkbox
    $itens_marcados = $_POST['itens_separados'] ?? [];

    // Primeiro, zera todos os itens desse pedido (separado = 0)
    $sql_zerar = "UPDATE item_pedido SET separado = 0 WHERE id_pedido = ?";
    $stmt_zerar = mysqli_prepare($con, $sql_zerar);
    mysqli_stmt_bind_param($stmt_zerar, "i", $id_pedido);
    mysqli_stmt_execute($stmt_zerar);
    mysqli_stmt_close($stmt_zerar);

    // Depois, atualiza para 1 apenas os que vieram marcados no POST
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
        // Verifica se todos os itens estão marcados
        $sql_check = "SELECT COUNT(*) as total_itens, SUM(separado) as total_separados FROM item_pedido WHERE id_pedido = ?";
        $stmt_check = mysqli_prepare($con, $sql_check);
        mysqli_stmt_bind_param($stmt_check, "i", $id_pedido);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);
        $check = mysqli_fetch_assoc($res_check);
        mysqli_stmt_close($stmt_check);

        if ($check['total_itens'] > 0 && $check['total_itens'] == $check['total_separados']) {
            // Tudo separado! Marca o pedido como 'pronto'
            $sql_pronto = "UPDATE pedido SET status = 'pronto' WHERE id_pedido = ?";
            $stmt_pronto = mysqli_prepare($con, $sql_pronto);
            mysqli_stmt_bind_param($stmt_pronto, "i", $id_pedido);
            mysqli_stmt_execute($stmt_pronto);
            mysqli_stmt_close($stmt_pronto);

            // Grava no Histórico de Status
            $sql_hist_pronto = "INSERT INTO historico_status (id_pedido, status, data_hora) VALUES (?, 'pronto', NOW())";
            $stmt_hist_pronto = mysqli_prepare($con, $sql_hist_pronto);
            mysqli_stmt_bind_param($stmt_hist_pronto, "i", $id_pedido);
            mysqli_stmt_execute($stmt_hist_pronto);
            mysqli_stmt_close($stmt_hist_pronto);

            // Redireciona de volta pra fila
            header("Location: listar_pedidos_separacao.php");
            exit;
        } else {
            $erro = "Você não pode finalizar! Ainda há itens pendentes.";
            $mensagem = '';
        }
    }
}

// 4. BUSCA A LISTA DE ITENS PARA EXIBIR NA TELA
$sql_itens = "SELECT ip.id_produto, ip.quantidade, ip.separado, pr.nome_produto 
              FROM item_pedido ip
              JOIN produto pr ON ip.id_produto = pr.id_produto
              WHERE ip.id_pedido = ?";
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
    <title>Checklist de Separação - Pedido #<?= $id_pedido ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .admin-header {
            background-color: #004080;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .admin-header a {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .admin-header a:hover {
            text-decoration: underline;
        }

        .admin-header span {
            font-size: 1rem;
            font-weight: bold;
        }

        .container {
            width: 100%;
            max-width: 900px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .header-pedido {
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }

        .header-pedido h2 {
            font-size: 1.5rem;
            color: #004080;
            margin-bottom: 5px;
        }

        .header-pedido p {
            font-size: 0.95rem;
            color: #555;
            margin-top: 3px;
        }

        .msg {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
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
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Responsividade Mobile */
        @media (max-width: 600px) {
            .container {
                padding: 18px 12px;
                margin: 15px auto;
            }

            .botoes {
                flex-direction: column;
                gap: 10px;
            }

            .botoes > * {
                width: 100%;
                text-align: center;
            }

            .btn {
                width: 100%;
                display: block;
                box-sizing: border-box;
            }
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }

        th {
            background-color: #f8f9fa;
            color: #444;
            font-weight: 600;
        }

        .item-separado {
            background-color: #e2f0d9;
        }

        .checkbox-item {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .botoes {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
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
            background-color: #28a745;
            color: white;
        }

        .btn-finalizar:hover {
            background-color: #218838;
        }
    </style>
</head>

<body>
    <header class="admin-header">
        <a href="listar_pedidos_separacao.php">← Voltar para Fila</a>
        <span>Checklist de Separação</span>
    </header>

    <div class="container">
        <div class="header-pedido">
            <h2>Pedido #<?= $id_pedido ?></h2>
            <p><strong>Status:</strong> EM SEPARAÇÃO</p>
            <p><strong>Tipo de Recebimento:</strong> <?= strtoupper($pedido['tipo_recebimento']) ?></p>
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
                        <th width="10%">Separado</th>
                        <th width="15%">Qtd</th>
                        <th width="20%">Cód. Barras</th>
                        <th width="55%">Produto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens as $item): ?>
                        <tr class="<?= $item['separado'] ? 'item-separado' : '' ?>">
                            <td style="text-align: center;">
                                <input type="checkbox" name="itens_separados[]" value="<?= $item['id_produto'] ?>"
                                    class="checkbox-item" <?= $item['separado'] ? 'checked' : '' ?>>
                            </td>
                            <td style="font-weight: bold; font-size: 1.1rem;">
                                <?= $item['quantidade'] ?>x
                            </td>
                            <td>
                                #<?= htmlspecialchars($item['id_produto']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($item['nome_produto']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <div class="botoes">
                <a href="listar_pedidos_separacao.php" class="btn btn-voltar">Sair sem Salvar</a>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="salvar_progresso" class="btn btn-salvar">Salvar Progresso</button>
                    <button type="submit" name="finalizar_pedido" class="btn btn-finalizar"
                        onclick="return confirm('Deseja realmente finalizar a separação? Verifique se pegou todos os itens.');">Finalizar Separação</button>
                </div>
            </div>
        </form>
    </div>
</body>

</html>