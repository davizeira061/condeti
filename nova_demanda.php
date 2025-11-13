<?php
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $setor = trim($_POST['setor'] ?? '');
    $solicitante = trim($_POST['solicitante'] ?? '');
    $servico = trim($_POST['servico'] ?? '');
    $prioridade = $_POST['prioridade'] ?? 'Média';

    // Basic validation
    if ($setor === '' || $solicitante === '' || $servico === '') {
        set_flash('danger', 'Por favor preencha todos os campos.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO demandas (data_criacao, usuario, setor, solicitante, servico, prioridade, status) VALUES (NOW(), ?, ?, ?, ?, ?, "Aberta")');
        $usuario = $_SESSION['user'] ?? 'sistema';
        $stmt->execute([$usuario, $setor, $solicitante, $servico, $prioridade]);
        set_flash('success', 'Demanda criada com sucesso.');
        header('Location: index.php');
        exit;
    }
}

?>

<!-- Header -->
<div class="d-flex align-items-center mb-4">
  <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-circle me-3 d-flex align-items-center justify-content-center" 
     style="width: 40px; height: 40px;">
    <i class="bi bi-arrow-left"></i>
  </a>
  <h4 class="mb-0 fw-bold">Nova Demanda</h4>
</div>

<div class="card border-0 rounded-4 shadow-sm">
  <div class="card-body p-4">
    <form method="post" class="needs-validation" novalidate>
      <div class="mb-4">
        <label class="form-label fw-semibold text-dark">
          <i class="bi bi-building me-2 text-primary"></i>Setor
        </label>
        <input name="setor" class="form-control form-control-lg rounded-3 border-2" 
               placeholder="Ex: TI, RH, Financeiro..." required>
        <div class="invalid-feedback">Por favor, informe o setor.</div>
      </div>
      
      <div class="mb-4">
        <label class="form-label fw-semibold text-dark">
          <i class="bi bi-person me-2 text-primary"></i>Solicitante
        </label>
        <input name="solicitante" class="form-control form-control-lg rounded-3 border-2" 
               placeholder="Nome do solicitante..." required>
        <div class="invalid-feedback">Por favor, informe o solicitante.</div>
      </div>
      
      <div class="mb-4">
        <label class="form-label fw-semibold text-dark">
          <i class="bi bi-card-text me-2 text-primary"></i>Descrição do Serviço
        </label>
        <textarea name="servico" class="form-control rounded-3 border-2" rows="4" 
                  placeholder="Descreva detalhadamente o serviço solicitado..." required></textarea>
        <div class="invalid-feedback">Por favor, descreva o serviço.</div>
      </div>
      
      <div class="mb-4">
        <label class="form-label fw-semibold text-dark">
          <i class="bi bi-exclamation-triangle me-2 text-primary"></i>Prioridade
        </label>
        <select name="prioridade" class="form-select form-select-lg rounded-3 border-2">
          <option value="Alta">🔴 Alta</option>
          <option value="Média" selected>🟡 Média</option>
          <option value="Baixa">🟢 Baixa</option>
        </select>
      </div>

      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-semibold">
          <i class="bi bi-check-lg me-2"></i>Criar Demanda
        </button>
        <a href="index.php" class="btn btn-outline-secondary rounded-3">
          <i class="bi bi-x-lg me-2"></i>Cancelar
        </a>
      </div>
    </form>
  </div>
</div>

<script>
// Form validation
(function() {
  'use strict';
  window.addEventListener('load', function() {
    var forms = document.getElementsByClassName('needs-validation');
    var validation = Array.prototype.filter.call(forms, function(form) {
      form.addEventListener('submit', function(event) {
        if (form.checkValidity() === false) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add('was-validated');
      }, false);
    });
  }, false);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
