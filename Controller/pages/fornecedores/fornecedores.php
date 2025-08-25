<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';

// Pegar todos fornecedores
$sql = "SELECT * FROM fornecedores ORDER BY nome";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>Fornecedores - ControlSist</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 15px;
            background: #f9f9f9;
            color: #333;
        }
        h1 {
            color: #2c3e50;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #2980b9;
            color: white;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .actions button,
        .actions a {
            margin-right: 5px;
            padding: 6px 12px;
            font-size: 14px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            color: white;
        }
        .actions .edit {
            background-color: #27ae60;
        }
        .actions .delete {
            background-color: #c0392b;
        }
        .actions button:hover,
        .actions a:hover {
            opacity: 0.8;
        }
        @media (max-width: 600px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }
            th {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            tr {
                margin-bottom: 1rem;
                background: white;
                padding: 10px;
                border-radius: 8px;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            td {
                border: none;
                position: relative;
                padding-left: 50%;
                white-space: pre-wrap;
            }
            td:before {
                position: absolute;
                top: 12px;
                left: 15px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                font-weight: bold;
                color: #555;
            }
            td:nth-of-type(1):before { content: "Nome"; }
            td:nth-of-type(2):before { content: "Contato"; }
            td:nth-of-type(3):before { content: "Email"; }
            td:nth-of-type(4):before { content: "Telefone"; }
            td:nth-of-type(5):before { content: "Ações"; }
            .actions button, .actions a {
                margin: 5px 5px 0 0;
            }
        }
        a.novo {
            display: inline-block;
            margin-bottom: 15px;
            background-color: #2980b9;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
        }
        a.novo:hover {
            opacity: 0.8;
        }
    </style>
    <script>
        function confirmarExclusao(id, nome) {
            if (confirm(`Tem certeza que deseja excluir o fornecedor "${nome}"?`)) {
                window.location.href = 'fornecedores_excluir.php?id=' + id;
            }
        }
    </script>
</head>
<body>

<h1>Fornecedores</h1>

<a class="novo" href="fornecedores_cadastrar.php">+ Novo Fornecedor</a>

<table>
    <thead>
        <tr>
            <th>Nome</th>
            <th>Contato</th>
            <th>Email</th>
            <th>Telefone</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($fornecedores) === 0): ?>
            <tr><td colspan="5" style="text-align:center;">Nenhum fornecedor cadastrado.</td></tr>
        <?php else: ?>
            <?php foreach($fornecedores as $f): ?>
                <tr>
                    <td><?= htmlspecialchars($f['nome']) ?></td>
                    <td><?= htmlspecialchars($f['contato']) ?></td>
                    <td><?= htmlspecialchars($f['email']) ?></td>
                    <td><?= htmlspecialchars($f['telefone']) ?></td>
                    <td class="actions">
                        <a href="fornecedores_editar.php?id=<?= $f['id'] ?>" class="edit">Editar</a>
                        <button class="delete" onclick="confirmarExclusao(<?= $f['id'] ?>, '<?= addslashes($f['nome']) ?>')">Excluir</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
