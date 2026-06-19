<?php
// ==========================================================================
// balcao_pontuar.php
// --------------------------------------------------------------------------
// TELA DA ATENDENTE (ponto de venda / balcão).
//
// FLUXO DE USO:
// 1. A atendente digita o CPF do cliente e clica "Buscar".
// 2. O sistema mostra nome + saldo de pontos atual do cliente.
// 3. A atendente digita o valor da compra e clica "Pontuar Compra".
// 4. O sistema credita os pontos automaticamente e mostra confirmação.
//
// DECISÃO DE DESIGN: usamos UM SÓ POST para buscar e UM SÓ POST para
// pontuar, mas tudo na MESMA página (sem redirecionar para outras telas).
// Isso é proposital: no balcão, a atendente está com o cliente na frente
// dela, então cada clique extra = tempo perdido = fila andando mais devagar.
// Telas de PDV (ponto de venda) priorizam VELOCIDADE DE OPERAÇÃO acima
// de "boas práticas" de navegação tradicionais.
// ==========================================================================

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/pontos.php';

$erro = '';
$sucesso = '';
$cliente = null;          // Guarda os dados do cliente encontrado
$pontosGeradosAgora = null;

// Busca o catálogo de prêmios ativos (usado no Resgate por Catálogo).
// Filtramos "ativo = 1" — isso automaticamente esconde o prêmio
// especial "Resgate Total" criado pela função zerarPontos(), já que
// ele é cadastrado com ativo = 0 propositalmente (não deve aparecer
// como opção escolhível pela atendente, é só um marcador interno).
$premiosDisponiveis = $pdo->query(
    "SELECT id, nome, pontos_necessarios FROM premios WHERE ativo = 1 ORDER BY pontos_necessarios ASC"
)->fetchAll();

// --------------------------------------------------------------------
// AÇÃO 1: Buscar cliente pelo CPF
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'buscar') {
    $cpf = trim($_POST['cpf'] ?? '');

    if (empty($cpf)) {
        $erro = 'Digite o CPF do cliente.';
    } else {
        // Busca o cliente pelo CPF exato.
        // Observação: o campo `cpf` é VARCHAR(14) e único no banco,
        // então o CPF deve vir formatado igual ao cadastro (000.000.000-00).
        $stmt = $pdo->prepare("SELECT id, nome, cpf, pontos FROM clientes WHERE cpf = :cpf");
        $stmt->execute([':cpf' => $cpf]);
        $cliente = $stmt->fetch();

        if (!$cliente) {
            $erro = 'Cliente não encontrado. Verifique o CPF ou oriente o cliente a se cadastrar.';
        }
    }
}

// --------------------------------------------------------------------
// AÇÃO 2: Confirmar a compra e gerar pontos
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'pontuar') {
    $clienteId  = (int) ($_POST['cliente_id'] ?? 0);
    // Aceita tanto "35.50" quanto "35,50" (padrão brasileiro de vírgula decimal)
    $valorTotal = (float) str_replace(',', '.', $_POST['valor_total'] ?? '0');

    if ($clienteId <= 0) {
        $erro = 'Cliente inválido. Busque o cliente novamente.';
    } elseif ($valorTotal <= 0) {
        $erro = 'Informe um valor de compra válido.';
    } else {
        try {
            // Reaproveita EXATAMENTE a mesma função usada no painel do gerente.
            // Isso é o ponto-chave da arquitetura: zero duplicação de regra.
            $pontosGeradosAgora = registrarCompra($pdo, $clienteId, $valorTotal);

            // Busca o cliente novamente para mostrar o SALDO ATUALIZADO na tela
            $stmt = $pdo->prepare("SELECT id, nome, cpf, pontos FROM clientes WHERE id = :id");
            $stmt->execute([':id' => $clienteId]);
            $cliente = $stmt->fetch();

            $sucesso = "Compra de R$ " . number_format($valorTotal, 2, ',', '.') .
                       " registrada! {$pontosGeradosAgora} ponto(s) creditado(s).";
        } catch (Exception $e) {
            $erro = 'Erro ao registrar a compra: ' . $e->getMessage();
        }
    }
}

// --------------------------------------------------------------------
// AÇÃO 3: Resgatar um prêmio específico do catálogo (desconta só o
// necessário, igual ao resgatar_pontos.php do painel do gerente)
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'resgatar_premio') {
    $clienteId = (int) ($_POST['cliente_id'] ?? 0);
    $premioId  = (int) ($_POST['premio_id'] ?? 0);

    if ($clienteId <= 0 || $premioId <= 0) {
        $erro = 'Selecione o cliente e o prêmio.';
    } else {
        try {
            $ok = resgatarPremio($pdo, $clienteId, $premioId);

            if ($ok) {
                $sucesso = 'Prêmio resgatado com sucesso!';
            } else {
                $erro = 'O cliente não possui pontos suficientes para este prêmio.';
            }

            // Recarrega o cliente para mostrar o saldo atualizado
            $stmt = $pdo->prepare("SELECT id, nome, cpf, pontos FROM clientes WHERE id = :id");
            $stmt->execute([':id' => $clienteId]);
            $cliente = $stmt->fetch();
        } catch (Exception $e) {
            $erro = 'Erro ao resgatar o prêmio: ' . $e->getMessage();
        }
    }
}

// --------------------------------------------------------------------
// AÇÃO 4: Zerar TODO o saldo de pontos do cliente (desconto integral
// na compra atual, em vez de troca por um prêmio específico)
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'zerar_pontos') {
    $clienteId = (int) ($_POST['cliente_id'] ?? 0);

    if ($clienteId <= 0) {
        $erro = 'Cliente inválido. Busque o cliente novamente.';
    } else {
        try {
            $pontosZerados = zerarPontos($pdo, $clienteId);

            if ($pontosZerados > 0) {
                $sucesso = "Saldo zerado! {$pontosZerados} ponto(s) foram utilizados como desconto.";
            } else {
                $erro = 'Este cliente já está com 0 pontos.';
            }

            // Recarrega o cliente para mostrar o saldo atualizado (0)
            $stmt = $pdo->prepare("SELECT id, nome, cpf, pontos FROM clientes WHERE id = :id");
            $stmt->execute([':id' => $clienteId]);
            $cliente = $stmt->fetch();
        } catch (Exception $e) {
            $erro = 'Erro ao zerar os pontos: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balcão - Opção Club</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Tela pensada para uso em modo Kiosk / tablet de balcão:
           fontes grandes, botões grandes, fácil de tocar/clicar rápido. */
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d1a00 60%, #4a2a00 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .balcao-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.45);
            padding: 2rem;
            width: 100%;
            max-width: 560px;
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
        .form-control-lg { font-size: 1.3rem; padding: 0.75rem 1rem; }
        .btn-club {
            background: linear-gradient(135deg, #eabd0b, #c99a00);
            color: #1a1a1a;
            font-weight: 800;
            border: none;
            border-radius: 10px;
            padding: 1rem;
            font-size: 1.2rem;
        }
        .btn-club:hover { opacity: 0.88; color: #1a1a1a; }
        .cliente-info {
            background: #fff8e6;
            border: 2px solid #eabd0b;
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1.2rem;
        }
        .cliente-info .pontos {
            font-size: 2.2rem;
            font-weight: 900;
            color: #c99a00;
        }
        .relogio {
            text-align: center;
            color: #888;
            font-size: 0.9rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
<div class="balcao-card">
    <div class="text-center mb-4">
        <span class="badge-club">⭐ Opção Club</span>
        <h4 class="mt-3 mb-0 fw-bold">Balcão — Lançar Pontos</h4>
        <p class="text-muted" style="font-size:0.87rem;">Peça o CPF do cliente para iniciar</p>
    </div>

    <?php if ($erro): ?>
        <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <?php if ($sucesso): ?>
        <div class="alert alert-success py-2 text-center fw-semibold"><?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>

    <!-- FORMULÁRIO 1: Buscar cliente pelo CPF -->
    <form method="POST" action="" autocomplete="off" class="mb-3">
        <input type="hidden" name="acao" value="buscar">
        <label class="form-label fw-semibold">CPF do cliente</label>
        <div class="input-group">
            <input
                type="text"
                name="cpf"
                id="cpfInput"
                class="form-control form-control-lg"
                placeholder="000.000.000-00"
                maxlength="14"
                required
                autofocus
                oninput="mascararCPF(this)"
                value="<?= htmlspecialchars($_POST['cpf'] ?? ($cliente['cpf'] ?? '')) ?>"
            >
            <button type="submit" class="btn btn-club">Buscar</button>
        </div>
    </form>

    <?php if ($cliente): ?>
        <!-- Cliente encontrado: mostra dados e permite lançar a compra -->
        <div class="cliente-info text-center">
            <div class="fw-bold" style="font-size:1.2rem;"><?= htmlspecialchars($cliente['nome']) ?></div>
            <div class="text-muted small">CPF: <?= htmlspecialchars($cliente['cpf']) ?></div>
            <div class="pontos mt-2"><?= (int) $cliente['pontos'] ?></div>
            <div class="text-muted small">pontos acumulados</div>
        </div>

        <!-- FORMULÁRIO 2: Confirmar a compra e gerar pontos -->
        <form method="POST" action="" autocomplete="off">
            <input type="hidden" name="acao" value="pontuar">
            <input type="hidden" name="cliente_id" value="<?= (int) $cliente['id'] ?>">

            <label class="form-label fw-semibold">Valor da compra (R$)</label>
            <input
                type="text"
                name="valor_total"
                class="form-control form-control-lg mb-3"
                placeholder="Ex: 35,50"
                inputmode="decimal"
                required
                autofocus
            >

            <button type="submit" class="btn btn-club w-100">Pontuar Compra</button>
        </form>

        <?php if ((int) $cliente['pontos'] > 0): ?>
            <hr class="my-4">
            <h6 class="fw-bold text-center mb-3" style="color:#801517;">Resgatar Pontos</h6>

            <!-- FORMULÁRIO 3: Resgate por catálogo (desconta só o necessário) -->
            <?php if (!empty($premiosDisponiveis)): ?>
                <form method="POST" action="" autocomplete="off" class="mb-3">
                    <input type="hidden" name="acao" value="resgatar_premio">
                    <input type="hidden" name="cliente_id" value="<?= (int) $cliente['id'] ?>">

                    <label class="form-label fw-semibold">Trocar por prêmio do catálogo</label>
                    <div class="input-group">
                        <select name="premio_id" class="form-select form-select-lg" required>
                            <option value="">Selecione um prêmio...</option>
                            <?php foreach ($premiosDisponiveis as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"
                                    <?= ($cliente['pontos'] < $p['pontos_necessarios']) ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($p['nome']) ?> (<?= (int) $p['pontos_necessarios'] ?> pts)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline-dark">Resgatar</button>
                    </div>
                    <div class="form-text">Opções em cinza exigem mais pontos do que o cliente possui.</div>
                </form>
            <?php endif; ?>

            <!-- FORMULÁRIO 4: Zerar todo o saldo de uma vez -->
            <form method="POST" action="" autocomplete="off"
                  onsubmit="return confirm('Tem certeza que deseja ZERAR todos os <?= (int) $cliente['pontos'] ?> pontos deste cliente? Essa ação não pode ser desfeita.');">
                <input type="hidden" name="acao" value="zerar_pontos">
                <input type="hidden" name="cliente_id" value="<?= (int) $cliente['id'] ?>">
                <button type="submit" class="btn btn-outline-danger w-100">
                    Usar todos os <?= (int) $cliente['pontos'] ?> pontos como desconto (zerar saldo)
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <div class="relogio" id="relogio"></div>
</div>

<script>
// Máscara de CPF (igual à usada nas outras telas do projeto, para manter
// o mesmo padrão visual e de digitação em todo o sistema).
function mascararCPF(input) {
    let v = input.value.replace(/\D/g, '').substring(0, 11);
    if (v.length > 9) v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{1,2})$/, '$1.$2.$3-$4');
    else if (v.length > 6) v = v.replace(/^(\d{3})(\d{3})(\d{1,3})$/, '$1.$2.$3');
    else if (v.length > 3) v = v.replace(/^(\d{3})(\d{1,3})$/, '$1.$2');
    input.value = v;
}

// Relógio simples no rodapé, útil para a atendente conferir o horário
// sem precisar minimizar a tela (que está em modo Kiosk / tela cheia).
function atualizarRelogio() {
    const agora = new Date();
    document.getElementById('relogio').textContent = agora.toLocaleString('pt-BR');
}
atualizarRelogio();
setInterval(atualizarRelogio, 1000);

// Após registrar uma compra com sucesso, limpa o campo de CPF e o foco
// volta para ele automaticamente — assim a atendente já pode atender
// o PRÓXIMO cliente sem precisar clicar em nada com o mouse.
<?php if ($sucesso): ?>
setTimeout(() => {
    document.getElementById('cpfInput').value = '';
    document.getElementById('cpfInput').focus();
}, 2500);
<?php endif; ?>
</script>
</body>
</html>
