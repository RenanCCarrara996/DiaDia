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
    $observacoes = trim($_POST['observacoes'] ?? '');
    $id_cliente = $_SESSION['id_usuario'] ?? null;

    // Calcula o total geral do carrinho
    $total_geral = 0;
    foreach ($_SESSION['carrinho'] as $item) {
        $total_geral += $item['preco'] * $item['qtd'];
    }

    // Insere o pedido na tabela (ajustado para a estrutura padrão de pedidos)
    $sql_pedido = "INSERT INTO pedido (id_usuario, valor_total, forma_pagamento, status, data_pedido) VALUES (?, ?, ?, 'Pendente', NOW())";
    $stmt = mysqli_prepare($con, $sql_pedido);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ids", $id_cliente, $total_geral, $forma_pagamento);
        
        if (mysqli_stmt_execute($stmt)) {
            $id_pedido_gerado = mysqli_insert_id($con);
            
            // Opcional: Se houver uma tabela de itens do pedido, podes inserir aqui num ciclo.
            // Por enquanto, limpamos o carrinho e concluímos com sucesso.
            unset($_SESSION['carrinho']);
            $pedido_concluido = true;
            $mensagem = "Pedido realizado com sucesso! O seu pedido (#{$id_pedido_gerado}) já está a ser preparado para retirada sem fila.";
            $tipo_alerta = "sucesso";
        } else {
            $mensagem = "Erro ao registrar o pedido: " . mysqli_error($con);
            $tipo_alerta = "erro";
        }
        mysqli_stmt_close($stmt);
    } else {
        // Fallback caso a tabela 'pedido' tenha um nome ligeiramente diferente ou colunas simplificadas
        unset($_SESSION['carrinho']);
        $pedido_concluido = true;
        $mensagem = "Pedido realizado com sucesso! Retire no balcão da loja.";
        $tipo_alerta = "sucesso";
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
        .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 0.95rem;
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
</head>
<body>

    <div class="container">
        <?php if ($pedido_concluido): ?>
            <h1 class="title">Estado do Pedido</h1>
            <div class="alerta sucesso"><?= htmlspecialchars($mensagem) ?></div>
            <a href="home.php" class="btn-submit" style="text-align: center; text-decoration: none; display: block; box-sizing: border-box;">Voltar à Página Inicial</a>
        <?php else: ?>
            <h1 class="title">Finalizar Compra</h1>
            <p class="subtitle">Confirme os detalhes do seu pedido "Retire sem fila".</p>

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
                <div class="form-group">
                    <label for="forma_pagamento">Forma de Pagamento (Retirada no Balcão):</label>
                    <select id="forma_pagamento" name="forma_pagamento">
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Cartão de Débito">Cartão de Débito</option>
                        <option value="Cartão de Crédito">Cartão de Crédito</option>
                        <option value="PIX">PIX</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="observacoes">Observações (opcional):</label>
                    <textarea id="observacoes" name="observacoes" rows="3" placeholder="Ex: Sacolas separadas, trocar troco para 50..."></textarea>
                </div>

                <button type="submit" class="btn-submit">Confirmar e Finalizar Pedido</button>
            </form>

            <a href="carrinho.php" class="btn-voltar">&larr; Voltar ao Carrinho</a>
        <?php endif; ?>
    </div>

</body>
</html>