<?php
require_once __DIR__ . '/includes/header.php';

// Verificar se o usuário é admin
require_admin();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    
    if ($acao === 'criar') {
        $username = trim($_POST['username'] ?? '');
        $nome_completo = trim($_POST['nome_completo'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if ($username === '' || $nome_completo === '' || $password === '') {
            set_flash('danger', 'Todos os campos são obrigatórios.');
        } else {
            // Verificar se usuário já existe
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                set_flash('danger', 'Nome de usuário já existe.');
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO usuarios (username, password_hash, nome_completo) VALUES (?, ?, ?)');
                $stmt->execute([$username, $password_hash, $nome_completo]);
                set_flash('success', 'Usuário criado com sucesso.');
                header('Location: usuarios.php');
                exit;
            }
        }
    } elseif ($acao === 'ativar_desativar') {
        $id = (int)($_POST['id'] ?? 0);
        $novo_status = (int)($_POST['ativo'] ?? 0);
        
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE usuarios SET ativo = ? WHERE id = ?');
            $stmt->execute([$novo_status, $id]);
            $status_text = $novo_status ? 'ativado' : 'desativado';
            set_flash('success', "Usuário {$status_text} com sucesso.");
            header('Location: usuarios.php');
            exit;
        }
    } elseif ($acao === 'alterar_senha') {
        $id = (int)($_POST['id'] ?? 0);
        $nova_senha = $_POST['nova_senha'] ?? '';
        
        if ($id > 0 && $nova_senha !== '') {
            $password_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
            $stmt->execute([$password_hash, $id]);
            set_flash('success', 'Senha alterada com sucesso.');
            header('Location: usuarios.php');
            exit;
        } else {
            set_flash('danger', 'Nova senha não pode estar vazia.');
        }
    } elseif ($acao === 'toggle_admin') {
        $id = (int)($_POST['id'] ?? 0);
        $novo_admin = (int)($_POST['is_admin'] ?? 0);
        
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE usuarios SET is_admin = ? WHERE id = ?');
            $stmt->execute([$novo_admin, $id]);
            $admin_text = $novo_admin ? 'promovido a administrador' : 'removido como administrador';
            set_flash('success', "Usuário {$admin_text} com sucesso.");
            header('Location: usuarios.php');
            exit;
        }
    }
}

// Buscar todos os usuários
$stmt = $pdo->query('SELECT * FROM usuarios ORDER BY nome_completo');
$usuarios = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Gerenciar Usuários</h4>
    <div class="d-flex gap-2">
        <a href="limpar_demandas.php" class="btn btn-outline-danger btn-sm rounded-4" 
           title="Limpar todas as demandas">
            <i class="bi bi-trash3"></i> Limpar Demandas
        </a>
        <button class="btn btn-primary rounded-4" data-bs-toggle="modal" data-bs-target="#modalNovoUsuario">
            <i class="bi bi-person-plus"></i> Novo Usuário
        </button>
    </div>
</div>

<?php if (count($usuarios) === 0): ?>
    <div class="alert alert-info">Nenhum usuário cadastrado.</div>
<?php else: ?>
    <div class="card rounded-4 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>ID</th>
                            <th>Usuário</th>
                            <th>Nome Completo</th>
                            <th>Status</th>
                            <th>Admin</th>
                            <th>Data Criação</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= e($u['id']) ?></td>
                            <td><strong><?= e($u['username']) ?></strong></td>
                            <td><?= e($u['nome_completo']) ?></td>
                            <td>
                                <?php if ($u['ativo']): ?>
                                    <span class="badge bg-success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (isset($u['is_admin']) && $u['is_admin']): ?>
                                    <span class="badge bg-warning">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark">Usuário</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($u['data_criacao'])) ?></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <!-- Ativar/Desativar -->
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="acao" value="ativar_desativar">
                                        <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                        <input type="hidden" name="ativo" value="<?= $u['ativo'] ? 0 : 1 ?>">
                                        <button type="submit" class="btn btn-outline-<?= $u['ativo'] ? 'warning' : 'success' ?> btn-sm" 
                                                title="<?= $u['ativo'] ? 'Desativar' : 'Ativar' ?>">
                                            <i class="bi bi-<?= $u['ativo'] ? 'pause' : 'play' ?>-fill"></i>
                                        </button>
                                    </form>
                                    
                                    <!-- Alterar senha -->
                                    <button class="btn btn-outline-primary btn-sm" 
                                            title="Alterar Senha"
                                            onclick="alterarSenha(<?= e($u['id']) ?>, '<?= e($u['nome_completo']) ?>')">
                                        <i class="bi bi-key-fill"></i>
                                    </button>
                                    
                                    <!-- Toggle Admin -->
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="acao" value="toggle_admin">
                                        <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                        <input type="hidden" name="is_admin" value="<?= (isset($u['is_admin']) && $u['is_admin']) ? 0 : 1 ?>">
                                        <button type="submit" class="btn btn-outline-<?= (isset($u['is_admin']) && $u['is_admin']) ? 'danger' : 'warning' ?> btn-sm" 
                                                title="<?= (isset($u['is_admin']) && $u['is_admin']) ? 'Remover Admin' : 'Tornar Admin' ?>">
                                            <i class="bi bi-<?= (isset($u['is_admin']) && $u['is_admin']) ? 'shield-x' : 'shield-check' ?>-fill"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Novo Usuário -->
<div class="modal fade" id="modalNovoUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Novo Usuário</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="acao" value="criar">
                    <div class="mb-3">
                        <label class="form-label">Nome de Usuário</label>
                        <input name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nome Completo</label>
                        <input name="nome_completo" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Senha</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Criar Usuário</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Alterar Senha -->
<div class="modal fade" id="modalAlterarSenha" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Alterar Senha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="acao" value="alterar_senha">
                    <input type="hidden" name="id" id="alterarSenhaId">
                    <p>Alterando senha do usuário: <strong id="alterarSenhaNome"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Nova Senha</label>
                        <input type="password" name="nova_senha" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">Alterar Senha</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function alterarSenha(id, nome) {
    document.getElementById('alterarSenhaId').value = id;
    document.getElementById('alterarSenhaNome').textContent = nome;
    new bootstrap.Modal(document.getElementById('modalAlterarSenha')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>