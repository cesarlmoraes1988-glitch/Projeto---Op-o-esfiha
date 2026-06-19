<?php
// ============================================
// Opção Club – Login do Cliente
// Login via CPF + Senha (6 dígitos)
// ============================================
session_start();

// Se já está logado, redireciona para o dashboard
if (!empty($_SESSION['club_cliente_id'])) {   
    header('Location: club_dashboard.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf   = trim($_POST['cpf']   ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($cpf) || empty($senha)) {
        $erro = 'Preencha o CPF e a senha.';
    } else {
        $stmt = $pdo->prepare("SELECT id, nome, senha, pontos FROM clientes WHERE cpf = :cpf");
        $stmt->execute([':cpf' => $cpf]);
        $cliente = $stmt->fetch();

        if ($cliente && password_verify($senha, $cliente['senha'])) {
            $_SESSION['club_cliente_id']   = $cliente['id'];
            $_SESSION['club_cliente_nome'] = $cliente['nome'];
            header('Location: club_dashboard.php');
            exit;
        } else {
            $erro = 'CPF ou senha incorretos. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Opção Club </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style_club.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eabd0b;
        }
        .club-card {
            background:#801517;
            border-radius: 18px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.45);
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 420px;
        }
        .club-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .club-logo .badge-club {
            display: inline-block;
            background: linear-gradient(135deg, #eabd0b, #c99a00);
            color: #1a1a1a;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: 2px;
            padding: 0.35em 1.1em;
            border-radius: 30px;
            text-transform: uppercase;
            box-shadow: 0 2px 8px rgba(234,189,11,0.35);
        }
        .club-logo h2 {
            font-size: 2rem;
            font-weight: 900;
            color: #1a1a1a;
            margin-top: 0.5rem;
            letter-spacing: -1px;
        }
        .club-logo p {
            color: #666;
            font-size: 0.9rem;
        }
        .btn-club {
            background: linear-gradient(135deg, #eabd0b, #c99a00);
            color: #1a1a1a;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            padding: 0.75rem;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: opacity 0.2s;
        }
        .btn-club:hover { opacity: 0.88; color: #1a1a1a; }
        .form-control:focus { border-color: #eabd0b; box-shadow: 0 0 0 0.2rem rgba(234,189,11,0.25); }
        .link-cadastro { color: #c99a00; font-weight: 600; }
        .link-cadastro:hover { color: #a07a00; }
    </style>
</head>
<body>
    <div class="club-card">
        <div class="club-logo">
            <span class="badge-club">⭐ Opção Club</span>
            <h2>Bem-vindo!</h2>
            <p>Acesse sua conta e acompanhe seus pontos</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <div class="mb-3">
                <label class="form-label fw-semibold">CPF</label>
                <input
                    type="text"
                    name="cpf"
                    class="form-control form-control-lg"
                    placeholder="000.000.000-00"
                    maxlength="14"
                    required
                    value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>"
                    oninput="mascararCPF(this)"
                >
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Senha (6 dígitos)</label>
                <input
                    type="password"
                    name="senha"
                    class="form-control form-control-lg"
                    placeholder="••••••"
                    maxlength="6"
                    pattern="\d{6}"
                    required
                >
            </div>

            <button type="submit" class="btn btn-club w-100 mb-3">Entrar</button>
        </form>

        <div class="text-center" style="color:#888; font-size:0.92rem;">
            Ainda não tem cadastro?
            <a href="club_cadastro.php" class="link-cadastro">Cadastre-se aqui</a>
        </div>
    </div>

    <script>
    function mascararCPF(input) {
        let v = input.value.replace(/\D/g, '').substring(0, 11);
        if (v.length > 9) {
            v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{1,2})$/, '$1.$2.$3-$4');
        } else if (v.length > 6) {
            v = v.replace(/^(\d{3})(\d{3})(\d{1,3})$/, '$1.$2.$3');
        } else if (v.length > 3) {
            v = v.replace(/^(\d{3})(\d{1,3})$/, '$1.$2');
        }
        input.value = v;
    }
    </script>
</body>
</html>
