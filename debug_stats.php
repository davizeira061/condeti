<?php
require_once __DIR__ . '/config.php';

try {
    // Verificar dados básicos
    echo "<h3>Debug - Estatísticas Dashboard</h3>";
    
    // 1. Total de demandas
    $total = $pdo->query("SELECT COUNT(*) as total FROM demandas")->fetch();
    echo "<p><strong>Total de demandas:</strong> " . $total['total'] . "</p>";
    
    // 2. Por status
    echo "<h4>Por Status:</h4>";
    $status_query = $pdo->query("SELECT status, COUNT(*) as total FROM demandas GROUP BY status");
    while ($row = $status_query->fetch()) {
        echo "<p>Status: '" . htmlspecialchars($row['status']) . "' = " . $row['total'] . "</p>";
    }
    
    // 3. Por prioridade
    echo "<h4>Por Prioridade:</h4>";
    $prioridade_query = $pdo->query("SELECT prioridade, COUNT(*) as total FROM demandas GROUP BY prioridade");
    while ($row = $prioridade_query->fetch()) {
        echo "<p>Prioridade: '" . htmlspecialchars($row['prioridade']) . "' = " . $row['total'] . "</p>";
    }
    
    // 4. Testar a query do dashboard
    echo "<h4>Query do Dashboard:</h4>";
    $stats_query = "
        SELECT 
            COUNT(*) as total_demandas,
            SUM(CASE WHEN status = 'Aberta' THEN 1 ELSE 0 END) as abertas,
            SUM(CASE WHEN status = 'Em andamento' THEN 1 ELSE 0 END) as em_andamento,
            SUM(CASE WHEN status = 'Finalizada' THEN 1 ELSE 0 END) as finalizadas,
            SUM(CASE WHEN prioridade = 'Alta' THEN 1 ELSE 0 END) as alta_prioridade,
            SUM(CASE WHEN prioridade = 'Média' THEN 1 ELSE 0 END) as media_prioridade,
            SUM(CASE WHEN prioridade = 'Baixa' THEN 1 ELSE 0 END) as baixa_prioridade
        FROM demandas
    ";
    
    $stmt = $pdo->prepare($stats_query);
    $stmt->execute();
    $stats = $stmt->fetch();
    
    echo "<pre>";
    print_r($stats);
    echo "</pre>";
    
    // 5. Valores distintos de status e prioridade
    echo "<h4>Valores Distintos:</h4>";
    
    echo "<p><strong>Status distintos:</strong></p>";
    $status_distintos = $pdo->query("SELECT DISTINCT status FROM demandas ORDER BY status")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($status_distintos as $s) {
        echo "<p>'" . htmlspecialchars($s) . "' (length: " . strlen($s) . ")</p>";
    }
    
    echo "<p><strong>Prioridades distintas:</strong></p>";
    $prioridades_distintas = $pdo->query("SELECT DISTINCT prioridade FROM demandas ORDER BY prioridade")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($prioridades_distintas as $p) {
        echo "<p>'" . htmlspecialchars($p) . "' (length: " . strlen($p) . ")</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro: " . $e->getMessage() . "</p>";
}
?>