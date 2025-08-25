<?php
session_start();
require_once 'auth.php';
checkLogin();
?>

<header class="main-header">
    <div class="logo">
        <h1>ControlSist</h1>
    </div>
    <div class="user-info">
        <span>Olá, <?=htmlspecialchars($_SESSION['usuario_nome'])?></span> |
        <a href="../pages/logout.php">Sair</a>
    </div>
</header>

<?php
if (!isset($_SESSION)) session_start();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>ControlSist</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
