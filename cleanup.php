<?php
/**
 * SCRIPT DE LIMPEZA - Gestão de Demandas
 * 
 * Remove arquivos desnecessários após instalação
 * Execute apenas após confirmar que o sistema está funcionando
 */

// Verificar se o sistema foi instalado
if (!file_exists(__DIR__ . '/config.php')) {
    die('❌ Sistema ainda não foi instalado. Execute install.php primeiro.');
}

// Verificar se config.php tem a marca de instalação completa
$config_content = file_get_contents(__DIR__ . '/config.php');
if (strpos($config_content, 'INSTALACAO_COMPLETA') === false) {
    die('❌ Instalação não foi concluída. Execute install.php primeiro.');
}

$files_to_remove = [
    'setup.php',           // Instalador antigo
    'migrate_admin.php',   // Script de migração
    'db/init.sql',        // SQL inicial (opcional)
    'install.php',        // Este instalador
    'cleanup.php'         // Este próprio script
];

$directories_to_remove = [
    'db/'                 // Diretório DB (se vazio)
];

$removed_files = [];
$removed_dirs = [];
$errors = [];

?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Limpeza - Gestão de Demandas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow border-0">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0">
                            <i class="bi bi-trash3 me-2"></i>Limpeza do Sistema
                        </h4>
                    </div>
                    <div class="card-body">
                        
                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])): ?>
                            
                            <!-- Executar limpeza -->
                            <div class="alert alert-info">
                                <i class="bi bi-hourglass-split me-2"></i>Executando limpeza...
                            </div>
                            
                            <?php
                            // Remover arquivos
                            foreach ($files_to_remove as $file) {
                                $file_path = __DIR__ . '/' . $file;
                                if (file_exists($file_path)) {
                                    if (unlink($file_path)) {
                                        $removed_files[] = $file;
                                    } else {
                                        $errors[] = "Não foi possível remover: $file";
                                    }
                                }
                            }
                            
                            // Remover diretórios vazios
                            foreach ($directories_to_remove as $dir) {
                                $dir_path = __DIR__ . '/' . $dir;
                                if (is_dir($dir_path) && count(scandir($dir_path)) == 2) { // apenas . e ..
                                    if (rmdir($dir_path)) {
                                        $removed_dirs[] = $dir;
                                    } else {
                                        $errors[] = "Não foi possível remover diretório: $dir";
                                    }
                                }
                            }
                            ?>
                            
                            <!-- Resultados -->
                            <?php if (!empty($removed_files)): ?>
                                <div class="alert alert-success">
                                    <h6><i class="bi bi-check-circle me-2"></i>Arquivos removidos:</h6>
                                    <ul class="mb-0">
                                        <?php foreach ($removed_files as $file): ?>
                                            <li><code><?= htmlspecialchars($file) ?></code></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($removed_dirs)): ?>
                                <div class="alert alert-success">
                                    <h6><i class="bi bi-folder-x me-2"></i>Diretórios removidos:</h6>
                                    <ul class="mb-0">
                                        <?php foreach ($removed_dirs as $dir): ?>
                                            <li><code><?= htmlspecialchars($dir) ?></code></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-warning">
                                    <h6><i class="bi bi-exclamation-triangle me-2"></i>Avisos:</h6>
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-success">
                                <h5><i class="bi bi-check-lg me-2"></i>Limpeza Concluída!</h5>
                                <p class="mb-2">O sistema foi otimizado e arquivos desnecessários foram removidos.</p>
                                <strong>Espaço economizado:</strong> ~<?= number_format(array_sum(array_map('filesize', array_filter(array_map(function($f) { return __DIR__ . '/' . $f; }, $files_to_remove), 'file_exists'))) / 1024, 1) ?> KB
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="index.php" class="btn btn-success btn-lg">
                                    <i class="bi bi-house me-2"></i>Acessar Sistema
                                </a>
                                <a href="login.php" class="btn btn-outline-primary">
                                    <i class="bi bi-person-circle me-2"></i>Página de Login
                                </a>
                            </div>
                            
                        <?php else: ?>
                            
                            <!-- Formulário de confirmação -->
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-exclamation-triangle me-2"></i>Atenção!</h6>
                                <p class="mb-0">Esta ação removerá arquivos de instalação e configuração que não são mais necessários.</p>
                            </div>
                            
                            <h6>Arquivos que serão removidos:</h6>
                            <ul class="list-group mb-4">
                                <?php foreach ($files_to_remove as $file): ?>
                                    <?php if (file_exists(__DIR__ . '/' . $file)): ?>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><code><?= htmlspecialchars($file) ?></code></span>
                                            <span class="badge bg-warning">Existente</span>
                                        </li>
                                    <?php else: ?>
                                        <li class="list-group-item d-flex justify-content-between text-muted">
                                            <span><code><?= htmlspecialchars($file) ?></code></span>
                                            <span class="badge bg-secondary">Não existe</span>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                            
                            <div class="alert alert-info">
                                <h6><i class="bi bi-info-circle me-2"></i>Recomendações:</h6>
                                <ul class="mb-0">
                                    <li>✅ Faça backup antes de prosseguir</li>
                                    <li>✅ Teste todas as funcionalidades do sistema</li>
                                    <li>✅ Confirme que o login está funcionando</li>
                                    <li>✅ Execute apenas após instalação completa</li>
                                </ul>
                            </div>
                            
                            <form method="post">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="confirmBackup" required>
                                    <label class="form-check-label" for="confirmBackup">
                                        Confirmo que fiz backup do sistema
                                    </label>
                                </div>
                                
                                <div class="form-check mb-4">
                                    <input class="form-check-input" type="checkbox" id="confirmTesting" required>
                                    <label class="form-check-label" for="confirmTesting">
                                        Confirmo que testei todas as funcionalidades
                                    </label>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" name="confirm" class="btn btn-warning btn-lg">
                                        <i class="bi bi-trash3 me-2"></i>Executar Limpeza
                                    </button>
                                    <a href="index.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left me-2"></i>Cancelar e Voltar
                                    </a>
                                </div>
                            </form>
                            
                        <?php endif; ?>
                        
                    </div>
                </div>
                
                <!-- Informações adicionais -->
                <div class="mt-4">
                    <div class="card border-0 bg-transparent">
                        <div class="card-body text-center">
                            <h6 class="text-muted">Sistema de Gestão de Demandas</h6>
                            <p class="small text-muted mb-0">
                                Desenvolvido com PHP, MySQL e Bootstrap 5<br>
                                Otimizado para hospedagem compartilhada e PWA
                            </p>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</body>
</html>