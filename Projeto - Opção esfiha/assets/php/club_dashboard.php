<?php
// ============================================
// Opção Club – Dashboard do Cliente
// Exibe pontuação, histórico e prêmios disponíveis
// ============================================
session_start();

if (empty($_SESSION['club_cliente_id'])) {
    header('Location: club_login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$clienteId = (int) $_SESSION['club_cliente_id'];

// Dados do cliente
$stmt = $pdo->prepare(
    "SELECT id, nome, cpf, telefone, email, endereco, pontos, data_cadastro
     FROM clientes WHERE id = :id"
);
$stmt->execute([':id' => $clienteId]);
$cliente = $stmt->fetch();

if (!$cliente) {
    session_destroy();
    header('Location: club_login.php');
    exit;
}

// Últimas compras (máx. 8)
$compras = $pdo->prepare(
    "SELECT valor_total, pontos_gerados, data_compra
     FROM compras WHERE cliente_id = :id
     ORDER BY data_compra DESC LIMIT 8"
);
$compras->execute([':id' => $clienteId]);
$historicoCompras = $compras->fetchAll();

// Total gasto
$totalGasto = $pdo->prepare("SELECT COALESCE(SUM(valor_total),0) AS total FROM compras WHERE cliente_id = :id");
$totalGasto->execute([':id' => $clienteId]);
$totalGasto = (float) $totalGasto->fetch()['total'];

// Qtd. de compras
$qtdCompras = $pdo->prepare("SELECT COUNT(*) AS total FROM compras WHERE cliente_id = :id");
$qtdCompras->execute([':id' => $clienteId]);
$qtdCompras = (int) $qtdCompras->fetch()['total'];

// Prêmios disponíveis para resgate
$premios = $pdo->query(
    "SELECT id, nome, pontos_necessarios FROM premios WHERE ativo = 1 ORDER BY pontos_necessarios ASC"
)->fetchAll();

// Últimos resgates
$resgates = $pdo->prepare(
    "SELECT r.data_resgate, p.nome AS premio, r.pontos_utilizados
     FROM resgates r JOIN premios p ON p.id = r.premio_id
     WHERE r.cliente_id = :id
     ORDER BY r.data_resgate DESC LIMIT 5"
);
$resgates->execute([':id' => $clienteId]);
$historicoResgates = $resgates->fetchAll();

// Regra de pontos
$regra = $pdo->query("SELECT valor_minimo, pontos FROM regras_pontos ORDER BY valor_minimo ASC LIMIT 1")->fetch();

// Próximo prêmio acessível
$proximoPremio = null;
foreach ($premios as $p) {
    if ($p['pontos_necessarios'] > $cliente['pontos']) {
        $proximoPremio = $p;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Opção Club – Meu Painel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style_club.css" rel="stylesheet">
    <style>
        :root {
            --gold: #eabd0b;
            --gold-dark: #c99a00;
            --dark: #f8e809;
        }
        body { background: #801517; font-family: 'Segoe UI', system-ui, sans-serif; }

        /* Navbar */
        .navbar-club {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d1a00 100%);
            padding: 0.75rem 1rem;
        }
        .navbar-club .brand-text {
            color: var(--gold);
            font-weight: 900;
            font-size: 1.25rem;
            letter-spacing: 1px;
        }
        .navbar-club .user-name { color: #fff; font-size: 0.9rem; }

        /* Hero de pontos */
        .points-hero {
            background: linear-gradient(135deg, #1a1a1a 0%, #3d2600 100%);
            color: #fff;
            border-radius: 20px;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        .points-hero::before {
            content: '⭐';
            position: absolute;
            right: -10px; top: -15px;
            font-size: 8rem;
            opacity: 0.07;
        }
        .points-value {
            font-size: 3.5rem;
            font-weight: 900;
            color: var(--gold);
            line-height: 1;
        }
        .points-label { color: #ccc; font-size: 0.9rem; letter-spacing: 1px; text-transform: uppercase; }

        /* Progress bar */
        .progress-club { height: 10px; border-radius: 10px; background: #333; }
        .progress-club .progress-bar { background: linear-gradient(90deg, var(--gold-dark), var(--gold)); border-radius: 10px; }

        /* Cards de stats */
        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 1.25rem;
            text-align: center;
            border: 1px solid #eee;
        }
        .stat-card .stat-val { font-size: 1.6rem; font-weight: 800; color: var(--dark); }
        .stat-card .stat-lbl { font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Cards de prêmio */
        .premio-card {
            background: #fff;
            border-radius: 14px;
            border: 2px solid #eee;
            padding: 1rem;
            transition: border-color 0.2s, transform 0.15s;
        }
        .premio-card.disponivel {
            border-color: var(--gold);
            background: linear-gradient(135deg, #fffbe6, #fff);
        }
        .premio-card:hover { transform: translateY(-2px); }
        .badge-pts {
            background: var(--gold);
            color: var(--dark);
            font-weight: 700;
            border-radius: 20px;
            padding: 0.2em 0.75em;
            font-size: 0.8rem;
        }
        .badge-pts-lock {
            background: #eee;
            color: #888;
            font-weight: 700;
            border-radius: 20px;
            padding: 0.2em 0.75em;
            font-size: 0.8rem;
        }

        /* Tabela histórico */
        .hist-table th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #888; border: none; }
        .hist-table td { vertical-align: middle; border-color: #f0f0f0; }

        /* Seção títulos */
        .section-title {
            font-weight: 800;
            font-size: 1.05rem;
            color: var(--dark);
            border-left: 4px solid var(--gold);
            padding-left: 0.6rem;
            margin-bottom: 1rem;
        }

        .logout-link { color: #aaa; font-size: 0.85rem; text-decoration: none; }
        .logout-link:hover { color: #fff; }
    </style>
</head>
<body>

<!-- Navbar -->
  <!-- ========== HEADER / NAVBAR ========== -->
  <header class="header" id="header">
    <div class="container header__inner">
      <nav class="nav" id="nav">
        <ul class="nav__list">
          <li><a href="index.html"nav_link">Home</a></li>
          <li><a href= "cardapio.html"nav__link">Cardápio</a></li>
          <li><a href="http://localhost/esfiharia/assets/php/club_dashboard.php" class="nav__link">Opção Club</a></li>
          <li><a href="#sobre" class="nav__link">Sobre</a></li>
          <li><a href="lojas.html" class="nav__link">Lojas</a></li>
        </ul>
      </nav>
    </div>
  </header>

<nav class="navbar-club d-flex align-items-center justify-content-between px-3 mb-4">
    <div>
        <span class="brand-text">⭐ Opção Club</span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="user-name">Olá, <strong><?= htmlspecialchars(explode(' ', $cliente['nome'])[0]) ?></strong></span>
        <a href="club_logout.php" class="logout-link"><i class="bi bi-box-arrow-right"></i> Sair</a>
    </div>
</nav>

<div class="container pb-5" style="max-width:960px;">

    <!-- Hero de Pontos -->
    <div class="points-hero mb-4">
        <div class="points-label mb-1"><i class="bi bi-star-fill me-1"></i>Seus Pontos Acumulados</div>
        <div class="points-value"><?= number_format($cliente['pontos'], 0, ',', '.') ?></div>
        <div class="mt-1" style="color:#aaa; font-size:0.85rem;">
            CPF: <?= htmlspecialchars($cliente['cpf']) ?>
        </div>

        <?php if ($proximoPremio): ?>
        <?php
            // Calcula progresso em relação ao próximo prêmio
            // Encontra o prêmio anterior (ou 0)
            $pontoAnterior = 0;
            foreach ($premios as $p) {
                if ($p['pontos_necessarios'] < $proximoPremio['pontos_necessarios']) {
                    $pontoAnterior = $p['pontos_necessarios'];
                }
            }
            $faixa = $proximoPremio['pontos_necessarios'] - $pontoAnterior;
            $progresso = $faixa > 0
                ? min(100, round((($cliente['pontos'] - $pontoAnterior) / $faixa) * 100))
                : 100;
            $faltam = max(0, $proximoPremio['pontos_necessarios'] - $cliente['pontos']);
        ?>
        <div class="mt-3">
            <div class="d-flex justify-content-between mb-1" style="font-size:0.82rem; color:#ccc;">
                <span>Próximo: <strong style="color:var(--gold)"><?= htmlspecialchars($proximoPremio['nome']) ?></strong></span>
                <span>faltam <strong style="color:var(--gold)"><?= $faltam ?> pts</strong></span>
            </div>
            <div class="progress-club">
                <div class="progress-bar" style="width:<?= $progresso ?>%"></div>
            </div>
        </div>
        <?php else: ?>
        <div class="mt-3 p-2 rounded" style="background:rgba(234,189,11,0.15); color:var(--gold); font-weight:700; font-size:0.9rem;">
            🎉 Você tem pontos suficientes para resgatar prêmios!
        </div>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-val"><?= $qtdCompras ?></div>
                <div class="stat-lbl">Compras</div>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-val">R$<?= number_format($totalGasto, 0, ',', '.') ?></div>
                <div class="stat-lbl">Total Gasto</div>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-val"><?= count($historicoResgates) ?></div>
                <div class="stat-lbl">Resgates</div>
            </div>
        </div>
    </div>

    <!-- Prêmios -->
    <div class="section-title"><i class="bi bi-gift-fill me-1" style="color:var(--gold)"></i>Prêmios & Descontos</div>
    <div class="row g-3 mb-4">
        <?php foreach ($premios as $p):
            $disponivel = $cliente['pontos'] >= $p['pontos_necessarios'];
        ?>
        <div class="col-6 col-md-3">
            <div class="premio-card <?= $disponivel ? 'disponivel' : '' ?>">
                <div class="mb-1">
                    <?php if ($disponivel): ?>
                        <i class="bi bi-unlock-fill" style="color:var(--gold)"></i>
                    <?php else: ?>
                        <i class="bi bi-lock-fill" style="color:#ccc"></i>
                    <?php endif; ?>
                </div>
                <div style="font-weight:700; font-size:0.92rem; color:#1a1a1a;">
                    <?= htmlspecialchars($p['nome']) ?>
                </div>
                <div class="mt-1">
                    <?php if ($disponivel): ?>
                        <span class="badge-pts"><i class="bi bi-star-fill"></i> <?= $p['pontos_necessarios'] ?> pts</span>
                    <?php else: ?>
                        <span class="badge-pts-lock"><i class="bi bi-star"></i> <?= $p['pontos_necessarios'] ?> pts</span>
                    <?php endif; ?>
                </div>
                <?php if ($disponivel): ?>
                <div class="mt-2" style="font-size:0.75rem; color:#b8860b; font-weight:600;">✓ Disponível para resgate</div>
                <?php else: ?>
                <div class="mt-2" style="font-size:0.75rem; color:#aaa;">
                    Faltam <?= $p['pontos_necessarios'] - $cliente['pontos'] ?> pts
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Regra de pontuação -->
    <?php if ($regra): ?>
    <div class="alert mb-4 py-2 px-3" style="background:#fffbe6; border:1px solid #eabd0b; border-radius:10px; font-size:0.87rem; color:#7a6000;">
        <i class="bi bi-info-circle-fill me-1" style="color:var(--gold)"></i>
        <strong>Como ganhar pontos:</strong>
        A cada R$ <?= number_format($regra['valor_minimo'], 2, ',', '.') ?> gastos você ganha <?= $regra['pontos'] ?> ponto(s).
        Apresente seu CPF em toda compra!
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Histórico de Compras -->
        <div class="col-md-7">
            <div class="section-title"><i class="bi bi-receipt me-1" style="color:var(--gold)"></i>Últimas Compras</div>
            <div class="bg-white rounded-3 p-3 border">
                <?php if (empty($historicoCompras)): ?>
                    <p class="text-muted text-center py-3 mb-0" style="font-size:0.9rem;">
                        Nenhuma compra registrada ainda.<br>Apresente seu CPF na próxima visita! 🥙
                    </p>
                <?php else: ?>
                <table class="table hist-table mb-0">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th class="text-end">Valor</th>
                            <th class="text-end">Pontos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historicoCompras as $c): ?>
                        <tr>
                            <td style="font-size:0.85rem;"><?= date('d/m/Y', strtotime($c['data_compra'])) ?></td>
                            <td class="text-end" style="font-size:0.85rem;">R$ <?= number_format($c['valor_total'], 2, ',', '.') ?></td>
                            <td class="text-end">
                                <span style="color:var(--gold-dark); font-weight:700; font-size:0.85rem;">
                                    +<?= $c['pontos_gerados'] ?> ⭐
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Histórico de Resgates -->
        <div class="col-md-5">
            <div class="section-title"><i class="bi bi-gift me-1" style="color:var(--gold)"></i>Meus Resgates</div>
            <div class="bg-white rounded-3 p-3 border">
                <?php if (empty($historicoResgates)): ?>
                    <p class="text-muted text-center py-3 mb-0" style="font-size:0.9rem;">
                        Nenhum resgate realizado ainda.
                    </p>
                <?php else: ?>
                    <?php foreach ($historicoResgates as $r): ?>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div style="font-weight:600; font-size:0.88rem;"><?= htmlspecialchars($r['premio']) ?></div>
                            <div style="font-size:0.75rem; color:#aaa;"><?= date('d/m/Y', strtotime($r['data_resgate'])) ?></div>
                        </div>
                        <span class="badge-pts-lock">-<?= $r['pontos_utilizados'] ?> pts</span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Meus Dados -->
    <div class="mt-4">
        <div class="section-title"><i class="bi bi-person-fill me-1" style="color:var(--gold)"></i>Meus Dados</div>
        <div class="bg-white rounded-3 p-3 border" style="font-size:0.9rem;">
            <div class="row">
                <div class="col-sm-6 mb-2"><strong>Nome:</strong> <?= htmlspecialchars($cliente['nome']) ?></div>
                <div class="col-sm-6 mb-2"><strong>CPF:</strong> <?= htmlspecialchars($cliente['cpf']) ?></div>
                <div class="col-sm-6 mb-2"><strong>Telefone:</strong> <?= htmlspecialchars($cliente['telefone']) ?></div>
                <div class="col-sm-6 mb-2"><strong>E-mail:</strong> <?= htmlspecialchars($cliente['email']) ?></div>
                <div class="col-12 mb-2"><strong>Endereço:</strong> <?= htmlspecialchars($cliente['endereco']) ?></div>
                <div class="col-sm-6"><strong>Membro desde:</strong> <?= date('d/m/Y', strtotime($cliente['data_cadastro'])) ?></div>
            </div>
        </div>
    </div>

</div>
</body>
</html>
