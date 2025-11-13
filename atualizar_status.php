<?php
require_once __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$novo = $_GET['status'] ?? '';

if ($id <= 0 || !in_array($novo, ['Aberta','Em andamento','Finalizada'])) {
    set_flash('danger', 'Parâmetros inválidos para atualização.');
    header('Location: index.php');
    exit;
}

// Update status
$stmt = $pdo->prepare('UPDATE demandas SET status = ? WHERE id = ?');
$stmt->execute([$novo, $id]);

// If finalized, add an automatic andamento
if ($novo === 'Finalizada') {
    $usuario = $_SESSION['user'] ?? 'sistema';
    $descricao = "Demanda finalizada por {$usuario}";
    $ins = $pdo->prepare('INSERT INTO andamentos (id_demanda, data_hora, usuario, descricao) VALUES (?, NOW(), ?, ?)');
    $ins->execute([$id, $usuario, $descricao]);
}

set_flash('success', 'Status atualizado com sucesso.');
header('Location: detalhes_demanda.php?id=' . $id);
exit;
