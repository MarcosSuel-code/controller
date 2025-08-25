<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: inicial.php");
    exit();
}

require_once '../../config/database.php';

// Cadastrar produto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $descricao = trim($_POST['descricao'] ?? '');
    $fornecedor_id = $_POST['fornecedor_id'] ?? null;
    $categoria_id = $_POST['categoria_id'] ?? null;
    $estoque = intval($_POST['estoque'] ?? 0);
    $preco = floatval(str_replace(',', '.', $_POST['preco'] ?? 0));

    if ($descricao && $fornecedor_id && $categoria_id && $estoque >= 0 && $preco >= 0) {
        $stmt = $pdo->prepare("INSERT INTO produtos (descricao, fornecedor_id, categoria_id, estoque, preco) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$descricao, $fornecedor_id, $categoria_id, $estoque, $preco]);
        
        // Redireciona para evitar duplicação no refresh
        header("Location: produtos.php?msg=Produto cadastrado com sucesso!");
        exit();
    } else {
        $erro = "Preencha todos os campos corretamente.";
    }
}


// Buscar fornecedores para select
$fornecedores = $pdo->query("SELECT id, nome FROM fornecedores ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
// Buscar categorias para select
$categorias = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
// Buscar produtos para listagem

$produtos = $pdo->query("
    SELECT p.id, p.descricao, f.nome AS fornecedor_nome, c.nome AS categoria_nome, p.estoque, p.preco 
    FROM produtos p
    LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
    LEFT JOIN categorias c ON p.categoria_id = c.id
    ORDER BY p.descricao
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>Produtos - ControlSist</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        #sidebar {
            min-width: 220px;
            max-width: 220px;
            background: #343a40;
            color: white;
            height: 100vh;
        }
        #sidebar .nav-link {
            color: white;
        }
        #sidebar .nav-link.active {
            background-color: #495057;
        }
        #content {
            padding: 20px;
        }
        @media (max-width: 768px) {
            #sidebar {
                position: fixed;
                top: 0;
                left: -220px;
                transition: all 0.3s;
                z-index: 1030;
            }
            #sidebar.show {
                left: 0;
            }
            #content {
                padding: 20px 10px;
            }
        }
        table th, table td {
            vertical-align: middle !important;
        }
    </style>
</head>
<body>

<div class="d-flex">
    <nav id="sidebar" class="bg-dark">
        <div class="p-3">
            <h3>ControlSist</h3>
            <ul class="nav flex-column">
                <li class="nav-item"><a href="../inicial.php" class="nav-link">Início</a></li>
                <li class="nav-item"><a href="../categorias.php" class="nav-link active">Categorias</a></li>
                <li class="nav-item"><a href="../entradas/entrada.php" class="nav-link">Entradas</a></li>
                <li class="nav-item"><a href="../saidas/saida.php" class="nav-link">Saídas</a></li>
                <li class="nav-item"><a href="../relatorios.php" class="nav-link">Relatórios</a></li>
                <li class="nav-item mt-3"><a href="../logout.php" class="nav-link text-danger">Sair</a></li>
            </ul>
        </div>
    </nav>

    <div id="content" class="flex-grow-1">
        <button id="menu-toggle" class="btn btn-primary d-md-none mb-3">☰ Menu</button>

        <h1>Produtos</h1>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>

        <?php if (!empty($mensagem)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($mensagem) ?></div>
        <?php endif; ?>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <!-- Formulário de cadastro -->
        <form method="POST" class="mb-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="descricao" class="form-label">Descrição do Produto:</label>
                    <input type="text" name="descricao" id="descricao" class="form-control" required />
                </div>

                <div class="col-md-4">
                    <label for="fornecedor_id" class="form-label">Fornecedor:</label>
                    <select name="fornecedor_id" id="fornecedor_id" class="form-select" required>
                        <option value="">-- Selecione o fornecedor --</option>
                        <?php foreach ($fornecedores as $fornecedor): ?>
                            <option value="<?= $fornecedor['id'] ?>"><?= htmlspecialchars($fornecedor['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="categoria_id" class="form-label">Categoria:</label>
                    <select name="categoria_id" id="categoria_id" class="form-select" required>
                        <option value="">-- Selecione a categoria --</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="estoque" class="form-label">Estoque Inicial:</label>
                    <input type="number" name="estoque" id="estoque" class="form-control" min="0" required />
                </div>

                <div class="col-md-2">
                    <label for="preco" class="form-label">Preço:</label>
                    <input type="text" name="preco" id="preco" class="form-control" placeholder="Ex: 10.50" required />
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Cadastrar Produto</button>
                </div>
            </div>
        </form>

        <!-- Tabela de produtos -->
        <h2>Produtos Cadastrados</h2>
        <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Descrição</th>
                        <th>Fornecedor</th>
                        <th>Categoria</th>
                        <th>Estoque</th>
                        <th>Preço</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($produtos) === 0): ?>
                        <tr><td colspan="6" class="text-center">Nenhum produto cadastrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $produto): ?>
                            <tr>
                                <td><?= htmlspecialchars($produto['descricao']) ?></td>
                                <td><?= htmlspecialchars($produto['fornecedor_nome']) ?></td>
                                <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                <td><?= $produto['estoque'] ?></td>
                                <td>R$ <?= number_format($produto['preco'], 2, ',', '.') ?></td>
                                <td>
                                    <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                                    <a href="excluir_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-danger"
                                       onclick="return confirm('Tem certeza que deseja excluir este produto?');">Excluir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => {
        sidebar.classList.toggle('show');
    });
</script>

</body>
</html>
