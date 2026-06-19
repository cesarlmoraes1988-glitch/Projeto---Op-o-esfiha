<?php
require_once __DIR__ . '/config/database.php';

$totalClientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$totalPontosDistribuidos = $pdo->query("SELECT COALESCE(SUM(pontos_gerados), 0) FROM compras")->fetchColumn();
$totalPontosResgatados = $pdo->query("SELECT COALESCE(SUM(pontos_utilizados), 0) FROM resgates")->fetchColumn();
$faturamentoTotal = $pdo->query("SELECT COALESCE(SUM(valor_total), 0) FROM compras")->fetchColumn();

$clientes = $pdo->query("SELECT id, nome, cpf, email, telefone, pontos FROM clientes ORDER BY nome ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Opção Club </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Alterado bg-danger para topo-fidelidade -->
    <nav class="navbar navbar-dark topo-fidelidade mb-4">
        <div class="container">
            <span class="navbar-brand"> Esfiharia - Clube de Fidelidade</span>
        </div>
    </nav>

    <div class="container">

        <!-- Dashboard -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm text-center p-3">
                    <div class="pontos-destaque"><?= (int) $totalClientes ?></div>
                    <div class="text-muted">Clientes cadastrados</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm text-center p-3">
                    <div class="pontos-destaque"><?= (int) $totalPontosDistribuidos ?></div>
                    <div class="text-muted">Pontos distribuídos</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm text-center p-3">
                    <div class="pontos-destaque"><?= (int) $totalPontosResgatados ?></div>
                    <div class="text-muted">Pontos resgatados</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm text-center p-3">
                    <div class="pontos-destaque">R$ <?= number_format($faturamentoTotal, 2, ',', '.') ?></div>
                    <div class="text-muted">Faturamento total</div>
                </div>
            </div>
        </div>

        <!-- Ações rápidas -->
        <div class="row mb-4">
            <div class="col-12">
                <!-- Alterado btn-danger para btn-cadastrar -->
                <a href="cadastro_cliente.php" class="btn btn-cadastrar me-2">+ Cadastrar Cliente</a>
                <!-- Alterado btn-outline-danger para btn-outline-vinho -->
                <a href="registrar_compra.php" class="btn btn-outline-vinho me-2">Registrar Compra</a>
                <a href="resgatar_pontos.php" class="btn btn-outline-vinho">Resgatar Pontos</a>
            </div>
        </div>

        <!-- Lista de clientes -->
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">Clientes Cadastrados</h5>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>CPF</th>
                                <th>E-mail</th>
                                <th>Telefone</th>
                                <th>Pontos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clientes)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Nenhum cliente cadastrado ainda.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clientes as $c): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($c['nome']) ?></td>
                                        <td><?= htmlspecialchars($c['cpf']) ?></td>
                                        <td><?= htmlspecialchars($c['email']) ?></td>
                                        <td><?= htmlspecialchars($c['telefone']) ?></td>
                                        <td><strong><?= (int) $c['pontos'] ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</body>
</html>
