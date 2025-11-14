<?php
// Debug inicial
file_put_contents('/tmp/debug_demanda.log', date('Y-m-d H:i:s') . " - Iniciando processar_demanda.php\n", FILE_APPEND);

require_once __DIR__ . '/config.php';

file_put_contents('/tmp/debug_demanda.log', "Config carregado\n", FILE_APPEND);

// Verificar se usuário está logado
if (!isset($_SESSION['user'])) {
    file_put_contents('/tmp/debug_demanda.log', "Usuário não logado - redirecionando\n", FILE_APPEND);
    header('Location: login.php');
    exit;
}

file_put_contents('/tmp/debug_demanda.log', "Usuário logado: " . $_SESSION['user'] . "\n", FILE_APPEND);

// Verificar se é uma requisição POST válida
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    file_put_contents('/tmp/debug_demanda.log', "Método não é POST: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
    set_flash('danger', 'Método de requisição inválido.');
    header('Location: index.php');
    exit;
}

file_put_contents('/tmp/debug_demanda.log', "Método POST confirmado\n", FILE_APPEND);
file_put_contents('/tmp/debug_demanda.log', "POST data: " . print_r($_POST, true) . "\n", FILE_APPEND);

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if (empty($action) || $id <= 0) {
    file_put_contents('/tmp/debug_demanda.log', "Parâmetros inválidos: action=$action, id=$id\n", FILE_APPEND);
    set_flash('danger', 'Parâmetros inválidos.');
    header('Location: index.php');
    exit;
}

file_put_contents('/tmp/debug_demanda.log', "Action: $action, ID: $id\n", FILE_APPEND);

if ($action === 'edit' && $id > 0) {
    file_put_contents('/tmp/debug_demanda.log', "Iniciando edição\n", FILE_APPEND);
    
    // Editar demanda
    $servico = trim($_POST['servico'] ?? '');
    $setor = trim($_POST['setor'] ?? '');
    $solicitante = trim($_POST['solicitante'] ?? '');
    $status = $_POST['status'] ?? '';
    $prioridade = $_POST['prioridade'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');
    
    if (empty($servico) || empty($setor) || empty($solicitante)) {
        file_put_contents('/tmp/debug_demanda.log', "Campos obrigatórios vazios\n", FILE_APPEND);
        set_flash('danger', 'Preencha todos os campos obrigatórios.');
        header('Location: detalhes_demanda.php?id=' . $id);
        exit;
    }
    
    try {
        file_put_contents('/tmp/debug_demanda.log', "Executando UPDATE\n", FILE_APPEND);
        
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
            file_put_contents('/tmp/debug_demanda.log', "UPDATE bem-sucedido\n", FILE_APPEND);
            set_flash('success', 'Demanda atualizada com sucesso!');
        } else {
            file_put_contents('/tmp/debug_demanda.log', "UPDATE falhou\n", FILE_APPEND);
            set_flash('danger', 'Erro ao atualizar demanda.');
        }
        
    } catch (PDOException $e) {
        file_put_contents('/tmp/debug_demanda.log', "Erro PDO: " . $e->getMessage() . "\n", FILE_APPEND);
        error_log("Erro ao atualizar demanda: " . $e->getMessage());
        set_flash('danger', 'Erro interno. Tente novamente.');
    }
    
    file_put_contents('/tmp/debug_demanda.log', "Redirecionando para detalhes_demanda.php?id=$id\n", FILE_APPEND);
    header('Location: detalhes_demanda.php?id=' . $id);
    exit;
    
} elseif ($action === 'delete' && $id > 0) {
    file_put_contents('/tmp/debug_demanda.log', "Iniciando exclusão\n", FILE_APPEND);
    
    // Excluir demanda (e seus andamentos em cascata)
    try {
        $stmt = $pdo->prepare('DELETE FROM demandas WHERE id = ?');
        $result = $stmt->execute([$id]);
        
        if ($result) {
            file_put_contents('/tmp/debug_demanda.log', "DELETE bem-sucedido\n", FILE_APPEND);
            set_flash('success', 'Demanda excluída com sucesso!');
            header('Location: index.php');
        } else {
            file_put_contents('/tmp/debug_demanda.log', "DELETE falhou\n", FILE_APPEND);
            set_flash('danger', 'Erro ao excluir demanda.');
            header('Location: detalhes_demanda.php?id=' . $id);
        }
        
    } catch (PDOException $e) {
        file_put_contents('/tmp/debug_demanda.log', "Erro PDO na exclusão: " . $e->getMessage() . "\n", FILE_APPEND);
        error_log("Erro ao excluir demanda: " . $e->getMessage());
        set_flash('danger', 'Erro interno. Tente novamente.');
        header('Location: detalhes_demanda.php?id=' . $id);
    }
    exit;
    
} else {
    file_put_contents('/tmp/debug_demanda.log', "Ação não reconhecida\n", FILE_APPEND);
    set_flash('danger', 'Ação inválida.');
    header('Location: index.php');
    exit;
}

file_put_contents('/tmp/debug_demanda.log', "Fim do script\n", FILE_APPEND);
?>