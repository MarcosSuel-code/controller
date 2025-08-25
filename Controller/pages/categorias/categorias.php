<?php
session_start();

//require_once '../../includes/auth.php';
//checkLogin();

$pdo = require_once '../../config/database.php';

$erro = '';
$sucesso = '';

// Recupera mensagem de sucesso da sessão
if (isset($_SESSION['sucesso'])) {
    $sucesso = $_SESSION['sucesso'];
    unset($_SESSION['sucesso']);
}

// Inserir categoria
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar'])) {
    $nome = trim($_POST['nome'] ?? '');

    if ($nome === '') {
        $erro = "O nome da categoria é obrigatório.";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM categorias WHERE nome = :nome");
        $stmt->execute([':nome' => $nome]);

        if ($stmt->fetchColumn() > 0) {
            $erro = "Essa categoria já existe.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO categorias (nome) VALUES (:nome)");
            if ($stmt->execute([':nome' => $nome])) {
                $_SESSION['sucesso'] = "Categoria cadastrada com sucesso!";
                header("Location: categorias.php");
                exit();
            } else {
                $erro = "Erro ao salvar categoria.";
            }
        }
    }
}

// Excluir categoria
if (isset($_GET['excluir'])) {
    $idExcluir = intval($_GET['excluir']);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM categorias WHERE id = :id");
    $stmt->execute([':id' => $idExcluir]);

    if ($stmt->fetchColumn() > 0) {
        $stmt = $pdo->prepare("DELETE FROM categorias WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
    }

    header("Location: categorias.php");
    exit();
}

// Listar categorias
$stmt = $pdo->query("SELECT * FROM categorias ORDER BY nome ASC");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<style>
    .main-content {
        padding: 20px;
    }
    .error {
        color: red;
        margin-bottom: 10px;
    }
    .success {
        color: green;
        margin-bottom: 10px;
    }
    input, button {
        padding: 6px;
        margin-top: 5px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    th, td {
        border: 1px solid #ccc;
        padding: 8px;
    }
    th {
        background-color: #f2f2f2;
    }
</style>

<div class="main-content">
    <h2>Cadastro de Categorias</h2>

    <?php if ($erro): ?>
        <p class="error"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <?php if ($sucesso): ?>
        <p class="success"><?= htmlspecialchars($sucesso) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Nome *</label><br>
        <input type="text" name="nome" required />
        <br>
        <button type="submit" name="salvar">Salvar</button>
    </form>

    <h3>Categorias Cadastradas</h3>
    <table>
        <thead>
            <tr>
                <th>Nome</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['nome']) ?></td>
                    <td>
                        <a href="categorias.php?excluir=<?= $c['id'] ?>" onclick="return confirm('Excluir esta categoria?');">Excluir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($categorias)): ?>
                <tr><td colspan="2">Nenhuma categoria cadastrada.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
