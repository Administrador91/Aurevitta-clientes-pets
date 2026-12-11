
<?php
require_once __DIR__ . '/../clientes/conexao.php';

$totalClientes = (int) $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$totalPets = (int) $pdo->query("SELECT COUNT(*) FROM pets")->fetchColumn();

$stmt = $pdo->query("
    SELECT c.id, c.nome, c.telefone, c.email,
           COUNT(p.id) AS total_pets
    FROM clientes c
    LEFT JOIN pets p ON p.cliente_id = c.id
    GROUP BY c.id, c.nome, c.telefone, c.email
    ORDER BY c.id DESC
    LIMIT 10
");
$clientes = $stmt->fetchAll();

function e($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Painel Administrativo | Aurevitta</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f7f4;
    color: #26372f;
}
.sidebar {
    position: fixed;
    width: 240px;
    height: 100vh;
    background: #174b3e;
    color: white;
    padding: 30px 20px;
}
.logo { font-size: 27px; font-weight: bold; }
.sidebar p { color: #c4ddd2; font-size: 13px; }
.menu { margin-top: 45px; }
.menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 8px;
}
.menu a:hover, .menu .ativo { background: #286957; }
main { margin-left: 240px; padding: 35px; }
header { margin-bottom: 30px; }
h1 { margin: 0 0 8px; font-size: 28px; }
.subtitulo { color: #74837a; }
.cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}
.card, .tabela {
    background: white;
    padding: 25px;
    border-radius: 13px;
    box-shadow: 0 3px 15px #173d2d0d;
}
.card span { color: #718078; font-size: 14px; }
.numero {
    font-size: 36px;
    font-weight: bold;
    color: #246b58;
    margin-top: 12px;
}
h2 { font-size: 19px; }
.acoes {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}
.botao {
    background: #246b58;
    color: white;
    padding: 11px 16px;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
}
table { width: 100%; border-collapse: collapse; }
th, td {
    padding: 14px 10px;
    text-align: left;
    border-bottom: 1px solid #e9efeb;
    font-size: 13px;
}
th { color: #74837a; }
.vazio { color: #74837a; text-align: center; padding: 25px; }
@media(max-width:700px) {
    .sidebar { position: static; width: 100%; height: auto; }
    .menu { margin-top: 20px; }
    main { margin-left: 0; padding: 20px; }
    .cards { grid-template-columns: 1fr; }
    .acoes { align-items: flex-start; flex-direction: column; }
    .tabela { overflow-x: auto; }
    table { min-width: 550px; }
}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">Aurevitta</div>
    <p>Gestão de Clientes e Pets</p>

    <nav class="menu">
        <a class="ativo" href="index.php">Visão geral</a>
        <a href="cadastrar_cliente.php">Cadastrar tutor</a>
        <a href="cadastrar_pet.php">Cadastrar pet</a>
        <a href="../aurevitta/">Voltar ao site</a>
    </nav>
</aside>

<main>
    <header>
        <h1>Painel Administrativo</h1>
        <div class="subtitulo">Bem-vindo ao sistema de gestão da Aurevitta.</div>
    </header>

    <section class="cards">
        <div class="card">
            <span>👥 Tutores cadastrados</span>
            <div class="numero"><?= $totalClientes ?></div>
        </div>

        <div class="card">
            <span>🐾 Pets cadastrados</span>
            <div class="numero"><?= $totalPets ?></div>
        </div>
    </section>

    <section class="tabela">
        <div class="acoes">
            <h2>Tutores cadastrados recentemente</h2>
            <a class="botao" href="cadastrar_cliente.php">+ Novo tutor</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Quantidade de pets</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($clientes): ?>
                <?php foreach ($clientes as $cliente): ?>
                    <tr>
                        <td><?= e($cliente['nome']) ?></td>
                        <td><?= e($cliente['telefone']) ?></td>
                        <td><?= e($cliente['email'] ?: 'Não informado') ?></td>
                        <td><?= (int)$cliente['total_pets'] ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" class="vazio">
                        Nenhum tutor cadastrado ainda.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
