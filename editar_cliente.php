
<?php
require_once __DIR__ . '/../clientes/conexao.php';

function e($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erro = '';
$sucesso = '';

if (!$id || $id <= 0) {
    die('Tutor não encontrado. ID inválido.');
}

$stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    die('Tutor não encontrado no banco de dados.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if ($nome === '' || $telefone === '') {
        $erro = 'Nome e telefone são obrigatórios.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE clientes
                SET nome = ?, telefone = ?, email = ?, endereco = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $nome,
                $telefone,
                $email !== '' ? $email : null,
                $endereco !== '' ? $endereco : null,
                $id
            ]);

            $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
            $stmt->execute([$id]);
            $cliente = $stmt->fetch();

            $sucesso = 'Cadastro atualizado com sucesso!';

        } catch (PDOException $e) {
            $erro = 'Não foi possível atualizar o cadastro.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar Tutor | Aurevitta</title>

<style>
* { box-sizing: border-box; }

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

header h1 { margin: 0 0 5px; }

main {
    max-width: 650px;
    margin: 35px auto;
    padding: 0 20px;
}

.card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #173b2b12;
}

label {
    display: block;
    margin: 16px 0 7px;
    font-weight: bold;
}

input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd9d2;
    border-radius: 7px;
    font-size: 15px;
}

textarea {
    min-height: 85px;
    resize: vertical;
}

button, .voltar {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 18px;
    border: none;
    border-radius: 7px;
    background: #267653;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.voltar {
    background: #687b71;
    margin-left: 7px;
}

.mensagem {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.sucesso {
    background: #e0f4e7;
    color: #17643a;
}

.erro {
    background: #fde7e7;
    color: #a12626;
}

@media(max-width: 600px) {
    .card { padding: 18px; }
}
</style>
</head>

<body>

<header>
    <h1>Aurevitta | Editar Tutor</h1>
    <p>Atualização dos dados cadastrais</p>
</header>

<main>
    <div class="card">

        <h2>Editar dados do tutor</h2>

        <?php if ($sucesso): ?>
            <div class="mensagem sucesso"><?= e($sucesso) ?></div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="mensagem erro"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label>Nome completo *</label>
            <input type="text" name="nome" required
                   value="<?= e($cliente['nome']) ?>">

            <label>Telefone *</label>
            <input type="text" name="telefone" required
                   value="<?= e($cliente['telefone']) ?>">

            <label>E-mail</label>
            <input type="email" name="email"
                   value="<?= e($cliente['email']) ?>">

            <label>Endereço</label>
            <textarea name="endereco"><?= e($cliente['endereco']) ?></textarea>

            <button type="submit">Salvar alterações</button>

            <a class="voltar" href="listar_clientes.php">
                Voltar
            </a>

        </form>
    </div>
</main>

</body>
</html>
