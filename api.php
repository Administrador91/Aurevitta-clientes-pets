
<?php
/**
 * AUREVITTA - API de integração
 * Somente leitura: GET e OPTIONS
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function responder($status, $dados) {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Permite preflight, sem liberar acesso público por CORS.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-Key, Authorization');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, OPTIONS');
    responder(405, ['sucesso' => false, 'erro' => 'Método não permitido.']);
}

// Autenticação por chave armazenada no ambiente do servidor.
$chaveConfigurada = getenv('AUREVITTA_API_KEY');

$cabecalhos = function_exists('getallheaders') ? getallheaders() : [];

$chaveRecebida = $_SERVER['HTTP_X_API_KEY'] ?? '';

if (!$chaveRecebida) {
    foreach ($cabecalhos as $nome => $valor) {
        if (strtolower($nome) === 'x-api-key') {
            $chaveRecebida = $valor;
            break;
        }
    }
}

if (!$chaveRecebida) {
    $autorizacao = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if (preg_match('/^Bearer\s+(.+)$/i', $autorizacao, $matches)) {
        $chaveRecebida = trim($matches[1]);
    }
}

if (!$chaveConfigurada || !$chaveRecebida ||
    !hash_equals($chaveConfigurada, $chaveRecebida)) {
    responder(401, ['sucesso' => false, 'erro' => 'Acesso não autorizado.']);
}

// Validação opcional do período.
$dataInicio = $_GET['data_inicio'] ?? null;
$dataFim = $_GET['data_fim'] ?? null;

function validarData($data) {
    if ($data === null || $data === '') return true;

    $objeto = DateTime::createFromFormat('!Y-m-d', $data);
    return $objeto && $objeto->format('Y-m-d') === $data;
}

if (!validarData($dataInicio) || !validarData($dataFim)) {
    responder(400, ['sucesso' => false, 'erro' => 'Data inválida. Use AAAA-MM-DD.']);
}

if ($dataInicio && $dataFim && $dataInicio > $dataFim) {
    responder(400, ['sucesso' => false, 'erro' => 'Período inválido.']);
}

try {
    require_once __DIR__ . '/conexao.php';

    $recurso = $_GET['recurso'] ?? 'resumo';

    $resposta = [
        'sucesso' => true,
        'sistema' => 'Aurevitta Clientes e Pets',
        'recurso' => $recurso,
        'gerado_em' => date('c')
    ];

    switch ($recurso) {

        case 'resumo':

            $resposta['clientes'] = (int) $pdo
                ->query("SELECT COUNT(*) FROM clientes")
                ->fetchColumn();

            $resposta['pets'] = (int) $pdo
                ->query("SELECT COUNT(*) FROM pets")
                ->fetchColumn();

            $resposta['atendimentos'] = (int) $pdo
                ->query("SELECT COUNT(*) FROM atendimentos")
                ->fetchColumn();

            $stmt = $pdo->query("
                SELECT COALESCE(SUM(valor), 0)
                FROM atendimentos
                WHERE status = 'Realizado'
            ");
            $resposta['faturamento_realizado'] = (float) $stmt->fetchColumn();

            $stmt = $pdo->query("
                SELECT COALESCE(SUM(valor), 0)
                FROM pagamentos
                WHERE status = 'Pago'
            ");
            $resposta['total_recebido'] = (float) $stmt->fetchColumn();

            $stmt = $pdo->query("
                SELECT especie, COUNT(*) AS quantidade
                FROM pets
                GROUP BY especie
                ORDER BY quantidade DESC
            ");
            $resposta['pets_por_especie'] = $stmt->fetchAll();

            $stmt = $pdo->query("
                SELECT status, COUNT(*) AS quantidade
                FROM solicitacoes_chatbot
                GROUP BY status
            ");
            $resposta['solicitacoes_por_status'] = $stmt->fetchAll();

            break;

        case 'clientes':

            $stmt = $pdo->query("
                SELECT id, nome, data_cadastro
                FROM clientes
                ORDER BY id DESC
                LIMIT 500
            ");
            $resposta['dados'] = $stmt->fetchAll();

            break;

        case 'pets':

            $stmt = $pdo->query("
                SELECT id, cliente_id, nome, especie, raca,
                       sexo, data_nascimento, peso
                FROM pets
                ORDER BY id DESC
                LIMIT 500
            ");
            $resposta['dados'] = $stmt->fetchAll();

            break;

        case 'servicos':

            $stmt = $pdo->query("
                SELECT id, nome, descricao, valor, ativo
                FROM servicos
                WHERE ativo = 1
                ORDER BY nome
            ");
            $resposta['dados'] = $stmt->fetchAll();

            break;

        case 'atendimentos':

            $sql = "
                SELECT a.id, a.cliente_id, a.pet_id,
                       a.servico_id, s.nome AS servico,
                       a.data_atendimento, a.valor,
                       a.status, a.observacoes
                FROM atendimentos a
                LEFT JOIN servicos s ON s.id = a.servico_id
                WHERE 1=1
            ";

            $params = [];

            if ($dataInicio) {
                $sql .= " AND a.data_atendimento >= :inicio";
                $params[':inicio'] = $dataInicio;
            }

            if ($dataFim) {
                $sql .= " AND a.data_atendimento < DATE_ADD(:fim, INTERVAL 1 DAY)";
                $params[':fim'] = $dataFim;
            }

            $sql .= " ORDER BY a.data_atendimento DESC LIMIT 500";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $resposta['dados'] = $stmt->fetchAll();

            break;

        case 'pagamentos':

            $sql = "
                SELECT p.id, p.atendimento_id, p.valor,
                       p.forma_pagamento, p.status, p.data_pagamento
                FROM pagamentos p
                WHERE 1=1
            ";

            $params = [];

            if ($dataInicio) {
                $sql .= " AND p.data_pagamento >= :inicio";
                $params[':inicio'] = $dataInicio;
            }

            if ($dataFim) {
                $sql .= " AND p.data_pagamento < DATE_ADD(:fim, INTERVAL 1 DAY)";
                $params[':fim'] = $dataFim;
            }

            $sql .= " ORDER BY p.data_pagamento DESC LIMIT 500";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $resposta['dados'] = $stmt->fetchAll();

            break;

        case 'solicitacoes':

            $sql = "
                SELECT id, nome_pet, especie, servico_interesse,
                       status, data_solicitacao, data_desejada,
                       periodo, cliente_id, pet_id
                FROM solicitacoes_chatbot
                WHERE 1=1
            ";

            $params = [];

            if ($dataInicio) {
                $sql .= " AND data_solicitacao >= :inicio";
                $params[':inicio'] = $dataInicio;
            }

            if ($dataFim) {
                $sql .= " AND data_solicitacao < DATE_ADD(:fim, INTERVAL 1 DAY)";
                $params[':fim'] = $dataFim;
            }

            $sql .= " ORDER BY data_solicitacao DESC LIMIT 500";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $resposta['dados'] = $stmt->fetchAll();

            break;

        default:
            responder(404, [
                'sucesso' => false,
                'erro' => 'Recurso não encontrado.'
            ]);
    }

    responder(200, $resposta);

} catch (Throwable $e) {
    error_log('Erro na API Aurevitta: ' . $e->getMessage());

    responder(500, [
        'sucesso' => false,
        'erro' => 'Erro interno ao consultar os dados.'
    ]);
}
