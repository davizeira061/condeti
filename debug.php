<?php
// debug.php - Verificar se o sistema está funcionando
echo "<h2>Debug - Gestão de Demandas</h2>";

echo "<h3>1. Verificar PHP</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Session ID: " . session_id() . "<br>";

echo "<h3>2. Iniciar sessão</h3>";
session_start();
echo "Session iniciada: " . (session_status() === PHP_SESSION_ACTIVE ? "✅ OK" : "❌ ERRO") . "<br>";

echo "<h3>3. Testar config.php</h3>";
try {
    require_once __DIR__ . '/config.php';
    echo "Config carregado: ✅ OK<br>";
    
    // Testar conexão
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT 1 as test");
        $result = $stmt->fetch();
        echo "Conexão DB: " . ($result ? "✅ OK" : "❌ ERRO") . "<br>";
    } else {
        echo "Conexão DB: ❌ Variável \$pdo não definida<br>";
    }
    
} catch (Exception $e) {
    echo "Erro no config: ❌ " . $e->getMessage() . "<br>";
}

echo "<h3>4. Testar tabelas</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tabelas encontradas: " . implode(", ", $tables) . "<br>";
    
    if (in_array('usuarios', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
        $count = $stmt->fetch();
        echo "Usuários cadastrados: " . $count['total'] . "<br>";
    }
} catch (Exception $e) {
    echo "Erro nas tabelas: ❌ " . $e->getMessage() . "<br>";
}

echo "<h3>5. Variáveis de sessão</h3>";
echo "Sessão atual: <pre>" . print_r($_SESSION, true) . "</pre>";

echo "<h3>6. Servidor info</h3>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "PHP Self: " . $_SERVER['PHP_SELF'] . "<br>";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "<br>";

echo "<h3>7. Teste de redirecionamento</h3>";
echo '<a href="index.php">Ir para index.php</a><br>';
echo '<a href="login.php">Ir para login.php</a><br>';

echo "<h3>8. Logs</h3>";
if (file_exists(__DIR__ . '/logs/php_errors.log')) {
    echo "Log de erros: <pre>" . file_get_contents(__DIR__ . '/logs/php_errors.log') . "</pre>";
} else {
    echo "Nenhum log de erro encontrado.<br>";
}
?>