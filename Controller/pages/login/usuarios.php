<?php
require_once '../includes/auth.php';
checkLogin();
if (!isAdmin()) {
    die("Acesso negado.");
}

require_once '../config/database.php';

$error = '';
$success = '';

// Cadastrar novo usuário
if (isset($_POST['salvar'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    if (!$username || !$password) {
        $error = "Preencha usuário e senha.";
    } else {
        // Verificar se username existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE username = :username");
        $stmt->execute([':username' => $username]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Usuário já existe.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, senha, role) VALUES (:username, :senha, :role)");
            $stmt->execute([
                ':username' => $username,
                ':senha' => $hash,
                ':role' => $role
            ]);
            $success = "Usuário criado com sucesso!";
        }
    }
}

// Buscar usuários
$usuarios = $pdo->query("SELECT id, username, role FROM usuarios ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">
    <h2>Gerenciar Usuários</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p class="success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Usuário</label>
        <input type="text" name="username" required />
        <label>Senha</label>
        <input type="password" name="password" required />
        <label>Perfil</label>
        <select name="role">
            <option value="user">Usuário</option>
            <option value="admin">Administrador</option>
        </select>
        <button type="submit" name="salvar">Adicionar Usuário</button>
    </form>

    <h3>Usuários Cadastrados</h3>
    <table>
        <thead>
            <tr>
                <th>Usuário</th>
                <th>Perfil</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
