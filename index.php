
<?php
require_once __DIR__ . '/conexao.php';

// Indicadores do sistema Clientes e Pets
$totalClientes = (int) $pdo->query("
    SELECT COUNT(*) FROM clientes
")->fetchColumn();

$totalPets = (int) $pdo->query("
    SELECT COUNT(*) FROM pets
")->fetchColumn();

$totalAtendimentos = (int) $pdo->query("
    SELECT COUNT(*) FROM atendimentos
")->fetchColumn();

// Últimos 10 tutores cadastrados
$stmt = $pdo->query("
    SELECT
        c.id,
        c.nome,
        c.telefone,
        c.email,
        COUNT(p.id) AS total_pets
    FROM clientes c
    LEFT JOIN pets p ON p.cliente_id = c.id
    GROUP BY c.id, c.nome, c.telefone, c.email
    ORDER BY c.id DESC
    LIMIT 10
");

$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proteção de saída HTML
function e($valor) {
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$dataAtual = date('d/m/Y');
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Painel Administrativo | Aurevitta</title>

<style>
:root {
    --verde-escuro: #153f35;
    --verde: #246b58;
    --verde-claro: #e8f3ee;
    --fundo: #f4f7f5;
    --texto: #24352e;
    --cinza: #77847e;
    --borda: #e8eeea;
    --branco: #ffffff;
    --vermelho: #c44747;
    --sombra: 0 8px 28px rgba(25, 65, 49, 0.06);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: "Segoe UI", Arial, sans-serif;
    background: var(--fundo);
    color: var(--texto);
}

/* MENU LATERAL */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 255px;
    height: 100vh;
    background: var(--verde-escuro);
    color: white;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    z-index: 10;
}

.logo {
    font-size: 29px;
    font-weight: 750;
    letter-spacing: 0.5px;
}

.logo span {
    color: #9ed2b9;
}

.logo-descricao {
    font-size: 12px;
    color: #b9d1c7;
    margin-top: 6px;
    letter-spacing: 0.5px;
}

.menu-titulo {
    margin: 43px 12px 13px;
    color: #91b6a6;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #d7e7df;
    text-decoration: none;
    padding: 14px;
    border-radius: 9px;
    font-size: 14px;
    transition: 0.2s;
}

.menu a:hover,
.menu a.ativo {
    background: #286957;
    color: white;
}

.menu .icone {
    font-size: 18px;
    width: 23px;
    text-align: center;
}

.sidebar-rodape {
    margin-top: auto;
    border-top: 1px solid rgba(255,255,255,0.13);
    padding-top: 20px;
    color: #b9d1c7;
    font-size: 12px;
    line-height: 1.6;
}

/* CONTEÚDO PRINCIPAL */

main {
    margin-left: 255px;
    padding: 35px 42px;
    max-width: 1700px;
}

.topo {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 32px;
}

.topo h1 {
    margin: 0 0 8px;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: -0.7px;
}

.subtitulo {
    color: var(--cinza);
    font-size: 14px;
}

.data-atual {
    background: white;
    border: 1px solid var(--borda);
    padding: 12px 17px;
    border-radius: 10px;
    color: #52665b;
    font-size: 13px;
    white-space: nowrap;
}

/* INDICADORES */

.secao-titulo {
    font-size: 15px;
    font-weight: 700;
    margin: 0 0 15px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.card {
    background: var(--branco);
    border: 1px solid var(--borda);
    border-radius: 14px;
    padding: 23px;
    box-shadow: var(--sombra);
    position: relative;
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(25, 65, 49, 0.10);
}

.card-topo {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-label {
    color: var(--cinza);
    font-size: 13px;
    font-weight: 600;
}

.card-icone {
    width: 43px;
    height: 43px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--verde-claro);
    font-size: 21px;
}

.numero {
    font-size: 34px;
    font-weight: 750;
    color: var(--verde);
    margin-top: 17px;
    letter-spacing: -1px;
}

.card-descricao {
    font-size: 12px;
    color: var(--cinza);
    margin-top: 5px;
}

/* ÁREA DA TABELA */

.painel-tabela {
    background: white;
    border: 1px solid var(--borda);
    border-radius: 14px;
    box-shadow: var(--sombra);
    overflow: hidden;
}

.tabela-cabecalho {
    padding: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    border-bottom: 1px solid var(--borda);
}

.tabela-titulo h2 {
    font-size: 17px;
    margin: 0 0 6px;
}

.tabela-titulo p {
    font-size: 12px;
    color: var(--cinza);
    margin: 0;
}

.acoes-topo {
    display: flex;
    gap: 12px;
    align-items: center;
}

.busca {
    border: 1px solid #dce5df;
    border-radius: 8px;
    padding: 11px 13px;
    width: 220px;
    outline: none;
    font-size: 13px;
    transition: 0.2s;
}

.busca:focus {
    border-color: var(--verde);
    box-shadow: 0 0 0 3px rgba(36, 107, 88, 0.10);
}

.botao {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    background: var(--verde);
    color: white;
    padding: 11px 16px;
    text-decoration: none;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
}

.botao:hover {
    background: var(--verde-escuro);
}

.tabela-conteudo {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
}

th {
    background: #f9fbfa;
    color: #74837a;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    padding: 16px 22px;
    text-align: left;
}

td {
    padding: 17px 22px;
    border-bottom: 1px solid #edf1ee;
    font-size: 13px;
    color: #43544b;
}

tbody tr:hover {
    background: #fafcfb;
}

tbody tr:last-child td {
    border-bottom: none;
}

.nome-tutor {
    color: var(--texto);
    font-weight: 650;
}

.email {
    color: #718078;
}

.quantidade-pets {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 30px;
    padding: 5px 10px;
    border-radius: 20px;
    background: var(--verde-claro);
    color: var(--verde);
    font-weight: 700;
}

.acoes {
    display: flex;
    align-items: center;
    gap: 7px;
}

.botao-editar {
    background: #edf4f0;
    color: var(--verde);
    border: none;
    border-radius: 7px;
    padding: 8px 11px;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    cursor: pointer;
}

.botao-editar:hover {
    background: #dcebe3;
}

.botao-excluir {
    background: #fff0f0;
    color: var(--vermelho);
    border: none;
    border-radius: 7px;
    padding: 8px 11px;
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
}

.botao-excluir:hover {
    background: #ffe0e0;
}

.vazio {
    color: var(--cinza);
    text-align: center;
    padding: 35px;
}

/* RODAPÉ */

.rodape {
    text-align: center;
    padding: 25px 10px;
    color: #89958e;
    font-size: 11px;
}

/* RESPONSIVIDADE */

@media (max-width: 1050px) {
    main {
        padding: 28px 25px;
    }

    .cards {
        gap: 12px;
    }

    .card {
        padding: 18px;
    }
}

@media (max-width: 800px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 20px;
    }

    .menu-titulo {
        margin-top: 22px;
    }

    .menu {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
    }

    .sidebar-rodape {
        margin-top: 20px;
    }

    main {
        margin-left: 0;
        padding: 25px 18px;
    }

    .cards {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 550px) {
    .topo {
        align-items: flex-start;
        flex-direction: column;
    }

    .topo h1 {
        font-size: 23px;
    }

    .tabela-cabecalho {
        align-items: stretch;
        flex-direction: column;
    }

    .acoes-topo {
        align-items: stretch;
        flex-direction: column;
    }

    .busca {
        width: 100%;
    }

    .botao {
        width: 100%;
    }

    .menu {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- MENU LATERAL -->

<aside class="sidebar">

    <div>
        <div class="logo">Aure<span>vitta</span></div>
        <div class="logo-descricao">
            GESTÃO DE CLIENTES E PETS
        </div>
    </div>

    <div class="menu-titulo">Menu principal</div>

    <nav class="menu">

        <a class="ativo" href="index.php">
            <span class="icone">▦</span>
            Visão geral
        </a>

        <a href="cadastrar_cliente.php">
            <span class="icone">👤</span>
            Cadastrar tutor
        </a>

        <a href="cadastrar_pet.php">
            <span class="icone">🐾</span>
            Cadastrar pet
        </a>

        <a href="listar_clientes.php">
            <span class="icone">📋</span>
            Tutores e Pets
        </a>

        <a href="https://aurevitta-clinica.netlify.app/" target="_blank" rel="noopener noreferrer">
            <span class="icone">🌐</span>
            Site institucional
        </a>

    </nav>

    <div class="sidebar-rodape">
        <strong>Aurevitta</strong><br>
        Sistema de gestão administrativa<br>
        © 2026
    </div>

</aside>

<!-- CONTEÚDO PRINCIPAL -->

<main>

    <header class="topo">

        <div>
            <h1>Painel Administrativo</h1>
            <div class="subtitulo">
                Visão geral da gestão de tutores e animais da Aurevitta.
            </div>
        </div>

        <div class="data-atual">
            📅 <?= e($dataAtual) ?>
        </div>

    </header>

    <!-- INDICADORES -->

    <h2 class="secao-titulo">Indicadores gerais</h2>

    <section class="cards">

        <div class="card">

            <div class="card-topo">
                <span class="card-label">Tutores cadastrados</span>
                <div class="card-icone">👥</div>
            </div>

            <div class="numero">
                <?= number_format($totalClientes, 0, ',', '.') ?>
            </div>

            <div class="card-descricao">
                Total de responsáveis registrados
            </div>

        </div>

        <div class="card">

            <div class="card-topo">
                <span class="card-label">Pets cadastrados</span>
                <div class="card-icone">🐾</div>
            </div>

            <div class="numero">
                <?= number_format($totalPets, 0, ',', '.') ?>
            </div>

            <div class="card-descricao">
                Animais registrados no sistema
            </div>

        </div>

        <div class="card">

            <div class="card-topo">
                <span class="card-label">Atendimentos registrados</span>
                <div class="card-icone">🩺</div>
            </div>

            <div class="numero">
                <?= number_format($totalAtendimentos, 0, ',', '.') ?>
            </div>

            <div class="card-descricao">
                Total de atendimentos cadastrados
            </div>

        </div>

    </section>

    <!-- TUTORES CADASTRADOS -->

    <section class="painel-tabela">

        <div class="tabela-cabecalho">

            <div class="tabela-titulo">
                <h2>Tutores cadastrados recentemente</h2>
                <p>Acompanhe os últimos registros realizados no sistema.</p>
            </div>

            <div class="acoes-topo">

                <input
                    type="search"
                    id="buscaTutor"
                    class="busca"
                    placeholder="Buscar tutor..."
                    aria-label="Buscar tutor por nome, telefone ou e-mail"
                >

                <a class="botao" href="cadastrar_cliente.php">
                    + Novo tutor
                </a>

            </div>

        </div>

        <div class="tabela-conteudo">

            <table>

                <thead>
                    <tr>
                        <th>Nome do tutor</th>
                        <th>Telefone</th>
                        <th>E-mail</th>
                        <th>Quantidade de pets</th>
                        <th>Ações</th>
                    </tr>
                </thead>

                <tbody id="listaTutores">

                <?php if ($clientes): ?>

                    <?php foreach ($clientes as $cliente): ?>

                        <tr class="linha-tutor">

                            <td class="nome-tutor">
                                <?= e($cliente['nome']) ?>
                            </td>

                            <td>
                                <?= e($cliente['telefone'] ?: 'Não informado') ?>
                            </td>

                            <td class="email">
                                <?= e($cliente['email'] ?: 'Não informado') ?>
                            </td>

                            <td>
                                <span class="quantidade-pets">
                                    <?= (int)$cliente['total_pets'] ?>
                                </span>
                            </td>

                            <td>

                                <div class="acoes">

                                    <a
                                        class="botao-editar"
                                        href="editar_cliente.php?id=<?= (int)$cliente['id'] ?>"
                                    >
                                        Editar
                                    </a>

                                    <form
                                        method="POST"
                                        action="excluir_cliente.php"
                                        onsubmit="return confirm('Tem certeza que deseja excluir este tutor?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$cliente['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="botao-excluir"
                                        >
                                            Excluir
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="semResultado" style="display:none;">
                        <td colspan="5" class="vazio">
                            Nenhum tutor encontrado na busca.
                        </td>
                    </tr>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="vazio">
                            Nenhum tutor cadastrado ainda.
                            <br><br>
                            Comece cadastrando o primeiro tutor da Aurevitta.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="rodape">
        Aurevitta | Sistema de Gestão de Clientes e Pets
    </footer>

</main>

<script>
// Busca de tutores por nome, telefone ou e-mail
const campoBusca = document.getElementById('buscaTutor');
const linhas = document.querySelectorAll('.linha-tutor');
const semResultado = document.getElementById('semResultado');

campoBusca.addEventListener('input', function () {

    const termo = this.value
        .toLowerCase()
        .trim();

    let encontrados = 0;

    linhas.forEach(function (linha) {

        const conteudo = linha.textContent.toLowerCase();

        const corresponde = conteudo.includes(termo);

        linha.style.display = corresponde ? '' : 'none';

        if (corresponde) {
            encontrados++;
        }

    });

    if (semResultado) {
        semResultado.style.display =
            encontrados === 0 ? '' : 'none';
    }

});
</script>

</body>
</html>
