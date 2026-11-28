<?php

// 1. Formata valores numéricos para o padrão brasileiro (Ex: R$ 12,50)
function formatar_moeda($valor)
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

// Formata data/hora no fuso do mercado (America/Sao_Paulo)
function formatar_data_hora_br($data_hora, $formato = 'd/m/Y H:i')
{
    if (empty($data_hora)) {
        return '-';
    }
    try {
        $tz = new DateTimeZone('America/Sao_Paulo');
        $dt = new DateTime($data_hora, $tz);
        $dt->setTimezone($tz);
        return $dt->format($formato);
    } catch (Exception $e) {
        return (string) $data_hora;
    }
}

// 2. Resolve o caminho da imagem (suporta URL do ImgBB e imagens locais legadas)
function obter_imagem_produto($nome_ou_url)
{
    if (empty($nome_ou_url)) {
        return null;
    }
    if (str_starts_with($nome_ou_url, 'http')) {
        return $nome_ou_url;
    }
    $caminho_relativo = 'assets/img/produtos/' . $nome_ou_url;
    $caminho_fisico = dirname(__DIR__) . '/' . $caminho_relativo;
    return file_exists($caminho_fisico) ? $caminho_relativo : null;
}

// 3. Calcula totais e quantidades do carrinho da sessão
function calcular_resumo_carrinho($com_entrega = false, $valor_taxa = 3.00)
{
    $subtotal = 0.0;
    $total_unidades = 0;
    $carrinho = $_SESSION['carrinho'] ?? [];

    foreach ($carrinho as $item) {
        $subtotal += ((float) $item['preco'] * (int) $item['qtd']);
        $total_unidades += (int) $item['qtd'];
    }

    $taxa = ($com_entrega && $subtotal > 0) ? (float) $valor_taxa : 0.0;

    return [
        'subtotal' => $subtotal,
        'taxa' => $taxa,
        'total' => $subtotal + $taxa,
        'total_unidades' => $total_unidades,
        'total_produtos' => count($carrinho)
    ];
}

// 4. Consulta nome e estoque atual de um produto no banco
function buscar_produto_estoque($con, $id_produto)
{
    $sql = "SELECT id_produto, nome_produto, preco, qtd_estoque FROM produto WHERE id_produto = ?";
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, "i", $id_produto);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $produto = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    return $produto ?: null;
}

// 5. Grava qualquer mudança de status do pedido na tabela historico_status
function registrar_historico_status($con, $id_pedido, $id_usuario, $novo_status)
{
    $sql = "INSERT INTO historico_status (id_pedido, id_usuario, status, data_hora) VALUES (?, ?, ?, NOW())";
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, "iis", $id_pedido, $id_usuario, $novo_status);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

// 6. Rótulo amigável de status do pedido
function formatar_rotulo_status_pedido($status, $tipo_recebimento = 'entrega')
{
    if ($status === 'entregue') {
        return ($tipo_recebimento === 'retirada') ? 'CONCLUÍDO' : 'ENTREGUE';
    }
    if ($status === 'pronto') {
        return ($tipo_recebimento === 'entrega')
            ? 'PEDIDO SEPARADO, AGUARDANDO ENTREGADOR'
            : 'PRONTO PARA RETIRADA';
    }
    $mapa = [
        'aguardando_pagamento' => 'AGUARDANDO PAGAMENTO',
        'recebido' => 'RECEBIDO',
        'em_separacao' => 'EM SEPARAÇÃO',
        'em_entrega' => 'EM ENTREGA',
        'retornado_loja' => 'RETORNADO À LOJA',
        'cancelado' => 'CANCELADO'
    ];
    return $mapa[$status] ?? strtoupper(str_replace('_', ' ', (string) $status));
}

// Rótulo amigável para situação do pagamento
function formatar_rotulo_pagamento($status_pag, $modalidade = 'presencial')
{
    if ($status_pag === 'pago') {
        return 'PAGO';
    }
    if ($modalidade === 'presencial') {
        return 'PENDENTE (PAGAMENTO NA RETIRADA/ENTREGA)';
    }
    return 'AGUARDANDO PAGAMENTO ONLINE';
}

// 7. Token de autenticação do Webhook do Gateway de Pagamento
function obter_token_webhook()
{
    return 'DIADIA_GW_SECRET_2026';
}

// 8. Aprova pagamento e libera pedido 'aguardando_pagamento' para a fila ('recebido')
function processar_aprovacao_pagamento($con, $id_pedido, $id_usuario_responsavel = null)
{
    $id_pedido = intval($id_pedido);
    if ($id_pedido <= 0) {
        return false;
    }

    $stmt_pg = mysqli_prepare($con, "UPDATE pagamento SET status = 'pago' WHERE id_pedido = ? AND status = 'pendente'");
    if ($stmt_pg) {
        mysqli_stmt_bind_param($stmt_pg, "i", $id_pedido);
        mysqli_stmt_execute($stmt_pg);
        mysqli_stmt_close($stmt_pg);
    }

    // Se o pedido estava aguardando pagamento online, libera automaticamente para separação
    $stmt_ped = mysqli_prepare($con, "UPDATE pedido SET status = 'recebido' WHERE id_pedido = ? AND status = 'aguardando_pagamento'");
    if ($stmt_ped) {
        mysqli_stmt_bind_param($stmt_ped, "i", $id_pedido);
        mysqli_stmt_execute($stmt_ped);
        $liberou_fila = mysqli_stmt_affected_rows($stmt_ped) > 0;
        mysqli_stmt_close($stmt_ped);

        if ($liberou_fila) {
            if ($id_usuario_responsavel === null) {
                $res_c = mysqli_query($con, "SELECT id_cliente FROM pedido WHERE id_pedido = {$id_pedido} LIMIT 1");
                if ($res_c && $rc = mysqli_fetch_assoc($res_c)) {
                    $id_usuario_responsavel = intval($rc['id_cliente']);
                }
            }
            registrar_historico_status($con, $id_pedido, $id_usuario_responsavel, 'recebido');
        }
    }

    return true;
}

function garantir_tabela_configuracao($con)
{
    $sql = "CREATE TABLE IF NOT EXISTS configuracao (
                chave VARCHAR(50) PRIMARY KEY,
                valor VARCHAR(100) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    return mysqli_query($con, $sql);
}

function obter_taxa_entrega($con = null)
{
    if (!($con instanceof mysqli)) {
        if (!isset($GLOBALS['con']) || !($GLOBALS['con'] instanceof mysqli)) {
            require_once __DIR__ . '/conexao.php';
        }
        $con = $GLOBALS['con'] ?? null;
    }

    if ($con instanceof mysqli) {
        garantir_tabela_configuracao($con);
        $res = mysqli_query($con, "SELECT valor FROM configuracao WHERE chave = 'taxa_entrega' LIMIT 1");
        if ($res && $row = mysqli_fetch_assoc($res)) {
            if (is_numeric($row['valor'])) {
                return floatval($row['valor']);
            }
        }
    }
    return 3.00;
}

function salvar_taxa_entrega($nova_taxa, $con = null)
{
    if (!($con instanceof mysqli)) {
        if (!isset($GLOBALS['con']) || !($GLOBALS['con'] instanceof mysqli)) {
            require_once __DIR__ . '/conexao.php';
        }
        $con = $GLOBALS['con'] ?? null;
    }

    if (!($con instanceof mysqli)) {
        return false;
    }

    garantir_tabela_configuracao($con);
    $valor = number_format(max(0, floatval($nova_taxa)), 2, '.', '');

    $stmt = mysqli_prepare($con, "INSERT INTO configuracao (chave, valor) VALUES ('taxa_entrega', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, "s", $valor);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}