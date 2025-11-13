<?php
require_once __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID de demanda inválido.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM demandas WHERE id = ?');
$stmt->execute([$id]);
$demanda = $stmt->fetch();
if (!$demanda) {
    set_flash('danger', 'Demanda não encontrada.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM andamentos WHERE id_demanda = ? ORDER BY data_hora DESC');
$stmt->execute([$id]);
$andamentos = $stmt->fetchAll();

?>

<div class="card p-3 rounded-4 shadow-sm mb-3">
  <div class="d-flex justify-content-between">
    <div>
      <h5>#<?= e($demanda['id']) ?> — <?= e($demanda['servico']) ?></h5>
      <div class="small text-muted">Setor: <?= e($demanda['setor']) ?> • Solicitante: <?= e($demanda['solicitante']) ?> • Prioridade: <?= e($demanda['prioridade']) ?></div>
      <div class="small text-muted">Criada em: <?= e($demanda['data_criacao']) ?> por <?= e($demanda['usuario']) ?></div>
    </div>
    <div class="text-end">
      <div class="mb-2"><span class="badge bg-secondary"><?= e($demanda['status']) ?></span></div>
      <a href="/condeti/novo_andamento.php?id=<?= e($demanda['id']) ?>" class="btn btn-outline-primary btn-sm rounded-4 mb-1">+ Andamento</a>
      <?php if ($demanda['status'] !== 'Finalizada'): ?>
        <a href="/condeti/atualizar_status.php?id=<?= e($demanda['id']) ?>&status=Finalizada" class="btn btn-success btn-sm rounded-4">Finalizar</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card p-3 rounded-4 shadow-sm">
  <h6>Histórico de Andamentos</h6>
  <?php if (count($andamentos) === 0): ?>
    <div class="small text-muted">Nenhum andamento registrado.</div>
  <?php else: ?>
    <ul class="list-group list-group-flush mt-2">
      <?php foreach ($andamentos as $a): ?>
        <li class="list-group-item">
          <div class="d-flex justify-content-between">
            <div>
              <div class="small text-muted"><?= e($a['data_hora']) ?> — <?= e($a['usuario']) ?></div>
              <div><?= nl2br(e($a['descricao'])) ?></div>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
