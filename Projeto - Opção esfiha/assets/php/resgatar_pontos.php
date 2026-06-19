<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/pontos.php';

$erro = '';
$sucesso = '';

$clientes = $pdo->query("SELECT id, nome, cpf, pontos FROM clientes ORDER BY nome ASC")->fetchAll();
$premios = $pdo->query("SELECT id, nome, pontos_necessarios FROM premios WHERE ativo = 1 ORDER BY pontos_necessarios ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clienteId = (int) ($_POST['cliente_id'] ?? 0);
    $premioId = (int) ($_POST['premio_id'] ?? 0);

    if ($clienteId <= 0 || $premioId <= 0) {
        $erro = 'Selecione o cliente e o prêmio.';
    } else {
        try {
            $ok = resgatarPremio($pdo, $clienteId, $premioId);
            if ($ok) {
                $sucesso = 'Resgate realizado com sucesso!';
                $clientes = $pdo->query("SELECT id, nome, cpf, pontos FROM clientes ORDER BY nome ASC")->fetchAll();
            } else {
                $erro = 'O cliente não possui pontos suficientes para este prêmio.';
            }
        } catch (Exception $e) {
            $erro = 'Erro ao realizar o resgate: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resgatar Pontos - Esfiharia</title>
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
                        <h4 class="card-title mb-3">Resgatar Prêmio</h4>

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
                                <label class="form-label">Prêmio</label>
                                <select name="premio_id" class="form-select" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($premios as $p): ?>
                                        <option value="<?= $p['id'] ?>">
                                            <?= htmlspecialchars($p['nome']) ?> (<?= (int) $p['pontos_necessarios'] ?> pontos)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-danger w-100">Resgatar</button>
                        </form>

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
