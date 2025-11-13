<?php
/**
 * Migração: Adicionar coluna is_admin na tabela usuarios
 * Execute este arquivo uma vez para atualizar o sistema
 */

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verificar se a coluna já existe
        $stmt = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'is_admin'");
        $columnExists = $stmt->fetch();
        
        if (!$columnExists) {
            // Adicionar coluna is_admin
            $pdo->exec("ALTER TABLE usuarios ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER ativo");
            echo '<div class="alert alert-success">✓ Coluna is_admin adicionada com sucesso</div>';
            
            // Tornar o usuário admin como administrador
            $pdo->exec("UPDATE usuarios SET is_admin = 1 WHERE username = 'admin'");
            echo '<div class="alert alert-success">✓ Usuário admin definido como administrador</div>';
            
            echo '<div class="alert alert-info">
                    <strong>Migração concluída!</strong><br>
                    Agora você pode gerenciar permissões de admin na página de usuários.<br>
                    <a href="usuarios.php" class="btn btn-primary btn-sm mt-2">Ir para Usuários</a>
                  </div>';
        } else {
            echo '<div class="alert alert-warning">A coluna is_admin já existe no banco de dados.</div>';
        }
        
    } catch (PDOException $e) {
        echo '<div class="alert alert-danger">Erro: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração - Adicionar is_admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0">🔧 Migração do Sistema</h4>
                    </div>
                    <div class="card-body">
                        <p>Esta migração irá adicionar a coluna <code>is_admin</code> na tabela usuarios para gerenciar permissões de administrador.</p>
                        
                        <div class="alert alert-info">
                            <strong>O que será feito:</strong>
                            <ul class="mb-0">
                                <li>Adicionar coluna <code>is_admin</code> (TINYINT)</li>
                                <li>Definir usuário 'admin' como administrador</li>
                                <li>Permitir gerenciar admins na página de usuários</li>
                            </ul>
                        </div>
                        
                        <form method="post">
                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning btn-lg">
                                    Executar Migração
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>