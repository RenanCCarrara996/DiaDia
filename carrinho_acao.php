<?php
require_once 'php/verificacao_sessao.php';
exigir_perfil(['cliente']);

require_once 'php/conexao.php';

$id_produto = intval($_REQUEST['id'] ?? 0);
$qtd = intval($_REQUEST['qtd'] ?? 1);
$acao = trim($_REQUEST['acao'] ?? 'adicionar'); // 'adicionar', 'aumentar', 'diminuir', 'definir'
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || isset($_REQUEST['ajax'])
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

$erro_msg = '';

if ($id_produto > 0) {
    // Busca o produto e seu estoque atual no banco de dados
    $sql = "SELECT id_produto, nome_produto, preco, qtd_estoque FROM produto WHERE id_produto = ?";
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_produto);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($res)) {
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
                if ($qtd < 1)
                    $qtd = 1;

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

    if (!empty($erro_msg)) {
        echo json_encode(array(
            'sucesso' => false,
            'erro' => $erro_msg,
            'id_produto' => $id_produto,
            'item_qtd' => isset($_SESSION['carrinho'][$id_produto]) ? $_SESSION['carrinho'][$id_produto]['qtd'] : 0,
            'total_itens' => $total_itens,
            'total_produtos' => $total_produtos,
            'total_valor' => $total_valor
        ));
    } else {
        echo json_encode(array(
            'sucesso' => true,
            'id_produto' => $id_produto,
            'item_qtd' => isset($_SESSION['carrinho'][$id_produto]) ? $_SESSION['carrinho'][$id_produto]['qtd'] : 0,
            'total_itens' => $total_itens,
            'total_produtos' => $total_produtos,
            'total_valor' => $total_valor
        ));
    }
    exit;
}

if (!empty($erro_msg)) {
    $_SESSION['erro_carrinho'] = $erro_msg;
}

// Redireciona de volta para a página de onde veio (ou carrinho por padrão)
$origem = $_SERVER['HTTP_REFERER'] ?? 'carrinho.php';
header("Location: " . $origem);
exit;
