
<?php
require_once __DIR__ . '/../clientes/conexao.php';

$mensagem = '';
$tipoMensagem = '';

$clientes = $pdo->query(
    "SELECT id, nome, telefone FROM clientes ORDER BY nome ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clienteId = filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT);
    $nome = trim($_POST['nome'] ?? '');
    $especie = trim($_POST['especie'] ?? '');
    $raca = trim($_POST['raca'] ?? '');
    $sexo = trim($_POST['sexo'] ?? '');
    $dataNascimento = trim($_POST['data_nascimento'] ?? '');
    $peso = trim($_POST['peso'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');
    $planoPetlove = trim($_POST['plano_petlove'] ?? 'Não possui');

    if (!$clienteId || $nome === '' || $especie === '') {
        $mensagem = 'Selecione um tutor e preencha o nome e a espécie do pet.';
        $tipoMensagem = 'erro';
    } elseif ($peso !== '' && (!is_numeric($peso) || (float)$peso <= 0)) {
        $mensagem = 'Informe um peso válido.';
        $tipoMensagem = 'erro';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO pets
                (cliente_id, nome, especie, raca, sexo, data_nascimento,
                 peso, observacoes, plano_petlove)
                VALUES
                (:cliente_id, :nome, :especie, :raca, :sexo, :data_nascimento,
                 :peso, :observacoes, :plano_petlove)"
            );

            $stmt->execute([
                ':cliente_id' => $clienteId,
                ':nome' => $nome,
                ':especie' => $especie,
                ':raca' => $raca !== '' ? $raca : null,
                ':sexo' => $sexo !== '' ? $sexo : null,
                ':data_nascimento' => $dataNascimento !== '' ? $dataNascimento : null,
                ':peso' => $peso !== '' ? $peso : null,
                ':observacoes' => $observacoes !== '' ? $observacoes : null,
                ':plano_petlove' => $planoPetlove
            ]);

            header('Location: cadastrar_pet.php?sucesso=1');
            exit;
        } catch (PDOException $e) {
            $mensagem = 'Não foi possível cadastrar o pet. Confira os dados e tente novamente.';
            $tipoMensagem = 'erro';
        }
    }
}

if (isset($_GET['sucesso'])) {
    $mensagem = 'Pet cadastrado com sucesso!';
    $tipoMensagem = 'sucesso';
}

function e($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cadastrar Pet | Aurevitta</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    padding: 30px 18px;
    background: #f3f7f4;
    font-family: Arial, sans-serif;
    color: #26372f;
}
.container {
    max-width: 760px;
    margin: auto;
    background: white;
    padding: 32px;
    border-radius: 15px;
    box-shadow: 0 5px 22px #173d2d12;
}
.marca { color: #246b58; font-size: 23px; font-weight: bold; }
h1 { font-size: 25px; margin: 18px 0 8px; }
.descricao { color: #74837a; font-size: 14px; margin-bottom: 25px; }
.grupo { margin-bottom: 18px; }
label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}
input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce6df;
    border-radius: 8px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    background: white;
}
input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #246b58;
}
textarea { resize: vertical; min-height: 85px; }
.linha {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.botoes {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 25px;
}
button, .voltar {
    border: 0;
    border-radius: 8px;
    padding: 13px 19px;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
}
button { background: #246b58; color: white; }
.voltar { background: #edf3ef; color: #246b58; }
.alerta {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}
.sucesso { background: #e5f5e9; color: #21663a; }
.erro { background: #fdebea; color: #a12d2d; }
.obrigatorio { color: #b33b3b; }
.sem-cliente {
    background: #fff4dc;
    color: #76541c;
    padding: 14px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 20px;
}
@media(max-width:600px) {
    .linha { grid-template-columns: 1fr; gap: 0; }
    .container { padding: 23px; }
}
</style>
</head>
<body>

<div class="container">
    <div class="marca">Aurevitta</div>
    <h1>Cadastrar novo pet</h1>
    <div class="descricao">
        Registre o animal e vincule-o ao tutor responsável.
    </div>

    <?php if ($mensagem): ?>
        <div class="alerta <?= e($tipoMensagem) ?>">
            <?= e($mensagem) ?>
        </div>
    <?php endif; ?>

    <?php if (count($clientes) === 0): ?>
        <div class="sem-cliente">
            Nenhum tutor cadastrado. Cadastre um tutor antes de registrar um pet.
            <br><br>
            <a href="cadastrar_cliente.php">Cadastrar tutor</a>
        </div>
    <?php else: ?>

    <form method="POST" action="">
        <div class="grupo">
            <label for="cliente_id">Tutor responsável <span class="obrigatorio">*</span></label>
            <select id="cliente_id" name="cliente_id" required>
                <option value="">Selecione o tutor</option>
                <?php foreach ($clientes as $cliente): ?>
                    <option value="<?= (int)$cliente['id'] ?>"
                        <?= (string)($_POST['cliente_id'] ?? '') === (string)$cliente['id'] ? 'selected' : '' ?>>
                        <?= e($cliente['nome']) ?> - <?= e($cliente['telefone']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grupo">
            <label for="nome">Nome do pet <span class="obrigatorio">*</span></label>
            <input type="text" id="nome" name="nome" maxlength="100"
                   value="<?= e($_POST['nome'] ?? '') ?>" required>
        </div>

        <div class="linha">
            <div class="grupo">
                <label for="especie">Espécie <span class="obrigatorio">*</span></label>
                <select id="especie" name="especie" required>
                    <option value="">Selecione</option>
                    <option value="Cachorro" <?= ($_POST['especie'] ?? '') === 'Cachorro' ? 'selected' : '' ?>>Cachorro</option>
                    <option value="Gato" <?= ($_POST['especie'] ?? '') === 'Gato' ? 'selected' : '' ?>>Gato</option>
                    <option value="Outro" <?= ($_POST['especie'] ?? '') === 'Outro' ? 'selected' : '' ?>>Outro</option>
                </select>
            </div>

            <div class="grupo">
                <label for="raca">Raça</label>
                <input type="text" id="raca" name="raca" maxlength="80"
                       value="<?= e($_POST['raca'] ?? '') ?>">
            </div>
        </div>

        <div class="linha">
            <div class="grupo">
                <label for="sexo">Sexo</label>
                <select id="sexo" name="sexo">
                    <option value="">Selecione</option>
                    <option value="Macho" <?= ($_POST['sexo'] ?? '') === 'Macho' ? 'selected' : '' ?>>Macho</option>
                    <option value="Fêmea" <?= ($_POST['sexo'] ?? '') === 'Fêmea' ? 'selected' : '' ?>>Fêmea</option>
                </select>
            </div>

            <div class="grupo">
                <label for="data_nascimento">Data de nascimento</label>
                <input type="date" id="data_nascimento" name="data_nascimento"
                       value="<?= e($_POST['data_nascimento'] ?? '') ?>">
            </div>
        </div>

        <div class="linha">
            <div class="grupo">
                <label for="peso">Peso (kg)</label>
                <input type="number" id="peso" name="peso" step="0.01" min="0.01"
                       value="<?= e($_POST['peso'] ?? '') ?>">
            </div>

            <div class="grupo">
                <label for="plano_petlove">Plano Petlove</label>
                <select id="plano_petlove" name="plano_petlove">
                    <option value="Não possui">Não possui</option>
                    <option value="Possui" <?= ($_POST['plano_petlove'] ?? '') === 'Possui' ? 'selected' : '' ?>>Possui</option>
                </select>
            </div>
        </div>

        <div class="grupo">
            <label for="observacoes">Observações</label>
            <textarea id="observacoes" name="observacoes"><?= e($_POST['observacoes'] ?? '') ?></textarea>
        </div>

        <div class="botoes">
            <button type="submit">Salvar pet</button>
            <a class="voltar" href="index.php">Voltar ao painel</a>
        </div>
    </form>
    <?php endif; ?>
</div>

</body>
</html>
