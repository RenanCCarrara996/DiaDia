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
$page_name = "Fila de Pedidos";
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fila de Pedidos - Supermercado Dia a Dia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #ffffff;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .admin-header {
            background-color: #ffffff;
            color: #1e4620;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            width: 100%;
        }

        .logo-header {
            color: #1e4620;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-header:hover {
            color: #2e7d32;
        }

        .btn-voltar {
            color: #1e4620;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            margin: 40px auto;
            background: #1e4620; /* Bloco container em verde escuro */
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .container h2 {
            font-size: 1.6rem;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.95rem;
            color: #a5d6a7;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #ffffff;
            border-radius: 6px;
            overflow: hidden;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.95rem;
        }

        th {
            background-color: #f1f8f1;
            color: #1e4620;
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
            background-color: #fff9c4;
            color: #f57f17;
        }

        .bg-separando {
            background-color: #c8e6c9;
            color: #1b5e20;
        }

        .btn-assumir {
            display: inline-block;
            background-color: #2e7d32;
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: bold;
            transition: background 0.2s;
        }

        .btn-assumir:hover {
            background-color: #1b5e20;
        }

        footer {
            text-align: center !important;
            padding: 15px;
            background-color: #ffffff;
            color: #666;
            font-size: 0.85rem;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            border-top: 1px solid #eaeaea;
        }
    </style>
</head>

<body>
    <header class="admin-header">
        <a href="painel_operador.php" class="logo-header">
            <img src="assets/img/logo.jpg" alt="Logotipo Dia a Dia">
            Dia a Dia!
        </a>
        <a href="painel_operador.php" class="btn-voltar">&larr; Voltar ao Painel</a>
    </header>

    <main style="flex: 1; display: flex; justify-content: center; align-items: center; padding: 40px 20px;">
        <div class="container">
            <h2>Pedidos Aguardando Separação</h2>
            <p class="subtitle">Gerencie os pedidos recebidos e dê andamento à separação de itens.</p>
            <table>
                <thead>
                    <tr>
                        <th>Nº Pedido</th>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th style="text-align: right;">Ação</th>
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
                            <td style="text-align: right;">
                                <a href="checklist_separacao.php?id=<?= $p['id_pedido'] ?>" class="btn-assumir">
                                    <?= $p['status'] === 'recebido' ? 'Assumir Pedido' : 'Continuar' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pedidos)): ?>
                        <tr>
                            <td colspan='6' class="sem-registros" style="text-align: center; color: #666; padding: 20px; background: #fff;">Nenhum pedido na fila no momento.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        Todos os direitos reservados. DiaDia-DevTeam &copy; 2026
    </footer>
</body>

</html>