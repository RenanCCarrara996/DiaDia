<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['perfil']) || ($_SESSION['perfil'] !== 'operador' && $_SESSION['perfil'] !== 'gestor' && $_SESSION['perfil'] !== 'admin')) {
    header("Location: login_funcionario.php");
    exit;
}
require_once 'php/conexao.php';

$id_operador = $_SESSION['id_usuario'];

// Busca pedidos 'recebidos' (livres, com id_operador NULL) ou 'em separação' (assumidos por este operador)
$sql = "SELECT p.id_pedido, p.tipo_recebimento, p.status, p.total, u.nome AS cliente_nome 
        FROM pedido p
        JOIN usuario u ON p.id_cliente = u.id_usuario
        WHERE (p.status = 'recebido' AND p.id_operador IS NULL) 
           OR (p.status = 'em separação' AND p.id_operador = ?)
        ORDER BY p.id_pedido ASC";

$pedidos = [];
$stmt = mysqli_prepare($con, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_operador);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($resultado)) {
        $pedidos[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Fila de Pedidos - Operador</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #0b4f26;
            color: white;
        }

        .admin-header a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            max-width: 900px;
            margin: 30px auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color: #f1f1f1;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
            color: white;
        }

        .bg-recebido {
            background-color: #f0ad4e;
        }

        .bg-separando {
            background-color: #0275d8;
        }

        .btn-assumir {
            background-color: #0b4f26;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: bold;
        }
        .btn-assumir:hover {
            background-color: #08371b;
        }
    </style>
</head>

<body>
    <header class="admin-header">
        <a href="painel_operador.php">Voltar ao Painel</a>
        <span>Fila de Pedidos</span>
    </header>
    <div class="container">
        <h2>Pedidos Aguardando Separação</h2>
        <table>
            <thead>
                <tr>
                    <th>Nº Pedido</th>
                    <th>Cliente</th>
                    <th>Tipo</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pedidos as $p): ?>
                    <tr>
                        <td>#<?= $p['id_pedido'] ?></td>
                        <td><?= htmlspecialchars($p['cliente_nome']) ?></td>
                        <td><?= ucfirst($p['tipo_recebimento']) ?></td>
                        <td>
                            <span class="badge <?= $p['status'] === 'recebido' ? 'bg-recebido' : 'bg-separando' ?>">
                                <?= strtoupper($p['status']) ?>
                            </span>
                        </td>
                        <td>R$ <?= number_format($p['total'], 2, ',', '.') ?></td>
                        <td>
                            <a href="checklist_separacao.php?id=<?= $p['id_pedido'] ?>" class="btn-assumir">
                                <?= $p['status'] === 'recebido' ? 'Assumir Pedido' : 'Continuar' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($pedidos))
                    echo "<tr><td colspan='6' style='text-align: center; color: #777;'>Nenhum pedido na fila.</td></tr>"; ?>
            </tbody>
        </table>
    </div>
</body>

</html>