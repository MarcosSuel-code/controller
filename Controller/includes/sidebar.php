<?php
session_start();
require_once 'auth.php';
checkLogin();

$tipo = $_SESSION['usuario_tipo'];
?>

<nav class="sidebar">
    <ul>
        <li><a href="../pages/dashboard.php">Dashboard</a></li>
        <li><a href="../pages/fornecedores.php">Fornecedores</a></li>
        <li><a href="../pages/categorias.php">Categorias</a></li>
        <li><a href="../pages/produtos.php">Produtos</a></li>
        <li><a href="../pages/entradas.php">Entradas</a></li>
        <li><a href="../pages/saidas.php">Saídas</a></li>
        <li><a href="../pages/relatorios.php">Relatórios</a></li>
        <?php if ($tipo === 'admin'): ?>
            <li><a href="../pages/usuarios.php">Usuários</a></li>
        <?php endif; ?>
    </ul>
</nav>


<nav class="sidebar">
    <h2>ControlSist</h2>
    <ul>
        <li><a href="dashboard.php">🏠 Dashboard</a></li>
        <li><a href="produtos.php">📦 Produtos</a></li>
        <li><a href="fornecedores.php">🏢 Fornecedores</a></li>
        <li><a href="entradas.php">➕ Entrada de Mercadorias</a></li>
        <li><a href="saidas.php">➖ Saída de Mercadorias</a></li>
        <li><a href="categorias.php">🗂️ Categorias</a></li>
        <li><a href="tipos_saida.php">🚚 Tipos de Saída</a></li>
        <li><a href="relatorios.php">📑 Relatórios</a></li>
        <li><a href="usuarios.php">👥 Usuários</a></li>
        <li><a href="../logout.php">🔒 Sair</a></li>
    </ul>
</nav>



