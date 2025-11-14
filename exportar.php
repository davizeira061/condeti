<?php
require_once __DIR__ . '/includes/header.php';

// Verificar se é requisição POST para exportação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Aplicar filtros
    $filtros = [
        'status' => $_POST['status'] ?? '',
        'prioridade' => $_POST['prioridade'] ?? '',
        'setor' => $_POST['setor'] ?? '',
        'usuario' => $_POST['usuario'] ?? '',
        'data_inicio' => $_POST['data_inicio'] ?? '',
        'data_fim' => $_POST['data_fim'] ?? '',
        'periodo' => $_POST['periodo'] ?? ''
    ];

    // Construir query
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

    // Buscar dados
    $query = "
        SELECT d.*, 
               COUNT(a.id) as total_andamentos,
               MAX(a.data_hora) as ultimo_andamento
        FROM demandas d
        LEFT JOIN andamentos a ON d.id = a.id_demanda
        $where_clause
        GROUP BY d.id
        ORDER BY d.data_criacao DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $demandas = $stmt->fetchAll();

    // Estatísticas
    $stats_query = "
        SELECT 
            COUNT(*) as total_demandas,
            SUM(CASE WHEN status = 'Aberta' THEN 1 ELSE 0 END) as abertas,
            SUM(CASE WHEN status = 'Em andamento' THEN 1 ELSE 0 END) as em_andamento,
            SUM(CASE WHEN status = 'Finalizada' THEN 1 ELSE 0 END) as finalizadas,
            SUM(CASE WHEN prioridade = 'Alta' THEN 1 ELSE 0 END) as alta_prioridade,
            SUM(CASE WHEN prioridade = 'Média' THEN 1 ELSE 0 END) as media_prioridade,
            SUM(CASE WHEN prioridade = 'Baixa' THEN 1 ELSE 0 END) as baixa_prioridade
        FROM demandas d
        $where_clause
    ";

    $stmt = $pdo->prepare($stats_query);
    $stmt->execute($params);
    $stats = $stmt->fetch();

    if ($_POST['action'] === 'excel') {
        // Exportar para Excel (CSV)
        $filename = 'demandas_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fputs($output, "\xEF\xBB\xBF");
        
        // Cabeçalhos
        fputcsv($output, [
            'ID',
            'Serviço',
            'Descrição',
            'Setor',
            'Solicitante',
            'Status',
            'Prioridade',
            'Usuário Responsável',
            'Data Criação',
            'Data Atualização',
            'Total Andamentos',
            'Último Andamento'
        ], ';');
        
        // Dados
        foreach ($demandas as $d) {
            fputcsv($output, [
                $d['id'],
                $d['servico'],
                $d['descricao'] ?? '',
                $d['setor'],
                $d['solicitante'],
                $d['status'],
                $d['prioridade'],
                $d['usuario'],
                date('d/m/Y H:i', strtotime($d['data_criacao'])),
                $d['data_atualizacao'] ? date('d/m/Y H:i', strtotime($d['data_atualizacao'])) : '',
                $d['total_andamentos'],
                $d['ultimo_andamento'] ? date('d/m/Y H:i', strtotime($d['ultimo_andamento'])) : ''
            ], ';');
        }
        
        fclose($output);
        exit;
        
    } elseif ($_POST['action'] === 'pdf') {
        // Exportar para PDF usando HTML/CSS
        require_once __DIR__ . '/vendor/autoload.php';
        
        // Se não tiver composer/dompdf, usar versão HTML simples
        $filename = 'relatorio_demandas_' . date('Y-m-d_H-i-s') . '.pdf';
        
        // Gerar HTML para conversão em PDF
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Relatório de Demandas</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 12px; }
                .header { text-align: center; margin-bottom: 30px; }
                .stats { background: #f8f9fa; padding: 15px; margin-bottom: 20px; }
                .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
                .stat-box { text-align: center; padding: 10px; background: white; border: 1px solid #ddd; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f8f9fa; font-weight: bold; }
                .status-aberta { background: #6c757d; color: white; padding: 2px 6px; border-radius: 3px; }
                .status-andamento { background: #ffc107; color: #000; padding: 2px 6px; border-radius: 3px; }
                .status-finalizada { background: #198754; color: white; padding: 2px 6px; border-radius: 3px; }
                .prioridade-alta { background: #dc3545; color: white; padding: 2px 6px; border-radius: 3px; }
                .prioridade-media { background: #ffc107; color: #000; padding: 2px 6px; border-radius: 3px; }
                .prioridade-baixa { background: #198754; color: white; padding: 2px 6px; border-radius: 3px; }
                .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #666; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Relatório de Demandas</h1>
                <p>Gerado em: ' . date('d/m/Y H:i:s') . '</p>
            </div>
            
            <div class="stats">
                <h3>Estatísticas Gerais</h3>
                <div class="stats-grid">
                    <div class="stat-box">
                        <h4>' . number_format($stats['total_demandas']) . '</h4>
                        <p>Total de Demandas</p>
                    </div>
                    <div class="stat-box">
                        <h4>' . number_format($stats['abertas']) . '</h4>
                        <p>Abertas</p>
                    </div>
                    <div class="stat-box">
                        <h4>' . number_format($stats['em_andamento']) . '</h4>
                        <p>Em Andamento</p>
                    </div>
                    <div class="stat-box">
                        <h4>' . number_format($stats['finalizadas']) . '</h4>
                        <p>Finalizadas</p>
                    </div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Serviço</th>
                        <th>Setor</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                        <th>Data Criação</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($demandas as $d) {
            $status_class = match($d['status']) {
                'Aberta' => 'status-aberta',
                'Em andamento' => 'status-andamento',
                'Finalizada' => 'status-finalizada',
                default => ''
            };
            
            $prioridade_class = match($d['prioridade']) {
                'Alta' => 'prioridade-alta',
                'Média' => 'prioridade-media',
                'Baixa' => 'prioridade-baixa',
                default => ''
            };
            
            $html .= '<tr>
                <td>#' . htmlspecialchars($d['id']) . '</td>
                <td>' . htmlspecialchars(substr($d['servico'], 0, 50)) . '</td>
                <td>' . htmlspecialchars($d['setor']) . '</td>
                <td><span class="' . $status_class . '">' . htmlspecialchars($d['status']) . '</span></td>
                <td><span class="' . $prioridade_class . '">' . htmlspecialchars($d['prioridade']) . '</span></td>
                <td>' . date('d/m/Y', strtotime($d['data_criacao'])) . '</td>
            </tr>';
        }
        
        $html .= '</tbody>
            </table>
            
            <div class="footer">
                <p>Sistema de Gestão de Demandas - Relatório gerado automaticamente</p>
            </div>
        </body>
        </html>';
        
        // Como não temos biblioteca PDF, vamos retornar HTML que pode ser impresso
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        
        echo $html;
        exit;
    }
}

// Se chegou aqui, redireciona para o dashboard
header('Location: dashboard.php');
exit;
?>