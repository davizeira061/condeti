<?php
/**
 * LIMPAR DEMANDAS - Gestão de Demandas
 * 
 * Remove todas as demandas e andamentos do banco
 * Mantém usuários e estrutura das tabelas
 */

require_once __DIR__ . '/config.php';

// Verificar se é admin
if (!isset($_SESSION['user']) || !is_admin()) {
    die('❌ Acesso negado. Apenas administradores podem limpar o banco.');
}

$action = $_GET['action'] ?? '';
$confirm = $_POST['confirm'] ?? '';

?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Limpar Demandas - Gestão de Demandas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                
                <?php if ($action === 'execute' && $confirm === 'LIMPAR'): ?>
                    
                    <!-- Executar limpeza -->
                    <div class="card shadow border-0">
                        <div class="card-header bg-danger text-white">
                            <h4 class="mb-0">
                                <i class="bi bi-trash3-fill me-2"></i>Executando Limpeza...
                            </h4>
                        </div>
                        <div class="card-body">
                            
                            <?php
                            try {
                                // Contar dados antes da limpeza
                                $stmt = $pdo->query('SELECT COUNT(*) as count FROM andamentos');
                                $andamentos_count = $stmt->fetch()['count'];
                                
                                $stmt = $pdo->query('SELECT COUNT(*) as count FROM demandas');
                                $demandas_count = $stmt->fetch()['count'];
                                
                                // Iniciar transação
                                $pdo->beginTransaction();
                                
                                // Limpar andamentos primeiro (devido à FK)
                                $pdo->exec('DELETE FROM andamentos');
                                echo '<div class="alert alert-success">✅ ' . $andamentos_count . ' andamentos removidos</div>';
                                
                                // Limpar demandas
                                $pdo->exec('DELETE FROM demandas');
                                echo '<div class="alert alert-success">✅ ' . $demandas_count . ' demandas removidas</div>';
                                
                                // Reset AUTO_INCREMENT (opcional)
                                $pdo->exec('ALTER TABLE demandas AUTO_INCREMENT = 1');
                                $pdo->exec('ALTER TABLE andamentos AUTO_INCREMENT = 1');
                                echo '<div class="alert alert-info">✅ Contadores de ID resetados</div>';
                                
                                // Confirmar transação
                                $pdo->commit();
                                
                                echo '<div class="alert alert-success border-success">
                                        <h5><i class="bi bi-check-circle-fill me-2"></i>Limpeza Concluída!</h5>
                                        <p class="mb-2">Todas as demandas e andamentos foram removidos com sucesso.</p>
                                        <strong>Total removido:</strong> ' . $demandas_count . ' demandas + ' . $andamentos_count . ' andamentos
                                      </div>';
                                
                            } catch (PDOException $e) {
                                $pdo->rollBack();
                                echo '<div class="alert alert-danger">
                                        <h6><i class="bi bi-exclamation-triangle me-2"></i>Erro na limpeza:</h6>
                                        <p class="mb-0">' . htmlspecialchars($e->getMessage()) . '</p>
                                      </div>';
                            }
                            ?>
                            
                            <div class="d-grid gap-2 mt-4">
                                <a href="index.php" class="btn btn-success btn-lg">
                                    <i class="bi bi-house me-2"></i>Voltar ao Sistema
                                </a>
                                <a href="nova_demanda.php" class="btn btn-primary">
                                    <i class="bi bi-plus-lg me-2"></i>Criar Primeira Demanda
                                </a>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    
                    <!-- Formulário de confirmação -->
                    <div class="card shadow border-0">
                        <div class="card-header bg-warning text-dark">
                            <h4 class="mb-0">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>Limpar Todas as Demandas
                            </h4>
                        </div>
                        <div class="card-body">
                            
                            <?php
                            // Mostrar estatísticas atuais
                            try {
                                $stmt = $pdo->query('SELECT COUNT(*) as count FROM demandas');
                                $demandas_total = $stmt->fetch()['count'];
                                
                                $stmt = $pdo->query('SELECT COUNT(*) as count FROM andamentos');
                                $andamentos_total = $stmt->fetch()['count'];
                                
                                $stmt = $pdo->query('SELECT status, COUNT(*) as count FROM demandas GROUP BY status');
                                $status_counts = $stmt->fetchAll();
                            } catch (PDOException $e) {
                                $demandas_total = 0;
                                $andamentos_total = 0;
                                $status_counts = [];
                            }
                            ?>
                            
                            <div class="alert alert-danger">
                                <h6><i class="bi bi-exclamation-triangle me-2"></i>⚠️ AÇÃO IRREVERSÍVEL ⚠️</h6>
                                <p class="mb-0">Esta ação removerá <strong>TODAS</strong> as demandas e andamentos do banco de dados. Os usuários serão mantidos.</p>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h5 class="card-title text-primary"><?= $demandas_total ?></h5>
                                            <p class="card-text">Demandas Total</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h5 class="card-title text-info"><?= $andamentos_total ?></h5>
                                            <p class="card-text">Andamentos Total</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h5 class="card-title text-success"><?= count($status_counts) ?></h5>
                                            <p class="card-text">Status Diferentes</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($status_counts)): ?>
                                <h6>Demandas por status:</h6>
                                <ul class="list-group mb-4">
                                    <?php foreach ($status_counts as $status): ?>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><?= htmlspecialchars($status['status']) ?></span>
                                            <span class="badge bg-secondary rounded-pill"><?= $status['count'] ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            
                            <div class="alert alert-info">
                                <h6><i class="bi bi-info-circle me-2"></i>O que será mantido:</h6>
                                <ul class="mb-0">
                                    <li>✅ Usuários e suas senhas</li>
                                    <li>✅ Estrutura das tabelas</li>
                                    <li>✅ Configurações do sistema</li>
                                </ul>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-trash3 me-2"></i>O que será removido:</h6>
                                <ul class="mb-0">
                                    <li>❌ Todas as demandas (<?= $demandas_total ?>)</li>
                                    <li>❌ Todos os andamentos (<?= $andamentos_total ?>)</li>
                                    <li>❌ Histórico completo</li>
                                </ul>
                            </div>
                            
                            <?php if ($demandas_total > 0): ?>
                                <form method="post" action="?action=execute">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Para confirmar, digite exatamente: <code>LIMPAR</code></label>
                                        <input type="text" name="confirm" class="form-control form-control-lg text-center" 
                                               placeholder="Digite LIMPAR para confirmar" required 
                                               pattern="LIMPAR" title="Digite exatamente LIMPAR">
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="confirmAction" required>
                                        <label class="form-check-label" for="confirmAction">
                                            Confirmo que entendo que esta ação é irreversível
                                        </label>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-danger btn-lg">
                                            <i class="bi bi-trash3-fill me-2"></i>LIMPAR TODAS AS DEMANDAS
                                        </button>
                                        <a href="index.php" class="btn btn-outline-secondary">
                                            <i class="bi bi-arrow-left me-2"></i>Cancelar e Voltar
                                        </a>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-info text-center">
                                    <h6>Não há demandas para limpar</h6>
                                    <p class="mb-2">O banco já está vazio.</p>
                                    <a href="index.php" class="btn btn-primary">
                                        <i class="bi bi-house me-2"></i>Voltar ao Sistema
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                        </div>
                    </div>
                    
                <?php endif; ?>
                
            </div>
        </div>
    </div>
</body>
</html>