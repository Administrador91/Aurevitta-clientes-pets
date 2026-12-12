
<?php

/*
 * AUREVITTA
 * Encaminhamento de tutor e pet ao Financeiro.
 *
 * Cria solicitação com status Nova.
 * Não cria atendimento nem pagamento.
 */

session_start();

require_once __DIR__ . '/conexao.php';

function redirecionarFinanceiro($resultado) {

    header(
        'Location: listar_clientes.php?financeiro=' .
        urlencode($resultado)
    );

    exit;
}

/*
 * Aceita apenas POST.
 */

if (
    ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
) {
    http_response_code(405);
    exit('Método não permitido.');
}

/*
 * Verifica o token de segurança.
 */

$tokenRecebido = $_POST['csrf_token'] ?? '';

$tokenSessao = $_SESSION['csrf_financeiro'] ?? '';

if (
    !is_string($tokenRecebido) ||
    !is_string($tokenSessao) ||
    $tokenSessao === '' ||
    !hash_equals($tokenSessao, $tokenRecebido)
) {

    http_response_code(403);

    exit(
        'Solicitação inválida. Atualize a página e tente novamente.'
    );
}

/*
 * Identifica o pet.
 */

$petId = filter_input(
    INPUT_POST,
    'pet_id',
    FILTER_VALIDATE_INT
);

if (!$petId || $petId <= 0) {
    redirecionarFinanceiro('invalido');
}

try {

    /*
     * Transação para proteger o envio.
     */

    $pdo->beginTransaction();

    /*
     * Busca o pet e seu tutor.
     */

    $stmt = $pdo->prepare("
        SELECT
            p.id AS pet_id,
            p.cliente_id,
            p.nome AS nome_pet,
            p.especie,
            c.nome AS nome_tutor,
            c.telefone
        FROM pets p
        INNER JOIN clientes c
            ON c.id = p.cliente_id
        WHERE p.id = :pet_id
        FOR UPDATE
    ");

    $stmt->execute([
        ':pet_id' => $petId
    ]);

    $cadastro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cadastro) {

        $pdo->rollBack();

        redirecionarFinanceiro('nao_encontrado');
    }

    /*
     * Verifica se já existe solicitação
     * pendente para o mesmo pet.
     */

    $stmt = $pdo->prepare("
        SELECT id
        FROM solicitacoes_chatbot
        WHERE pet_id = :pet_id
          AND status IN (
              'Nova',
              'Aguardando aprovação'
          )
        LIMIT 1
    ");

    $stmt->execute([
        ':pet_id' => $petId
    ]);

    $solicitacaoExistente = $stmt->fetch();

    if ($solicitacaoExistente) {

        $pdo->rollBack();

        redirecionarFinanceiro('duplicado');
    }

    /*
     * Registra a solicitação.
     *
     * O serviço fica em branco.
     * O financeiro irá defini-lo depois.
     */

    $mensagem =
        'Encaminhamento realizado pelo responsável '
        . 'no sistema Aurevitta - Tutores e Pets. '
        . 'Aguardando contato do Financeiro para '
        . 'definir serviço, valor, data e horário.';

    $stmt = $pdo->prepare("
        INSERT INTO solicitacoes_chatbot (
            nome_tutor,
            telefone,
            nome_pet,
            especie,
            servico_interesse,
            mensagem,
            cliente_id,
            pet_id,
            status,
            data_solicitacao,
            data_desejada,
            periodo
        ) VALUES (
            :nome_tutor,
            :telefone,
            :nome_pet,
            :especie,
            :servico_interesse,
            :mensagem,
            :cliente_id,
            :pet_id,
            'Nova',
            NOW(),
            NULL,
            NULL
        )
    ");

    $stmt->execute([

        ':nome_tutor' => $cadastro['nome_tutor'],

        ':telefone' => $cadastro['telefone'],

        ':nome_pet' => $cadastro['nome_pet'],

        ':especie' => $cadastro['especie'],

        ':servico_interesse' => '',

        ':mensagem' => $mensagem,

        ':cliente_id' => $cadastro['cliente_id'],

        ':pet_id' => $cadastro['pet_id']

    ]);

    /*
     * Confirma a operação.
     */

    $pdo->commit();

    redirecionarFinanceiro('enviado');

} catch (Throwable $erro) {

    /*
     * Desfaz a operação em caso de falha.
     */

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Aurevitta - erro ao enviar ao Financeiro: ' .
        $erro->getMessage()
    );

    redirecionarFinanceiro('erro');
}
