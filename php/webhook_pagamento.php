<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/funcoes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido.']);
    exit;
}

// Aceita tanto JSON quanto POST tradicional
$raw_input = file_get_contents('php://input');
$payload = json_decode($raw_input, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$token_recebido = trim($payload['token'] ?? ($_SERVER['HTTP_X_WEBHOOK_TOKEN'] ?? ''));
$id_pedido = intval($payload['id_pedido'] ?? 0);
$evento = trim($payload['evento'] ?? '');

// Valida assinatura/token secreto do gateway
if (!hash_equals(obter_token_webhook(), $token_recebido)) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'erro' => 'Assinatura de webhook inválida.']);
    exit;
}

if ($id_pedido <= 0) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Pedido inválido.']);
    exit;
}

// Busca estado atual do pedido
$stmt = mysqli_prepare($con, "SELECT id_cliente, status FROM pedido WHERE id_pedido = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id_pedido);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pedido = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pedido) {
    http_response_code(404);
    echo json_encode(['sucesso' => false, 'erro' => 'Pedido não encontrado.']);
    exit;
}

$id_cliente = intval($pedido['id_cliente']);

// EVENTO 1: PAGAMENTO APROVADO PELO GATEWAY
if ($evento === 'payment.approved') {
    if ($pedido['status'] !== 'aguardando_pagamento') {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Pedido já processado anteriormente.', 'status' => $pedido['status']]);
        exit;
    }

    processar_aprovacao_pagamento($con, $id_pedido, $id_cliente);

    echo json_encode([
        'sucesso' => true,
        'status' => 'recebido',
        'mensagem' => "Webhook recebido: Pagamento aprovado! Pedido #{$id_pedido} enviado automaticamente para a fila de separação."
    ]);
    exit;
}

// EVENTO 2: PAGAMENTO RECUSADO / EXPIRADO PELO GATEWAY
if ($evento === 'payment.refused') {
    if ($pedido['status'] === 'aguardando_pagamento') {
        mysqli_query($con, "UPDATE pedido SET status = 'cancelado' WHERE id_pedido = {$id_pedido}");
        mysqli_query($con, "UPDATE pagamento SET status = 'cancelado' WHERE id_pedido = {$id_pedido}");
        mysqli_query($con, "UPDATE entrega SET status_entrega = 'cancelada' WHERE id_pedido = {$id_pedido}");

        // Estorna os itens reservados ao estoque
        $res_it = mysqli_query($con, "SELECT id_produto, quantidade FROM item_pedido WHERE id_pedido = {$id_pedido}");
        while ($it = mysqli_fetch_assoc($res_it)) {
            $qtd = intval($it['quantidade']);
            $idp = intval($it['id_produto']);
            mysqli_query($con, "UPDATE produto SET qtd_estoque = qtd_estoque + {$qtd} WHERE id_produto = {$idp}");
        }

        registrar_historico_status($con, $id_pedido, $id_cliente, 'cancelado');
    }

    echo json_encode([
        'sucesso' => true,
        'status' => 'cancelado',
        'mensagem' => "Webhook recebido: Pagamento recusado. O Pedido #{$id_pedido} foi cancelado e os itens retornaram ao estoque."
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['sucesso' => false, 'erro' => 'Evento desconhecido.']);