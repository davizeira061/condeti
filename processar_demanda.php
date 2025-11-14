<?php
require_once __DIR__ . '/config.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Verificar se é uma requisição POST válida
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('danger', 'Acesso direto não permitido.');
    header('Location: index.php');
    exit;
}

// Debug básico - pode ser removido depois
error_log("processar_demanda.php: POST recebido de " . ($_SERVER['HTTP_REFERER'] ?? 'desconhecido'));

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if (empty($action) || $id <= 0) {
    set_flash('danger', 'Parâmetros inválidos.');
    header('Location: index.php');
    exit;
}

if ($action === 'edit' && $id > 0) {
    // Editar demanda
    $servico = trim($_POST['servico'] ?? '');
    $setor = trim($_POST['setor'] ?? '');
    $solicitante = trim($_POST['solicitante'] ?? '');
    $status = $_POST['status'] ?? '';
    $prioridade = $_POST['prioridade'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');
    
    if (empty($servico) || empty($setor) || empty($solicitante)) {
        set_flash('danger', 'Preencha todos os campos obrigatórios.');
        header('Location: detalhes_demanda.php?id=' . $id);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare('
            UPDATE demandas SET 
                servico = ?, 
                setor = ?, 
                solicitante = ?, 
                status = ?, 
                prioridade = ?, 
                descricao = ?,
                data_atualizacao = NOW()
            WHERE id = ?
        ');
        
        $result = $stmt->execute([$servico, $setor, $solicitante, $status, $prioridade, $descricao, $id]);
        
        if ($result) {
            set_flash('success', 'Demanda atualizada com sucesso!');
        } else {
            set_flash('danger', 'Erro ao atualizar demanda.');
        }
        
    } catch (PDOException $e) {
        error_log("Erro ao atualizar demanda: " . $e->getMessage());
        set_flash('danger', 'Erro interno. Tente novamente.');
    }
    
    header('Location: detalhes_demanda.php?id=' . $id);
    exit;
    
} elseif ($action === 'delete' && $id > 0) {
    // Excluir demanda (e seus andamentos em cascata)
    try {
        $stmt = $pdo->prepare('DELETE FROM demandas WHERE id = ?');
        $result = $stmt->execute([$id]);
        
        if ($result) {
            set_flash('success', 'Demanda excluída com sucesso!');
            header('Location: index.php');
        } else {
            set_flash('danger', 'Erro ao excluir demanda.');
            header('Location: detalhes_demanda.php?id=' . $id);
        }
        
    } catch (PDOException $e) {
        error_log("Erro ao excluir demanda: " . $e->getMessage());
        set_flash('danger', 'Erro interno. Tente novamente.');
        header('Location: detalhes_demanda.php?id=' . $id);
    }
    exit;
    
} else {
    set_flash('danger', 'Ação inválida.');
    header('Location: index.php');
    exit;
}
?>