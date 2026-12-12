
<?php

header('Content-Type: application/json; charset=utf-8');
// Autoriza apenas os domínios conhecidos do site institucional.
$origensPermitidas = [
    'https://aurevitta-clinica.netlify.app',
    'https://dev.funilpro.com.br'
];

$origem = $_SERVER['HTTP_ORIGIN'] ?? '';
header('Vary: Origin');

if (in_array($origem, $origensPermitidas, true)) {
    header('Access-Control-Allow-Origin: ' . $origem);
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido.'
    ]);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);

if (!is_array($dados)) {
    $dados = $_POST;
}

$nomeTutor = trim($dados['nome_tutor'] ?? '');
$telefone = trim($dados['telefone'] ?? '');
$nomePet = trim($dados['nome_pet'] ?? '');
$especie = trim($dados['especie'] ?? '');
$servico = trim($dados['servico_interesse'] ?? '');
$dataDesejada = trim($dados['data_desejada'] ?? '');
$periodo = trim($dados['periodo'] ?? '');
$mensagem = trim($dados['mensagem'] ?? '');

if ($nomeTutor === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Informe o nome do tutor.'
    ]);
    exit;
}

if ($dataDesejada !== '') {
    $data = DateTime::createFromFormat('!Y-m-d', $dataDesejada);

    if (!$data || $data->format('Y-m-d') !== $dataDesejada) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Data desejada inválida.'
        ]);
        exit;
    }
}

try {
    $sql = "INSERT INTO solicitacoes_chatbot
        (nome_tutor, telefone, nome_pet, especie,
         servico_interesse, mensagem, data_desejada,
         periodo, status)
        VALUES
        (:nome_tutor, :telefone, :nome_pet, :especie,
         :servico, :mensagem, :data_desejada,
         :periodo, 'Nova')";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':nome_tutor' => $nomeTutor,
        ':telefone' => $telefone ?: null,
        ':nome_pet' => $nomePet ?: null,
        ':especie' => $especie ?: null,
        ':servico' => $servico ?: null,
        ':mensagem' => $mensagem ?: null,
        ':data_desejada' => $dataDesejada ?: null,
        ':periodo' => $periodo ?: null
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Solicitação registrada com sucesso!',
        'id' => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    error_log('Erro ao registrar solicitação: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Não foi possível registrar a solicitação.'
    ]);
}
