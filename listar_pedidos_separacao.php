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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .admin-header {
            background-color: #004080;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .admin-header a {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .admin-header a:hover {
            text-decoration: underline;
        }

        .admin-header span {
            font-size: 1rem;
            font-weight: bold;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .container h2 {
            font-size: 1.5rem;
            color: #004080;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }

        th {
            background-color: #f8f9fa;
            color: #444;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .bg-recebido {
            background-color: #fff3cd;
            color: #856404;
        }

        .bg-separando {
            background-color: #cce5ff;
            color: #004080;
        }

        .btn-assumir {
            display: inline-block;
            background-color: #004080;
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: bold;
            transition: background 0.2s;
        }

        .btn-assumir:hover {
            background-color: #003060;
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
                    echo "<tr><td colspan='6' style='text-align: center; color: #666; padding: 20px;'>Nenhum pedido na fila.</td></tr>"; ?>
            </tbody>
        </table>
    </div>
</body>

</html>