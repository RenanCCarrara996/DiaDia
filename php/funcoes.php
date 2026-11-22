<?php

// 1. Formata valores numéricos para o padrão brasileiro (Ex: R$ 12,50)
function formatar_moeda($valor)
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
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

// 5. Grava qualquer mudança de status do pedido na tabela historico_status (CA15)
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

function obter_taxa_entrega()
{
    $arquivo = __DIR__ . '/config_loja.json';
    if (file_exists($arquivo)) {
        $dados = json_decode(file_get_contents($arquivo), true);
        if (isset($dados['taxa_entrega']) && is_numeric($dados['taxa_entrega'])) {
            return floatval($dados['taxa_entrega']);
        }
    }
    return 3.00; // Valor padrão caso ainda não tenha sido alterado
}

function salvar_taxa_entrega($nova_taxa)
{
    $arquivo = __DIR__ . '/config_loja.json';
    $valor = max(0, floatval($nova_taxa));
    return file_put_contents($arquivo, json_encode(['taxa_entrega' => $valor], JSON_PRETTY_PRINT)) !== false;
}

?>