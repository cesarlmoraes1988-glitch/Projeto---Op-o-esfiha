<?php
// ============================================
// Opção Club – Cadastro do Cliente
// Campos: nome, data_nascimento, cpf, telefone,
//         email, endereço, senha (6 dígitos)
// O CPF é o identificador principal para pontuação.
// ============================================
session_start();

if (!empty($_SESSION['club_cliente_id'])) {
    header('Location: club_dashboard.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$erro   = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome           = trim($_POST['nome']           ?? '');
    $dataNascimento = trim($_POST['data_nascimento'] ?? '');
    $cpf            = trim($_POST['cpf']            ?? '');
    $telefone       = trim($_POST['telefone']       ?? '');
    $email          = trim($_POST['email']          ?? '');
    $endereco       = trim($_POST['endereco']       ?? '');
    $senha          = trim($_POST['senha']          ?? '');

    // Validações
    if (empty($nome) || empty($dataNascimento) || empty($cpf) ||
        empty($telefone) || empty($email) || empty($endereco) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } elseif (!preg_match('/^\d{6}$/', $senha)) {
        $erro = 'A senha deve conter exatamente 6 dígitos numéricos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail inválido.';
    } else {
        // Checa duplicidade
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf = :cpf OR email = :email");
        $stmt->execute([':cpf' => $cpf, ':email' => $email]);

        if ($stmt->fetch()) {
            $erro = 'Já existe um cadastro com este CPF ou e-mail.';
        } else {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO clientes
                    (nome, data_nascimento, cpf, telefone, email, endereco, senha, pontos, data_cadastro)
                 VALUES
                    (:nome, :data_nascimento, :cpf, :telefone, :email, :endereco, :senha, 0, NOW())"
            );
            $stmt->execute([
                ':nome'           => $nome,
                ':data_nascimento'=> $dataNascimento,
                ':cpf'            => $cpf,
                ':telefone'       => $telefone,
                ':email'          => $email,
                ':endereco'       => $endereco,
                ':senha'          => $senhaHash,
            ]);

            $sucesso = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Opção Club – Cadastro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style_club.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d1a00 60%, #4a2a00 100%);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .club-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.45);
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 520px;
        }
        .badge-club {
            display: inline-block;
            background: linear-gradient(135deg, #eabd0b, #c99a00);
            color: #1a1a1a;
            font-weight: 800;
            font-size: 1rem;
            letter-spacing: 2px;
            padding: 0.3em 1em;
            border-radius: 30px;
            text-transform: uppercase;
        }
        .btn-club {
            background: linear-gradient(135deg, #eabd0b, #c99a00);
            color: #1a1a1a;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            padding: 0.75rem;
        }
        .btn-club:hover { opacity: 0.88; color: #1a1a1a; }
        .form-control:focus { border-color: #eabd0b; box-shadow: 0 0 0 0.2rem rgba(234,189,11,0.25); }
        .sucesso-box {
            text-align: center;
            padding: 2rem 1rem;
        }
        .sucesso-box .icon { font-size: 4rem; }
        .sucesso-box h4 { font-weight: 800; color: #1a1a1a; }
    </style>
</head>
<body>
<div class="club-card">

    <?php if ($sucesso): ?>
    <!-- Tela de sucesso -->
    <div class="sucesso-box">
        <div class="icon">🎉</div>
        <h4 class="mt-3">Cadastro realizado!</h4>
        <p class="text-muted" style="font-size:0.92rem;">
            Bem-vindo ao <strong>Opção Club</strong>!<br>
            Apresente seu CPF a cada compra e acumule pontos.
        </p>
        <a href="club_login.php" class="btn btn-club w-100 mt-2">Entrar agora</a>
    </div>

    <?php else: ?>
    <!-- Formulário -->
    <div class="text-center mb-4">
        <span class="badge-club">⭐ Opção Club</span>
        <h4 class="mt-3 mb-0 fw-bold">Criar conta</h4>
        <p class="text-muted" style="font-size:0.87rem;">Cadastre-se e comece a acumular pontos</p>
    </div>

    <?php if ($erro): ?>
        <div class="alert alert-danger py-2 text-center" style="font-size:0.9rem;"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="" autocomplete="off">
        <div class="mb-3">
            <label class="form-label fw-semibold">Nome completo</label>
            <input type="text" name="nome" class="form-control" required
                   value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
        </div>

        <div class="row">
            <div class="col-6 mb-3">
                <label class="form-label fw-semibold">CPF</label>
                <input type="text" name="cpf" class="form-control" placeholder="000.000.000-00"
                       maxlength="14" required oninput="mascararCPF(this)"
                       value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>">
            </div>
            <div class="col-6 mb-3">
                <label class="form-label fw-semibold">Data de nascimento</label>
                <input type="date" name="data_nascimento" class="form-control" required
                       value="<?= htmlspecialchars($_POST['data_nascimento'] ?? '') ?>">
            </div>
        </div>

        <div class="row">
            <div class="col-6 mb-3">
                <label class="form-label fw-semibold">Telefone</label>
                <input type="text" name="telefone" class="form-control" placeholder="(11) 99999-9999"
                       maxlength="15" required oninput="mascararTel(this)"
                       value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>">
            </div>
            <div class="col-6 mb-3">
                <label class="form-label fw-semibold">E-mail</label>
                <input type="email" name="email" class="form-control" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Endereço</label>
            <input type="text" name="endereco" class="form-control" placeholder="Rua, número - Bairro, Cidade" required
                   value="<?= htmlspecialchars($_POST['endereco'] ?? '') ?>">
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Senha (6 dígitos numéricos)</label>
            <input type="password" name="senha" class="form-control" maxlength="6"
                   pattern="\d{6}" placeholder="••••••" required>
            <div class="form-text">Apenas números, exatamente 6 dígitos. Ex: 123456</div>
        </div>

        <button type="submit" class="btn btn-club w-100 mb-3">Cadastrar</button>
    </form>

    <div class="text-center" style="color:#888; font-size:0.9rem;">
        Já tem conta?
        <a href="club_login.php" style="color:#c99a00; font-weight:600;">Fazer login</a>
    </div>
    <?php endif; ?>
</div>

<script>
function mascararCPF(input) {
    let v = input.value.replace(/\D/g, '').substring(0, 11);
    if (v.length > 9) v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{1,2})$/, '$1.$2.$3-$4');
    else if (v.length > 6) v = v.replace(/^(\d{3})(\d{3})(\d{1,3})$/, '$1.$2.$3');
    else if (v.length > 3) v = v.replace(/^(\d{3})(\d{1,3})$/, '$1.$2');
    input.value = v;
}
function mascararTel(input) {
    let v = input.value.replace(/\D/g, '').substring(0, 11);
    if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
    else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4})$/, '($1) $2-$3');
    else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})$/, '($1) $2');
    else if (v.length > 0) v = v.replace(/^(\d{0,2})$/, '($1');
    input.value = v;
}
</script>
</body>
</html>
