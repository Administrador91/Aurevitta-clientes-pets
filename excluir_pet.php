
<?php
require_once __DIR__ . '/../clientes/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: listar_clientes.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: listar_clientes.php?erro=id');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM pets WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        header('Location: listar_clientes.php?erro=pet_nao_encontrado');
        exit;
    }

    header('Location: listar_clientes.php?pet_excluido=1');
    exit;

} catch (PDOException $e) {
    header('Location: listar_clientes.php?erro=exclusao_pet');
    exit;
}
