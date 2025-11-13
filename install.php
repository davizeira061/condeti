<?php
/**
 * INSTALADOR COMPLETO - Gestão de Demandas
 * 
 * Este arquivo configura automaticamente o sistema para qualquer hospedagem.
 * Execute apenas uma vez e depois exclua por segurança.
 * 
 * Compatível com: cPanel, Plesk, hospedagem compartilhada, VPS, etc.
 */

// Configurações de segurança
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Detectar se já foi instalado
$config_file = __DIR__ . '/config.php';
$already_installed = false;

if (file_exists($config_file)) {
    // Verificar se o config.php já tem as configurações completas
    $config_content = file_get_contents($config_file);
    if (strpos($config_content, 'INSTALACAO_COMPLETA') !== false) {
        $already_installed = true;
    }
}

// Processar instalação
$step = $_GET['step'] ?? ($_POST['step'] ?? 1);
$errors = [];
$success_messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_installed) {
    
    if ($step == 2) {
        // Testar conexão com banco
        $db_host = trim($_POST['db_host'] ?? '');
        $db_name = trim($_POST['db_name'] ?? '');
        $db_user = trim($_POST['db_user'] ?? '');
        $db_pass = $_POST['db_pass'] ?? '';
        
        if (empty($db_host) || empty($db_name) || empty($db_user)) {
            $errors[] = "Por favor, preencha todos os campos obrigatórios do banco de dados.";
        } else {
            try {
                // Testar conexão
                $test_pdo = new PDO("mysql:host={$db_host};charset=utf8mb4", $db_user, $db_pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);
                
                // Criar database se não existir
                $test_pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $test_pdo->exec("USE `{$db_name}`");
                
                $success_messages[] = "✓ Conexão com banco de dados estabelecida";
                $success_messages[] = "✓ Database '{$db_name}' criada/verificada";
                
                // Armazenar dados na sessão para próximo step
                session_start();
                $_SESSION['install_data'] = [
                    'db_host' => $db_host,
                    'db_name' => $db_name,
                    'db_user' => $db_user,
                    'db_pass' => $db_pass
                ];
                
                $step = 3; // Ir para próximo step
                
            } catch (PDOException $e) {
                $errors[] = "Erro de conexão: " . $e->getMessage();
            }
        }
    }
    
    if ($step == 3) {
        // Criar usuário admin e finalizar instalação
        session_start();
        $db_data = $_SESSION['install_data'] ?? [];
        
        $admin_user = trim($_POST['admin_user'] ?? 'admin');
        $admin_pass = $_POST['admin_pass'] ?? '';
        $admin_nome = trim($_POST['admin_nome'] ?? 'Administrador');
        $site_url = trim($_POST['site_url'] ?? '');
        
        if (empty($admin_pass) || strlen($admin_pass) < 6) {
            $errors[] = "A senha do administrador deve ter pelo menos 6 caracteres.";
        } else {
            try {
                $pdo = new PDO(
                    "mysql:host={$db_data['db_host']};dbname={$db_data['db_name']};charset=utf8mb4", 
                    $db_data['db_user'], 
                    $db_data['db_pass'], 
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
                );
                
                // Criar tabelas
                createTables($pdo);
                $success_messages[] = "✓ Tabelas criadas com sucesso";
                
                // Criar usuário admin
                $password_hash = password_hash($admin_pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (username, password_hash, nome_completo, is_admin, ativo) VALUES (?, ?, ?, 1, 1)");
                $stmt->execute([$admin_user, $password_hash, $admin_nome]);
                $success_messages[] = "✓ Usuário administrador criado";
                
                // Inserir dados de exemplo (opcional)
                insertSampleData($pdo, $admin_user);
                $success_messages[] = "✓ Dados de exemplo inseridos";
                
                // Criar arquivo config.php completo
                createConfigFile($db_data, $site_url);
                $success_messages[] = "✓ Arquivo de configuração criado";
                
                // Criar .htaccess para segurança
                createHtaccess();
                $success_messages[] = "✓ Configurações de segurança aplicadas";
                
                $step = 4; // Instalação concluída
                
                // Limpar dados da sessão
                unset($_SESSION['install_data']);
                
            } catch (Exception $e) {
                $errors[] = "Erro na instalação: " . $e->getMessage();
            }
        }
    }
}

// Funções auxiliares
function createTables($pdo) {
    // Tabela usuarios
    $pdo->exec("DROP TABLE IF EXISTS andamentos");
    $pdo->exec("DROP TABLE IF EXISTS demandas");
    $pdo->exec("DROP TABLE IF EXISTS usuarios");
    
    $pdo->exec("CREATE TABLE usuarios (
        id INT NOT NULL AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        nome_completo VARCHAR(100) NOT NULL,
        ativo TINYINT(1) NOT NULL DEFAULT 1,
        is_admin TINYINT(1) NOT NULL DEFAULT 0,
        data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_username (username),
        INDEX idx_ativo (ativo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Tabela demandas
    $pdo->exec("CREATE TABLE demandas (
        id INT NOT NULL AUTO_INCREMENT,
        data_criacao DATETIME NOT NULL,
        usuario VARCHAR(100) NOT NULL,
        setor VARCHAR(100) NOT NULL,
        solicitante VARCHAR(100) NOT NULL,
        servico TEXT NOT NULL,
        prioridade ENUM('Alta','Média','Baixa') NOT NULL,
        status ENUM('Aberta','Em andamento','Finalizada') NOT NULL DEFAULT 'Aberta',
        PRIMARY KEY (id),
        INDEX idx_status (status),
        INDEX idx_data (data_criacao),
        INDEX idx_usuario (usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Tabela andamentos
    $pdo->exec("CREATE TABLE andamentos (
        id INT NOT NULL AUTO_INCREMENT,
        id_demanda INT NOT NULL,
        data_hora DATETIME NOT NULL,
        usuario VARCHAR(100) NOT NULL,
        descricao TEXT NOT NULL,
        PRIMARY KEY (id),
        INDEX idx_demanda (id_demanda),
        INDEX idx_data (data_hora),
        CONSTRAINT fk_andamentos_demanda FOREIGN KEY (id_demanda) REFERENCES demandas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function insertSampleData($pdo, $admin_user) {
    $pdo->exec("INSERT INTO demandas (data_criacao, usuario, setor, solicitante, servico, prioridade, status) VALUES
        (NOW() - INTERVAL 2 DAY, '{$admin_user}', 'TI', 'João Silva', 'Atualizar sistema operacional das máquinas do setor', 'Alta', 'Aberta'),
        (NOW() - INTERVAL 1 DAY, '{$admin_user}', 'RH', 'Maria Souza', 'Solicitação de acesso ao sistema de ponto eletrônico', 'Média', 'Em andamento'),
        (NOW() - INTERVAL 7 DAY, '{$admin_user}', 'Financeiro', 'Departamento Compras', 'Gerar relatório de despesas do mês anterior', 'Baixa', 'Finalizada')");
    
    $pdo->exec("INSERT INTO andamentos (id_demanda, data_hora, usuario, descricao) VALUES
        (1, NOW() - INTERVAL 1 DAY, '{$admin_user}', 'Demanda recebida. Analisando viabilidade técnica.'),
        (2, NOW() - INTERVAL 12 HOUR, '{$admin_user}', 'Usuário temporário criado para testes de acesso.'),
        (3, NOW() - INTERVAL 6 DAY, '{$admin_user}', 'Relatório gerado e enviado para validação.'),
        (3, NOW() - INTERVAL 5 DAY, '{$admin_user}', 'Demanda finalizada após aprovação do solicitante.')");
}

function createConfigFile($db_data, $site_url) {
    $config_content = "<?php
// config.php - Configuração automática gerada pelo instalador
// Data de instalação: " . date('Y-m-d H:i:s') . "
// INSTALACAO_COMPLETA = true

session_start();

// Configurações do banco de dados
\$DB_HOST = '{$db_data['db_host']}';
\$DB_NAME = '{$db_data['db_name']}';
\$DB_USER = '{$db_data['db_user']}';
\$DB_PASS = '{$db_data['db_pass']}';

// Configurações do sistema
define('SITE_URL', '{$site_url}');
define('SYSTEM_NAME', 'Gestão de Demandas');
define('VERSION', '1.0.0');

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Conexão PDO
\$dsn = \"mysql:host={\$DB_HOST};dbname={\$DB_NAME};charset=utf8mb4\";
try {
    \$pdo = new PDO(\$dsn, \$DB_USER, \$DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_PERSISTENT => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
    ]);
} catch (PDOException \$e) {
    // Log do erro (em produção, não mostrar detalhes)
    error_log('Database connection failed: ' . \$e->getMessage());
    die('Erro de conexão com o banco de dados. Verifique as configurações.');
}

// Funções auxiliares
function e(\$v) {
    return htmlspecialchars(\$v ?? '', ENT_QUOTES, 'UTF-8');
}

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

// Autenticação
function authenticate(\$username, \$password) {
    global \$pdo;
    try {
        \$stmt = \$pdo->prepare('SELECT * FROM usuarios WHERE username = ? AND ativo = 1');
        \$stmt->execute([\$username]);
        \$user = \$stmt->fetch();
        
        if (\$user && password_verify(\$password, \$user['password_hash'])) {
            return \$user;
        }
        return false;
    } catch (PDOException \$e) {
        error_log('Authentication error: ' . \$e->getMessage());
        return false;
    }
}

function is_admin() {
    return isset(\$_SESSION['is_admin']) && \$_SESSION['is_admin'] == 1;
}

function require_user() {
    if (empty(\$_SESSION['user'])) {
        header('Location: ' . dirname(\$_SERVER['PHP_SELF']) . '/login.php');
        exit;
    }
}

function require_admin() {
    require_user();
    if (!is_admin()) {
        set_flash('danger', 'Acesso negado. Apenas administradores podem acessar esta página.');
        header('Location: ' . dirname(\$_SERVER['PHP_SELF']) . '/index.php');
        exit;
    }
}

// Configurações de segurança para produção
if (!defined('DEVELOPMENT')) {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
}

?>";
    
    file_put_contents(__DIR__ . '/config.php', $config_content);
}

function createHtaccess() {
    $htaccess_content = "# Gestão de Demandas - Configurações de Segurança

# Bloquear acesso a arquivos sensíveis
<FilesMatch \"\\.(sql|log|txt|md)$\">
    Order allow,deny
    Deny from all
</FilesMatch>

# Proteger o instalador após uso
<Files \"install.php\">
    Order allow,deny
    Deny from all
</Files>

# Configurações de segurança
ServerTokens Prod
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection \"1; mode=block\"
Header always set Referrer-Policy \"strict-origin-when-cross-origin\"

# Compressão GZIP
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE text/javascript
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/json
</IfModule>

# Cache de arquivos estáticos
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css \"access plus 1 month\"
    ExpiresByType application/javascript \"access plus 1 month\"
    ExpiresByType image/png \"access plus 1 year\"
    ExpiresByType image/jpg \"access plus 1 year\"
    ExpiresByType image/jpeg \"access plus 1 year\"
    ExpiresByType image/gif \"access plus 1 year\"
</IfModule>

# Rewrite rules (se necessário)
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

# Redirecionar para HTTPS (descomente se tiver SSL)
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
";
    
    file_put_contents(__DIR__ . '/.htaccess', $htaccess_content);
}

function getCurrentUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['REQUEST_URI']);
    return $protocol . $host . $path;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador - Gestão de Demandas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .install-container { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .install-card { max-width: 600px; margin: 0 auto; }
        .step-indicator { display: flex; justify-content: center; margin-bottom: 2rem; }
        .step-indicator .step { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 10px; }
        .step.active { background: #007bff; color: white; }
        .step.completed { background: #28a745; color: white; }
        .step.pending { background: #e9ecef; color: #6c757d; }
    </style>
</head>
<body>
    <div class="install-container d-flex align-items-center py-5">
        <div class="container">
            <div class="install-card">
                
                <?php if ($already_installed): ?>
                    
                    <!-- Sistema já instalado -->
                    <div class="card shadow-lg border-0 rounded-4">
                        <div class="card-body text-center p-5">
                            <div class="mb-4">
                                <i class="bi bi-check-circle-fill display-1 text-success"></i>
                            </div>
                            <h3 class="mb-3">Sistema Já Instalado!</h3>
                            <p class="text-muted mb-4">O sistema de Gestão de Demandas já foi configurado e está pronto para uso.</p>
                            <div class="d-grid gap-2">
                                <a href="index.php" class="btn btn-success btn-lg">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Acessar Sistema
                                </a>
                                <a href="login.php" class="btn btn-outline-primary">
                                    <i class="bi bi-person-circle me-2"></i>Página de Login
                                </a>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                
                    <!-- Indicador de passos -->
                    <div class="step-indicator">
                        <div class="step <?= $step >= 1 ? 'completed' : 'pending' ?>">1</div>
                        <div class="step <?= $step >= 2 ? ($step == 2 ? 'active' : 'completed') : 'pending' ?>">2</div>
                        <div class="step <?= $step >= 3 ? ($step == 3 ? 'active' : 'completed') : 'pending' ?>">3</div>
                        <div class="step <?= $step >= 4 ? 'completed' : 'pending' ?>">4</div>
                    </div>
                
                    <div class="card shadow-lg border-0 rounded-4">
                        <div class="card-header bg-primary text-white text-center rounded-top-4">
                            <h4 class="mb-0">
                                <i class="bi bi-gear-fill me-2"></i>
                                Instalador - Gestão de Demandas
                            </h4>
                        </div>
                        
                        <div class="card-body p-4">
                            
                            <!-- Exibir erros -->
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <h6><i class="bi bi-exclamation-triangle me-2"></i>Erros encontrados:</h6>
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Exibir sucessos -->
                            <?php if (!empty($success_messages)): ?>
                                <div class="alert alert-success">
                                    <?php foreach ($success_messages as $msg): ?>
                                        <div><?= htmlspecialchars($msg) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($step == 1): ?>
                                <!-- Passo 1: Boas-vindas -->
                                <div class="text-center mb-4">
                                    <i class="bi bi-rocket-takeoff display-1 text-primary mb-3"></i>
                                    <h5>Bem-vindo ao Instalador!</h5>
                                    <p class="text-muted">Este assistente irá configurar automaticamente o sistema de Gestão de Demandas em sua hospedagem.</p>
                                </div>
                                
                                <div class="alert alert-info">
                                    <h6><i class="bi bi-info-circle me-2"></i>O que será configurado:</h6>
                                    <ul class="mb-0">
                                        <li>Conexão com banco de dados MySQL</li>
                                        <li>Criação das tabelas necessárias</li>
                                        <li>Usuário administrador</li>
                                        <li>Configurações de segurança</li>
                                        <li>Dados de exemplo (opcional)</li>
                                    </ul>
                                </div>
                                
                                <form method="post">
                                    <input type="hidden" name="step" value="2">
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            Iniciar Instalação <i class="bi bi-arrow-right ms-2"></i>
                                        </button>
                                    </div>
                                </form>
                                
                            <?php elseif ($step == 2): ?>
                                <!-- Passo 2: Configuração do banco -->
                                <h5 class="mb-3"><i class="bi bi-database me-2"></i>Configuração do Banco de Dados</h5>
                                
                                <form method="post">
                                    <input type="hidden" name="step" value="2">
                                    
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="mb-3">
                                                <label class="form-label">Host do Banco *</label>
                                                <input type="text" name="db_host" class="form-control" value="localhost" required>
                                                <div class="form-text">Geralmente é "localhost" na maioria das hospedagens</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Porta (opcional)</label>
                                                <input type="text" class="form-control" value="3306" disabled>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nome do Banco de Dados *</label>
                                        <input type="text" name="db_name" class="form-control" value="condeti" required>
                                        <div class="form-text">Será criado automaticamente se não existir</div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Usuário do Banco *</label>
                                                <input type="text" name="db_user" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Senha do Banco</label>
                                                <input type="password" name="db_pass" class="form-control">
                                                <div class="form-text">Deixe vazio se não há senha</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-database-check me-2"></i>Testar Conexão
                                        </button>
                                    </div>
                                </form>
                                
                            <?php elseif ($step == 3): ?>
                                <!-- Passo 3: Usuário admin e finalização -->
                                <h5 class="mb-3"><i class="bi bi-person-gear me-2"></i>Configuração do Administrador</h5>
                                
                                <form method="post">
                                    <input type="hidden" name="step" value="3">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Nome de Usuário *</label>
                                                <input type="text" name="admin_user" class="form-control" value="admin" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Nome Completo *</label>
                                                <input type="text" name="admin_nome" class="form-control" value="Administrador" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Senha do Administrador *</label>
                                        <input type="password" name="admin_pass" class="form-control" minlength="6" required>
                                        <div class="form-text">Mínimo de 6 caracteres</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">URL do Site</label>
                                        <input type="url" name="site_url" class="form-control" value="<?= getCurrentUrl() ?>" placeholder="https://meusite.com">
                                        <div class="form-text">URL base do sistema (detectada automaticamente)</div>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>Importante:</strong> Após a instalação, exclua este arquivo (install.php) por segurança!
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="bi bi-check-lg me-2"></i>Finalizar Instalação
                                        </button>
                                    </div>
                                </form>
                                
                            <?php elseif ($step == 4): ?>
                                <!-- Passo 4: Instalação concluída -->
                                <div class="text-center">
                                    <div class="mb-4">
                                        <i class="bi bi-check-circle-fill display-1 text-success"></i>
                                    </div>
                                    <h5 class="mb-3">Instalação Concluída!</h5>
                                    <p class="text-muted mb-4">O sistema foi configurado com sucesso e está pronto para uso.</p>
                                    
                                    <div class="alert alert-success text-start">
                                        <h6><i class="bi bi-key me-2"></i>Credenciais de Acesso:</h6>
                                        <strong>Usuário:</strong> <?= htmlspecialchars($_POST['admin_user'] ?? 'admin') ?><br>
                                        <strong>Senha:</strong> [A senha que você definiu]
                                    </div>
                                    
                                    <div class="alert alert-danger text-start">
                                        <i class="bi bi-shield-exclamation me-2"></i>
                                        <strong>Segurança:</strong> Exclua o arquivo <code>install.php</code> imediatamente após acessar o sistema!
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="index.php" class="btn btn-success btn-lg">
                                            <i class="bi bi-box-arrow-in-right me-2"></i>Acessar Sistema
                                        </a>
                                        <a href="login.php" class="btn btn-outline-primary">
                                            <i class="bi bi-person-circle me-2"></i>Página de Login
                                        </a>
                                    </div>
                                </div>
                                
                            <?php endif; ?>
                            
                        </div>
                    </div>
                    
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>