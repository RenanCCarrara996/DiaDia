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

// 2. ASSUMIR O PEDIDO AUTOMATICAMENTE (UC09)
if ($pedido['status'] === 'recebido') {
    // Muda o status e vincula o operador
    $sql_assumir = "UPDATE pedido SET status = 'em separação', id_separador = ? WHERE id_pedido = ?";
    $stmt_assumir = mysqli_prepare($con, $sql_assumir);
    mysqli_stmt_bind_param($stmt_assumir, "ii", $id_operador, $id_pedido);
    mysqli_stmt_execute($stmt_assumir);
    mysqli_stmt_close($stmt_assumir);

    // Grava no Histórico de Status
    $sql_hist = "INSERT INTO historico_status (id_pedido, id_usuario, status, data_hora) VALUES (?, ?, 'em separação', NOW())";
    $stmt_hist = mysqli_prepare($con, $sql_hist);
    mysqli_stmt_bind_param($stmt_hist, "ii", $id_pedido, $id_operador);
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
            $sql_hist_pronto = "INSERT INTO historico_status (id_pedido, id_usuario, status, data_hora) VALUES (?, ?, 'pronto', NOW())";
            $stmt_hist_pronto = mysqli_prepare($con, $sql_hist_pronto);
            mysqli_stmt_bind_param($stmt_hist_pronto, "ii", $id_pedido, $id_operador);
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
$sql_itens = "SELECT ip.id_produto, ip.quantidade, ip.separado, pr.nome, pr.codigo_barras 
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
    <title>Checklist de Separação - Pedido #
        <?= $id_pedido ?>
    </title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #0b4f26;
            color: white;
        }

        .admin-header a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            max-width: 800px;
            margin: 30px auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .header-pedido {
            border-bottom: 2px solid #ddd;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .header-pedido h2 {
            margin: 0;
            color: #0b4f26;
        }

        .header-pedido p {
            margin: 5px 0 0 0;
            color: #555;
            font-size: 0.95rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color: #f1f1f1;
        }

        .checkbox-item {
            transform: scale(1.5);
            cursor: pointer;
        }

        .botoes {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            color: white;
        }

        .btn-salvar {
            background-color: #0275d8;
        }

        .btn-finalizar {
            background-color: #2e7d32;
        }

        .btn-voltar {
            background-color: #6c757d;
        }

        .msg {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-weight: bold;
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

        .item-separado {
            text-decoration: line-through;
            color: #888;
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
            <h2>Pedido #
                <?= $id_pedido ?>
            </h2>
            <p><strong>Status:</strong> EM SEPARAÇÃO</p>
            <p><strong>Tipo de Recebimento:</strong>
                <?= strtoupper($pedido['tipo_recebimento']) ?>
            </p>
        </div>

        <?php if ($mensagem): ?>
            <div class="msg msg-sucesso">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="msg msg-erro">
                <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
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
                                <?= htmlspecialchars($item['codigo_barras']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($item['nome']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="botoes">
                <a href="listar_pedidos_separacao.php" class="btn btn-voltar">Sair sem Salvar</a>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="salvar_progresso" class="btn btn-salvar">Salvar Progresso</button>
                    <!-- O botão finalizar só deve funcionar se tudo estiver checado. O PHP faz a validação por segurança. -->
                    <button type="submit" name="finalizar_pedido" class="btn btn-finalizar"
                        onclick="return confirm('Deseja realmente finalizar a separação? Verifique se pegou todos os itens.');">Finalizar
                        Separação</button>
                </div>
            </div>
        </form>
    </div>
</body>

</html>