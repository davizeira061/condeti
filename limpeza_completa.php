<?php
// Script para limpeza completa e verificação
require_once __DIR__ . '/config.php';

// Limpar sessão
session_start();
session_destroy();
session_write_close();

// Limpar cookies (se houver)
if (isset($_COOKIE)) {
    foreach ($_COOKIE as $name => $value) {
        setcookie($name, '', time() - 3600, '/');
    }
}

// Forçar limpeza do banco
try {
    $pdo->exec('DELETE FROM andamentos');
    $pdo->exec('DELETE FROM demandas');
    $pdo->exec('ALTER TABLE demandas AUTO_INCREMENT = 1');
    $pdo->exec('ALTER TABLE andamentos AUTO_INCREMENT = 1');
    
    // Verificar se realmente limpou
    $stmt = $pdo->query('SELECT COUNT(*) FROM demandas');
    $count = $stmt->fetchColumn();
    
    echo "<!DOCTYPE html>";
    echo "<html><head><meta charset='UTF-8'>";
    echo "<meta http-equiv='Cache-Control' content='no-cache, no-store, must-revalidate'>";
    echo "<meta http-equiv='Pragma' content='no-cache'>";
    echo "<meta http-equiv='Expires' content='0'>";
    echo "<title>Limpeza Completa</title></head><body>";
    
    echo "<h2>🧹 Limpeza Completa Realizada</h2>";
    echo "<p><strong>✅ Banco de dados limpo</strong></p>";
    echo "<p><strong>✅ Sessão destruída</strong></p>";
    echo "<p><strong>✅ Cookies limpos</strong></p>";
    echo "<p><strong>Demandas no banco após limpeza:</strong> $count</p>";
    
    if ($count == 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "<strong>✅ Banco 100% limpo!</strong><br>";
        echo "Se o problema persistir, pode ser cache do navegador.";
        echo "</div>";
        
        echo "<h3>💡 Próximos passos:</h3>";
        echo "<ol>";
        echo "<li>Pressione <kbd>Ctrl+F5</kbd> ou <kbd>Cmd+Shift+R</kbd> para recarregar sem cache</li>";
        echo "<li>Ou abra uma aba anônima/privada</li>";
        echo "<li>Ou limpe o cache do navegador manualmente</li>";
        echo "</ol>";
    }
    
    echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏠 Voltar para Home</a></p>";
    echo "</body></html>";
    
} catch (PDOException $e) {
    echo "❌ Erro: " . $e->getMessage();
}
?>