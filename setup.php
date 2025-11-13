<?php
/**
 * Setup automático para Gestão de Demandas
 * Execute este arquivo uma única vez para configurar o sistema
 */

// Configurações do banco de dados
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'condeti';

// Usuário padrão do sistema
$DEFAULT_USER = 'admin';
$DEFAULT_PASS = 'admin123';

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Gestão de Demandas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-gear-fill"></i> Setup Automático - Gestão de Demandas</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                            $dbHost = $_POST['db_host'] ?? $DB_HOST;
                            $dbUser = $_POST['db_user'] ?? $DB_USER;
                            $dbPass = $_POST['db_pass'] ?? $DB_PASS;
                            $dbName = $_POST['db_name'] ?? $DB_NAME;
                            $adminUser = $_POST['admin_user'] ?? $DEFAULT_USER;
                            $adminPass = $_POST['admin_pass'] ?? $DEFAULT_PASS;

                            echo '<div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Iniciando configuração do sistema...
                                  </div>';

                            try {
                                // Conectar ao MySQL (sem especificar database)
                                $pdo = new PDO("mysql:host={$dbHost};charset=utf8mb4", $dbUser, $dbPass, [
                                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                                ]);

                                echo '<div class="alert alert-success">✓ Conexão com MySQL estabelecida</div>';

                                // Criar database
                                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                                $pdo->exec("USE `{$dbName}`");
                                
                                echo '<div class="alert alert-success">✓ Database "' . htmlspecialchars($dbName) . '" criada/verificada</div>';

                                // Criar tabelas
                                $pdo->exec("DROP TABLE IF EXISTS `andamentos`");
                                $pdo->exec("DROP TABLE IF EXISTS `demandas`");
                                $pdo->exec("DROP TABLE IF EXISTS `usuarios`");

                                // Tabela usuarios (nova)
                                $pdo->exec("CREATE TABLE `usuarios` (
                                    `id` INT NOT NULL AUTO_INCREMENT,
                                    `username` VARCHAR(50) NOT NULL UNIQUE,
                                    `password_hash` VARCHAR(255) NOT NULL,
                                    `nome_completo` VARCHAR(100) NOT NULL,
                                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                                    `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
                                    `data_criacao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                    PRIMARY KEY (`id`)
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                                // Tabela demandas
                                $pdo->exec("CREATE TABLE `demandas` (
                                    `id` INT NOT NULL AUTO_INCREMENT,
                                    `data_criacao` DATETIME NOT NULL,
                                    `usuario` VARCHAR(100) NOT NULL,
                                    `setor` VARCHAR(100) NOT NULL,
                                    `solicitante` VARCHAR(100) NOT NULL,
                                    `servico` VARCHAR(255) NOT NULL,
                                    `prioridade` ENUM('Alta','Média','Baixa') NOT NULL,
                                    `status` ENUM('Aberta','Em andamento','Finalizada') NOT NULL DEFAULT 'Aberta',
                                    PRIMARY KEY (`id`)
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                                // Tabela andamentos
                                $pdo->exec("CREATE TABLE `andamentos` (
                                    `id` INT NOT NULL AUTO_INCREMENT,
                                    `id_demanda` INT NOT NULL,
                                    `data_hora` DATETIME NOT NULL,
                                    `usuario` VARCHAR(100) NOT NULL,
                                    `descricao` TEXT NOT NULL,
                                    PRIMARY KEY (`id`),
                                    INDEX (`id_demanda`),
                                    CONSTRAINT `fk_andamentos_demanda` FOREIGN KEY (`id_demanda`) REFERENCES `demandas`(`id`) ON DELETE CASCADE
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                                echo '<div class="alert alert-success">✓ Tabelas criadas com sucesso</div>';

                                // Inserir usuário administrador
                                $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
                                $stmt = $pdo->prepare("INSERT INTO usuarios (username, password_hash, nome_completo, is_admin) VALUES (?, ?, ?, 1)");
                                $stmt->execute([$adminUser, $passwordHash, 'Administrador']);

                                echo '<div class="alert alert-success">✓ Usuário administrador criado</div>';

                                // Dados de exemplo
                                $pdo->exec("INSERT INTO `demandas` (`data_criacao`, `usuario`, `setor`, `solicitante`, `servico`, `prioridade`, `status`) VALUES
                                    (NOW() - INTERVAL 2 DAY, 'admin', 'TI', 'João Silva', 'Atualizar sistema operacional das máquinas do setor', 'Alta', 'Aberta'),
                                    (NOW() - INTERVAL 1 DAY, 'admin', 'RH', 'Maria Souza', 'Solicitação de acesso ao sistema de ponto', 'Média', 'Em andamento'),
                                    (NOW() - INTERVAL 7 DAY, 'admin', 'Financeiro', 'Departamento Compras', 'Gerar relatório de despesas mensal', 'Baixa', 'Finalizada')");

                                $pdo->exec("INSERT INTO `andamentos` (`id_demanda`, `data_hora`, `usuario`, `descricao`) VALUES
                                    (1, NOW() - INTERVAL 1 DAY, 'admin', 'Recebida a demanda. Aguardando aprovação.'),
                                    (2, NOW() - INTERVAL 12 HOUR, 'admin', 'Criado usuário temporário para testes.'),
                                    (3, NOW() - INTERVAL 6 DAY, 'admin', 'Relatório gerado e enviado ao solicitante.'),
                                    (3, NOW() - INTERVAL 5 DAY, 'admin', 'Demanda finalizada após validação.')");

                                echo '<div class="alert alert-success">✓ Dados de exemplo inseridos</div>';

                                // Atualizar config.php
                                $configContent = "<?php
// config.php - PDO connection and helpers (Gerado pelo setup.php)
session_start();

\$DB_HOST = '{$dbHost}';
\$DB_NAME = '{$dbName}';
\$DB_USER = '{$dbUser}';
\$DB_PASS = '{$dbPass}';

\$dsn = \"mysql:host={\$DB_HOST};dbname={\$DB_NAME};charset=utf8mb4\";
try {
    \$pdo = new PDO(\$dsn, \$DB_USER, \$DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException \$e) {
    die('Erro ao conectar ao banco de dados: ' . \$e->getMessage());
}

// Escape helper
function e(\$v) {
    return htmlspecialchars(\$v ?? '', ENT_QUOTES, 'UTF-8');
}

// Flash helper
function set_flash(\$type, \$message) {
    \$_SESSION['flash'] = ['type' => \$type, 'message' => \$message];
}

function get_flash() {
    if (!empty(\$_SESSION['flash'])) {
        \$f = \$_SESSION['flash'];
        unset(\$_SESSION['flash']);
        return \$f;
    }
    return null;
}

// Auth helpers
function authenticate(\$username, \$password) {
    global \$pdo;
    \$stmt = \$pdo->prepare('SELECT * FROM usuarios WHERE username = ? AND ativo = 1');
    \$stmt->execute([\$username]);
    \$user = \$stmt->fetch();
    
    if (\$user && password_verify(\$password, \$user['password_hash'])) {
        return \$user;
    }
    return false;
}

function require_user() {
    if (empty(\$_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}
?>";

                                file_put_contents(__DIR__ . '/config.php', $configContent);
                                echo '<div class="alert alert-success">✓ Arquivo config.php atualizado</div>';

                                echo '<div class="alert alert-success border-success">
                                        <h5><i class="bi bi-check-circle"></i> Setup concluído com sucesso!</h5>
                                        <hr>
                                        <strong>Credenciais de acesso:</strong><br>
                                        <strong>Usuário:</strong> ' . htmlspecialchars($adminUser) . '<br>
                                        <strong>Senha:</strong> ' . htmlspecialchars($adminPass) . '<br>
                                        <hr>
                                        <a href="login.php" class="btn btn-success">Acessar o Sistema</a>
                                        <a href="index.php" class="btn btn-outline-primary">Ver Demandas</a>
                                      </div>';

                                echo '<div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle"></i> 
                                        <strong>Importante:</strong> Após o primeiro acesso, altere a senha padrão e remova este arquivo setup.php por segurança.
                                      </div>';

                            } catch (PDOException $e) {
                                echo '<div class="alert alert-danger">
                                        <i class="bi bi-exclamation-circle"></i> 
                                        <strong>Erro:</strong> ' . htmlspecialchars($e->getMessage()) . '
                                      </div>';
                            } catch (Exception $e) {
                                echo '<div class="alert alert-danger">
                                        <i class="bi bi-exclamation-circle"></i> 
                                        <strong>Erro geral:</strong> ' . htmlspecialchars($e->getMessage()) . '
                                      </div>';
                            }

                        } else {
                            // Formulário de configuração
                        ?>
                        <p>Este script irá configurar automaticamente o sistema de Gestão de Demandas.</p>
                        <form method="post">
                            <h5>Configurações do Banco de Dados</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Host</label>
                                        <input type="text" name="db_host" class="form-control" value="<?= htmlspecialchars($DB_HOST) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nome do Banco</label>
                                        <input type="text" name="db_name" class="form-control" value="<?= htmlspecialchars($DB_NAME) ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Usuário MySQL</label>
                                        <input type="text" name="db_user" class="form-control" value="<?= htmlspecialchars($DB_USER) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Senha MySQL</label>
                                        <input type="password" name="db_pass" class="form-control" value="<?= htmlspecialchars($DB_PASS) ?>">
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <h5>Usuário Administrador</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nome de usuário</label>
                                        <input type="text" name="admin_user" class="form-control" value="<?= htmlspecialchars($DEFAULT_USER) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Senha</label>
                                        <input type="password" name="admin_pass" class="form-control" value="<?= htmlspecialchars($DEFAULT_PASS) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Este processo irá:
                                <ul class="mb-0">
                                    <li>Criar o banco de dados "<?= htmlspecialchars($DB_NAME) ?>"</li>
                                    <li>Criar as tabelas necessárias</li>
                                    <li>Inserir dados de exemplo</li>
                                    <li>Criar usuário administrador</li>
                                    <li>Atualizar arquivo de configuração</li>
                                </ul>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-play-fill"></i> Executar Setup
                                </button>
                            </div>
                        </form>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>