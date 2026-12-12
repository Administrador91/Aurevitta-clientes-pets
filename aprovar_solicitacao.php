
<?php

/* =====================================================
   AUREVITTA - GERENCIAMENTO DE SOLICITAÇÕES
   Integração entre Administrativo e Financeiro
===================================================== */

if (!defined('AUREVITTA_API_INTERNA')) {
    http_response_code(403);
    exit('Acesso não autorizado.');
}

function gerenciarSolicitacao(PDO $pdo, array $entrada) {

    $acao = textoApi($entrada['acao'] ?? '');

    $solicitacaoId = idApi(
        $entrada['solicitacao_id'] ?? 0
    );

    if (!$solicitacaoId) {
        responder(400, [
            'sucesso' => false,
            'erro' => 'Solicitação inválida.'
        ]);
    }

    $acoesPermitidas = [
        'aprovar',
        'recusar',
        'cancelar'
    ];

    if (!in_array($acao, $acoesPermitidas, true)) {
        responder(400, [
            'sucesso' => false,
            'erro' => 'Ação inválida.'
        ]);
    }

    try {

        $pdo->beginTransaction();

        /* =============================================
           BUSCAR SOLICITAÇÃO
        ============================================= */

        $stmt = $pdo->prepare("
            SELECT *
            FROM solicitacoes_chatbot
            WHERE id = :id
            FOR UPDATE
        ");

        $stmt->execute([
            ':id' => $solicitacaoId
        ]);

        $solicitacao = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$solicitacao) {
            throw new DomainException(
                'Solicitação não encontrada.'
            );
        }

        $statusPermitidos = [
            'Nova',
            'Aguardando aprovação'
        ];

        if (!in_array(
            $solicitacao['status'],
            $statusPermitidos,
            true
        )) {
            throw new DomainException(
                'Esta solicitação já foi processada.'
            );
        }

        /* =============================================
           RECUSAR OU CANCELAR SOLICITAÇÃO
        ============================================= */

        if (in_array(
            $acao,
            ['recusar', 'cancelar'],
            true
        )) {

            $motivo = textoApi(
                $entrada['motivo'] ?? ''
            );

            if (strlen($motivo) > 500) {
                throw new DomainException(
                    'Motivo muito extenso.'
                );
            }

            $mensagemOriginal = trim(
                (string)($solicitacao['mensagem'] ?? '')
            );

            $registro = $acao === 'cancelar'
                ? 'Cancelamento por desistência'
                : 'Solicitação recusada pela equipe';

            if ($motivo !== '') {
                $registro .= ': ' . $motivo;
            }

            $novaMensagem = $mensagemOriginal !== ''
                ? $mensagemOriginal . "\n" . $registro
                : $registro;

            $stmt = $pdo->prepare("
                UPDATE solicitacoes_chatbot
                SET status = 'Recusado',
                    mensagem = :mensagem
                WHERE id = :id
            ");

            $stmt->execute([
                ':mensagem' => $novaMensagem,
                ':id' => $solicitacaoId
            ]);

            $pdo->commit();

            responder(200, [
                'sucesso' => true,
                'mensagem' => $acao === 'cancelar'
                    ? 'Solicitação cancelada com sucesso.'
                    : 'Solicitação recusada com sucesso.',
                'dados' => [
                    'id' => $solicitacaoId,
                    'status' => 'Recusado'
                ]
            ]);
        }

        /* =============================================
           RECEBER DADOS DO ATENDIMENTO
        ============================================= */

        $servicoId = idApi(
            $entrada['servico_id'] ?? 0
        );

        $data = textoApi(
            $entrada['data_atendimento'] ?? ''
        );

        $hora = textoApi(
            $entrada['hora_atendimento']
            ?? $entrada['horario']
            ?? ''
        );

        $modalidade = textoApi(
            $entrada['modalidade']
            ?? $entrada['tipo_atendimento']
            ?? 'Particular'
        );

        $nomeExame = textoApi(
            $entrada['nome_exame'] ?? ''
        );

        $observacoes = textoApi(
            $entrada['observacoes'] ?? ''
        );

        $valorEntrada = $entrada['valor']
            ?? $entrada['valor_atendimento']
            ?? '';

        if (
            !is_string($valorEntrada) &&
            !is_int($valorEntrada) &&
            !is_float($valorEntrada)
        ) {
            throw new DomainException(
                'Valor informado inválido.'
            );
        }

        $valorDigitado = str_replace(
            ',',
            '.',
            trim((string)$valorEntrada)
        );

        /* =============================================
           VALIDAR INFORMAÇÕES
        ============================================= */

        if (!$servicoId) {
            throw new DomainException(
                'Selecione o serviço.'
            );
        }

        if (!in_array(
            $modalidade,
            ['Particular', 'Petlove'],
            true
        )) {
            throw new DomainException(
                'Modalidade de atendimento inválida.'
            );
        }

        if (
            !preg_match(
                '/^\d{1,8}(\.\d{1,2})?$/',
                $valorDigitado
            ) ||
            (float)$valorDigitado <= 0
        ) {
            throw new DomainException(
                'Informe um valor maior que zero.'
            );
        }

        $valor = number_format(
            (float)$valorDigitado,
            2,
            '.',
            ''
        );

        if ($data === '' || !validarData($data)) {
            throw new DomainException(
                'Informe uma data válida.'
            );
        }

        if (!preg_match(
            '/^([01]\d|2[0-3]):[0-5]\d$/',
            $hora
        )) {
            throw new DomainException(
                'Informe um horário válido.'
            );
        }

        if (strlen($nomeExame) > 500) {
            throw new DomainException(
                'A descrição dos exames é muito extensa.'
            );
        }

        if (strlen($observacoes) > 1000) {
            throw new DomainException(
                'Observações muito extensas.'
            );
        }

        $fuso = new DateTimeZone(
            'America/Sao_Paulo'
        );

        $agendamento = new DateTimeImmutable(
            $data . ' ' . $hora . ':00',
            $fuso
        );

        $agora = new DateTimeImmutable(
            'now',
            $fuso
        );

        if ($agendamento <= $agora) {
            throw new DomainException(
                'Não é permitido agendar em data ou horário passado.'
            );
        }

        /* =============================================
           BUSCAR SERVIÇO
        ============================================= */

        $stmt = $pdo->prepare("
            SELECT id, nome, valor
            FROM servicos
            WHERE id = :id
              AND ativo = 1
            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $servicoId
        ]);

        $servico = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$servico) {
            throw new DomainException(
                'Serviço não encontrado ou indisponível.'
            );
        }

        $nomeServico = $servico['nome'];

        /* =============================================
           EXAMES LABORATORIAIS
        ============================================= */

        $ehExame = stripos(
            $nomeServico,
            'laborator'
        ) !== false;

        if ($ehExame && $nomeExame === '') {
            throw new DomainException(
                'Digite o nome do exame laboratorial.'
            );
        }

        /* =============================================
           LOCALIZAR OU CADASTRAR TUTOR
        ============================================= */

        $clienteId = idApi(
            $solicitacao['cliente_id'] ?? 0
        );

        $nomeTutor = trim(
            (string)($solicitacao['nome_tutor'] ?? '')
        );

        $telefone = trim(
            (string)($solicitacao['telefone'] ?? '')
        );

        if ($clienteId) {

            $stmt = $pdo->prepare("
                SELECT id
                FROM clientes
                WHERE id = :id
                FOR UPDATE
            ");

            $stmt->execute([
                ':id' => $clienteId
            ]);

            if (!$stmt->fetch()) {
                throw new DomainException(
                    'Tutor vinculado não encontrado.'
                );
            }
        }

        if (!$clienteId && $telefone !== '') {

            $stmt = $pdo->prepare("
                SELECT id
                FROM clientes
                WHERE telefone = :telefone
                LIMIT 2
                FOR UPDATE
            ");

            $stmt->execute([
                ':telefone' => $telefone
            ]);

            $clientesEncontrados = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            if (count($clientesEncontrados) > 1) {
                throw new DomainException(
                    'Existem tutores com o mesmo telefone. Verifique o cadastro.'
                );
            }

            if (count($clientesEncontrados) === 1) {
                $clienteId = (int)
                    $clientesEncontrados[0]['id'];
            }
        }

        if (!$clienteId) {

            if ($nomeTutor === '') {
                throw new DomainException(
                    'Nome do tutor não informado.'
                );
            }

            if ($telefone === '') {
                throw new DomainException(
                    'Informe o telefone do tutor antes de aprovar.'
                );
            }

            $stmt = $pdo->prepare("
                INSERT INTO clientes (
                    nome,
                    telefone
                ) VALUES (
                    :nome,
                    :telefone
                )
            ");

            $stmt->execute([
                ':nome' => $nomeTutor,
                ':telefone' => $telefone
            ]);

            $clienteId = (int)$pdo->lastInsertId();
        }

        /* =============================================
           LOCALIZAR OU CADASTRAR PET
        ============================================= */

        $petId = idApi(
            $solicitacao['pet_id'] ?? 0
        );

        $nomePet = trim(
            (string)($solicitacao['nome_pet'] ?? '')
        );

        $especie = trim(
            (string)($solicitacao['especie'] ?? '')
        );

        if ($petId) {

            $stmt = $pdo->prepare("
                SELECT id
                FROM pets
                WHERE id = :pet_id
                  AND cliente_id = :cliente_id
                FOR UPDATE
            ");

            $stmt->execute([
                ':pet_id' => $petId,
                ':cliente_id' => $clienteId
            ]);

            if (!$stmt->fetch()) {
                throw new DomainException(
                    'O pet não pertence ao tutor informado.'
                );
            }
        }

        if (!$petId) {

            if ($nomePet === '') {
                throw new DomainException(
                    'Nome do pet não informado.'
                );
            }

            $stmt = $pdo->prepare("
                SELECT id
                FROM pets
                WHERE cliente_id = :cliente_id
                  AND nome = :nome
                LIMIT 2
                FOR UPDATE
            ");

            $stmt->execute([
                ':cliente_id' => $clienteId,
                ':nome' => $nomePet
            ]);

            $petsEncontrados = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            if (count($petsEncontrados) > 1) {
                throw new DomainException(
                    'Existem pets com o mesmo nome. Verifique o cadastro.'
                );
            }

            if (count($petsEncontrados) === 1) {
                $petId = (int)$petsEncontrados[0]['id'];
            }
        }

        if (!$petId) {

            if ($especie === '') {
                $especie = 'Não informado';
            }

            $stmt = $pdo->prepare("
                INSERT INTO pets (
                    cliente_id,
                    nome,
                    especie
                ) VALUES (
                    :cliente_id,
                    :nome,
                    :especie
                )
            ");

            $stmt->execute([
                ':cliente_id' => $clienteId,
                ':nome' => $nomePet,
                ':especie' => $especie
            ]);

            $petId = (int)$pdo->lastInsertId();
        }

        /* =============================================
           MONTAR OBSERVAÇÕES DO ATENDIMENTO
        ============================================= */

        $descricao = [];

        $descricao[] = 'Solicitação #' . $solicitacaoId;

        $descricao[] = 'Modalidade: ' . $modalidade;

        $descricao[] = 'Serviço: ' . $nomeServico;

        $descricao[] = 'Valor acordado: R$ ' .
            number_format(
                (float)$valor,
                2,
                ',',
                '.'
            );

        if ($ehExame) {
            $descricao[] = 'Exames: ' . $nomeExame;
        }

        if ($modalidade === 'Petlove') {
            $descricao[] = 'Condição comercial Petlove';
        }

        if ($observacoes !== '') {
            $descricao[] = 'Observações: ' . $observacoes;
        }

        $descricaoFinal = implode(
            ' | ',
            $descricao
        );

        /* =============================================
           CRIAR ATENDIMENTO
        ============================================= */

        $stmt = $pdo->prepare("
            INSERT INTO atendimentos (
                cliente_id,
                pet_id,
                servico_id,
                data_atendimento,
                valor,
                status,
                observacoes
            ) VALUES (
                :cliente_id,
                :pet_id,
                :servico_id,
                :data_atendimento,
                :valor,
                'Agendado',
                :observacoes
            )
        ");

        $stmt->execute([
            ':cliente_id' => $clienteId,
            ':pet_id' => $petId,
            ':servico_id' => $servicoId,
            ':data_atendimento' =>
                $agendamento->format('Y-m-d H:i:s'),
            ':valor' => $valor,
            ':observacoes' => $descricaoFinal
        ]);

        $atendimentoId = (int)$pdo->lastInsertId();

        /* =============================================
           GERAR PAGAMENTO PENDENTE
        ============================================= */

        $stmt = $pdo->prepare("
            INSERT INTO pagamentos (
                atendimento_id,
                valor,
                forma_pagamento,
                status
            ) VALUES (
                :atendimento_id,
                :valor,
                'A definir',
                'Pendente'
            )
        ");

        $stmt->execute([
            ':atendimento_id' => $atendimentoId,
            ':valor' => $valor
        ]);

        $pagamentoId = (int)$pdo->lastInsertId();

        /* =============================================
           DEFINIR PERÍODO
        ============================================= */

        $horaNumerica = (int)substr(
            $hora,
            0,
            2
        );

        if ($horaNumerica < 12) {

            $periodo = 'Manhã';

        } elseif ($horaNumerica < 18) {

            $periodo = 'Tarde';

        } else {

            $periodo = 'Noite';
        }

        /* =============================================
           ATUALIZAR SOLICITAÇÃO
        ============================================= */

        $stmt = $pdo->prepare("
            UPDATE solicitacoes_chatbot
            SET
                status = 'Agendado',
                cliente_id = :cliente_id,
                pet_id = :pet_id,
                servico_interesse = :servico,
                data_desejada = :data,
                periodo = :periodo
            WHERE id = :id
        ");

        $stmt->execute([
            ':cliente_id' => $clienteId,
            ':pet_id' => $petId,
            ':servico' => $nomeServico,
            ':data' => $data,
            ':periodo' => $periodo,
            ':id' => $solicitacaoId
        ]);

        /* =============================================
           CONFIRMAR OPERAÇÃO
        ============================================= */

        $pdo->commit();

        responder(200, [
            'sucesso' => true,
            'mensagem' =>
                'Solicitação aprovada! Atendimento e pagamento registrados.',
            'dados' => [
                'solicitacao_id' => $solicitacaoId,
                'cliente_id' => $clienteId,
                'pet_id' => $petId,
                'atendimento_id' => $atendimentoId,
                'pagamento_id' => $pagamentoId,
                'servico' => $nomeServico,
                'nome_exame' => $ehExame
                    ? $nomeExame
                    : null,
                'modalidade' => $modalidade,
                'valor' => $valor,
                'data_atendimento' =>
                    $agendamento->format('Y-m-d H:i:s'),
                'periodo' => $periodo,
                'status' => 'Agendado'
            ]
        ]);

    } catch (DomainException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        responder(422, [
            'sucesso' => false,
            'erro' => $e->getMessage()
        ]);

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Erro ao processar solicitação Aurevitta: ' .
            $e->getMessage()
        );

        responder(500, [
            'sucesso' => false,
            'erro' =>
                'Não foi possível processar a solicitação.'
        ]);
    }
}
