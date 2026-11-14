<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php';

$id_produto = intval($_REQUEST['id'] ?? 0);
$qtd = intval($_REQUEST['qtd'] ?? 1);
$acao = trim($_REQUEST['acao'] ?? 'adicionar'); // 'adicionar', 'aumentar', 'diminuir', 'definir'
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || isset($_REQUEST['ajax']) 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if ($id_produto > 0) {
    // Busca o produto no banco de dados para garantir preço e nome corretos
    $sql = "SELECT id_produto, nome_produto, preco FROM produto WHERE id_produto = ?";
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_produto);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($res)) {
            if (!isset($_SESSION['carrinho'])) {
                $_SESSION['carrinho'] = array();
            }

            if ($acao === 'aumentar') {
                if (isset($_SESSION['carrinho'][$id_produto])) {
                    $_SESSION['carrinho'][$id_produto]['qtd'] += 1;
                } else {
                    $_SESSION['carrinho'][$id_produto] = array(
                        'nome' => $row['nome_produto'],
                        'preco' => $row['preco'],
                        'qtd' => 1
                    );
                }
            } elseif ($acao === 'diminuir') {
                if (isset($_SESSION['carrinho'][$id_produto])) {
                    $_SESSION['carrinho'][$id_produto]['qtd'] -= 1;
                    if ($_SESSION['carrinho'][$id_produto]['qtd'] <= 0) {
                        unset($_SESSION['carrinho'][$id_produto]);
                    }
                }
            } elseif ($acao === 'definir') {
                if ($qtd > 0) {
                    $_SESSION['carrinho'][$id_produto] = array(
                        'nome' => $row['nome_produto'],
                        'preco' => $row['preco'],
                        'qtd' => $qtd
                    );
                } else {
                    unset($_SESSION['carrinho'][$id_produto]);
                }
            } else { // 'adicionar'
                if ($qtd < 1) $qtd = 1;
                if (!isset($_SESSION['carrinho'][$id_produto])) {
                    $_SESSION['carrinho'][$id_produto] = array(
                        'nome' => $row['nome_produto'],
                        'preco' => $row['preco'],
                        'qtd' => $qtd
                    );
                } else {
                    $_SESSION['carrinho'][$id_produto]['qtd'] += $qtd;
                }
            }
        }
        mysqli_stmt_close($stmt);
    }
}

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    $total_itens = 0;
    $total_produtos = count($_SESSION['carrinho'] ?? []);
    $total_valor = 0;
    if (!empty($_SESSION['carrinho'])) {
        foreach ($_SESSION['carrinho'] as $item) {
            $total_itens += $item['qtd'];
            $total_valor += ($item['preco'] * $item['qtd']);
        }
    }
    echo json_encode(array(
        'sucesso' => true,
        'id_produto' => $id_produto,
        'item_qtd' => isset($_SESSION['carrinho'][$id_produto]) ? $_SESSION['carrinho'][$id_produto]['qtd'] : 0,
        'total_itens' => $total_itens,
        'total_produtos' => $total_produtos,
        'total_valor' => $total_valor
    ));
    exit;
}

// Redireciona de volta para a página de onde veio (ou carrinho por padrão)
$origem = $_SERVER['HTTP_REFERER'] ?? 'carrinho.php';
header("Location: " . $origem);
exit;
