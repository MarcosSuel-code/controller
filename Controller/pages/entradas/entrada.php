<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

require_once '../../config/database.php';

// Pegar lista de produtos e fornecedores para os selects
$produtos = $pdo->query("SELECT id, descricao FROM produtos ORDER BY descricao")->fetchAll(PDO::FETCH_ASSOC);
$fornecedores = $pdo->query("SELECT id, nome FROM fornecedores ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

// Inserção da entrada (se for POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produto_id = $_POST['produto_id'] ?? null;
    $fornecedor_id = $_POST['fornecedor_id'] ?? null;
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $data_entrada = $_POST['data_entrada'] ?? date('Y-m-d');

    if ($produto_id && $fornecedor_id && $quantidade > 0) {
        $pdo->beginTransaction();
        try {
            // Inserir entrada
            $stmt = $pdo->prepare("INSERT INTO entradas (produto_id, fornecedor_id, quantidade, data_entrada) VALUES (?, ?, ?, ?)");
            $stmt->execute([$produto_id, $fornecedor_id, $quantidade, $data_entrada]);

            // Atualizar estoque
            $stmt = $pdo->prepare("UPDATE produtos SET estoque = estoque + ? WHERE id = ?");
            $stmt->execute([$quantidade, $produto_id]);

            $pdo->commit();
            $mensagem = "Entrada registrada com sucesso!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = "Erro ao registrar entrada: " . $e->getMessage();
        }
    } else {
        $erro = "Preencha todos os campos corretamente.";
    }
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>Entrada de Mercadorias - ControlSist</title>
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
    </style>
</head>
<body>

<div class="d-flex">
    <nav id="sidebar" class="bg-dark">
        <div class="p-3">
            <h3>ControlSist</h3>
            <ul class="nav flex-column">
                <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                <li class="nav-item"><a href="produtos.php" class="nav-link">Produtos</a></li>
                <li class="nav-item"><a href="fornecedores.php" class="nav-link">Fornecedores</a></li>
                <li class="nav-item"><a href="entrada_mercadoria.php" class="nav-link active">Entrada de Mercadorias</a></li>
                <li class="nav-item"><a href="saida_mercadoria.php" class="nav-link">Saída de Mercadorias</a></li>
                <li class="nav-item"><a href="relatorios.php" class="nav-link">Relatórios</a></li>
                <li class="nav-item mt-3"><a href="logout.php" class="nav-link text-danger">Sair</a></li>
            </ul>
        </div>
    </nav>

    <div id="content" class="flex-grow-1">
        <button id="menu-toggle" class="btn btn-primary d-md-none mb-3">☰ Menu</button>

        <h1>Entrada de Mercadorias</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($mensagem) ?></div>
        <?php endif; ?>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" class="mb-4">
            <div class="mb-3">
                <label for="produto_id" class="form-label">Produto:</label>
                <select name="produto_id" id="produto_id" class="form-select" required>
                    <option value="">-- Selecione o produto --</option>
                    <?php foreach ($produtos as $produto): ?>
                        <option value="<?= $produto['id'] ?>"><?= htmlspecialchars($produto['descricao']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="fornecedor_id" class="form-label">Fornecedor:</label>
                <select name="fornecedor_id" id="fornecedor_id" class="form-select" required>
                    <option value="">-- Selecione o fornecedor --</option>
                    <?php foreach ($fornecedores as $fornecedor): ?>
                        <option value="<?= $fornecedor['id'] ?>"><?= htmlspecialchars($fornecedor['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="quantidade" class="form-label">Quantidade:</label>
                <input type="number" name="quantidade" id="quantidade" class="form-control" min="1" required />
            </div>

            <div class="mb-3">
                <label for="data_entrada" class="form-label">Data da Entrada:</label>
                <input type="date" name="data_entrada" id="data_entrada" class="form-control" value="<?= date('Y-m-d') ?>" required />
            </div>

            <button type="submit" class="btn btn-success">Registrar Entrada</button>
        </form>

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
