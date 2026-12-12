<?php

/* =====================================================
   AUREVITTA - API DE INTEGRAÇÃO
   Administrativo + Financeiro
===================================================== */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

/* =====================================================
   RESPOSTA JSON
===================================================== */

function responder($status, $dados) {

    http_response_code($status);

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/* =====================================================
   MÉTODOS HTTP
===================================================== */

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'OPTIONS') {

    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

    header(
        'Access-Control-Allow-Headers: Content-Type, X-API-Key, Authorization'
    );

    http_response_code(204);

    exit;
}

if (!in_array($metodo, ['GET', 'POST'], true)) {

    header('Allow: GET, POST, OPTIONS');

    responder(405, [
        'sucesso' => false,
        'erro' => 'Método não permitido.'
    ]);
}

/* =====================================================
   AUTENTICAÇÃO
===================================================== */

$chaveConfigurada = getenv('AUREVITTA_API_KEY');

$cabecalhos = function_exists('getallheaders')
    ? getallheaders()
    : [];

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

    if (preg_match(
        '/^Bearer\s+(.+)$/i',
        $autorizacao,
        $matches
    )) {

        $chaveRecebida = trim($matches[1]);
    }
}

if (
    !$chaveConfigurada ||
    !$chaveRecebida ||
    !hash_equals($chaveConfigurada, $chaveRecebida)
) {

    responder(401, [
        'sucesso' => false,
        'erro' => 'Acesso não autorizado.'
    ]);
}

/* =====================================================
   FUNÇÕES AUXILIARES
===================================================== */

function validarData($data) {

    if ($data === null || $data === '') {

        return true;
    }

    if (!is_string($data)) {

        return false;
    }

    $objeto = DateTime::createFromFormat(
        '!Y-m-d',
        $data
    );

    return $objeto &&
        $objeto->format('Y-m-d') === $data;
}

function textoApi($valor) {

    return is_string($valor)
        ? trim($valor)
        : '';
}

function idApi($valor) {

    if (!is_int($valor) && !is_string($valor)) {

        return 0;
    }

    $id = filter_var(
        $valor,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

    return $id === false ? 0 : $id;
}

/* =====================================================
   REGISTRAR PAGAMENTO
===================================================== */

function registrarPagamentoApi($pdo, $entrada) {

    $pagamentoId = idApi(
        $entrada['pagamento_id'] ?? 0
    );

    $formaPagamento = textoApi(
        $entrada['forma_pagamento'] ?? ''
    );

    $formasPermitidas = [

        'Pix',

        'Dinheiro',

        'Cartão de crédito',

        'Cartão de débito',

        'Transferência bancária'

    ];

    if (!$pagamentoId) {

        responder(400, [
            'sucesso' => false,
            'erro' => 'Pagamento inválido.'
        ]);
    }

    if (!in_array(
        $formaPagamento,
        $formasPermitidas,
        true
    )) {

        responder(400, [
            'sucesso' => false,
            'erro' => 'Forma de pagamento inválida.'
        ]);
    }

    try {

        $pdo->beginTransaction();

        /* Identificar atendimento vinculado */

        $stmt = $pdo->prepare("
            SELECT atendimento_id
            FROM pagamentos
            WHERE id = :id
        ");

        $stmt->execute([
            ':id' => $pagamentoId
        ]);

        $vinculo = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$vinculo) {

            $pdo->rollBack();

            responder(404, [
                'sucesso' => false,
                'erro' => 'Pagamento não encontrado.'
            ]);
        }

        /* Bloquear atendimento durante a operação */

        $stmt = $pdo->prepare("
            SELECT
                id,
                status
            FROM atendimentos
            WHERE id = :id
            FOR UPDATE
        ");

        $stmt->execute([
            ':id' => $vinculo['atendimento_id']
        ]);

        $atendimento = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (
            !$atendimento ||
            !in_array(
                strtolower(trim($atendimento['status'])),
                ['agendado', 'realizado'],
                true
            )
        ) {

            $pdo->rollBack();

            responder(409, [
                'sucesso' => false,
                'erro' =>
                    'Atendimento indisponível para recebimento.'
            ]);
        }

        /* Bloquear pagamento durante a operação */

        $stmt = $pdo->prepare("
            SELECT
                id,
                atendimento_id,
                valor,
                status
            FROM pagamentos
            WHERE id = :id
            FOR UPDATE
        ");

        $stmt->execute([
            ':id' => $pagamentoId
        ]);

        $pagamento = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (
            !$pagamento ||
            (int)$pagamento['atendimento_id'] !==
            (int)$atendimento['id']
        ) {

            $pdo->rollBack();

            responder(409, [
                'sucesso' => false,
                'erro' => 'Vínculo financeiro inválido.'
            ]);
        }

        /* Impedir recebimento duplicado */

        if (
            strtolower(trim($pagamento['status']))
            !== 'pendente'
        ) {

            $pdo->rollBack();

            responder(409, [
                'sucesso' => false,
                'erro' =>
                    'Somente pagamentos pendentes podem ser recebidos.'
            ]);
        }

        if ((float)$pagamento['valor'] <= 0) {

            $pdo->rollBack();

            responder(400, [
                'sucesso' => false,
                'erro' => 'O pagamento não possui valor válido.'
            ]);
        }

        /* Confirmar recebimento */

        $stmt = $pdo->prepare("
            UPDATE pagamentos
            SET
                status = 'Pago',
                forma_pagamento = :forma,
                data_pagamento = NOW()
            WHERE id = :id
              AND status = 'Pendente'
        ");

        $stmt->execute([

            ':forma' => $formaPagamento,

            ':id' => $pagamentoId

        ]);

        if ($stmt->rowCount() !== 1) {

            $pdo->rollBack();

            responder(409, [
                'sucesso' => false,
                'erro' =>
                    'Não foi possível confirmar o recebimento.'
            ]);
        }

        /* Consultar registro atualizado */

        $stmt = $pdo->prepare("
            SELECT
                id,
                atendimento_id,
                valor,
                forma_pagamento,
                status,
                data_pagamento
            FROM pagamentos
            WHERE id = :id
        ");

        $stmt->execute([
            ':id' => $pagamentoId
        ]);

        $pagamentoAtualizado = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        $pdo->commit();

        responder(200, [

            'sucesso' => true,

            'mensagem' =>
                'Pagamento registrado com sucesso.',

            'dados' => $pagamentoAtualizado

        ]);

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {

            $pdo->rollBack();
        }

        error_log(
            'Erro ao registrar pagamento Aurevitta: '
            . $e->getMessage()
        );

        responder(500, [
            'sucesso' => false,
            'erro' =>
                'Não foi possível registrar o pagamento.'
        ]);
    }
}

/* =====================================================
   VALIDAÇÃO DOS PARÂMETROS
===================================================== */

$recurso = $_GET['recurso'] ?? 'resumo';

if (!is_string($recurso)) {

    responder(400, [
        'sucesso' => false,
        'erro' => 'Recurso inválido.'
    ]);
}

$dataInicio = $_GET['data_inicio'] ?? null;

$dataFim = $_GET['data_fim'] ?? null;

if (
    !validarData($dataInicio) ||
    !validarData($dataFim)
) {

    responder(400, [
        'sucesso' => false,
        'erro' => 'Data inválida. Use AAAA-MM-DD.'
    ]);
}

if (
    $dataInicio &&
    $dataFim &&
    $dataInicio > $dataFim
) {

    responder(400, [
        'sucesso' => false,
        'erro' => 'Período inválido.'
    ]);
}

/* =====================================================
   CONEXÃO COM BANCO DE DADOS
===================================================== */

try {

    require_once __DIR__ . '/conexao.php';

    /* =================================================
       POST - OPERAÇÕES DE ESCRITA
    ================================================= */

    if ($metodo === 'POST') {

        if (!in_array(
            $recurso,
            [
                'solicitacoes',
                'pagamentos'
            ],
            true
        )) {

            responder(405, [
                'sucesso' => false,
                'erro' =>
                    'Operação de escrita não permitida.'
            ]);
        }

        $conteudo = file_get_contents(
            'php://input',
            false,
            null,
            0,
            16385
        );

        if (
            $conteudo === false ||
            strlen($conteudo) > 16384
        ) {

            responder(413, [
                'sucesso' => false,
                'erro' =>
                    'Conteúdo inválido ou muito grande.'
            ]);
        }

        $entrada = json_decode(
            $conteudo,
            true
        );

        if (!is_array($entrada)) {

            responder(400, [
                'sucesso' => false,
                'erro' => 'JSON inválido.'
            ]);
        }

        $acao = textoApi(
            $entrada['acao'] ?? ''
        );

        /* =============================================
           OPERAÇÕES FINANCEIRAS
        ============================================= */

        if ($recurso === 'pagamentos') {

            if ($acao === 'registrar_pagamento') {

                registrarPagamentoApi(
                    $pdo,
                    $entrada
                );
            }

            responder(400, [
                'sucesso' => false,
                'erro' => 'Ação financeira inválida.'
            ]);
        }

        /* =============================================
           GERENCIAMENTO DE SOLICITAÇÕES
        ============================================= */

        if (in_array(
            $acao,
            [
                'aprovar',
                'recusar',
                'cancelar',
                'editar_atendimento'
            ],
            true
        )) {

            $arquivo = __DIR__ .
                '/aprovar_solicitacao.php';

            if (!is_file($arquivo)) {

                responder(503, [
                    'sucesso' => false,
                    'erro' =>
                        'Módulo de gerenciamento indisponível.'
                ]);
            }

            if (!defined('AUREVITTA_API_INTERNA')) {

                define(
                    'AUREVITTA_API_INTERNA',
                    true
                );
            }

            require_once $arquivo;

            gerenciarSolicitacao(
                $pdo,
                $entrada
            );

            exit;
        }

        /* =============================================
           VALIDAR CRIAÇÃO DE SOLICITAÇÃO
        ============================================= */

        if ($acao !== 'criar') {

            responder(400, [
                'sucesso' => false,
                'erro' => 'Ação não disponível.'
            ]);
        }

        /* =============================================
           DADOS DA NOVA SOLICITAÇÃO
        ============================================= */

        $clienteId = idApi(
            $entrada['cliente_id'] ?? 0
        );

        $petId = idApi(
            $entrada['pet_id'] ?? 0
        );

        $servicoId = idApi(
            $entrada['servico_id'] ?? 0
        );

        $dataDesejada = textoApi(
            $entrada['data_desejada'] ?? ''
        );

        $periodo = textoApi(
            $entrada['periodo'] ?? ''
        );

        $mensagem = textoApi(
            $entrada['mensagem'] ?? ''
        );

        if (
            !$clienteId ||
            !$petId ||
            !$servicoId
        ) {

            responder(400, [
                'sucesso' => false,
                'erro' =>
                    'Selecione o tutor, o pet e o serviço.'
            ]);
        }

        if (!validarData($dataDesejada)) {

            responder(400, [
                'sucesso' => false,
                'erro' => 'Data desejada inválida.'
            ]);
        }

        $hoje = new DateTimeImmutable(
            'today',
            new DateTimeZone(
                'America/Sao_Paulo'
            )
        );

        if (
            $dataDesejada !== '' &&
            $dataDesejada < $hoje->format('Y-m-d')
        ) {

            responder(400, [
                'sucesso' => false,
                'erro' =>
                    'A data desejada não pode estar no passado.'
            ]);
        }

        if (!in_array(
            $periodo,
            [
                '',
                'Manhã',
                'Tarde',
                'Noite'
            ],
            true
        )) {

            responder(400, [
                'sucesso' => false,
                'erro' => 'Período inválido.'
            ]);
        }

        if (strlen($mensagem) > 1000) {

            responder(400, [
                'sucesso' => false,
                'erro' => 'Observações muito extensas.'
            ]);
        }

        /* =============================================
           BUSCAR TUTOR
        ============================================= */

        $stmt = $pdo->prepare("
            SELECT
                id,
                nome,
                telefone
            FROM clientes
            WHERE id = :id
            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $clienteId
        ]);

        $cliente = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$cliente) {

            responder(404, [
                'sucesso' => false,
                'erro' => 'Tutor não encontrado.'
            ]);
        }

        /* =============================================
           BUSCAR PET E VALIDAR VÍNCULO
        ============================================= */

        $stmt = $pdo->prepare("
            SELECT
                id,
                cliente_id,
                nome,
                especie
            FROM pets
            WHERE id = :pet_id
              AND cliente_id = :cliente_id
            LIMIT 1
        ");

        $stmt->execute([

            ':pet_id' => $petId,

            ':cliente_id' => $clienteId

        ]);

        $pet = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$pet) {

            responder(404, [
                'sucesso' => false,
                'erro' =>
                    'Pet não encontrado ou não vinculado ao tutor.'
            ]);
        }

        /* =============================================
           BUSCAR SERVIÇO
        ============================================= */

        $stmt = $pdo->prepare("
            SELECT
                id,
                nome,
                valor
            FROM servicos
            WHERE id = :id
              AND ativo = 1
            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $servicoId
        ]);

        $servico = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$servico) {

            responder(404, [
                'sucesso' => false,
                'erro' => 'Serviço indisponível.'
            ]);
        }

        /* =============================================
           REGISTRAR SOLICITAÇÃO
        ============================================= */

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

                :data_desejada,

                :periodo

            )
        ");

        $stmt->execute([

            ':nome_tutor' =>
                $cliente['nome'],

            ':telefone' =>
                $cliente['telefone'] ?? '',

            ':nome_pet' =>
                $pet['nome'],

            ':especie' =>
                $pet['especie'],

            ':servico_interesse' =>
                $servico['nome'],

            ':mensagem' =>
                $mensagem ?: null,

            ':cliente_id' =>
                $clienteId,

            ':pet_id' =>
                $petId,

            ':data_desejada' =>
                $dataDesejada ?: null,

            ':periodo' =>
                $periodo ?: null

        ]);

        $solicitacaoId = (int)
            $pdo->lastInsertId();

        responder(201, [

            'sucesso' => true,

            'mensagem' =>
                'Solicitação registrada com sucesso.',

            'dados' => [

                'id' => $solicitacaoId,

                'cliente_id' => $clienteId,

                'pet_id' => $petId,

                'servico' => $servico['nome'],

                'status' => 'Nova'

            ]

        ]);
    }

    /* =================================================
       GET - CONSULTA DE DADOS
    ================================================= */

    $resposta = [

        'sucesso' => true,

        'sistema' =>
            'Aurevitta Clientes e Pets',

        'recurso' => $recurso,

        'gerado_em' => date('c')

    ];

    switch ($recurso) {

        /* =============================================
           RESUMO GERAL
        ============================================= */

        case 'resumo':

            $resposta['clientes'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM clientes
                ")->fetchColumn();

            $resposta['pets'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM pets
                ")->fetchColumn();

            $resposta['atendimentos'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM atendimentos
                ")->fetchColumn();

            $resposta['servicos_ativos'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM servicos
                    WHERE ativo = 1
                ")->fetchColumn();

            $resposta['solicitacoes'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM solicitacoes_chatbot
                ")->fetchColumn();

            /* Faturamento realizado */

            $resposta['faturamento_realizado'] = (float)
                $pdo->query("
                    SELECT COALESCE(SUM(valor), 0)
                    FROM atendimentos
                    WHERE status = 'Realizado'
                ")->fetchColumn();

            /* Total recebido */

            $resposta['total_recebido'] = (float)
                $pdo->query("
                    SELECT COALESCE(SUM(valor), 0)
                    FROM pagamentos
                    WHERE status = 'Pago'
                ")->fetchColumn();

            /* Total pendente */

            $resposta['total_pendente'] = (float)
                $pdo->query("
                    SELECT COALESCE(SUM(valor), 0)
                    FROM pagamentos
                    WHERE status = 'Pendente'
                ")->fetchColumn();

            /* Faturamento previsto */

            $resposta['faturamento_previsto'] =

                $resposta['total_recebido'] +

                $resposta['total_pendente'];

            /* Quantidade de pagamentos */

            $resposta['pagamentos_realizados'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM pagamentos
                    WHERE status = 'Pago'
                ")->fetchColumn();

            $resposta['pagamentos_pendentes'] = (int)
                $pdo->query("
                    SELECT COUNT(*)
                    FROM pagamentos
                    WHERE status = 'Pendente'
                ")->fetchColumn();

            /* Atendimentos por situação */

            $stmt = $pdo->query("
                SELECT
                    status,
                    COUNT(*) AS total
                FROM atendimentos
                GROUP BY status
            ");

            $resposta['atendimentos_por_status'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            /* Solicitações por situação */

            $stmt = $pdo->query("
                SELECT
                    status,
                    COUNT(*) AS total
                FROM solicitacoes_chatbot
                GROUP BY status
            ");

            $resposta['solicitacoes_por_status'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            /* Pagamentos por situação */

            $stmt = $pdo->query("
                SELECT
                    status,
                    COUNT(*) AS total,
                    COALESCE(SUM(valor), 0) AS valor
                FROM pagamentos
                GROUP BY status
            ");

            $resposta['pagamentos_por_status'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            break;

        /* =============================================
           CLIENTES
        ============================================= */

        case 'clientes':

            $stmt = $pdo->query("
                SELECT
                    id,
                    nome,
                    telefone,
                    data_cadastro
                FROM clientes
                ORDER BY id DESC
                LIMIT 500
            ");

            $resposta['dados'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            break;

        /* =============================================
           PETS
        ============================================= */

        case 'pets':

            $stmt = $pdo->query("
                SELECT
                    id,
                    cliente_id,
                    nome,
                    especie,
                    raca,
                    sexo,
                    data_nascimento,
                    peso
                FROM pets
                ORDER BY id DESC
                LIMIT 500
            ");

            $resposta['dados'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            break;

        /* =============================================
           SERVIÇOS
        ============================================= */

        case 'servicos':

            $stmt = $pdo->query("
                SELECT
                    id,
                    nome,
                    descricao,
                    valor,
                    ativo
                FROM servicos
                WHERE ativo = 1
                ORDER BY nome
            ");

            $resposta['dados'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            break;

        /* =============================================
           ATENDIMENTOS
        ============================================= */

        case 'atendimentos':

            $sql = "
                SELECT

                    a.id,

                    a.cliente_id,

                    a.pet_id,

                    a.servico_id,

                    c.nome AS tutor,

                    pet.nome AS pet,

                    pet.especie,

                    s.nome AS servico,

                    a.data_atendimento,

                    a.valor,

                    a.status,

                    a.observacoes

                FROM atendimentos a

                LEFT JOIN clientes c
                    ON c.id = a.cliente_id

                LEFT JOIN pets pet
                    ON pet.id = a.pet_id

                LEFT JOIN servicos s
                    ON s.id = a.servico_id

                WHERE 1=1
            ";

            $params = [];

            if ($dataInicio) {

                $sql .= "
                    AND a.data_atendimento >= :inicio
                ";

                $params[':inicio'] =
                    $dataInicio;
            }

            if ($dataFim) {

                $sql .= "
                    AND a.data_atendimento <
                    DATE_ADD(:fim, INTERVAL 1 DAY)
                ";

                $params[':fim'] =
                    $dataFim;
            }

            $sql .= "
                ORDER BY
                    a.data_atendimento DESC,
                    a.id DESC
                LIMIT 500
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute($params);

            $resposta['dados'] =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            break;

        /* =============================================
           PAGAMENTOS
        ============================================= */

        case 'pagamentos':

            $sql = "
                SELECT

                    p.id,

                    p.atendimento_id,

                    p.valor,

                    p.forma_pagamento,

                    p.status,

                    p.data_pagamento,

                    a.data_atendimento,

                    a.status AS status_atendimento,

                    a.cliente_id,

                    a.pet_id,

                    a.servico_id,

                    c.nome AS tutor,

                    pet.nome AS pet,

                    pet.especie,

                    s.nome AS servico

                FROM pagamentos p

                LEFT JOIN atendimentos a
                    ON a.id = p.atendimento_id

                LEFT JOIN clientes c
                    ON c.id = a.cliente_id

                LEFT JOIN pets pet
                    ON pet.id = a.pet_id

                LEFT JOIN servicos s
                    ON s.id = a.servico_id

                WHERE 1=1
            ";

            $params = [];

            if ($dataInicio) {

                $sql .= "
                    AND p.data_pagamento >= :inicio
                ";

                $params[':inicio'] =
                    $dataInicio;
            }

            if ($dataFim) {

                $sql .= "
                    AND p.data_pagamento <
                    DATE_ADD(:fim, INTERVAL 1 DAY)
                ";

                $params[':fim'] =
                    $dataFim;
            }

            /* Pendentes primeiro */

            $sql .= "
                ORDER BY

                    CASE
                        WHEN p.status = 'Pendente'
                        THEN 0
                        ELSE 1
                    END ASC,

                    CASE
                        WHEN p.status = 'Pendente'
                        THEN a.data_atendimento
                    END ASC,

                    p.data_pagamento DESC,

                    p.id DESC
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute($params);

            $pagamentos = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            /* =========================================
               SEPARAR PAGAMENTOS E HISTÓRICO
            ========================================= */

            $pendentes = [];

            $historico = [];

            $totalRecebido = 0;

            $totalPendente = 0;

            $totalCancelado = 0;

            $qtdPagos = 0;

            $qtdPendentes = 0;

            $qtdCancelados = 0;

            foreach ($pagamentos as $pagamento) {

                $status = strtolower(
                    trim($pagamento['status'] ?? '')
                );

                $valor = (float)(
                    $pagamento['valor'] ?? 0
                );

                if ($status === 'pendente') {

                    $pendentes[] = $pagamento;

                    $totalPendente += $valor;

                    $qtdPendentes++;

                } else {

                    $historico[] = $pagamento;

                    if ($status === 'pago') {

                        $totalRecebido += $valor;

                        $qtdPagos++;

                    } elseif ($status === 'cancelado') {

                        $totalCancelado += $valor;

                        $qtdCancelados++;
                    }
                }
            }

            /* =========================================
               INDICADORES FINANCEIROS
            ========================================= */

            $faturamentoPrevisto =

                $totalRecebido +

                $totalPendente;

            $taxaRecebimento =

                $faturamentoPrevisto > 0

                ? round(
                    (
                        $totalRecebido /
                        $faturamentoPrevisto
                    ) * 100,
                    2
                )

                : 0;

            /* Compatibilidade com o FunilPro */

            $resposta['dados'] =
                $pagamentos;

            $resposta['pendentes'] =
                $pendentes;

            $resposta['historico'] =
                $historico;

            $resposta['total_pagamentos'] =
                count($pagamentos);

            $resposta['indicadores'] = [

                'faturamento_previsto' =>
                    round($faturamentoPrevisto, 2),

                'total_recebido' =>
                    round($totalRecebido, 2),

                'total_pendente' =>
                    round($totalPendente, 2),

                'total_cancelado' =>
                    round($totalCancelado, 2),

                'quantidade_pagos' =>
                    $qtdPagos,

                'quantidade_pendentes' =>
                    $qtdPendentes,

                'quantidade_cancelados' =>
                    $qtdCancelados,

                'taxa_recebimento' =>
                    $taxaRecebimento

            ];

            break;

        /* =============================================
           SOLICITAÇÕES E FILA DE ESPERA
        ============================================= */

        case 'solicitacoes':

            $sql = "
                SELECT

                    sc.id,

                    sc.nome_tutor,

                    sc.telefone,

                    sc.nome_pet,

                    sc.especie,

                    sc.servico_interesse,

                    sc.mensagem,

                    sc.status,

                    sc.data_solicitacao,

                    sc.data_desejada,

                    sc.periodo,

                    sc.cliente_id,

                    sc.pet_id,

                    c.nome AS tutor_cadastrado,

                    p.nome AS pet_cadastrado,

                    CASE

                        WHEN sc.status IN (

                            'Nova',

                            'Aguardando aprovação'

                        )

                        THEN 1

                        ELSE 0

                    END AS aguardando_atendimento

                FROM solicitacoes_chatbot sc

                LEFT JOIN clientes c
                    ON c.id = sc.cliente_id

                LEFT JOIN pets p
                    ON p.id = sc.pet_id
                    AND p.cliente_id = sc.cliente_id

                WHERE 1=1
            ";

            $params = [];

            if ($dataInicio) {

                $sql .= "
                    AND sc.data_solicitacao >= :inicio
                ";

                $params[':inicio'] =
                    $dataInicio;
            }

            if ($dataFim) {

                $sql .= "
                    AND sc.data_solicitacao <
                    DATE_ADD(:fim, INTERVAL 1 DAY)
                ";

                $params[':fim'] =
                    $dataFim;
            }

            /* =========================================
               PENDENTES PRIMEIRO
               MAIS ANTIGAS NO TOPO DA FILA
               HISTÓRICO MAIS RECENTE DEPOIS
            ========================================= */

            $sql .= "
                ORDER BY

                    CASE

                        WHEN sc.status IN (

                            'Nova',

                            'Aguardando aprovação'

                        )

                        THEN 0

                        ELSE 1

                    END ASC,

                    CASE

                        WHEN sc.status IN (

                            'Nova',

                            'Aguardando aprovação'

                        )

                        THEN sc.data_solicitacao

                    END ASC,

                    CASE

                        WHEN sc.status IN (

                            'Nova',

                            'Aguardando aprovação'

                        )

                        THEN sc.id

                    END ASC,

                    sc.data_solicitacao DESC,

                    sc.id DESC

                LIMIT 500
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute($params);

            $solicitacoes = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $filaEspera = [];

            $historico = [];

            foreach ($solicitacoes as $solicitacao) {

                if (in_array(
                    $solicitacao['status'],
                    [
                        'Nova',
                        'Aguardando aprovação'
                    ],
                    true
                )) {

                    $filaEspera[] =
                        $solicitacao;

                } else {

                    $historico[] =
                        $solicitacao;
                }
            }

            /* Compatibilidade com o FunilPro */

            $resposta['dados'] =
                $solicitacoes;

            $resposta['fila_espera'] =
                $filaEspera;

            $resposta['historico'] =
                $historico;

            $resposta['total_solicitacoes'] =
                count($solicitacoes);

            $resposta['total_pendentes'] =
                count($filaEspera);

            $resposta['total_historico'] =
                count($historico);

            $resposta['limite_registros'] = 500;

            break;

        /* =============================================
           RECURSO NÃO ENCONTRADO
        ============================================= */

        default:

            responder(404, [
                'sucesso' => false,
                'erro' => 'Recurso não encontrado.'
            ]);
    }

    /* =================================================
       RETORNAR DADOS
    ================================================= */

    responder(200, $resposta);

} catch (Throwable $e) {

    if (
        isset($pdo) &&
        $pdo instanceof PDO &&
        $pdo->inTransaction()
    ) {

        $pdo->rollBack();
    }

    error_log(
        'Erro na API Aurevitta: ' .
        $e->getMessage()
    );

    responder(500, [
        'sucesso' => false,
        'erro' =>
            'Erro interno ao processar a operação.'
    ]);
}
