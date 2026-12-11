
<?php
require_once __DIR__ . '/../clientes/conexao.php';

function e($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die('Pet não encontrado. ID inválido.');
}

$stmt = $pdo->prepare("
    SELECT p.*, c.nome AS tutor_nome
    FROM pets p
    INNER JOIN clientes c ON c.id = p.cliente_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$pet = $stmt->fetch();

if (!$pet) {
    die('Pet não encontrado no banco de dados.');
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $especie = trim($_POST['especie'] ?? '');
    $raca = trim($_POST['raca'] ?? '');
    $sexo = trim($_POST['sexo'] ?? '');
    $data_nascimento = trim($_POST['data_nascimento'] ?? '');
    $peso = trim($_POST['peso'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');
    $plano_petlove = trim($_POST['plano_petlove'] ?? 'Não possui');

    if ($nome === '' || $especie === '') {
        $erro = 'Nome e espécie são obrigatórios.';
    } elseif ($peso !== '' && (!is_numeric($peso) || (float)$peso <= 0 || (float)$peso > 9999.99)) {
        $erro = 'Informe um peso válido.';
    } elseif ($data_nascimento !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_nascimento)) {
        $erro = 'Informe uma data de nascimento válida.';
    } elseif (!in_array($plano_petlove, ['Não possui', 'Possui'], true)) {
        $erro = 'Selecione uma opção válida para o plano.';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE pets
                SET nome = ?, especie = ?, raca = ?, sexo = ?,
                    data_nascimento = ?, peso = ?, observacoes = ?,
                    plano_petlove = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $nome,
                $especie,
                $raca !== '' ? $raca : null,
                $sexo !== '' ? $sexo : null,
                $data_nascimento !== '' ? $data_nascimento : null,
                $peso !== '' ? $peso : null,
                $observacoes !== '' ? $observacoes : null,
                $plano_petlove,
                $id
            ]);

            $sucesso = 'Dados do pet atualizados com sucesso!';

            $stmt = $pdo->prepare("
                SELECT p.*, c.nome AS tutor_nome
                FROM pets p
                INNER JOIN clientes c ON c.id = p.cliente_id
                WHERE p.id = ?
            ");
            $stmt->execute([$id]);
            $pet = $stmt->fetch();

        } catch (PDOException $ex) {
            $erro = 'Não foi possível atualizar os dados do pet.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar Pet | Aurevitta</title>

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
    max-width: 700px;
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

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd9d2;
    border-radius: 7px;
    font-size: 15px;
}

textarea {
    min-height: 90px;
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

.voltar { background: #687b71; margin-left: 7px; }

.mensagem {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.sucesso { background: #e0f4e7; color: #17643a; }
.erro { background: #fde7e7; color: #a12626; }

@media(max-width: 600px) {
    .card { padding: 18px; }
}
</style>
</head>

<body>

<header>
    <h1>Aurevitta | Editar Pet</h1>
    <p>Atualização das informações do animal</p>
</header>

<main>
    <div class="card">

        <h2>Editar dados do pet</h2>

        <p><strong>Tutor responsável:</strong> <?= e($pet['tutor_nome']) ?></p>

        <?php if ($sucesso): ?>
            <div class="mensagem sucesso"><?= e($sucesso) ?></div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="mensagem erro"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label>Nome do pet *</label>
            <input type="text" name="nome" required value="<?= e($pet['nome']) ?>">

            <label>Espécie *</label>
            <select name="especie" required>
                <?php foreach (['Cachorro', 'Gato', 'Outro'] as $opcao): ?>
                    <option value="<?= e($opcao) ?>" <?= $pet['especie'] === $opcao ? 'selected' : '' ?>>
                        <?= e($opcao) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Raça</label>
            <input type="text" name="raca" value="<?= e($pet['raca']) ?>">

            <label>Sexo</label>
            <select name="sexo">
                <option value="">Selecione</option>
                <?php foreach (['Macho', 'Fêmea'] as $opcao): ?>
                    <option value="<?= e($opcao) ?>" <?= $pet['sexo'] === $opcao ? 'selected' : '' ?>>
                        <?= e($opcao) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Data de nascimento</label>
            <input type="date" name="data_nascimento" value="<?= e($pet['data_nascimento']) ?>">

            <label>Peso (kg)</label>
            <input type="number" name="peso" step="0.01" min="0.01"
                   value="<?= e($pet['peso']) ?>">

            <label>Plano Petlove</label>
            <select name="plano_petlove">
                <option value="Não possui" <?= $pet['plano_petlove'] === 'Não possui' ? 'selected' : '' ?>>
                    Não possui
                </option>
                <option value="Possui" <?= $pet['plano_petlove'] === 'Possui' ? 'selected' : '' ?>>
                    Possui
                </option>
            </select>

            <label>Observações</label>
            <textarea name="observacoes"><?= e($pet['observacoes']) ?></textarea>

            <button type="submit">Salvar alterações</button>

            <a class="voltar" href="listar_clientes.php">Voltar</a>

        </form>
    </div>
</main>

</body>
</html>
