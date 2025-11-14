<?php
require_once __DIR__ . '/config.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Verificar se é uma requisição POST válida
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('danger', 'Método de requisição inválido.');
    header('Location: index.php');
    exit;
}

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);
$demanda_id = (int)($_POST['demanda_id'] ?? 0);

if (empty($action) || $id <= 0 || $demanda_id <= 0) {
    set_flash('danger', 'Parâmetros inválidos.');
    header('Location: index.php');
    exit;
}

if ($action === 'edit' && $id > 0) {
    // Editar andamento
    $descricao = trim($_POST['descricao'] ?? '');
    
    if (empty($descricao)) {
        set_flash('danger', 'A descrição do andamento é obrigatória.');
        header('Location: detalhes_demanda.php?id=' . $demanda_id);
        exit;
    }
    
    $stmt = $pdo->prepare('UPDATE andamentos SET descricao = ? WHERE id = ?');
    
    if ($stmt->execute([$descricao, $id])) {
        set_flash('success', 'Andamento atualizado com sucesso!');
    } else {
        set_flash('danger', 'Erro ao atualizar andamento.');
    }
    
    header('Location: detalhes_demanda.php?id=' . $demanda_id);
    exit;
    
} elseif ($action === 'delete' && $id > 0) {
    // Excluir andamento
    $stmt = $pdo->prepare('DELETE FROM andamentos WHERE id = ?');
    
    if ($stmt->execute([$id])) {
        set_flash('success', 'Andamento excluído com sucesso!');
    } else {
        set_flash('danger', 'Erro ao excluir andamento.');
    }
    
    header('Location: detalhes_demanda.php?id=' . $demanda_id);
    exit;
    
} else {
    set_flash('danger', 'Ação inválida.');
    header('Location: index.php');
    exit;
}
?>