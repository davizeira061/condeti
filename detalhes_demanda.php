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

<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="index.php" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Voltar
  </a>
  <h5 class="mb-0">Detalhes da Demanda #<?= e($demanda['id']) ?></h5>
  <div></div> <!-- Spacer para centralizar o título -->
</div>

<div class="card p-3 rounded-4 shadow-sm mb-3">
  <div class="d-flex justify-content-between">
    <div>
      <h5>#<?= e($demanda['id']) ?> — <?= e($demanda['servico']) ?></h5>
      <div class="small text-muted">Setor: <?= e($demanda['setor']) ?> • Solicitante: <?= e($demanda['solicitante']) ?> • Prioridade: <?= e($demanda['prioridade']) ?></div>
      <div class="small text-muted">Criada em: <?= e($demanda['data_criacao']) ?> por <?= e($demanda['usuario']) ?></div>
    </div>
    <div class="text-end">
      <div class="mb-2"><span class="badge bg-secondary"><?= e($demanda['status']) ?></span></div>
      
      <!-- Botões de ação -->
      <div class="btn-group-vertical gap-1">
        <a href="/condeti/novo_andamento.php?id=<?= e($demanda['id']) ?>" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-plus-circle me-1"></i>Novo Andamento
        </a>
        
        <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal">
          <i class="bi bi-pencil me-1"></i>Editar
        </button>
        
        <?php if ($demanda['status'] !== 'Finalizada'): ?>
        <a href="/condeti/atualizar_status.php?id=<?= e($demanda['id']) ?>&status=Finalizada" class="btn btn-success btn-sm">
          <i class="bi bi-check-circle me-1"></i>Finalizar
        </a>
        <?php endif; ?>
        
        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal">
          <i class="bi bi-trash me-1"></i>Excluir
        </button>
      </div>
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
            <div class="flex-grow-1">
              <div class="small text-muted"><?= e($a['data_hora']) ?> — <?= e($a['usuario']) ?></div>
              <div><?= nl2br(e($a['descricao'])) ?></div>
            </div>
            <div class="btn-group btn-group-sm ms-2">
              <button class="btn btn-outline-warning btn-sm" 
                      onclick="editAndamento(<?= $a['id'] ?>, '<?= e($a['descricao']) ?>')" 
                      title="Editar">
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn btn-outline-danger btn-sm" 
                      onclick="deleteAndamento(<?= $a['id'] ?>)" 
                      title="Excluir">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<!-- Modal para Editar Demanda -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="processar_demanda.php">
        <div class="modal-header">
          <h5 class="modal-title">Editar Demanda</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="id" value="<?= $demanda['id'] ?>">
          
          <div class="mb-3">
            <label class="form-label">Serviço *</label>
            <textarea class="form-control" name="servico" rows="3" required><?= e($demanda['servico']) ?></textarea>
          </div>
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Setor *</label>
              <input type="text" class="form-control" name="setor" value="<?= e($demanda['setor']) ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Solicitante *</label>
              <input type="text" class="form-control" name="solicitante" value="<?= e($demanda['solicitante']) ?>" required>
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Status</label>
              <select class="form-select" name="status">
                <option value="Aberta" <?= $demanda['status'] === 'Aberta' ? 'selected' : '' ?>>Aberta</option>
                <option value="Em andamento" <?= $demanda['status'] === 'Em andamento' ? 'selected' : '' ?>>Em andamento</option>
                <option value="Finalizada" <?= $demanda['status'] === 'Finalizada' ? 'selected' : '' ?>>Finalizada</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Prioridade</label>
              <select class="form-select" name="prioridade">
                <option value="Baixa" <?= $demanda['prioridade'] === 'Baixa' ? 'selected' : '' ?>>Baixa</option>
                <option value="Média" <?= $demanda['prioridade'] === 'Média' ? 'selected' : '' ?>>Média</option>
                <option value="Alta" <?= $demanda['prioridade'] === 'Alta' ? 'selected' : '' ?>>Alta</option>
              </select>
            </div>
          </div>
          
          <div class="mb-3">
            <label class="form-label">Descrição</label>
            <textarea class="form-control" name="descricao" rows="3"><?= e($demanda['descricao']) ?></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-check-lg me-1"></i>Salvar Alterações
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal para Excluir Demanda -->
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Excluir Demanda</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <strong>Atenção!</strong> Esta ação não pode ser desfeita.
        </div>
        <p>Você tem certeza que deseja excluir esta demanda?</p>
        <div class="bg-light p-3 rounded">
          <strong>Demanda:</strong> <?= e($demanda['servico']) ?><br>
          <strong>Setor:</strong> <?= e($demanda['setor']) ?><br>
          <strong>Solicitante:</strong> <?= e($demanda['solicitante']) ?>
        </div>
        <p class="mt-2"><small class="text-muted">Todos os andamentos desta demanda também serão excluídos.</small></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <form method="POST" action="processar_demanda.php" class="d-inline">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $demanda['id'] ?>">
          <button type="submit" class="btn btn-danger">
            <i class="bi bi-trash me-1"></i>Sim, Excluir
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Modal para Editar Andamento -->
<div class="modal fade" id="editAndamentoModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="processar_andamento.php">
        <div class="modal-header">
          <h5 class="modal-title">Editar Andamento</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="id" id="editAndamentoId">
          <input type="hidden" name="demanda_id" value="<?= $demanda['id'] ?>">
          
          <div class="mb-3">
            <label class="form-label">Descrição do Andamento *</label>
            <textarea class="form-control" name="descricao" id="editAndamentoDescricao" rows="4" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-check-lg me-1"></i>Salvar Alterações
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal para Excluir Andamento -->
<div class="modal fade" id="deleteAndamentoModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Excluir Andamento</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          Esta ação não pode ser desfeita.
        </div>
        <p>Você tem certeza que deseja excluir este andamento?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <form method="POST" action="processar_andamento.php" class="d-inline">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" id="deleteAndamentoId">
          <input type="hidden" name="demanda_id" value="<?= $demanda['id'] ?>">
          <button type="submit" class="btn btn-danger">
            <i class="bi bi-trash me-1"></i>Sim, Excluir
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function editAndamento(id, descricao) {
    document.getElementById('editAndamentoId').value = id;
    document.getElementById('editAndamentoDescricao').value = descricao;
    new bootstrap.Modal(document.getElementById('editAndamentoModal')).show();
}

function deleteAndamento(id) {
    document.getElementById('deleteAndamentoId').value = id;
    new bootstrap.Modal(document.getElementById('deleteAndamentoModal')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
