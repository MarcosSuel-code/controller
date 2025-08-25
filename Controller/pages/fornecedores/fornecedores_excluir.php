<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';

$id = $_GET['id'] ?? null;

if ($id) {
    // Remover fornecedor pelo id
    $sql = "DELETE FROM fornecedores WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
}

// Redireciona pra lista
header("Location: fornecedores.php");
exit();
