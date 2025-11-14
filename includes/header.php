<?php
require_once __DIR__ . '/../config.php';

// Headers anti-cache para prevenir problemas de dados desatualizados
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Allow login.php and assets to be accessible without user
$script = basename($_SERVER['PHP_SELF']);
$allowed_scripts = ['login.php', 'logout.php', 'debug.php', 'install.php', 'cleanup.php'];

if (!in_array($script, $allowed_scripts)) {
    if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
        // Evitar loop de redirecionamento
        if ($script !== 'login.php') {
            // Usar caminho absoluto baseado no REQUEST_URI
            $base_path = dirname($_SERVER['SCRIPT_NAME']);
            $login_url = rtrim($base_path, '/') . '/login.php';
            header('Location: ' . $login_url);
            exit;
        }
    }
}

$user = $_SESSION['user'] ?? null;
$flash = get_flash();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Gestão de Demandas</title>
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#007bff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Demandas">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="Gestão de Demandas">
    
    <!-- Manifest -->
    <link rel="manifest" href="/condeti/manifest.json">
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/condeti/assets/css/custom.css" rel="stylesheet">
    <style>
      body { padding-top: 80px; }
      @media (max-width: 768px) { 
        body { padding-top: 90px; } 
      }
    </style>
  </head>
  <body>

  <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom fixed-top shadow-sm">
    <div class="container-fluid px-3">
      <a class="navbar-brand fw-bold d-flex align-items-center" href="/condeti/index.php">
        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
          <i class="bi bi-list-task text-white"></i>
        </div>
        <span class="d-none d-sm-inline">Gestão de Demandas</span>
        <span class="d-sm-none">Demandas</span>
      </a>
      
      <div class="d-flex align-items-center gap-2">
        <!-- Menu de navegação -->
        <div class="btn-group" role="group">
          <!--
          <a href="/condeti/index.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-house me-1"></i><span class="d-none d-md-inline">Início</span>
          </a>
          -->
          <a href="/condeti/dashboard.php" class="btn btn-outline-info btn-sm">
            <i class="bi bi-graph-up me-1"></i><span class="d-none d-md-inline">Dashboard</span>
          </a>
        </div>
        
        <!-- Floating Action Button style -->
        <a href="/condeti/nova_demanda.php" class="btn btn-primary btn-sm rounded-circle d-flex align-items-center justify-content-center" 
           style="width: 40px; height: 40px;" title="Nova Demanda">
          <i class="bi bi-plus-lg"></i>
        </a>
        
        <?php if ($user): ?>
          <!-- User menu dropdown -->
          <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center dropdown-toggle border-0" 
                    style="width: 40px; height: 40px;" 
                    type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end rounded-3 shadow border-0" aria-labelledby="userDropdown">
              <li>
                <div class="dropdown-header">
                  <div class="fw-bold"><?= e($_SESSION['nome_completo'] ?? $user) ?></div>
                  <small class="text-muted">@<?= e($user) ?></small>
                </div>
              </li>
              <li><hr class="dropdown-divider"></li>
              <?php if (is_admin()): ?>
                <li>
                  <a class="dropdown-item d-flex align-items-center" href="/condeti/usuarios.php">
                    <i class="bi bi-people-fill me-2"></i> Gerenciar Usuários
                  </a>
                </li>
                <li><hr class="dropdown-divider"></li>
              <?php endif; ?>
              <li>
                <a class="dropdown-item d-flex align-items-center text-danger" href="/condeti/logout.php">
                  <i class="bi bi-box-arrow-right me-2"></i> Sair
                </a>
              </li>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <main class="container mt-3">
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
