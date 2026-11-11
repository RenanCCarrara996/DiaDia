<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    $observacoes = trim($_POST['observacoes'] ?? '');
    $id_cliente = $_SESSION['id_usuario'] ?? null;

    // Validação básica se marcou sim para delivery mas deixou o endereço vazio
    if ($prefere_delivery === 'sim' && empty($endereco_entrega)) {
        $mensagem = "Por favor, preencha o endereço completo para entrega.";
        $tipo_alerta = "erro";
    } else {
        // Calcula o total geral do carrinho
        $total_geral = 0;
        foreach ($_SESSION['carrinho'] as $item) {
            $total_geral += $item['preco'] * $item['qtd'];
        }

        $tipo_recebimento = ($prefere_delivery === 'sim') ? 'entrega' : 'retirada';

        // 1. Se for delivery, salva opcionalmente o endereço na tabela 'endereco'
        if ($prefere_delivery === 'sim' && !empty($endereco_entrega) && $id_cliente) {
            $sql_end = "INSERT INTO endereco (id_usuario, logradouro, cep) VALUES (?, ?, '00000-000')";
            $stmt_end = mysqli_prepare($con, $sql_end);
            if ($stmt_end) {
                mysqli_stmt_bind_param($stmt_end, "is", $id_cliente, $endereco_entrega);
                mysqli_stmt_execute($stmt_end);
                mysqli_stmt_close($stmt_end);
            }
        }

        // 2. Insere o pedido com id_operador como NULL para que o operador possa assumir depois
        $sql_pedido = "INSERT INTO pedido (id_cliente, id_operador, tipo_recebimento, status, total) VALUES (?, NULL, ?, 'recebido', ?)";
        $stmt = mysqli_prepare($con, $sql_pedido);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isd", $id_cliente, $tipo_recebimento, $total_geral);
            
            if (mysqli_stmt_execute($stmt)) {
                $id_pedido_gerado = mysqli_insert_id($con);
                
                // 3. Registra na tabela historico_status
                $sql_hist = "INSERT INTO historico_status (id_pedido, status, data_hora) VALUES (?, 'recebido', NOW())";
                $stmt_hist = mysqli_prepare($con, $sql_hist);
                if ($stmt_hist) {
                    mysqli_stmt_bind_param($stmt_hist, "i", $id_pedido_gerado);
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

$nome_usuario = isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Cliente';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido - Supermercado Dia a Dia</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        function toggleEndereco() {
            const sim = document.getElementById('delivery_sim').checked;
            const blocoEndereco = document.getElementById('bloco-endereco');
            if (sim) {
                blocoEndereco.style.display = 'block';
            } else {
                blocoEndereco.style.display = 'none';
            }
        }
    </script>
</head>
<body>

    <div class="container container-sm">
        <?php if ($pedido_concluido): ?>
            <h1 class="title">Estado do Pedido</h1>
            <div class="alerta sucesso"><?= htmlspecialchars($mensagem) ?></div>
            <a href="home.php" class="btn-submit" style="text-align: center; text-decoration: none; display: block; box-sizing: border-box;">Voltar à Página Inicial</a>
        <?php else: ?>
            <h1 class="title">Finalizar Compra</h1>
            <p class="subtitle">Confirme os detalhes do seu pedido.</p>

            <?php if (!empty($mensagem)): ?>
                <div class="alerta <?= $tipo_alerta ?>"><?= htmlspecialchars($mensagem) ?></div>
            <?php endif; ?>

            <div class="resumo-box">
                <h3>Resumo do Carrinho</h3>
                <?php 
                $total_geral = 0;
                foreach ($_SESSION['carrinho'] as $item): 
                    $subtotal = $item['preco'] * $item['qtd'];
                    $total_geral += $subtotal;
                ?>
                    <div class="item-linha">
                        <span><?= $item['qtd'] ?>x <?= htmlspecialchars($item['nome']) ?></span>
                        <span>R$ <?= number_format($subtotal, 2, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="total-linha">
                    <span>Total a Pagar:</span>
                    <span>R$ <?= number_format($total_geral, 2, ',', '.') ?></span>
                </div>
            </div>

            <form method="POST" action="">
                <!-- Pergunta de Delivery -->
                <div class="form-group">
                    <label>Prefere delivery?</label>
                    <div class="radio-group">
                        <label><input type="radio" id="delivery_nao" name="prefere_delivery" value="nao" checked onclick="toggleEndereco()"> Não (Retirada na loja)</label>
                        <label><input type="radio" id="delivery_sim" name="prefere_delivery" value="sim" onclick="toggleEndereco()"> Sim (Receber em casa)</label>
                    </div>
                </div>

                <!-- Bloco de Endereço Dinâmico (Aparece se Sim) -->
                <div id="bloco-endereco" class="form-group">
                    <label for="endereco_entrega">Endereço Completo de Entrega:</label>
                    <input type="text" id="endereco_entrega" name="endereco_entrega" placeholder="Ex: Rua das Flores, 120, Apto 41 - Centro">
                </div>

                <div class="form-group">
                    <label for="forma_pagamento">Forma de Pagamento:</label>
                    <select id="forma_pagamento" name="forma_pagamento">
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Cartão de Débito">Cartão de Débito</option>
                        <option value="Cartão de Crédito">Cartão de Crédito</option>
                        <option value="PIX">PIX</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="observacoes">Observações (opcional):</label>
                    <textarea id="observacoes" name="observacoes" rows="3" placeholder="Ex: Sacolas separadas, campainha estragada..."></textarea>
                </div>

                <button type="submit" class="btn-submit">Confirmar e Finalizar Pedido</button>
            </form>

            <a href="carrinho.php" class="btn-voltar-center">&larr; Voltar ao Carrinho</a>
        <?php endif; ?>
    </div>

</body>
</html>