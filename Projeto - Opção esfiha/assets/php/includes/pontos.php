<?php
// ==========================================================================
// includes/pontos.php
// --------------------------------------------------------------------------
// Este arquivo concentra as REGRAS DE NEGÓCIO do clube de fidelidade.
//
// PORQUE ISSO IMPORTA (aula rápida de arquitetura):
// Tanto a tela do GERENTE (registrar_compra.php) quanto a tela da
// ATENDENTE (balcao_pontuar.php) vão "require" este mesmo arquivo.
// Ou seja: a regra "quantos pontos um valor gasto gera" existe em
// UM ÚNICO LUGAR. Se amanhã você mudar a regra (ex: R$1 = 2 pontos),
// você só precisa mexer na tabela `regras_pontos` do banco — nenhum
// código PHP precisa ser alterado. Isso se chama "Single Source of
// Truth" (Fonte Única da Verdade), um princípio fundamental em
// engenharia de software.
// ==========================================================================

/**
 * Calcula quantos pontos um valor de compra gera, consultando a
 * tabela `regras_pontos`.
 *
 * @param PDO   $pdo         Conexão ativa com o banco
 * @param float $valorTotal  Valor da compra em reais
 * @return int               Quantidade de pontos a serem creditados
 */
function calcularPontos(PDO $pdo, float $valorTotal): int
{
    // Busca a regra cadastrada (ex: a cada R$1,00 = 1 ponto)
    $regra = $pdo->query(
        "SELECT valor_minimo, pontos FROM regras_pontos ORDER BY valor_minimo ASC LIMIT 1"
    )->fetch();

    // Se não houver regra cadastrada, por segurança não gera pontos
    if (!$regra) {
        return 0;
    }

    // Regra de 3 simples:
    // Se R$ valor_minimo  -> gera "pontos" pontos
    // Então R$ valorTotal -> gera "X" pontos
    //
    // Exemplo: valor_minimo = 1.00, pontos = 1, valorTotal = 35.50
    // X = (35.50 / 1.00) * 1 = 35 pontos (sempre arredondando para baixo,
    // pois não faz sentido dar "pontos fracionados" ao cliente)
    $pontosCalculados = ($valorTotal / $regra['valor_minimo']) * $regra['pontos'];

    return (int) floor($pontosCalculados);
}

/**
 * Registra uma compra no banco e credita os pontos ao cliente.
 *
 * IMPORTANTE: usamos uma TRANSAÇÃO (beginTransaction / commit / rollBack).
 * Isso garante que as DUAS operações abaixo (inserir a compra E somar
 * os pontos do cliente) aconteçam "tudo ou nada". Se a internet cair ou
 * o servidor travar no meio do processo, nenhuma das duas operações fica
 * "pela metade" — ou as duas acontecem, ou nenhuma acontece. Isso evita
 * um cliente "perder" pontos por uma falha técnica.
 *
 * @param PDO   $pdo         Conexão ativa com o banco
 * @param int   $clienteId   ID do cliente que fez a compra
 * @param float $valorTotal  Valor da compra em reais
 * @return int               Quantidade de pontos gerados nesta compra
 * @throws Exception         Se o cliente não existir
 */
function registrarCompra(PDO $pdo, int $clienteId, float $valorTotal): int
{
    // 1) Confirma que o cliente existe antes de prosseguir
    $stmt = $pdo->prepare("SELECT id, pontos FROM clientes WHERE id = :id");
    $stmt->execute([':id' => $clienteId]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        throw new Exception('Cliente não encontrado.');
    }

    // 2) Calcula quantos pontos essa compra vale
    $pontosGerados = calcularPontos($pdo, $valorTotal);

    // 3) Inicia a transação (ver explicação acima)
    $pdo->beginTransaction();

    try {
        // 3a) Insere o registro da compra na tabela `compras`
        $stmtCompra = $pdo->prepare(
            "INSERT INTO compras (cliente_id, valor_total, pontos_gerados, data_compra)
             VALUES (:cliente_id, :valor_total, :pontos_gerados, NOW())"
        );
        $stmtCompra->execute([
            ':cliente_id'     => $clienteId,
            ':valor_total'    => $valorTotal,
            ':pontos_gerados' => $pontosGerados,
        ]);

        // 3b) Soma os pontos gerados ao saldo atual do cliente
        $stmtUpdate = $pdo->prepare(
            "UPDATE clientes SET pontos = pontos + :pontos WHERE id = :id"
        );
        $stmtUpdate->execute([
            ':pontos' => $pontosGerados,
            ':id'     => $clienteId,
        ]);

        // Se chegou até aqui sem erros, confirma as duas operações
        $pdo->commit();
    } catch (Exception $e) {
        // Se algo deu errado, desfaz TUDO (nem a compra nem os pontos ficam salvos)
        $pdo->rollBack();
        throw $e;
    }

    return $pontosGerados;
}

/**
 * Realiza o resgate de um prêmio, descontando os pontos do cliente.
 *
 * @param PDO $pdo       Conexão ativa com o banco
 * @param int $clienteId ID do cliente
 * @param int $premioId  ID do prêmio escolhido
 * @return bool           true se o resgate foi feito, false se faltam pontos
 * @throws Exception      Se cliente ou prêmio não existirem
 */
function resgatarPremio(PDO $pdo, int $clienteId, int $premioId): bool
{
    // Busca o cliente
    $stmt = $pdo->prepare("SELECT id, pontos FROM clientes WHERE id = :id");
    $stmt->execute([':id' => $clienteId]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        throw new Exception('Cliente não encontrado.');
    }

    // Busca o prêmio
    $stmt = $pdo->prepare("SELECT id, pontos_necessarios FROM premios WHERE id = :id AND ativo = 1");
    $stmt->execute([':id' => $premioId]);
    $premio = $stmt->fetch();

    if (!$premio) {
        throw new Exception('Prêmio não encontrado ou inativo.');
    }

    // Verifica se o cliente tem pontos suficientes
    if ($cliente['pontos'] < $premio['pontos_necessarios']) {
        return false; // Saldo insuficiente — não é um "erro", é uma regra de negócio
    }

    $pdo->beginTransaction();

    try {
        // Registra o resgate
        $stmtResgate = $pdo->prepare(
            "INSERT INTO resgates (cliente_id, premio_id, pontos_utilizados, data_resgate)
             VALUES (:cliente_id, :premio_id, :pontos_utilizados, NOW())"
        );
        $stmtResgate->execute([
            ':cliente_id'        => $clienteId,
            ':premio_id'         => $premioId,
            ':pontos_utilizados' => $premio['pontos_necessarios'],
        ]);

        // Desconta os pontos do cliente
        $stmtUpdate = $pdo->prepare(
            "UPDATE clientes SET pontos = pontos - :pontos WHERE id = :id"
        );
        $stmtUpdate->execute([
            ':pontos' => $premio['pontos_necessarios'],
            ':id'     => $clienteId,
        ]);

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

    return true;
}
function zerarPontos(PDO $pdo, int $clienteId): int
{
    // Busca o cliente e o saldo atual
    $stmt = $pdo->prepare("SELECT id, pontos FROM clientes WHERE id = :id");
    $stmt->execute([':id' => $clienteId]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        throw new Exception('Cliente não encontrado.');
    }

    $pontosZerados = (int) $cliente['pontos'];

    // Se já está em 0, não há nada para fazer — evita registro de
    // resgate "vazio" no histórico
    if ($pontosZerados <= 0) {
        return 0;
    }

    $pdo->beginTransaction();

    try {
        // Garante que existe um registro "Resgate Total" na tabela de
        // prêmios, para usarmos como referência no histórico de resgates.
        // Isso evita ter que alterar a estrutura do banco (nenhuma
        // coluna nova, nenhuma tabela nova) — reaproveitamos o que já
        // existe, só com um prêmio "especial" marcado como inativo
        // (ativo = 0) para NÃO aparecer na lista de prêmios normais
        // que o cliente pode escolher.
        $stmtBusca = $pdo->prepare(
            "SELECT id FROM premios WHERE nome = 'Resgate Total (Desconto na Compra)' LIMIT 1"
        );
        $stmtBusca->execute();
        $premioEspecial = $stmtBusca->fetch();

        if ($premioEspecial) {
            $premioEspecialId = $premioEspecial['id'];
        } else {
            // Cria o prêmio especial uma única vez (nas próximas
            // chamadas, ele já vai existir e cairá no "if" acima)
            $stmtCria = $pdo->prepare(
                "INSERT INTO premios (nome, pontos_necessarios, ativo)
                 VALUES ('Resgate Total (Desconto na Compra)', 0, 0)"
            );
            $stmtCria->execute();
            $premioEspecialId = $pdo->lastInsertId();
        }

        // Registra o resgate no histórico, usando o saldo total como
        // "pontos_utilizados"
        $stmtResgate = $pdo->prepare(
            "INSERT INTO resgates (cliente_id, premio_id, pontos_utilizados, data_resgate)
             VALUES (:cliente_id, :premio_id, :pontos_utilizados, NOW())"
        );
        $stmtResgate->execute([
            ':cliente_id'        => $clienteId,
            ':premio_id'         => $premioEspecialId,
            ':pontos_utilizados' => $pontosZerados,
        ]);

        // Zera o saldo do cliente
        $stmtUpdate = $pdo->prepare(
            "UPDATE clientes SET pontos = 0 WHERE id = :id"
        );
        $stmtUpdate->execute([':id' => $clienteId]);

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $pontosZerados;
}
