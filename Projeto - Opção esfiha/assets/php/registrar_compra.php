<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/pontos.php';

$erro = '';
$sucesso = '';
$pontosGerados = null;

// Busca lista de clientes para o select
$clientes = $pdo->query("SELECT id, nome, cpf, pontos FROM clientes ORDER BY nome ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clienteId = (int) ($_POST['cliente_id'] ?? 0);
    $valorTotal = (float) str_replace(',', '.', $_POST['valor_total'] ?? '0');

    if ($clienteId <= 0) {
        $erro = 'Selecione um cliente.';
    } elseif ($valorTotal <= 0) {
        $erro = 'Informe um valor de compra válido.';
    } else {
        try {
            $pontosGerados = registrarCompra($pdo, $clienteId, $valorTotal);
            $sucesso = "Compra registrada com sucesso! Pontos gerados: {$pontosGerados}";

            // Atualiza lista de clientes (saldo de pontos)
            $clientes = $pdo->query("SELECT id, nome, cpf, pontos FROM clientes ORDER BY nome ASC")->fetchAll();
        } catch (Exception $e) {
            $erro = 'Erro ao registrar a compra: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Compra - Esfiharia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-danger mb-4">
        <div class="container">
            <span class="navbar-brand">🥙 Esfiharia - Clube de Fidelidade</span>
        </div>
    </nav>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-3">Registrar Compra</h4>

                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                        <?php endif; ?>

                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Cliente</label>
                                <select name="cliente_id" class="form-select" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?= $c['id'] ?>">
                                            <?= htmlspecialchars($c['nome']) ?> - CPF: <?= htmlspecialchars($c['cpf']) ?>
                                            (Pontos atuais: <?= (int) $c['pontos'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Valor total da compra (R$)</label>
                                <input type="text" name="valor_total" class="form-control" placeholder="Ex: 35.50" required>
                            </div>

                            <button type="submit" class="btn btn-danger w-100">Registrar Compra</button>
                        </form>

                        <hr>

                        <h6>Regra de pontuação atual</h6>
                        <?php
                        $regra = $pdo->query("SELECT valor_minimo, pontos FROM regras_pontos ORDER BY valor_minimo ASC LIMIT 1")->fetch();
                        if ($regra):
                        ?>
                            <p class="text-muted">
                                A cada R$ <?= number_format($regra['valor_minimo'], 2, ',', '.') ?>
                                gastos, o cliente ganha <?= (int) $regra['pontos'] ?> ponto(s).
                            </p>
                        <?php else: ?>
                            <p class="text-muted">Nenhuma regra de pontuação cadastrada.</p>
                        <?php endif; ?>

                        <div class="text-center mt-3">
                            <a href="index.php">Voltar para o painel</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
