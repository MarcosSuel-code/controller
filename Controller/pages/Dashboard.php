<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

require_once '../config/database.php';

// Dados do usuário
$usuarioLogado = $_SESSION['usuario'];
$perfilUsuario = $_SESSION['perfil'];

// Produtos com estoque baixo
$produtosBaixoEstoque = $pdo->query("SELECT * FROM produtos WHERE estoque <= 5")->fetchAll();

// Quantidade de produtos por categoria
$sqlCategorias = "
    SELECT c.nome AS categoria, COUNT(p.id) AS quantidade 
                   FROM categorias c
                   LEFT JOIN produtos p ON p.categoria_id = c.id
                   GROUP BY c.nome";
$stmt = $pdo->prepare($sqlCategorias);
$stmt->execute();
$dadosCategorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categorias = array_column($dadosCategorias, 'categoria');
$quantidades = array_column($dadosCategorias, 'quantidade');

// Últimas entradas
$ultimasEntradas = $pdo->query("
    SELECT e.id, p.descricao AS produto, e.quantidade, e.data_entrada 
    FROM entradas e
    JOIN produtos p ON p.id = e.produto_id
    ORDER BY e.data_entrada DESC
    LIMIT 5
")->fetchAll();

// Últimas saídas
$ultimasSaidas = $pdo->query("
    SELECT s.id, p.descricao AS produto, s.quantidade, ts.nome AS tipo, s.data_saida 
    FROM saidas s
    JOIN produtos p ON p.id = s.produto_id
    JOIN tipos_saida ts ON ts.id = s.tipo_saida_id
    ORDER BY s.data_saida DESC
    LIMIT 5
")->fetchAll();

// Preferências do usuário
$stmtPref = $pdo->prepare("SELECT dark_mode, font_size, color_theme FROM preferencias_usuario WHERE usuario = ?");
$stmtPref->execute([$usuarioLogado]);
$preferencias = $stmtPref->fetch(PDO::FETCH_ASSOC);

if (!$preferencias) {
    // Se não existir, criar preferências padrão
    $stmtInsert = $pdo->prepare("INSERT INTO preferencias_usuario (usuario) VALUES (?)");
    $stmtInsert->execute([$usuarioLogado]);
    $preferencias = [
        'dark_mode' => 'disabled',
        'font_size' => 'default',
        'color_theme' => 'default'
    ];
}

// Telas disponíveis para busca
$telas = [
    ['nome' => 'Produtos', 'url' => '../pages/produtos/produtos.php'],
    ['nome' => 'Fornecedores', 'url' => '../pages/fornecedores/fornecedores.php'],
    ['nome' => 'Entrada de Mercadorias', 'url' => '../pages/entrada_mercadoria/entrada_mercadoria.php'],
    ['nome' => 'Saída de Mercadorias', 'url' => '../pages/saida_mercadoria/saida_mercadoria.php'],
    ['nome' => 'Categorias', 'url' => '../pages/categorias/categorias.php'],
    ['nome' => 'Relatórios', 'url' => '../pages/relatorios/relatorios.php'],
    ['nome' => 'Usuários', 'url' => '..pages/usuarios/usuarios.php'],
    ['nome' => 'Logout', 'url' => 'logout.php'],
];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Controller</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet"/>
    <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css" rel="stylesheet"/>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Dark Mode */
        body.dark-mode {
            background-color: #121212;
            color: #e0e0e0;
        }
        .dark-mode .card,
        .dark-mode .table,
        .dark-mode .modal-content,
        .dark-mode .navbar,
        .dark-mode .sidebar {
            background-color: #1f1f1f;
            color: #f1f1f1;
        }

        /* Sidebar */
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
        }
        .sidebar a {
            color: #adb5bd;
            text-decoration: none;
        }
        .sidebar a:hover,
        .sidebar a.active {
            background-color: #0d6efd;
            color: white;
        }

        /* Card */
        .card {
            box-shadow: 0 4px 12px rgb(0 0 0 / 0.1);
            border-radius: 12px;
            border: none;
        }

        /* Fontes */
        body.font-small {
            font-size: 0.9rem;
        }
        body.font-large {
            font-size: 1.2rem;
        }

        /* Temas */
        body.theme-blue .navbar,
        body.theme-blue .card,
        body.theme-blue .modal-content,
        body.theme-blue .sidebar {
            background-color: #0d6efd !important;
            color: #fff;
        }
        body.theme-green .navbar,
        body.theme-green .card,
        body.theme-green .modal-content,
        body.theme-green .sidebar {
            background-color: #198754 !important;
            color: #fff;
        }
        body.theme-red .navbar,
        body.theme-red .card,
        body.theme-red .modal-content,
        body.theme-red .sidebar {
            background-color: #dc3545 !important;
            color: #fff;
        }

        /* Espaçamento para conteúdo quando há sidebar fixa */
        .content-wrapper {
            margin-left: 220px;
            padding: 5rem;
        }

        /* Busca de telas estilo dropdown */
        .search-container {
            position: relative;
            max-width: 350px;
            margin-right: 1rem;
        }
        #search-input {
            width: 100%;
            padding: 6px 12px;
            font-size: 16px;
            border-radius: 6px;
            border: 1px solid #ced4da;
            transition: border-color 0.3s;
        }
        #search-input:focus {
            border-color: #0d6efd;
            outline: none;
            box-shadow: 0 0 6px rgba(13, 110, 253, 0.5);
        }
        #suggestions {
            position: absolute;
            background: blue;
            border: 1px solid #ced4da;
            border-top: none;
            width: 100%;
            max-height: 180px;
            overflow-y: auto;
            z-index: 1050;
            border-radius: 0 0 6px 6px;
        }
        #suggestions li {
            padding: 8px 12px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        #suggestions li:hover {
            background-color:rgb(106, 161, 233);
            color: white;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top shadow">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="#">Controller</a>

    <div class="d-flex align-items-center">
      <div class="search-container me-3">
        <input type="text" id="search-input" placeholder="Buscar telas..." autocomplete="off" />
        <ul id="suggestions" style="display:none;"></ul>
      </div>

      <button class="btn btn-outline-light me-2" data-bs-toggle="modal" data-bs-target="#configModal" title="Configurações">
        <i class="bi bi-gear-fill"></i> ⚙️
      </button>
      <a href="../logout.php" class="btn btn-outline-danger" title="Sair do sistema">
        <i class="bi bi-box-arrow-right"></i> 🚪 Sair
      </a>
    </div>
  </div>
</nav>

<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar p-3">
        <h3 class="text-white">Controller</h3>
        <ul class="nav flex-column mt-4">
            <li class="nav-item mb-2"><a href="../pages/produtos/produtos.php" class="nav-link">Produtos</a></li>
            <li class="nav-item mb-2"><a href="../pages/fornecedores/fornecedores.php" class="nav-link">Fornecedores</a></li>
            <li class="nav-item mb-2"><a href="../pages/clientes/clientes.php" class="nav-link">Clientes</a></li>
            <li class="nav-item mb-2"><a href="../pages/entradas/entradas.php" class="nav-link">Entradas</a></li>
            <li class="nav-item mb-2"><a href="../pages/saidas/saidas.php" class="nav-link">Saídas</a></li>
            <li class="nav-item mb-2"><a href="../pages/categorias/categorias.php" class="nav-link">Categorias</a></li>
            <li class="nav-item mt-4"><a href="../logout.php" class="nav-link text-danger">Sair</a></li>
        </ul>
    </div>

    <!-- Conteúdo -->
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Dashboard</h2>
            <div>Bem-vindo, <strong><?= htmlspecialchars($usuarioLogado) ?></strong> (<?= htmlspecialchars($perfilUsuario) ?>)</div>
        </div>

        <!-- Estoque baixo -->
        <?php if (count($produtosBaixoEstoque) > 0): ?>
            <div class="alert alert-danger">
                <strong>⚠ Produtos com estoque baixo:</strong>
                <ul>
                    <?php foreach ($produtosBaixoEstoque as $p): ?>
                        <li><?= htmlspecialchars($p['nome']) ?> — Estoque: <?= $p['estoque'] ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Gráficos -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card p-3">
                    <h5>📊 Produtos por Categoria</h5>
                    <canvas id="graficoCategorias"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card p-3">
                    <h5>📈 Entradas vs Saídas</h5>
                    <canvas id="graficoMovimentacao"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabelas -->
        <div class="row">
            <div class="col-md-6">
                <div class="card p-3">
                    <h5>📥 Últimas Entradas</h5>
                    <div class="table-responsive">
                        <table id="tabelaEntradas" class="table table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>ID</th>
                                    <th>Produto</th>
                                    <th>Qtd</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimasEntradas as $entrada): ?>
                                    <tr>
                                        <td><?= $entrada['id'] ?></td>
                                        <td><?= htmlspecialchars($entrada['produto']) ?></td>
                                        <td><?= $entrada['quantidade'] ?></td>
                                        <td><?= date('d/m/Y', strtotime($entrada['data_entrada'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card p-3">
                    <h5>📤 Últimas Saídas</h5>
                    <div class="table-responsive">
                        <table id="tabelaSaidas" class="table table-striped">
                            <thead class="table-warning">
                                <tr>
                                    <th>ID</th>
                                    <th>Produto</th>
                                    <th>Qtd</th>
                                    <th>Tipo</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimasSaidas as $saida): ?>
                                    <tr>
                                        <td><?= $saida['id'] ?></td>
                                        <td><?= htmlspecialchars($saida['produto']) ?></td>
                                        <td><?= $saida['quantidade'] ?></td>
                                        <td><?= htmlspecialchars($saida['tipo']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($saida['data_saida'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Configurações -->
<div class="modal fade" id="configModal" tabindex="-1" aria-labelledby="configModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="configModalLabel">⚙️ Configurações da Tela</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">

        <!-- Dark Mode -->
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" id="toggleDarkMode">
          <label class="form-check-label" for="toggleDarkMode">🌗 Modo Escuro</label>
        </div>

        <!-- Fonte -->
        <div class="mb-3">
          <label class="form-label" for="fontSizeSelect">🔠 Tamanho da Fonte</label>
          <select class="form-select" id="fontSizeSelect">
            <option value="default">Normal</option>
            <option value="small">Pequeno</option>
            <option value="large">Grande</option>
          </select>
        </div>

        <!-- Tema de Cores -->
        <div class="mb-3">
          <label class="form-label" for="colorThemeSelect">🎨 Tema de Cores</label>
          <select class="form-select" id="colorThemeSelect">
            <option value="default">Padrão</option>
            <option value="blue">Azul</option>
            <option value="green">Verde</option>
            <option value="red">Vermelho</option>
          </select>
        </div>

      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<script>
    // Dados para o gráfico de categorias
    const categorias = <?= json_encode($categorias) ?>;
    const quantidades = <?= json_encode($quantidades) ?>;

    // Chart: Produtos por Categoria
    const ctxCategorias = document.getElementById('graficoCategorias').getContext('2d');
    const graficoCategorias = new Chart(ctxCategorias, {
        type: 'pie',
        data: {
            labels: categorias,
            datasets: [{
                label: 'Produtos',
                data: quantidades,
                backgroundColor: [
                    'rgba(54, 162, 235, 0.7)',
                    'rgba(75, 192, 192, 0.7)',
                    'rgba(255, 206, 86, 0.7)',
                    'rgba(255, 99, 132, 0.7)',
                    'rgba(153, 102, 255, 0.7)',
                    'rgba(255, 159, 64, 0.7)'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Gráfico simplificado de entradas x saídas (últimos 5)
    const entradasQtd = <?= json_encode(array_column($ultimasEntradas, 'quantidade')) ?>;
    const saidasQtd = <?= json_encode(array_column($ultimasSaidas, 'quantidade')) ?>;
    const labelsMov = <?= json_encode(range(1, 5)) ?>;

    const ctxMov = document.getElementById('graficoMovimentacao').getContext('2d');
    const graficoMov = new Chart(ctxMov, {
        type: 'bar',
        data: {
            labels: labelsMov,
            datasets: [
                {
                    label: 'Entradas',
                    data: entradasQtd,
                    backgroundColor: 'rgba(40, 167, 69, 0.7)'
                },
                {
                    label: 'Saídas',
                    data: saidasQtd,
                    backgroundColor: 'rgba(220, 53, 69, 0.7)'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' }
            }
        }
    });

    // DataTables
    $(document).ready(function() {
        $('#tabelaEntradas').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json'
            },
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });

        $('#tabelaSaidas').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json'
            },
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
    });

    // Configurações da Tela

    const toggleDark = document.getElementById('toggleDarkMode');
    const fontSizeSelect = document.getElementById('fontSizeSelect');
    const colorThemeSelect = document.getElementById('colorThemeSelect');

    function aplicarPreferencias() {
        // Dark Mode
        const darkMode = localStorage.getItem('darkMode');
        if (darkMode === 'enabled') {
            document.body.classList.add('dark-mode');
            toggleDark.checked = true;
        } else {
            document.body.classList.remove('dark-mode');
            toggleDark.checked = false;
        }

        // Fonte
        const fontSize = localStorage.getItem('fontSize');
        document.body.classList.remove('font-small', 'font-large');
        if (fontSize === 'small') {
            document.body.classList.add('font-small');
            fontSizeSelect.value = 'small';
        } else if (fontSize === 'large') {
            document.body.classList.add('font-large');
            fontSizeSelect.value = 'large';
        } else {
            fontSizeSelect.value = 'default';
        }

        // Tema de Cores
        const colorTheme = localStorage.getItem('colorTheme') || 'default';
        document.body.classList.remove('theme-blue', 'theme-green', 'theme-red');
        if (colorTheme !== 'default') {
            document.body.classList.add(`theme-${colorTheme}`);
        }
        colorThemeSelect.value = colorTheme;
    }

    toggleDark.addEventListener('change', function () {
        if (this.checked) {
            document.body.classList.add('dark-mode');
            localStorage.setItem('darkMode', 'enabled');
        } else {
            document.body.classList.remove('dark-mode');
            localStorage.setItem('darkMode', 'disabled');
        }
    });

    fontSizeSelect.addEventListener('change', function () {
        document.body.classList.remove('font-small', 'font-large');
        if (this.value === 'small') {
            document.body.classList.add('font-small');
            localStorage.setItem('fontSize', 'small');
        } else if (this.value === 'large') {
            document.body.classList.add('font-large');
            localStorage.setItem('fontSize', 'large');
        } else {
            localStorage.setItem('fontSize', 'default');
        }
    });

    colorThemeSelect.addEventListener('change', function () {
        document.body.classList.remove('theme-blue', 'theme-green', 'theme-red');
        if (this.value !== 'default') {
            document.body.classList.add(`theme-${this.value}`);
        }
        localStorage.setItem('colorTheme', this.value);
    });

    document.addEventListener('DOMContentLoaded', aplicarPreferencias);
</script>
<script>
    // Preferências vindas do banco
    const userPreferences = {
        darkMode: <?= json_encode($preferencias['dark_mode']) ?>,
        fontSize: <?= json_encode($preferencias['font_size']) ?>,
        colorTheme: <?= json_encode($preferencias['color_theme']) ?>
    };

 // Busca com sugestões dropdown
    const telas = <?= json_encode($telas) ?>;
    const searchInput = document.getElementById('search-input');
    const suggestions = document.getElementById('suggestions');

    searchInput.addEventListener('input', () => {
        const val = searchInput.value.toLowerCase().trim();
        if (val.length === 0) {
            suggestions.style.display = 'none';
            suggestions.innerHTML = '';
            return;
        }

        const matches = telas.filter(t => t.nome.toLowerCase().includes(val));
        if (matches.length === 0) {
            suggestions.style.display = 'none';
            suggestions.innerHTML = '';
            return;
        }

        suggestions.innerHTML = matches.map(m => `<li data-url="${m.url}">${m.nome}</li>`).join('');
        suggestions.style.display = 'block';
    });

    suggestions.addEventListener('click', e => {
        if (e.target.tagName === 'LI') {
            const url = e.target.getAttribute('data-url');
            window.location.href = url;
        }
    });

    // Fecha sugestões se clicar fora
    document.addEventListener('click', e => {
        if (!searchInput.contains(e.target) && !suggestions.contains(e.target)) {
            suggestions.style.display = 'none';
        }
    });

</script>

</body>
</html>
