<?php
require_once __DIR__ . '/config/database.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $dataNascimento = $_POST['data_nascimento'] ?? '';
    $cpf = trim($_POST['cpf'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $senha = $_POST['senha'] ?? '';

    // Validações básicas
    if (empty($nome) || empty($dataNascimento) || empty($cpf) || empty($telefone) || empty($email) || empty($endereco) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } elseif (!preg_match('/^\d{6}$/', $senha)) {
        $erro = 'A senha deve conter exatamente 6 dígitos numéricos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail inválido.';
    } else {
        // Verifica se CPF ou e-mail já existem
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf = :cpf OR email = :email");
        $stmt->execute([':cpf' => $cpf, ':email' => $email]);

        if ($stmt->fetch()) {
            $erro = 'Já existe um cliente cadastrado com este CPF ou e-mail.';
        } else {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO clientes (nome, data_nascimento, cpf, telefone, email, endereco, senha, pontos, data_cadastro)
                 VALUES (:nome, :data_nascimento, :cpf, :telefone, :email, :endereco, :senha, 0, NOW())"
            );

            $stmt->execute([
                ':nome' => $nome,
                ':data_nascimento' => $dataNascimento,
                ':cpf' => $cpf,
                ':telefone' => $telefone,
                ':email' => $email,
                ':endereco' => $endereco,
                ':senha' => $senhaHash,
            ]);

            $sucesso = 'Cliente cadastrado com sucesso!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Cliente - Esfiharia</title>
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
                        <h4 class="card-title mb-3">Cadastro de Cliente</h4>

                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                        <?php endif; ?>

                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Nome completo</label>
                                <input type="text" name="nome" class="form-control" required
                                       value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Data de nascimento</label>
                                    <input type="date" name="data_nascimento" class="form-control" required
                                           value="<?= htmlspecialchars($_POST['data_nascimento'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">CPF</label>
                                    <input type="text" name="cpf" class="form-control" placeholder="000.000.000-00" required
                                           value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Telefone</label>
                                    <input type="text" name="telefone" class="form-control" placeholder="(11) 99999-9999" required
                                           value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">E-mail</label>
                                    <input type="email" name="email" class="form-control" required
                                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Endereço</label>
                                <input type="text" name="endereco" class="form-control" required
                                       value="<?= htmlspecialchars($_POST['endereco'] ?? '') ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Senha (6 dígitos)</label>
                                <input type="password" name="senha" class="form-control" maxlength="6" pattern="\d{6}"
                                       placeholder="123456" required>
                                <div class="form-text">Use apenas números, exatamente 6 dígitos.</div>
                            </div>

                            <button type="submit" class="btn btn-danger w-100">Cadastrar</button>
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
