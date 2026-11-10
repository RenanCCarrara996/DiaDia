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

        // 1. Se for delivery, podemos opcionalmente salvar/verificar o endereço na tabela 'endereco' do banco
        if ($prefere_delivery === 'sim' && !empty($endereco_entrega) && $id_cliente) {
            $sql_end = "INSERT INTO endereco (id_usuario, logradouro, cep) VALUES (?, ?, '00000-000')";
            $stmt_end = mysqli_prepare($con, $sql_end);
            if ($stmt_end) {
                mysqli_stmt_bind_param($stmt_end, "is", $id_cliente, $endereco_entrega);
                mysqli_stmt_execute($stmt_end);
                mysqli_stmt_close($stmt_end);
            }
        }

        // 2. Insere o pedido utilizando os nomes exatos das colunas da tabela 'pedido' (id_cliente, total, etc.)
        $sql_pedido = "INSERT INTO pedido (id_cliente, id_operador, tipo_recebimento, status, total) VALUES (?, 1, ?, 'recebido', ?)";
        $stmt = mysqli_prepare($con, $sql_pedido);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isd", $id_cliente, $tipo_recebimento, $total_geral);
            
            if (mysqli_stmt_execute($stmt)) {
                $id_pedido_gerado = mysqli_insert_id($con);
                
                // Opcional: Registra também na tabela historico_status conforme a documentação (CA15)[cite: 15]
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

$nome_usuario = isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Cliente';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido - Supermercado Dia a Dia</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .title {
            color: #0b4f26;
            margin-top: 0;
            font-size: 1.4rem;
            margin-bottom: 5px;
        }
        .subtitle {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 25px;
        }
        .resumo-box {
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .resumo-box h3 {
            margin-top: 0;
            color: #333;
            font-size: 1rem;
            border-bottom: 1px solid #ddd;
            padding-bottom: 8px;
        }
        .item-linha {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            margin-bottom: 8px;
            color: #555;
        }
        .total-linha {
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
            font-weight: bold;
            color: #0b4f26;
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
            font-weight: bold;
            color: #333;
            font-size: 0.9rem;
        }
        .form-group select, .form-group textarea, .form-group input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 0.95rem;
        }
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 5px;
            font-size: 0.95rem;
        }
        .radio-group label {
            font-weight: normal;
            cursor: pointer;
        }
        #bloco-endereco {
            display: none;
            background: #e8f5e9;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #c8e6c9;
            margin-bottom: 20px;
        }
        .btn-submit {
            background-color: #2e7d32;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
            background-color: #245f27;
        }
        .alerta {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.95rem;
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
        .btn-voltar {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #0b4f26;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .btn-voltar:hover {
            text-decoration: underline;
        }
    </style>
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

    <div class="container">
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

            <a href="carrinho.php" class="btn-voltar">&larr; Voltar ao Carrinho</a>
        <?php endif; ?>
    </div>

</body>
</html>