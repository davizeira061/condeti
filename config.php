<?php
// config.php - PDO connection and helpers
session_start();

$DB_HOST = '127.0.0.1';
$DB_NAME = 'condeti';
$DB_USER = 'davi';
$DB_PASS = 'senha123';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // In production, do not show raw errors
    die('Erro ao conectar ao banco de dados: ' . $e->getMessage());
}

// Escape helper
function e($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// Flash helper (simple)
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Auth helpers
function authenticate($username, $password) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE username = ? AND ativo = 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return false;
    } catch (PDOException $e) {
        // If usuarios table doesn't exist yet, return false
        return false;
    }
}

function require_user() {
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function require_admin() {
    require_user();
    if (!is_admin()) {
        set_flash('danger', 'Acesso negado. Apenas administradores podem acessar esta página.');
        header('Location: index.php');
        exit;
    }
}

?>
