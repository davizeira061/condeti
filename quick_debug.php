<?php
require_once __DIR__ . '/config.php';

try {
    // Verificar total de demandas
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM demandas');
    $stmt->execute();
    $total = $stmt->fetchColumn();
    
    echo "=== DEBUG RÁPIDO ===\n";
    echo "Total de demandas: $total\n\n";
    
    if ($total > 0) {
        // Listar IDs das demandas
        $stmt = $pdo->prepare('SELECT id, servico, status FROM demandas ORDER BY id');
        $stmt->execute();
        $demandas = $stmt->fetchAll();
        
        echo "Demandas encontradas:\n";
        foreach ($demandas as $d) {
            echo "ID: {$d['id']} | Status: '{$d['status']}' | Serviço: " . substr($d['servico'], 0, 30) . "...\n";
        }
        
        echo "\nPara limpar execute:\n";
        echo "DELETE FROM andamentos;\n";
        echo "DELETE FROM demandas;\n";
        echo "ALTER TABLE demandas AUTO_INCREMENT = 1;\n";
    } else {
        echo "Banco vazio - verificando cache/sessão...\n";
        
        // Verificar se há algum problema de cache
        if (function_exists('opcache_reset')) {
            opcache_reset();
            echo "Cache PHP limpo.\n";
        }
    }
    
} catch (PDOException $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}
?>