<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/conexao.php';

if (isset($_GET['id'])) {
    $id_produto = intval($_GET['id']);

    // Busca o produto no banco de dados para garantir preço e nome corretos
    $sql = "SELECT id_produto, nome_produto, preco FROM produto WHERE id_produto = ?";
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_produto);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($res)) {
            // Se o carrinho ainda não tiver este produto, cria; senão, incrementa a quantidade
            if (!isset($_SESSION['carrinho'][$id_produto])) {
                $_SESSION['carrinho'][$id_produto] = array(
                    'nome' => $row['nome_produto'],
                    'preco' => $row['preco'],
                    'qtd' => 1
                );
            } else {
                $_SESSION['carrinho'][$id_produto]['qtd'] += 1;
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// Redireciona de volta para o carrinho
header("Location: carrinho.php");
exit;