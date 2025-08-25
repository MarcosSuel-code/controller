<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// Inclui conexão com o banco de dados
require_once '../../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: produtos.php");
    exit();
}

// Buscar produto pelo ID
$stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ?");
$stmt->execute([$id]);
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produto) {
    header("Location: produtos.php");
    exit();
}

// Buscar fornecedores e categorias
$fornecedores = $pdo->query("SELECT id, nome FROM fornecedores ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$categorias = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $descricao = trim($_POST['descricao'] ?? '');
    $fornecedor_id = filter_input(INPUT_POST, 'fornecedor_id', FILTER_VALIDATE_INT);
    $categoria_id = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
    $estoque = filter_input(INPUT_POST, 'estoque', FILTER_VALIDATE_INT);
    $preco = floatval(str_replace(',', '.', $_POST['preco'] ?? '0'));

    if ($descricao && $fornecedor_id && $categoria_id !== false && $estoque >= 0 && $preco >= 0) {
        $stmt = $pdo->prepare("UPDATE produtos SET descricao = ?, fornecedor_id = ?, categoria_id = ?, estoque = ?, preco = ? WHERE id = ?");
        $stmt->execute([$descricao, $fornecedor_id, $categoria_id, $estoque, $preco, $id]);

        header("Location: produtos.php?msg=Produto atualizado com sucesso");
        exit();
    } else {
        $erro = "Preencha todos os campos corretamente.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Produto - Controller</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
    <h1>Editar Produto</h1>

    <?php if (!empty($erro)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Descrição do Produto:</label>
            <input type="text" name="descricao" class="form-control" value="<?= htmlspecialchars($produto['descricao'] ?? '') ?>" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">Fornecedor:</label>
            <select name="fornecedor_id" class="form-select" required>
                <option value="">-- Selecione --</option>
                <?php foreach ($fornecedores as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $f['id'] == $produto['fornecedor_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label">Categoria:</label>
            <select name="categoria_id" class="form-select" required>
                <option value="">-- Selecione --</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $c['id'] == $produto['categoria_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Estoque:</label>
            <input type="number" name="estoque" class="form-control" min="0" value="<?= (int)$produto['estoque'] ?>" required>
        </div>

        <div class="col-md-3">
            <label class="form-label">Preço:</label>
            <input type="text" name="preco" class="form-control" value="<?= number_format($produto['preco'], 2, ',', '.') ?>" required>
        </div>

        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-success">Salvar Alterações</button>
            <a href="produtos.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</body>
</html>
