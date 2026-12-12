
<?php
session_start();

require_once __DIR__ . '/conexao.php';

/*
 * AUREVITTA - TUTORES E PETS
 * Consulta, pesquisa e encaminhamento ao financeiro.
 */

if (empty($_SESSION['csrf_financeiro'])) {
    $_SESSION['csrf_financeiro'] = bin2hex(random_bytes(32));
}

function e($valor) {
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$busca = trim($_GET['busca'] ?? '');

$mensagensFinanceiro = [
    'enviado' => 'Pet encaminhado ao Financeiro com sucesso!',
    'duplicado' => 'Este pet já possui uma solicitação aguardando atendimento.',
    'invalido' => 'Não foi possível identificar o pet.',
    'nao_encontrado' => 'Pet não encontrado.',
    'erro' => 'Não foi possível enviar ao Financeiro. Tente novamente.'
];

$resultadoFinanceiro = $_GET['financeiro'] ?? '';

$sql = "
    SELECT
        c.id AS cliente_id,
        c.nome AS cliente_nome,
        c.telefone,
        c.email,
        c.endereco,
        p.id AS pet_id,
        p.nome AS pet_nome,
        p.especie,
        p.raca,
        p.sexo,
        p.peso
    FROM clientes c
    LEFT JOIN pets p
        ON p.cliente_id = c.id
";

if ($busca !== '') {
    $sql .= "
        WHERE c.nome LIKE :busca
           OR c.telefone LIKE :busca
    ";
}

$sql .= " ORDER BY c.nome, p.nome";

$stmt = $pdo->prepare($sql);

if ($busca !== '') {
    $stmt->bindValue(':busca', '%' . $busca . '%');
}

$stmt->execute();

$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$clientes = [];
$petIds = [];

foreach ($resultados as $linha) {

    $id = (int)$linha['cliente_id'];

    if (!isset($clientes[$id])) {

        $clientes[$id] = [
            'nome' => $linha['cliente_nome'],
            'telefone' => $linha['telefone'],
            'email' => $linha['email'],
            'endereco' => $linha['endereco'],
            'pets' => []
        ];
    }

    if ($linha['pet_id'] !== null) {

        $petId = (int)$linha['pet_id'];

        $clientes[$id]['pets'][] = [
            'id' => $petId,
            'nome' => $linha['pet_nome'],
            'especie' => $linha['especie'],
            'raca' => $linha['raca'],
            'sexo' => $linha['sexo'],
            'peso' => $linha['peso']
        ];

        $petIds[] = $petId;
    }
}

/*
 * Verifica quais pets já possuem solicitações
 * pendentes no Financeiro.
 */

$petsPendentes = [];

if (!empty($petIds)) {

    $petIds = array_values(array_unique($petIds));

    $marcadores = implode(
        ',',
        array_fill(0, count($petIds), '?')
    );

    $sqlPendentes = "
        SELECT DISTINCT pet_id
        FROM solicitacoes_chatbot
        WHERE pet_id IN ($marcadores)
          AND status IN (
              'Nova',
              'Aguardando aprovação'
          )
    ";

    $stmtPendentes = $pdo->prepare($sqlPendentes);
    $stmtPendentes->execute($petIds);

    foreach ($stmtPendentes->fetchAll(PDO::FETCH_COLUMN) as $idPendente) {
        $petsPendentes[(int)$idPendente] = true;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Tutores e Pets | Aurevitta</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f7f5;
    color: #263b34;
}

header {
    background: #174d3c;
    color: white;
    padding: 22px 30px;
}

header h1 {
    margin: 0 0 5px;
}

header p {
    margin: 0;
    color: #d8eee4;
}

main {
    max-width: 1100px;
    margin: 30px auto;
    padding: 0 20px;
}

.topo {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

a.botao,
button {
    background: #267653;
    color: white;
    border: 0;
    padding: 11px 16px;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

a.botao:hover,
button:hover {
    background: #174d3c;
}

.pesquisa {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

input[type="text"] {
    padding: 12px;
    border: 1px solid #cbd9d2;
    border-radius: 7px;
    min-width: 240px;
    flex: 1;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 18px;
    box-shadow: 0 3px 12px #173b2b12;
}

.card h2 {
    margin-top: 0;
    color: #174d3c;
}

.info {
    line-height: 1.8;
    color: #52645b;
}

.pet {
    background: #f0f7f3;
    border-left: 4px solid #55a77b;
    padding: 13px;
    border-radius: 6px;
    margin-top: 10px;
}

.pet-nome {
    font-size: 16px;
    color: #174d3c;
}

.acoes-pet {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin: 10px 0;
}

.acoes-pet form {
    display: inline-block;
    margin: 0;
}

.btn-editar,
.btn-excluir,
.btn-financeiro {
    display: inline-block;
    border: none;
    padding: 9px 12px;
    border-radius: 6px;
    font-size: 14px;
    text-decoration: none;
    cursor: pointer;
    color: white;
}

.btn-editar {
    background: #267653;
}

.btn-excluir {
    background: #b83b3b;
}

.btn-financeiro {
    background: #176f91;
}

.btn-financeiro:hover {
    background: #105572;
}

.btn-enviado {
    display: inline-block;
    background: #dcefe4;
    color: #21643f;
    padding: 9px 12px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: bold;
}

.sem-pet {
    color: #78877f;
    font-style: italic;
}

.vazio {
    background: white;
    padding: 30px;
    border-radius: 10px;
    text-align: center;
}

.alerta {
    padding: 14px 18px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alerta-sucesso {
    background: #e1f4e8;
    color: #17643a;
}

.alerta-erro {
    background: #fdeaea;
    color: #9f3030;
}

@media (max-width: 600px) {

    main {
        padding: 0 12px;
    }

    .card {
        padding: 16px;
    }

    .acoes-pet {
        align-items: flex-start;
    }
}

</style>

</head>

<body>

<header>
    <h1>Aurevitta | Tutores e Pets</h1>
    <p>Consulta e acompanhamento dos cadastros</p>
</header>

<main>

    <div class="topo">

        <h2>Cadastro de tutores</h2>

        <a class="botao" href="index.php">
            Voltar ao painel
        </a>

    </div>

    <?php if (
        isset($mensagensFinanceiro[$resultadoFinanceiro])
    ): ?>

        <div class="alerta <?= $resultadoFinanceiro === 'enviado'
            ? 'alerta-sucesso'
            : 'alerta-erro' ?>">

            <?= e(
                $mensagensFinanceiro[$resultadoFinanceiro]
            ) ?>

        </div>

    <?php endif; ?>

    <form class="pesquisa" method="GET">

        <input
            type="text"
            name="busca"
            placeholder="Pesquisar por nome ou telefone..."
            value="<?= e($busca) ?>"
        >

        <button type="submit">
            Pesquisar
        </button>

        <a class="botao" href="listar_clientes.php">
            Limpar
        </a>

    </form>

    <?php if (count($clientes) > 0): ?>

        <?php foreach ($clientes as $id => $cliente): ?>

            <section class="card">

                <h2>
                    <?= e($cliente['nome']) ?>
                </h2>

                <a
                    href="editar_cliente.php?id=<?= (int)$id ?>"
                    class="btn-editar"
                    style="margin-bottom:12px;"
                >
                    Editar tutor
                </a>

                <div class="info">

                    <strong>Telefone:</strong>
                    <?= e($cliente['telefone']) ?>
                    <br>

                    <strong>E-mail:</strong>
                    <?= e(
                        $cliente['email'] ?: 'Não informado'
                    ) ?>
                    <br>

                    <strong>Endereço:</strong>
                    <?= e(
                        $cliente['endereco'] ?: 'Não informado'
                    ) ?>

                </div>

                <h3>Pets vinculados</h3>

                <?php if (count($cliente['pets']) > 0): ?>

                    <?php foreach ($cliente['pets'] as $pet): ?>

                        <?php
                        $petId = (int)$pet['id'];

                        $jaEnviado = isset(
                            $petsPendentes[$petId]
                        );
                        ?>

                        <div class="pet">

                            <strong class="pet-nome">
                                <?= e($pet['nome']) ?>
                            </strong>

                            <div class="acoes-pet">

                                <!-- EDITAR PET -->

                                <a
                                    href="editar_pet.php?id=<?= $petId ?>"
                                    class="btn-editar"
                                >
                                    Editar pet
                                </a>

                                <!-- EXCLUIR PET -->

                                <form
                                    method="POST"
                                    action="excluir_pet.php"
                                    onsubmit="return confirm(
                                        'Tem certeza que deseja excluir este pet?'
                                    );"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= $petId ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn-excluir"
                                    >
                                        Excluir pet
                                    </button>

                                </form>

                                <!-- ENVIAR AO FINANCEIRO -->

                                <?php if ($jaEnviado): ?>

                                    <span class="btn-enviado">
                                        ✓ Enviado ao Financeiro
                                    </span>

                                <?php else: ?>

                                    <form
                                        method="POST"
                                        action="enviar_financeiro.php"
                                        onsubmit="return confirm(
                                            'Confirma o encaminhamento deste pet para o Financeiro?'
                                        );"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(
                                                $_SESSION['csrf_financeiro']
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="pet_id"
                                            value="<?= $petId ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-financeiro"
                                        >
                                            📤 Enviar para o Financeiro
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                            <div class="info">

                                <strong>Espécie:</strong>
                                <?= e($pet['especie']) ?>
                                <br>

                                <strong>Raça:</strong>
                                <?= e(
                                    $pet['raca'] ?: 'Não informada'
                                ) ?>
                                <br>

                                <strong>Sexo:</strong>
                                <?= e(
                                    $pet['sexo'] ?: 'Não informado'
                                ) ?>
                                <br>

                                <strong>Peso:</strong>

                                <?php if (
                                    $pet['peso'] !== null &&
                                    $pet['peso'] !== ''
                                ): ?>

                                    <?= e($pet['peso']) ?> kg

                                <?php else: ?>

                                    Não informado

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="sem-pet">
                        Este tutor ainda não possui pets cadastrados.
                    </p>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="vazio">
            Nenhum tutor encontrado.
        </div>

    <?php endif; ?>

</main>

</body>
</html>
