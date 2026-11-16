<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';
require_once 'php/funcoes.php';

$id_produto = intval($_REQUEST['id'] ?? 0);
$qtd = intval($_REQUEST['qtd'] ?? 1);
$acao = trim($_REQUEST['acao'] ?? 'adicionar'); // 'adicionar', 'aumentar', 'diminuir', 'definir'
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || isset($_REQUEST['ajax'])
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

$erro_msg = '';

if ($id_produto > 0) {
    $row = buscar_produto_estoque($con, $id_produto);

    if ($row) {
        $estoque_disponivel = intval($row['qtd_estoque'] ?? 0);

        if (!isset($_SESSION['carrinho'])) {
            $_SESSION['carrinho'] = array();
        }

        $qtd_no_carrinho = isset($_SESSION['carrinho'][$id_produto]) ? intval($_SESSION['carrinho'][$id_produto]['qtd']) : 0;

        if ($acao === 'aumentar') {
            if ($estoque_disponivel <= 0) {
                $erro_msg = "Produto esgotado.";
            } elseif ($qtd_no_carrinho + 1 > $estoque_disponivel) {
                $erro_msg = "Estoque máximo atingido! Restam apenas {$estoque_disponivel} unidade(s).";
            } else {
                if (isset($_SESSION['carrinho'][$id_produto])) {
                    $_SESSION['carrinho'][$id_produto]['qtd'] += 1;
                } else {
                    $_SESSION['carrinho'][$id_produto] = array(
                        'nome' => $row['nome_produto'],
                        'preco' => $row['preco'],
                        'qtd' => 1
                    );
                }
            }
        } elseif ($acao === 'diminuir') {
            if (isset($_SESSION['carrinho'][$id_produto])) {
                $_SESSION['carrinho'][$id_produto]['qtd'] -= 1;
                if ($_SESSION['carrinho'][$id_produto]['qtd'] <= 0) {
                    unset($_SESSION['carrinho'][$id_produto]);
                }
            }
        } elseif ($acao === 'definir') {
            if ($qtd <= 0) {
                unset($_SESSION['carrinho'][$id_produto]);
            } elseif ($qtd > $estoque_disponivel) {
                $erro_msg = "A quantidade solicitada ({$qtd}) excede o estoque disponível ({$estoque_disponivel} un.).";
            } else {
                $_SESSION['carrinho'][$id_produto] = array(
                    'nome' => $row['nome_produto'],
                    'preco' => $row['preco'],
                    'qtd' => $qtd
                );
            }
        } else { // 'adicionar'
            if ($qtd < 1) {
                $qtd = 1;
            }

            if ($estoque_disponivel <= 0) {
                $erro_msg = "Desculpe, este produto está esgotado no momento.";
            } else {
                $total_pretendido = $qtd_no_carrinho + $qtd;
                if ($total_pretendido > $estoque_disponivel) {
                    $disponivel_restante = max(0, $estoque_disponivel - $qtd_no_carrinho);
                    if ($disponivel_restante > 0) {
                        $erro_msg = "Estoque insuficiente. Você já possui {$qtd_no_carrinho} no carrinho e só pode adicionar mais {$disponivel_restante} un.";
                    } else {
                        $erro_msg = "Você já adicionou a quantidade máxima disponível no estoque ({$estoque_disponivel} un.).";
                    }
                } else {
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
        }
    } else {
        $erro_msg = "Produto não encontrado.";
    }
}

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    $resumo = calcular_resumo_carrinho();

    echo json_encode(array(
        'sucesso' => empty($erro_msg),
        'erro' => $erro_msg,
        'id_produto' => $id_produto,
        'item_qtd' => isset($_SESSION['carrinho'][$id_produto]) ? $_SESSION['carrinho'][$id_produto]['qtd'] : 0,
        'total_itens' => $resumo['total_unidades'],
        'total_produtos' => $resumo['total_produtos'],
        'total_valor' => $resumo['total']
    ));
    exit;
}

if (!empty($erro_msg)) {
    $_SESSION['erro_carrinho'] = $erro_msg;
}

$origem = $_SERVER['HTTP_REFERER'] ?? 'carrinho.php';
header("Location: " . $origem);
exit;