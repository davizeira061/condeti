<?php
require_once __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? ($_POST['id_demanda'] ?? 0));
if ($id <= 0) {
    set_flash('danger', 'ID de demanda inválido.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $descricao = trim($_POST['descricao'] ?? '');
    if ($descricao === '') {
        set_flash('danger', 'Descrição do andamento não pode ficar vazia.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO andamentos (id_demanda, data_hora, usuario, descricao) VALUES (?, NOW(), ?, ?)');
        $usuario = $_SESSION['user'] ?? 'sistema';
        $stmt->execute([$id, $usuario, $descricao]);
        set_flash('success', 'Andamento adicionado com sucesso.');
        header('Location: detalhes_demanda.php?id=' . $id);
        exit;
    }
}

?>

<div class="card p-3 rounded-4 shadow-sm">
  <h5 class="mb-3">Novo Andamento para Demanda #<?= e($id) ?></h5>
  <form method="post">
    <input type="hidden" name="id_demanda" value="<?= e($id) ?>">
    <div class="mb-2">
      <label class="form-label">Descrição</label>
      <textarea name="descricao" class="form-control rounded-4" rows="4" required></textarea>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary rounded-4">Salvar</button>
      <a href="detalhes_demanda.php?id=<?= e($id) ?>" class="btn btn-outline-secondary rounded-4">Voltar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
