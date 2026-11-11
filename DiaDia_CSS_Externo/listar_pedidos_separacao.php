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
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <header class="admin-header">
        <a href="painel_operador.php">Voltar ao Painel</a>
        <span>Fila de Pedidos</span>
    </header>
    <div class="container">
        <h2>Pedidos Aguardando Separação</h2>
        <table class="table-light">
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