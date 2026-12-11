
<?php

$url = getenv('DATABASE_URL');

if (!$url) {
    die('Variável DATABASE_URL não encontrada.');
}

$dados = parse_url($url);

$host = $dados['host'] ?? '';
$porta = $dados['port'] ?? 3306;
$banco = ltrim($dados['path'] ?? '', '/');
$usuario = isset($dados['user']) ? urldecode($dados['user']) : '';
$senha = isset($dados['pass']) ? urldecode($dados['pass']) : '';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Erro na conexão com o banco: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados.');
}
