
<?php

$host = getenv('DB_HOST') ?: 'localhost';
$banco = getenv('DB_NAME') ?: 'aurevitta_db';
$usuario = getenv('DB_USER') ?: 'root';
$senha = getenv('DB_PASSWORD') ?: '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erro na conexão com o banco: " . $e->getMessage());
    http_response_code(500);
    exit("Não foi possível conectar ao banco de dados.");
}
