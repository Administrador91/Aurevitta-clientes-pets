
<?php
require_once __DIR__ . '/../clientes/conexao.php';

$busca = trim($_GET['busca'] ?? '');

$sql = "
    SELECT
        c.id AS cliente_id,
        c.nome AS cliente_nome,
        c.telefone,
        c.email,
        c.endereco,
        p.id AS pet_id,
        p.nome AS pet_nome,
        p.especie,
        p.raca,
        p.sexo,
        p.peso
    FROM clientes c
    LEFT JOIN pets p ON p.cliente_id = c.id
";

if ($busca !== '') {
    $sql .= " WHERE c.nome LIKE :busca OR c.telefone LIKE :busca";
}

$sql .= " ORDER BY c.nome, p.nome";

$stmt = $pdo->prepare($sql);

if ($busca !== '') {
    $stmt->bindValue(':busca', "%$busca%");
}

$stmt->execute();
$resultados = $stmt->fetchAll();

$clientes = [];

foreach ($resultados as $linha) {
    $id = $linha['cliente_id'];

    if (!isset($clientes[$id])) {
        $clientes[$id] = [
            'nome' => $linha['cliente_nome'],
            'telefone' => $linha['telefone'],
            'email' => $linha['email'],
            'endereco' => $linha['endereco'],
            'pets' => []
        ];
    }

    if ($linha['pet_id'] !== null) {
        $clientes[$id]['pets'][] = [
            'id' => $linha['pet_id'],
            'nome' => $linha['pet_nome'],
            'especie' => $linha['especie'],
            'raca' => $linha['raca'],
            'sexo' => $linha['sexo'],
            'peso' => $linha['peso']
        ];
    }
}

function e($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tutores e Pets | Aurevitta</title>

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
header p { margin: 0; color: #d8eee4; }
main {
    max-width: 1100px;
    margin: 30px auto;
    padding: 0 20px;
}
.topo {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
a.botao, button {
    background: #267653;
    color: white;
    border: 0;
    padding: 11px 16px;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}
a.botao:hover, button:hover { background: #174d3c; }
.pesquisa {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}
input {
    padding: 12px;
    border: 1px solid #cbd9d2;
    border-radius: 7px;
    min-width: 240px;
    flex: 1;
}
.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 18px;
    box-shadow: 0 3px 12px #173b2b12;
}
.card h2 { margin-top: 0; color: #174d3c; }
.info { line-height: 1.8; color: #52645b; }
.pet {
    background: #f0f7f3;
    border-left: 4px solid #55a77b;
    padding: 13px;
    border-radius: 6px;
    margin-top: 10px;
}
.sem-pet { color: #78877f; font-style: italic; }
.vazio {
    background: white;
    padding: 30px;
    border-radius: 10px;
    text-align: center;
}
@media (max-width: 600px) {
    main { padding: 0 12px; }
    .card { padding: 16px; }
}
</style>
</head>

<body>
<header>
    <h1>Aurevitta | Tutores e Pets</h1>
    <p>Consulta e acompanhamento dos cadastros</p>
</header>

<main>
    <div class="topo">
        <h2>Cadastro de tutores</h2>
        <a class="botao" href="index.php">Voltar ao painel</a>
    </div>

    <form class="pesquisa" method="GET">
        <input
            type="text"
            name="busca"
            placeholder="Pesquisar por nome ou telefone..."
            value="<?= e($busca) ?>"
        >
        <button type="submit">Pesquisar</button>
        <a class="botao" href="listar_clientes.php">Limpar</a>
    </form>

    <?php if (count($clientes) > 0): ?>

        <?php foreach ($clientes as $id => $cliente): ?>
            <section class="card">
                <h2><?= e($cliente['nome']) ?></h2>

	<a href="editar_cliente.php?id=<?= (int)$id ?>"
   	style="display:inline-block; background:#267653; color:white;
   	padding:9px 15px; border-radius:7px; text-decoration:none;
  	 margin-bottom:12px;">
   	Editar tutor
	</a>

                <div class="info">
                    <strong>Telefone:</strong> <?= e($cliente['telefone']) ?><br>
                    <strong>E-mail:</strong> <?= e($cliente['email'] ?: 'Não informado') ?><br>
                    <strong>Endereço:</strong> <?= e($cliente['endereco'] ?: 'Não informado') ?>
                </div>

                <h3>Pets vinculados</h3>

                <?php if (count($cliente['pets']) > 0): ?>
                    <?php foreach ($cliente['pets'] as $pet): ?>
                        <div class="pet">
                            <strong><?= e($pet['nome']) ?></strong><br>
		<div style="margin-top:10px;">

   		 <a href="editar_pet.php?id=<?= (int)$pet['id'] ?>"
      		 style="display:inline-block; background:#267653; color:white;
       		padding:8px 12px; border-radius:6px; text-decoration:none;">
       		 Editar pet
    		</a>

    	<form method="POST" action="excluir_pet.php"
          onsubmit="return confirm('Tem certeza que deseja excluir este pet?');"
          style="display:inline-block;">

        <input type="hidden" name="id" value="<?= (int)$pet['id'] ?>">

        <button type="submit"
                style="background:#b83b3b; padding:8px 12px;">
            Excluir pet
        </button>
    </form>

</div>
                            Espécie: <?= e($pet['especie']) ?><br>
                            Raça: <?= e($pet['raca'] ?: 'Não informada') ?><br>
                            Sexo: <?= e($pet['sexo'] ?: 'Não informado') ?><br>
                            Peso: <?= e($pet['peso'] !== null ? $pet['peso'] . ' kg' : 'Não informado') ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="sem-pet">Este tutor ainda não possui pets cadastrados.</p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

    <?php else: ?>
        <div class="vazio">
            Nenhum tutor encontrado.
        </div>
    <?php endif; ?>
</main>
</body>
</html>
