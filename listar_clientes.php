<?php
session_start();
require_once __DIR__ . '/conexao.php';

// AUREVITTA — Listagem administrativa de tutores e pets.
function e($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function informado($valor, $alternativa = 'Não informado') {
    return $valor === null || $valor === '' ? $alternativa : $valor;
}

$busca = isset($_GET['busca']) && is_string($_GET['busca']) ? trim($_GET['busca']) : '';
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$porPagina = 10;
$base = ' FROM clientes c LEFT JOIN pets p ON p.cliente_id = c.id ';
$where = '';
$parametros = [];

if ($busca !== '') {
    $where = ' WHERE (c.nome LIKE :tutor OR c.telefone LIKE :telefone OR p.nome LIKE :pet) ';
    foreach ([':tutor', ':telefone', ':pet'] as $chave) {
        $parametros[$chave] = '%' . $busca . '%';
    }
}

// Uma linha por pet, incluindo tutores ainda sem animais vinculados.
$stmtTotal = $pdo->prepare('SELECT COUNT(*)' . $base . $where);
$stmtTotal->execute($parametros);
$total = (int)$stmtTotal->fetchColumn();
$totalPaginas = max(1, (int)ceil($total / $porPagina));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

$sql = 'SELECT c.id AS cliente_id, c.nome AS cliente_nome, c.telefone,
               c.email, c.endereco, p.id AS pet_id, p.nome AS pet_nome,
               p.especie, p.raca, p.sexo, p.peso'
       . $base . $where . ' ORDER BY c.nome, c.id, p.nome, p.id LIMIT :limite OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($parametros as $chave => $valor) {
    $stmt->bindValue($chave, $valor, PDO::PARAM_STR);
}
$stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalTutores = (int)$pdo->query('SELECT COUNT(*) FROM clientes')->fetchColumn();
$totalPets = (int)$pdo->query('SELECT COUNT(*) FROM pets')->fetchColumn();

function linkPagina($pagina, $busca) {
    return 'listar_clientes.php?' . http_build_query(['busca' => $busca, 'pagina' => $pagina]);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tutores e Pets | Aurevitta</title>
<style>
:root{--verde:#174d3c;--escuro:#123b30;--ouro:#d6b778;--fundo:#f3f7f5;--texto:#263b34;--muted:#63736b;--borda:#dce6e0;--branco:#fff;--perigo:#a12e35}
*{box-sizing:border-box}body{margin:0;background:var(--fundo);color:var(--texto);font:14px/1.55 Arial,Helvetica,sans-serif}button,input,a{font:inherit}a{color:inherit}a:focus-visible,button:focus-visible,input:focus-visible,summary:focus-visible{outline:3px solid #b68d43;outline-offset:3px}
header{background:var(--escuro);color:#fff;border-bottom:4px solid var(--ouro)}.cabecalho{max-width:1440px;margin:auto;padding:24px 32px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}.marca{font:30px Georgia,serif;letter-spacing:1.5px;color:#f3e4c1}.marca small{display:block;font:10px Arial,sans-serif;letter-spacing:2px;color:#d0e0d6;margin-top:5px}.sistema{font-size:13px;color:#d0e0d6}.voltar{border:1px solid #769587;color:#fff;padding:10px 15px;border-radius:8px;text-decoration:none;font-weight:600}.voltar:hover{background:#255e4a}
main{max-width:1440px;margin:auto;padding:32px}.trilha{font-size:12px;color:var(--muted);margin:0 0 12px}.titulo{margin:0;font-size:32px;line-height:1.15;letter-spacing:-.8px;color:var(--escuro)}.subtitulo{color:var(--muted);margin:8px 0 24px}.resumo{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:24px}.indicador{background:#fff;border:1px solid var(--borda);border-radius:12px;padding:18px 22px;display:flex;align-items:center;gap:16px;box-shadow:0 3px 10px #173b2b08}.icone{width:48px;height:48px;display:grid;place-items:center;background:#e7f2ec;color:var(--verde);border-radius:12px;flex-shrink:0}.icone svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.indicador span{display:block;color:var(--muted);font-size:12px;font-weight:600}.indicador strong{display:block;font-size:28px;color:var(--escuro);line-height:1.2;font-variant-numeric:tabular-nums}
.painel{border:1px solid var(--borda);background:#fff;border-radius:14px;box-shadow:0 5px 22px #173b2b0a;overflow:hidden}.painel-topo{padding:22px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}.painel h2{font-size:19px;margin:0;color:var(--escuro)}.painel-topo p{font-size:12px;color:var(--muted);margin:4px 0 0}.pesquisa{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex:1;justify-content:flex-end}.campo{position:relative;flex:1;max-width:390px;min-width:200px}.campo svg{position:absolute;left:12px;top:12px;width:18px;height:18px;stroke:var(--muted);fill:none;stroke-width:1.8;pointer-events:none}.campo input{width:100%;border:1px solid #cad9d1;border-radius:8px;padding:11px 12px 11px 38px;color:var(--texto);background:#fff}.botao{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:10px 15px;border:1px solid transparent;border-radius:8px;background:var(--verde);color:#fff;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap}.botao:hover{background:var(--escuro)}.limpar{background:#fff;border-color:var(--borda);color:var(--verde)}.limpar:hover{background:#eaf2ed}
.tabela-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;text-align:left;min-width:850px}th{background:#edf4f0;color:#415d50;font-size:11px;text-transform:uppercase;letter-spacing:.65px;padding:13px 17px;border-top:1px solid var(--borda);border-bottom:1px solid var(--borda)}td{padding:17px;vertical-align:top;border-bottom:1px solid #edf1ee}tbody tr:hover{background:#f8fbf9}tbody tr:last-child td{border-bottom:none}.id{font-size:12px;color:var(--muted);font-variant-numeric:tabular-nums}.nome{display:block;font-weight:700;font-size:14px;color:var(--escuro);overflow-wrap:anywhere}.secundario{font-size:12px;color:var(--muted);display:block;margin-top:3px;overflow-wrap:anywhere}.especie{display:inline-block;color:#245840;background:#e8f3eb;border:1px solid #d7e8db;border-radius:6px;padding:3px 8px;font-size:12px;white-space:nowrap}.acoes{display:flex;gap:6px;flex-wrap:wrap;align-items:center}.acoes form{margin:0}.acao{display:inline-block;background:#fff;color:var(--verde);border:1px solid #cbded2;border-radius:6px;text-decoration:none;font-size:12px;font-weight:600;padding:7px 9px;white-space:nowrap;cursor:pointer}.acao:hover{background:#e8f3eb}.excluir{color:var(--perigo);border-color:#ead0d0}.excluir:hover{background:#fdf0f0}details{margin-top:9px}summary{color:var(--verde);font-size:12px;font-weight:600;cursor:pointer;width:fit-content}.detalhes{margin-top:9px;background:#f3f7f5;border:1px solid var(--borda);border-radius:8px;padding:10px 12px;min-width:210px;max-width:330px;overflow-wrap:anywhere;font-size:12px}.detalhes dl{margin:0}.detalhes dt{font-weight:600;color:var(--muted);margin-top:6px}.detalhes dt:first-child{margin-top:0}.detalhes dd{margin:1px 0 0}.vazio{text-align:center;padding:55px 20px;color:var(--muted)}.vazio strong{display:block;color:var(--escuro);font-size:17px;margin-bottom:6px}.rodape-lista{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-top:1px solid var(--borda);padding:16px 22px;color:var(--muted);font-size:12px}.paginacao{display:flex;gap:5px;align-items:center;flex-wrap:wrap}.pagina{min-width:34px;padding:7px 10px;border:1px solid var(--borda);border-radius:7px;text-align:center;color:var(--verde);text-decoration:none;background:#fff}.pagina:hover{background:#eaf2ed}.pagina.atual{background:var(--verde);color:#fff;border-color:var(--verde);font-weight:700}.pagina.inativa{color:#83938a;background:#f6f8f7}.rodape{margin-top:24px;text-align:center;color:var(--muted);font-size:11px;letter-spacing:.2px}
@media(max-width:700px){.cabecalho{padding:18px 16px}.sistema{display:none}main{padding:22px 12px}.titulo{font-size:26px}.resumo{gap:9px}.indicador{padding:12px;gap:9px}.icone{width:34px;height:34px}.icone svg{width:19px;height:19px}.indicador strong{font-size:24px}.indicador span{font-size:11px}.painel-topo{padding:16px}.pesquisa{justify-content:flex-start;flex-basis:100%}.campo{max-width:none;min-width:100%}.rodape-lista{padding:14px 16px}.paginacao{max-width:100%}}
</style>
</head>
<body>
<header><div class="cabecalho"><div class="marca">Aurevitta<small>CLÍNICA VETERINÁRIA</small></div><div class="sistema">Sistema de Gestão de Clientes e Pets</div><a href="index.php" class="voltar">← Voltar ao painel</a></div></header>
<main>
    <p class="trilha">Gestão de cadastros / Tutores e Pets</p>
    <h1 class="titulo">Tutores e Pets</h1>
    <p class="subtitulo">Consulte e gerencie os cadastros em um só lugar.</p>
    <section class="resumo" aria-label="Resumo dos cadastros">
        <div class="indicador"><div class="icone" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg></div><div><span>Tutores cadastrados</span><strong><?= number_format($totalTutores, 0, ',', '.') ?></strong></div></div>
        <div class="indicador"><div class="icone" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="5" cy="9" r="2.4"/><circle cx="9" cy="4.5" r="2.4"/><circle cx="15" cy="4.5" r="2.4"/><circle cx="19" cy="9" r="2.4"/><path d="M12 12c-3 0-7 4-7 6.5S8 22 12 20c4 2 7 1 7-1.5S15 12 12 12z"/></svg></div><div><span>Pets cadastrados</span><strong><?= number_format($totalPets, 0, ',', '.') ?></strong></div></div>
    </section>
    <section class="painel" aria-label="Lista de tutores e pets">
        <div class="painel-topo">
            <div><h2>Lista de cadastros</h2><p><?= $busca !== '' ? 'Resultados para “' . e($busca) . '”' : 'Todos os tutores e seus pets vinculados' ?></p></div>
            <form class="pesquisa" method="GET" action="listar_clientes.php" role="search">
                <div class="campo"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><input type="search" name="busca" aria-label="Pesquisar por tutor, pet ou telefone" placeholder="Buscar tutor, pet ou telefone..." value="<?= e($busca) ?>"></div>
                <button class="botao" type="submit">Pesquisar</button>
                <a class="botao limpar" href="listar_clientes.php">Limpar</a>
            </form>
        </div>
        <?php if ($resultados): ?>
        <div class="tabela-wrap" tabindex="0" role="region" aria-label="Tabela de tutores e pets, com rolagem horizontal">
            <table>
                <thead><tr><th scope="col">ID tutor</th><th scope="col">Tutor</th><th scope="col">Telefone</th><th scope="col">Pet</th><th scope="col">Espécie</th><th scope="col">Ações</th></tr></thead>
                <tbody>
                <?php foreach ($resultados as $linha): $clienteId = (int)$linha['cliente_id']; $petId = $linha['pet_id'] === null ? null : (int)$linha['pet_id']; ?>
                    <tr>
                        <td class="id">#<?= $clienteId ?></td>
                        <td><span class="nome"><?= e($linha['cliente_nome']) ?></span></td>
                        <td><?= e(informado($linha['telefone'])) ?></td>
                        <td><?php if ($petId !== null): ?><span class="nome"><?= e($linha['pet_nome']) ?></span><span class="secundario">Pet #<?= $petId ?></span><?php else: ?><span class="secundario">Sem pet cadastrado</span><?php endif; ?></td>
                        <td><?php if ($petId !== null): ?><span class="especie"><?= e(informado($linha['especie'])) ?></span><?php else: ?><span class="secundario">—</span><?php endif; ?></td>
                        <td>
                            <div class="acoes">
                                <a class="acao" href="editar_cliente.php?id=<?= $clienteId ?>">Editar tutor</a>
                                <?php if ($petId !== null): ?>
                                <a class="acao" href="editar_pet.php?id=<?= $petId ?>">Editar pet</a>
                                <form method="POST" action="excluir_pet.php" onsubmit="return confirm('Tem certeza que deseja excluir este pet?');">
                                    <input type="hidden" name="id" value="<?= $petId ?>">
                                    <button type="submit" class="acao excluir">Excluir pet</button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <details><summary>Ver detalhes</summary><div class="detalhes"><dl>
                                <dt>E-mail do tutor</dt><dd><?= e(informado($linha['email'])) ?></dd>
                                <dt>Endereço</dt><dd><?= e(informado($linha['endereco'])) ?></dd>
                                <?php if ($petId !== null): ?>
                                <dt>Raça</dt><dd><?= e(informado($linha['raca'], 'Não informada')) ?></dd>
                                <dt>Sexo</dt><dd><?= e(informado($linha['sexo'])) ?></dd>
                                <dt>Peso</dt><dd><?= $linha['peso'] !== null && $linha['peso'] !== '' ? e($linha['peso']) . ' kg' : 'Não informado' ?></dd>
                                <?php endif; ?>
                            </dl></div></details>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="vazio"><strong>Nenhum cadastro encontrado</strong><?= $busca !== '' ? 'Tente pesquisar com outro nome ou telefone.' : 'Os tutores e pets cadastrados aparecerão nesta lista.' ?></div>
        <?php endif; ?>
        <div class="rodape-lista">
            <span><?= $total ? 'Exibindo ' . ($offset + 1) . '–' . min($offset + $porPagina, $total) . ' de ' . $total . ' registros' : '0 registros' ?> · 10 por página</span>
            <?php if ($totalPaginas > 1): ?>
            <nav class="paginacao" aria-label="Paginação">
                <?php if ($pagina > 1): ?><a class="pagina" href="<?= e(linkPagina($pagina - 1, $busca)) ?>" rel="prev">Anterior</a><?php else: ?><span class="pagina inativa">Anterior</span><?php endif; ?>
                <?php $numeros = array_unique(array_merge([1], range(max(1, $pagina - 2), min($totalPaginas, $pagina + 2)), [$totalPaginas])); $ultimo = 0; foreach ($numeros as $numero): ?>
                    <?php if ($ultimo && $numero > $ultimo + 1): ?><span>…</span><?php endif; ?>
                    <?php if ($numero === $pagina): ?><span class="pagina atual" aria-current="page"><?= $numero ?></span><?php else: ?><a class="pagina" href="<?= e(linkPagina($numero, $busca)) ?>"><?= $numero ?></a><?php endif; $ultimo = $numero; ?>
                <?php endforeach; ?>
                <?php if ($pagina < $totalPaginas): ?><a class="pagina" href="<?= e(linkPagina($pagina + 1, $busca)) ?>" rel="next">Próxima</a><?php else: ?><span class="pagina inativa">Próxima</span><?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    </section>
    <footer class="rodape">Aurevitta · Gestão de Clientes e Pets</footer>
</main>
</body>
</html>
