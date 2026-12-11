
<?php
require_once __DIR__ . '/../clientes/conexao.php';

$mensagem = '';
$tipoMensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if ($nome === '' || $telefone === '') {
        $mensagem = 'Preencha o nome e o telefone.';
        $tipoMensagem = 'erro';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Informe um e-mail válido.';
        $tipoMensagem = 'erro';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO clientes (nome, telefone, email, endereco)
                 VALUES (:nome, :telefone, :email, :endereco)"
            );

            $stmt->execute([
                ':nome' => $nome,
                ':telefone' => $telefone,
                ':email' => $email !== '' ? $email : null,
                ':endereco' => $endereco !== '' ? $endereco : null
            ]);

            header('Location: cadastrar_cliente.php?sucesso=1');
            exit;
        } catch (PDOException $e) {
            $mensagem = 'Não foi possível salvar o tutor. Tente novamente.';
            $tipoMensagem = 'erro';
        }
    }
}

if (isset($_GET['sucesso'])) {
    $mensagem = 'Tutor cadastrado com sucesso!';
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
<title>Cadastrar Tutor | Aurevitta</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    padding: 35px 18px;
    background: #f3f7f4;
    font-family: Arial, sans-serif;
    color: #26372f;
}
.container {
    max-width: 720px;
    margin: auto;
    background: white;
    padding: 32px;
    border-radius: 15px;
    box-shadow: 0 5px 22px #173d2d12;
}
.topo { margin-bottom: 28px; }
.marca { color: #246b58; font-size: 23px; font-weight: bold; }
h1 { font-size: 25px; margin: 18px 0 8px; }
.descricao { color: #74837a; font-size: 14px; }
.grupo { margin-bottom: 19px; }
label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}
input, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce6df;
    border-radius: 8px;
    font-size: 14px;
    font-family: Arial, sans-serif;
}
input:focus, textarea:focus {
    outline: none;
    border-color: #246b58;
}
textarea { resize: vertical; min-height: 85px; }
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
</style>
</head>
<body>

<div class="container">
    <div class="topo">
        <div class="marca">Aurevitta</div>
        <h1>Cadastrar novo tutor</h1>
        <div class="descricao">
            Preencha os dados para registrar um tutor no sistema.
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alerta <?= e($tipoMensagem) ?>">
            <?= e($mensagem) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="grupo">
            <label for="nome">Nome completo <span class="obrigatorio">*</span></label>
            <input type="text" id="nome" name="nome"
                   maxlength="120" required
                   value="<?= e($_POST['nome'] ?? '') ?>">
        </div>

        <div class="grupo">
            <label for="telefone">Telefone <span class="obrigatorio">*</span></label>
            <input type="tel" id="telefone" name="telefone"
                   maxlength="20" required
                   placeholder="(21) 99999-9999"
                   value="<?= e($_POST['telefone'] ?? '') ?>">
        </div>

        <div class="grupo">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email"
                   maxlength="120"
                   value="<?= e($_POST['email'] ?? '') ?>">
        </div>

        <div class="grupo">
            <label for="endereco">Endereço</label>
            <textarea id="endereco" name="endereco"
                      maxlength="255"><?= e($_POST['endereco'] ?? '') ?></textarea>
        </div>

        <div class="botoes">
            <button type="submit">Salvar tutor</button>
            <a class="voltar" href="index.php">Voltar ao painel</a>
        </div>
    </form>
</div>

</body>
</html>
