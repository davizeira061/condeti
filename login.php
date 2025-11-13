<?php
require_once __DIR__ . '/config.php';

// Verificar se já está logado
if (isset($_SESSION['user']) && !empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

// Login com autenticação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($username === '' || $password === '') {
        set_flash('danger', 'Informe usuário e senha.');
    } else {
        $user = authenticate($username, $password);
        if ($user) {
            $_SESSION['user'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nome_completo'] = $user['nome_completo'];
            $_SESSION['is_admin'] = $user['is_admin'] ?? 0;
            set_flash('success', 'Bem-vindo, ' . $user['nome_completo'] . '!');
            header('Location: index.php');
            exit;
        } else {
            set_flash('danger', 'Usuário ou senha incorretos.');
        }
    }
}

?><!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Gestão de Demandas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/condeti/assets/css/custom.css" rel="stylesheet">
  </head>
  <body class="d-flex align-items-center" style="min-height:100vh;">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4">
          <div class="card p-4 rounded-4 shadow-sm">
            <h4 class="mb-3">Identifique-se</h4>
            <?php $f = get_flash(); if ($f): ?>
              <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endif; ?>
            <form method="post">
              <div class="mb-3">
                <label class="form-label">Usuário</label>
                <input name="username" class="form-control form-control-lg rounded-4" required autofocus>
              </div>
              <div class="mb-3">
                <label class="form-label">Senha</label>
                <input type="password" name="password" class="form-control form-control-lg rounded-4" required>
              </div>
              <div class="d-grid">
                <button class="btn btn-primary btn-lg rounded-4">Entrar</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
  </html>
