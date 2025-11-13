<?php
require_once __DIR__ . '/includes/header.php';

// status filter
$statusFilter = $_GET['status'] ?? '';

// Build query
try {
    if ($statusFilter && in_array($statusFilter, ['Aberta','Em andamento','Finalizada'])) {
        $stmt = $pdo->prepare('SELECT * FROM demandas WHERE status = ? ORDER BY data_criacao DESC');
        $stmt->execute([$statusFilter]);
        $demandas = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare('SELECT * FROM demandas ORDER BY data_criacao DESC');
        $stmt->execute();
        $demandas = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Erro na consulta de demandas: " . $e->getMessage());
    $demandas = [];
}

function status_class($s) {
    return match($s) {
        'Aberta' => 'bg-light',
        'Em andamento' => 'bg-warning-subtle',
        'Finalizada' => 'bg-success-subtle',
        default => 'bg-light'
    };
}
?>

<!-- Debug info - remover após correção -->
<?php if (isset($_GET['debug'])): ?>
<div class="alert alert-info">
  <strong>Debug Info:</strong><br>
  Status Filter: "<?= htmlspecialchars($statusFilter) ?>"<br>
  Demandas encontradas: <?= count($demandas) ?><br>
  <a href="debug_demandas.php" target="_blank">Ver debug completo</a>
</div>
<?php endif; ?>

<!-- Header section -->
<div class="mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 fw-bold">Demandas</h4>
    <span class="badge bg-primary rounded-pill"><?= count($demandas) ?></span>
  </div>
  
  <!-- Filter tabs -->
  <div class="card rounded-3 p-2 mb-3">
    <div class="btn-group w-100" role="group" aria-label="Filtros">
      <a href="index.php" class="btn btn-sm <?= $statusFilter==''? 'btn-primary':'btn-outline-secondary' ?>">
        <i class="bi bi-list-ul me-1"></i> Todas
      </a>
      <a href="?status=Aberta" class="btn btn-sm <?= $statusFilter=='Aberta'? 'btn-primary':'btn-outline-secondary' ?>">
        <i class="bi bi-circle me-1"></i> Aberta
      </a>
      <a href="?status=Em andamento" class="btn btn-sm <?= $statusFilter=='Em andamento'? 'btn-primary':'btn-outline-secondary' ?>">
        <i class="bi bi-arrow-clockwise me-1"></i> Andamento
      </a>
      <a href="?status=Finalizada" class="btn btn-sm <?= $statusFilter=='Finalizada'? 'btn-primary':'btn-outline-secondary' ?>">
        <i class="bi bi-check-circle me-1"></i> Finalizada
      </a>
    </div>
  </div>
</div>

<?php if (count($demandas) === 0): ?>
  <div class="text-center py-5">
    <div class="mb-3">
      <i class="bi bi-inbox display-1 text-muted"></i>
    </div>
    <h5 class="text-muted">Nenhuma demanda encontrada</h5>
    <p class="text-muted">Que tal criar a primeira demanda?</p>
    <a href="/condeti/nova_demanda.php" class="btn btn-primary rounded-3">
      <i class="bi bi-plus-lg me-2"></i>Nova Demanda
    </a>
  </div>
<?php else: ?>
  <div class="row row-cols-1 g-3">
    <?php foreach ($demandas as $d): ?>
      <div class="col">
        <div class="card rounded-4 shadow-sm <?= status_class($d['status']) ?> border-0">
          <div class="card-body p-3">
            <!-- Header with ID and priority -->
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div class="d-flex align-items-center">
                <span class="badge bg-light text-dark me-2 rounded-pill">#<?= e($d['id']) ?></span>
                <span class="badge <?= 
                  $d['prioridade'] === 'Alta' ? 'bg-danger' : 
                  ($d['prioridade'] === 'Média' ? 'bg-warning' : 'bg-success') 
                ?> rounded-pill"><?= e($d['prioridade']) ?></span>
              </div>
              <span class="badge <?= 
                $d['status'] === 'Aberta' ? 'bg-secondary' : 
                ($d['status'] === 'Em andamento' ? 'bg-warning text-dark' : 'bg-success') 
              ?> rounded-pill"><?= e($d['status']) ?></span>
            </div>
            
            <!-- Service description -->
            <h6 class="card-title fw-bold mb-2 lh-sm"><?= e($d['servico']) ?></h6>
            
            <!-- Details -->
            <div class="small text-muted mb-3">
              <div class="d-flex align-items-center mb-1">
                <i class="bi bi-building me-2"></i>
                <span><?= e($d['setor']) ?></span>
              </div>
              <div class="d-flex align-items-center">
                <i class="bi bi-person me-2"></i>
                <span><?= e($d['solicitante']) ?></span>
              </div>
            </div>
            
            <!-- Action button -->
            <div class="d-grid">
              <a href="/condeti/detalhes_demanda.php?id=<?= e($d['id']) ?>" class="btn btn-outline-primary btn-sm rounded-3">
                <i class="bi bi-eye me-2"></i>Ver Detalhes
              </a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
