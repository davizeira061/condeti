<?php
require_once __DIR__ . '/includes/header.php';

// Dashboard pode ser acessado por todos os usuários logados

// Filtros
$filtros = [
    'status' => $_GET['status'] ?? '',
    'prioridade' => $_GET['prioridade'] ?? '',
    'setor' => $_GET['setor'] ?? '',
    'usuario' => $_GET['usuario'] ?? '',
    'data_inicio' => $_GET['data_inicio'] ?? '',
    'data_fim' => $_GET['data_fim'] ?? '',
    'periodo' => $_GET['periodo'] ?? '30' // últimos 30 dias por padrão
];

// Construir query base
$where_conditions = [];
$params = [];

if (!empty($filtros['status'])) {
    $where_conditions[] = "d.status = ?";
    $params[] = $filtros['status'];
}

if (!empty($filtros['prioridade'])) {
    $where_conditions[] = "d.prioridade = ?";
    $params[] = $filtros['prioridade'];
}

if (!empty($filtros['setor'])) {
    $where_conditions[] = "d.setor LIKE ?";
    $params[] = '%' . $filtros['setor'] . '%';
}

if (!empty($filtros['usuario'])) {
    $where_conditions[] = "d.usuario = ?";
    $params[] = $filtros['usuario'];
}

// Filtro de período
if (!empty($filtros['data_inicio']) && !empty($filtros['data_fim'])) {
    $where_conditions[] = "d.data_criacao BETWEEN ? AND ?";
    $params[] = $filtros['data_inicio'] . ' 00:00:00';
    $params[] = $filtros['data_fim'] . ' 23:59:59';
} elseif (!empty($filtros['periodo'])) {
    $where_conditions[] = "d.data_criacao >= DATE_SUB(NOW(), INTERVAL ? DAY)";
    $params[] = $filtros['periodo'];
}

$where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);

// Query principal para demandas
$query_demandas = "
    SELECT d.*, 
           COUNT(a.id) as total_andamentos,
           MAX(a.data_hora) as ultimo_andamento
    FROM demandas d
    LEFT JOIN andamentos a ON d.id = a.id_demanda
    $where_clause
    GROUP BY d.id
    ORDER BY d.data_criacao DESC
";

$stmt = $pdo->prepare($query_demandas);
$stmt->execute($params);
$demandas = $stmt->fetchAll();

// Estatísticas gerais - versão mais robusta
try {
    // Buscar estatísticas de forma separada para garantir precisão
    $total_demandas_query = "SELECT COUNT(*) as total FROM demandas d $where_clause";
    $stmt = $pdo->prepare($total_demandas_query);
    $stmt->execute($params);
    $total_demandas = $stmt->fetchColumn();

    // Status individuais
    $where_status_aberta = $where_clause ? "$where_clause AND TRIM(d.status) = 'Aberta'" : "WHERE TRIM(d.status) = 'Aberta'";
    $where_status_andamento = $where_clause ? "$where_clause AND TRIM(d.status) = 'Em andamento'" : "WHERE TRIM(d.status) = 'Em andamento'";
    $where_status_finalizada = $where_clause ? "$where_clause AND TRIM(d.status) = 'Finalizada'" : "WHERE TRIM(d.status) = 'Finalizada'";
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM demandas d $where_status_aberta");
    $stmt->execute($params);
    $abertas = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM demandas d $where_status_andamento");
    $stmt->execute($params);
    $em_andamento = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM demandas d $where_status_finalizada");
    $stmt->execute($params);
    $finalizadas = $stmt->fetchColumn();

    // Prioridades
    $where_prio_alta = $where_clause ? "$where_clause AND TRIM(d.prioridade) = 'Alta'" : "WHERE TRIM(d.prioridade) = 'Alta'";
    $where_prio_media = $where_clause ? "$where_clause AND TRIM(d.prioridade) = 'Média'" : "WHERE TRIM(d.prioridade) = 'Média'";
    $where_prio_baixa = $where_clause ? "$where_clause AND TRIM(d.prioridade) = 'Baixa'" : "WHERE TRIM(d.prioridade) = 'Baixa'";
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM demandas d $where_prio_alta");
    $stmt->execute($params);
    $alta_prioridade = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM demandas d $where_prio_media");
    $stmt->execute($params);
    $media_prioridade = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM demandas d $where_prio_baixa");
    $stmt->execute($params);
    $baixa_prioridade = $stmt->fetchColumn();

    // Criar array de estatísticas
    $stats = [
        'total_demandas' => (int)$total_demandas,
        'abertas' => (int)$abertas,
        'em_andamento' => (int)$em_andamento,
        'finalizadas' => (int)$finalizadas,
        'alta_prioridade' => (int)$alta_prioridade,
        'media_prioridade' => (int)$media_prioridade,
        'baixa_prioridade' => (int)$baixa_prioridade
    ];

} catch (Exception $e) {
    error_log("Erro ao buscar estatísticas: " . $e->getMessage());
    // Valores padrão em caso de erro
    $stats = [
        'total_demandas' => 0,
        'abertas' => 0,
        'em_andamento' => 0,
        'finalizadas' => 0,
        'alta_prioridade' => 0,
        'media_prioridade' => 0,
        'baixa_prioridade' => 0
    ];
}

// Debug simples - mostrar valores (remover depois)
if (isset($_GET['debug'])) {
    echo "<div class='alert alert-info'>";
    echo "<h5>Debug - Estatísticas:</h5>";
    echo "<p>Total: " . $stats['total_demandas'] . "</p>";
    echo "<p>Abertas: " . $stats['abertas'] . "</p>";
    echo "<p>Em andamento: " . $stats['em_andamento'] . "</p>";
    echo "<p>Finalizadas: " . $stats['finalizadas'] . "</p>";
    echo "</div>";
}

// Dados para gráficos
$grafico_status = [
    ['label' => 'Aberta', 'value' => $stats['abertas'], 'color' => '#6c757d'],
    ['label' => 'Em andamento', 'value' => $stats['em_andamento'], 'color' => '#ffc107'],
    ['label' => 'Finalizada', 'value' => $stats['finalizadas'], 'color' => '#198754']
];

$grafico_prioridade = [
    ['label' => 'Alta', 'value' => $stats['alta_prioridade'], 'color' => '#dc3545'],
    ['label' => 'Média', 'value' => $stats['media_prioridade'], 'color' => '#ffc107'],
    ['label' => 'Baixa', 'value' => $stats['baixa_prioridade'], 'color' => '#198754']
];

// Demandas por setor
$setor_query = "
    SELECT setor, 
           COUNT(*) as total,
           SUM(CASE WHEN status = 'Finalizada' THEN 1 ELSE 0 END) as finalizadas
    FROM demandas d
    $where_clause
    GROUP BY setor
    ORDER BY total DESC
    LIMIT 10
";

$stmt = $pdo->prepare($setor_query);
$stmt->execute($params);
$setores = $stmt->fetchAll();

// Timeline de criação (últimos 7 dias)
$timeline_query = "
    SELECT DATE(data_criacao) as data,
           COUNT(*) as total,
           SUM(CASE WHEN status = 'Finalizada' THEN 1 ELSE 0 END) as finalizadas
    FROM demandas d
    WHERE data_criacao >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(data_criacao)
    ORDER BY data_criacao ASC
";

$stmt = $pdo->prepare($timeline_query);
$stmt->execute();
$timeline = $stmt->fetchAll();

// Buscar listas para filtros
$usuarios_query = "SELECT DISTINCT usuario FROM demandas ORDER BY usuario";
$usuarios = $pdo->query($usuarios_query)->fetchAll(PDO::FETCH_COLUMN);

$setores_query = "SELECT DISTINCT setor FROM demandas ORDER BY setor";
$setores_lista = $pdo->query($setores_query)->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- Cabeçalho para impressão -->
<div class="dashboard-print-header">
    <h2>Sistema de Gestão de Demandas</h2>
    <h3>Relatório Dashboard</h3>
    <p>Gerado em: <?= date('d/m/Y H:i:s') ?></p>
</div>

<!-- Dashboard Header -->
<div class="row mb-4">
    <div class="col">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">📊 Dashboard</h4>
                <small class="text-muted">Análise e relatórios das demandas</small>
            </div>
            <div class="btn-group d-print-none">
                <button type="button" class="btn btn-outline-success" onclick="exportarExcel()">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </button>
                <button type="button" class="btn btn-outline-danger" onclick="exportarPDF()">
                    <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                </button>
                <button type="button" class="btn btn-outline-info" onclick="imprimirRelatorio()">
                    <i class="bi bi-printer me-1"></i>Imprimir
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Filtros -->
<div class="card mb-4 d-print-none">
    <div class="card-header">
        <h6 class="mb-0">🔍 Filtros</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="Aberta" <?= $filtros['status'] === 'Aberta' ? 'selected' : '' ?>>Aberta</option>
                    <option value="Em andamento" <?= $filtros['status'] === 'Em andamento' ? 'selected' : '' ?>>Em andamento</option>
                    <option value="Finalizada" <?= $filtros['status'] === 'Finalizada' ? 'selected' : '' ?>>Finalizada</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Prioridade</label>
                <select name="prioridade" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <option value="Alta" <?= $filtros['prioridade'] === 'Alta' ? 'selected' : '' ?>>Alta</option>
                    <option value="Média" <?= $filtros['prioridade'] === 'Média' ? 'selected' : '' ?>>Média</option>
                    <option value="Baixa" <?= $filtros['prioridade'] === 'Baixa' ? 'selected' : '' ?>>Baixa</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Setor</label>
                <select name="setor" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach ($setores_lista as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filtros['setor'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Usuário</label>
                <select name="usuario" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach ($usuarios as $u): ?>
                    <option value="<?= e($u) ?>" <?= $filtros['usuario'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Período</label>
                <select name="periodo" class="form-select form-select-sm">
                    <option value="7" <?= $filtros['periodo'] === '7' ? 'selected' : '' ?>>7 dias</option>
                    <option value="30" <?= $filtros['periodo'] === '30' ? 'selected' : '' ?>>30 dias</option>
                    <option value="90" <?= $filtros['periodo'] === '90' ? 'selected' : '' ?>>90 dias</option>
                    <option value="365" <?= $filtros['periodo'] === '365' ? 'selected' : '' ?>>1 ano</option>
                    <option value="" <?= empty($filtros['periodo']) ? 'selected' : '' ?>>Todos</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
                </div>
            </div>
        </form>
        
        <!-- Filtros avançados (data específica) -->
        <div class="mt-3 pt-3 border-top">
            <details>
                <summary class="text-muted">Filtro por data específica</summary>
                <form method="GET" class="row g-3 mt-2">
                    <!-- Manter outros filtros -->
                    <?php foreach ($filtros as $key => $value): ?>
                        <?php if ($key !== 'data_inicio' && $key !== 'data_fim' && $key !== 'periodo' && !empty($value)): ?>
                        <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    
                    <div class="col-md-3">
                        <label class="form-label">Data Início</label>
                        <input type="date" name="data_inicio" class="form-control form-control-sm" 
                               value="<?= e($filtros['data_inicio']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Data Fim</label>
                        <input type="date" name="data_fim" class="form-control form-control-sm" 
                               value="<?= e($filtros['data_fim']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Aplicar</button>
                        </div>
                    </div>
                </form>
            </details>
        </div>
    </div>
</div>

<!-- Cards de Estatísticas -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card bg-primary text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total de Demandas</h6>
                        <h3 class="mb-0"><?= $stats['total_demandas'] ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-list-task fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card bg-secondary text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Abertas</h6>
                        <h3 class="mb-0"><?= $stats['abertas'] ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-circle fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Em Andamento</h6>
                        <h3 class="mb-0"><?= $stats['em_andamento'] ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-arrow-clockwise fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card bg-success text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Finalizadas</h6>
                        <h3 class="mb-0"><?= $stats['finalizadas'] ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-check-circle fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gráficos -->
<div class="row mb-4">
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Status das Demandas</h6>
            </div>
            <div class="card-body">
                <canvas id="graficoStatus" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Prioridades</h6>
            </div>
            <div class="card-body">
                <canvas id="graficoPrioridade" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Timeline -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Timeline - Últimos 7 Dias</h6>
            </div>
            <div class="card-body">
                <canvas id="graficoTimeline" height="100"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tabela Resumida -->
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h6 class="mb-0">Demandas Filtradas (<?= count($demandas) ?>)</h6>
                <a href="index.php" class="btn btn-outline-primary btn-sm">Ver Todas</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($demandas) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="tabelaDemandas">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Serviço</th>
                                <th>Setor</th>
                                <th>Status</th>
                                <th>Prioridade</th>
                                <th>Criada em</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($demandas as $d): ?>
                            <tr>
                                <td>#<?= e($d['id']) ?></td>
                                <td><?= e(substr($d['servico'], 0, 50)) ?>...</td>
                                <td><?= e($d['setor']) ?></td>
                                <td>
                                    <span class="badge <?= 
                                        $d['status'] === 'Aberta' ? 'bg-secondary' : 
                                        ($d['status'] === 'Em andamento' ? 'bg-warning text-dark' : 'bg-success') 
                                    ?>"><?= e($d['status']) ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= 
                                        $d['prioridade'] === 'Alta' ? 'bg-danger' : 
                                        ($d['prioridade'] === 'Média' ? 'bg-warning' : 'bg-success') 
                                    ?>"><?= e($d['prioridade']) ?></span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($d['data_criacao'])) ?></td>
                                <td>
                                    <a href="detalhes_demanda.php?id=<?= $d['id'] ?>" 
                                       class="btn btn-outline-primary btn-sm">Ver</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-2">Nenhuma demanda encontrada com os filtros aplicados.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Top Setores</h6>
            </div>
            <div class="card-body">
                <?php foreach ($setores as $setor): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <strong><?= e($setor['setor']) ?></strong>
                        <br>
                        <small class="text-muted">
                            <?= $setor['finalizadas'] ?>/<?= $setor['total'] ?> finalizadas
                        </small>
                    </div>
                    <span class="badge bg-primary"><?= $setor['total'] ?></span>
                </div>
                <div class="progress mb-3" style="height: 5px;">
                    <div class="progress-bar" style="width: <?= $setor['total'] > 0 ? ($setor['finalizadas']/$setor['total']*100) : 0 ?>%"></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Scripts para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Estilos para impressão -->
<style>
@media print {
    .btn, .dropdown, .navbar, .d-print-none {
        display: none !important;
    }
    
    .card {
        border: 1px solid #000 !important;
        box-shadow: none !important;
    }
    
    .table {
        font-size: 12px;
    }
    
    .row {
        page-break-inside: avoid;
    }
    
    body {
        padding-top: 0 !important;
    }
    
    .container {
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
}

.dashboard-print-header {
    display: none;
}

@media print {
    .dashboard-print-header {
        display: block !important;
        text-align: center;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #000;
    }
}
</style>

<script>
// Dados para os gráficos
const dadosStatus = <?= json_encode($grafico_status) ?>;
const dadosPrioridade = <?= json_encode($grafico_prioridade) ?>;
const dadosTimeline = <?= json_encode($timeline) ?>;

// Gráfico de Status (Donut)
const ctxStatus = document.getElementById('graficoStatus').getContext('2d');
new Chart(ctxStatus, {
    type: 'doughnut',
    data: {
        labels: dadosStatus.map(d => d.label),
        datasets: [{
            data: dadosStatus.map(d => d.value),
            backgroundColor: dadosStatus.map(d => d.color),
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Gráfico de Prioridade (Pizza)
const ctxPrioridade = document.getElementById('graficoPrioridade').getContext('2d');
new Chart(ctxPrioridade, {
    type: 'pie',
    data: {
        labels: dadosPrioridade.map(d => d.label),
        datasets: [{
            data: dadosPrioridade.map(d => d.value),
            backgroundColor: dadosPrioridade.map(d => d.color),
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Gráfico Timeline (Linha)
const ctxTimeline = document.getElementById('graficoTimeline').getContext('2d');
new Chart(ctxTimeline, {
    type: 'line',
    data: {
        labels: dadosTimeline.map(d => {
            const date = new Date(d.data);
            return date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
        }),
        datasets: [{
            label: 'Criadas',
            data: dadosTimeline.map(d => d.total),
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4
        }, {
            label: 'Finalizadas',
            data: dadosTimeline.map(d => d.finalizadas),
            borderColor: '#198754',
            backgroundColor: 'rgba(25, 135, 84, 0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        },
        plugins: {
            legend: {
                display: true
            }
        }
    }
});

// Exportação Excel
function exportarExcel() {
    // Criar formulário com os filtros atuais
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'exportar.php';
    form.style.display = 'none';
    
    // Adicionar action
    const actionInput = document.createElement('input');
    actionInput.name = 'action';
    actionInput.value = 'excel';
    form.appendChild(actionInput);
    
    // Adicionar filtros atuais
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.forEach((value, key) => {
        const input = document.createElement('input');
        input.name = key;
        input.value = value;
        form.appendChild(input);
    });
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

// Exportação PDF
function exportarPDF() {
    // Criar formulário com os filtros atuais
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'exportar.php';
    form.target = '_blank'; // Abrir em nova aba
    form.style.display = 'none';
    
    // Adicionar action
    const actionInput = document.createElement('input');
    actionInput.name = 'action';
    actionInput.value = 'pdf';
    form.appendChild(actionInput);
    
    // Adicionar filtros atuais
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.forEach((value, key) => {
        const input = document.createElement('input');
        input.name = key;
        input.value = value;
        form.appendChild(input);
    });
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

// Imprimir relatório
function imprimirRelatorio() {
    window.print();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>