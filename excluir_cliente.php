
<?php
require_once __DIR__ . '/conexao.php';

// Aceita somente solicitações POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verifica o ID recebido
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: index.php?erro=id_invalido');
    exit;
}

try {
    $pdo->beginTransaction();

    // Verifica se o tutor existe
    $stmt = $pdo->prepare(
        "SELECT id FROM clientes WHERE id = :id"
    );
    $stmt->execute([':id' => $id]);

    if (!$stmt->fetch()) {
        $pdo->rollBack();
        header('Location: index.php?erro=nao_encontrado');
        exit;
    }

    // Verifica se existem pets vinculados
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM pets WHERE cliente_id = :id"
    );
    $stmt->execute([':id' => $id]);
    $totalPets = (int) $stmt->fetchColumn();

    // Verifica se existem atendimentos vinculados
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM atendimentos WHERE cliente_id = :id"
    );
    $stmt->execute([':id' => $id]);
    $totalAtendimentos = (int) $stmt->fetchColumn();

    // Protege o histórico da clínica
    if ($totalPets > 0 || $totalAtendimentos > 0) {
        $pdo->rollBack();

        header('Location: index.php?erro=vinculos');
        exit;
    }

    // Preserva solicitações do chatbot, removendo apenas
    // a referência ao cadastro do tutor.
    $stmt = $pdo->prepare(
        "UPDATE solicitacoes_chatbot
         SET cliente_id = NULL
         WHERE cliente_id = :id"
    );
    $stmt->execute([':id' => $id]);

    // Exclui o tutor somente se não houver vínculos
    $stmt = $pdo->prepare(
        "DELETE FROM clientes WHERE id = :id"
    );
    $stmt->execute([':id' => $id]);

    $pdo->commit();

    header('Location: index.php?sucesso=excluido');
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Erro ao excluir tutor: ' . $e->getMessage());

    header('Location: index.php?erro=exclusao');
    exit;
}
