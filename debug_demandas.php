<?php
require_once __DIR__ . '/config.php';

echo "<h2>Debug - Demandas no Banco</h2>";

try {
    // Contar total de demandas
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM demandas');
    $total = $stmt->fetch()['total'];
    echo "<p><strong>Total de demandas no banco:</strong> $total</p>";
    
    // Mostrar todas as demandas
    $stmt = $pdo->query('SELECT id, servico, status, data_criacao FROM demandas ORDER BY data_criacao DESC');
    $all_demandas = $stmt->fetchAll();
    
    echo "<h3>Todas as demandas:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Serviço</th><th>Status</th><th>Data</th></tr>";
    
    foreach ($all_demandas as $d) {
        echo "<tr>";
        echo "<td>{$d['id']}</td>";
        echo "<td>" . substr($d['servico'], 0, 50) . "...</td>";
        echo "<td>{$d['status']}</td>";
        echo "<td>{$d['data_criacao']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Contar por status
    echo "<h3>Contagem por status:</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM demandas GROUP BY status");
    $counts = $stmt->fetchAll();
    
    foreach ($counts as $c) {
        echo "<p><strong>'{$c['status']}':</strong> {$c['count']} demandas (bytes: " . strlen($c['status']) . ")</p>";
    }
    
    // Verificar encoding dos status
    echo "<h3>Verificação de encoding:</h3>";
    $stmt = $pdo->query("SELECT DISTINCT status FROM demandas");
    $statuses = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($statuses as $status) {
        echo "<p>Status: '" . htmlspecialchars($status) . "' | ";
        echo "Hex: " . bin2hex($status) . " | ";
        echo "Length: " . strlen($status) . "</p>";
    }
    
    // Testar a query do index.php
    echo "<h3>Teste da query do index.php:</h3>";
    $stmt = $pdo->query('SELECT * FROM demandas ORDER BY data_criacao DESC');
    $demandas_teste = $stmt->fetchAll();
    echo "<p><strong>Query SELECT * retornou:</strong> " . count($demandas_teste) . " registros</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Erro: " . $e->getMessage() . "</p>";
}

echo "<br><a href='index.php'>← Voltar para Index</a>";
?>