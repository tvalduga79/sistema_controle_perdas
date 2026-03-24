<?php
require_once 'config/database.php';

$pageTitle = 'CRM — Análise de Clientes';
$pageIcon = 'fas fa-users-gear';

// === VISUAL 1: Top 10 Clientes por Ticket Médio ===
$top10 = $pdo->query("
    SELECT v.id_client,
           c.full_name,
           SUM(CAST(v.total AS DECIMAL(12,2))) AS faturamento_total,
           COUNT(v.id) AS frequencia,
           ROUND(SUM(CAST(v.total AS DECIMAL(12,2))) / COUNT(v.id), 2) AS ticket_medio
    FROM app_vendas v
    LEFT JOIN app_clientes c ON v.id_client = c.id
    GROUP BY v.id_client, c.full_name
    ORDER BY ticket_medio DESC
    LIMIT 10
")->fetchAll();

$top10Ids = array_column($top10, 'id_client');

// === VISUAL 2: Diversidade vs Ticket Médio (todos os clientes) ===
$scatterClientes = $pdo->query("
    SELECT v.id_client,
           c.full_name,
           COUNT(DISTINCT p.category) AS diversidade_categorias,
           SUM(CAST(v.total AS DECIMAL(12,2))) AS faturamento_total,
           COUNT(v.id) AS frequencia,
           ROUND(SUM(CAST(v.total AS DECIMAL(12,2))) / COUNT(v.id), 2) AS ticket_medio
    FROM app_vendas v
    LEFT JOIN app_clientes c ON v.id_client = c.id
    LEFT JOIN app_produtos p ON v.id_product = p.code
    GROUP BY v.id_client, c.full_name
    ORDER BY ticket_medio DESC
")->fetchAll();

// === VISUAL 3: Categorias mais compradas pelos Top 10 ===
$categoriaTop10 = [];
if (!empty($top10Ids)) {
    $placeholders = implode(',', array_fill(0, count($top10Ids), '?'));
    $stmt = $pdo->prepare("
        SELECT p.category,
               SUM(CAST(v.qtd AS UNSIGNED)) AS quantidade_total
        FROM app_vendas v
        LEFT JOIN app_produtos p ON v.id_product = p.code
        WHERE v.id_client IN ($placeholders) AND p.category IS NOT NULL
        GROUP BY p.category
        ORDER BY quantidade_total DESC
    ");
    $stmt->execute($top10Ids);
    $categoriaTop10 = $stmt->fetchAll();
}

// Cards de resumo
$totalClientes = $pdo->query("SELECT COUNT(DISTINCT id_client) FROM app_vendas")->fetchColumn();
$ticketMedioGeral = $pdo->query("SELECT ROUND(SUM(CAST(total AS DECIMAL(12,2))) / COUNT(id), 2) FROM app_vendas")->fetchColumn();
$melhorCliente = $top10[0] ?? null;
$categoriasDistintas = $pdo->query("SELECT COUNT(DISTINCT p.category) FROM app_vendas v LEFT JOIN app_produtos p ON v.id_product = p.code WHERE p.category IS NOT NULL")->fetchColumn();

require_once 'includes/header.php';
?>

<style>
    .crm-print-header {
        display: none;
        text-align: center;
        margin-bottom: 16px;
    }
    .crm-print-header h2 {
        font-size: 1.3rem;
        font-weight: 700;
        margin: 0 0 4px;
    }
    .crm-print-header p {
        font-size: 0.85rem;
        color: #555;
        margin: 0;
    }
    @media print {
        .crm-print-header { display: block !important; }
        .topbar { display: none !important; }
        .main-content { margin: 0 !important; }
        .content-area { padding: 10px !important; }
    }
</style>

<div class="crm-print-header">
    <h2><i class="fas fa-users-gear" style="color:var(--primary);margin-right:8px;"></i> CRM — Análise de Clientes</h2>
    <p>Gerado em <?= date('d/m/Y H:i') ?></p>
</div>

<!-- CARDS DE RESUMO -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?= $totalClientes ?></h3>
                <small>Clientes Ativos</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,var(--accent),var(--accent-dark));">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-info">
                <h3>R$ <?= number_format((float)$ticketMedioGeral, 2, ',', '.') ?></h3>
                <small>Ticket Médio Geral</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#e67e22,#d35400);">
                <i class="fas fa-crown"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1rem;"><?= $melhorCliente ? htmlspecialchars($melhorCliente['full_name']) : '-' ?></h3>
                <small>Maior Ticket Médio</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#9b59b6,#8e44ad);">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stat-info">
                <h3><?= $categoriasDistintas ?></h3>
                <small>Categorias</small>
            </div>
        </div>
    </div>
</div>

<!-- VISUAL 1 + VISUAL 3 lado a lado -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:6px;"></i> Top 10 Clientes por Ticket Médio</h5>
            </div>
            <div class="card-body-custom">
                <?php if (empty($top10)): ?>
                    <div class="empty-state"><i class="fas fa-users"></i><p>Sem dados</p></div>
                <?php else: ?>
                    <div style="height:350px;position:relative;">
                        <canvas id="chartTicketMedio"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-tags" style="color:var(--accent);margin-right:6px;"></i> Categorias — Top 10 Clientes</h5>
            </div>
            <div class="card-body-custom">
                <?php if (empty($categoriaTop10)): ?>
                    <div class="empty-state"><i class="fas fa-tags"></i><p>Sem dados</p></div>
                <?php else: ?>
                    <div style="height:350px;position:relative;">
                        <canvas id="chartCategorias"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- TABELA: Top 10 detalhado -->
<div class="row g-4 mt-2">
    <div class="col-12">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-table" style="color:var(--primary);margin-right:6px;"></i> Detalhamento — Top 10 Clientes</h5>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Cliente</th>
                            <th>Faturamento Total</th>
                            <th>Nº de Compras</th>
                            <th>Ticket Médio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top10 as $i => $c): ?>
                            <tr>
                                <td>
                                    <?php if ($i === 0): ?>
                                        <span style="color:#f39c12;font-size:1.1rem;"><i class="fas fa-medal"></i></span>
                                    <?php elseif ($i === 1): ?>
                                        <span style="color:#95a5a6;font-size:1rem;"><i class="fas fa-medal"></i></span>
                                    <?php elseif ($i === 2): ?>
                                        <span style="color:#cd7f32;font-size:0.95rem;"><i class="fas fa-medal"></i></span>
                                    <?php else: ?>
                                        <?= $i + 1 ?>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight:500;"><?= htmlspecialchars($c['full_name'] ?? 'Cliente #'.$c['id_client']) ?></td>
                                <td><strong style="color:var(--accent-dark);">R$ <?= number_format((float)$c['faturamento_total'], 2, ',', '.') ?></strong></td>
                                <td style="text-align:center;"><?= $c['frequencia'] ?></td>
                                <td><strong style="color:var(--primary);">R$ <?= number_format((float)$c['ticket_medio'], 2, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($top10)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script>
// === VISUAL 1: Top 10 Clientes por Ticket Médio ===
const top10Labels = <?= json_encode(array_map(fn($c) => $c['full_name'] ?? 'Cliente #'.$c['id_client'], $top10)) ?>;
const top10Tickets = <?= json_encode(array_map(fn($c) => round((float)$c['ticket_medio'], 2), $top10)) ?>;

new Chart(document.getElementById('chartTicketMedio').getContext('2d'), {
    type: 'bar',
    plugins: [ChartDataLabels],
    data: {
        labels: top10Labels,
        datasets: [{
            label: 'Ticket Médio (R$)',
            data: top10Tickets,
            backgroundColor: 'rgba(26, 115, 167, 0.7)',
            borderColor: 'rgba(26, 115, 167, 1)',
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: {
                color: '#fff',
                anchor: 'center',
                align: 'center',
                rotation: -90,
                font: { size: 11, weight: 'bold' },
                formatter: v => 'R$ ' + v.toLocaleString('pt-BR', {minimumFractionDigits: 2})
            },
            tooltip: {
                callbacks: {
                    label: ctx => 'Ticket Médio: R$ ' + ctx.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2})
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: v => {
                        if (v >= 1000000) return 'R$ ' + (v/1000000).toFixed(1) + 'M';
                        if (v >= 1000) return 'R$ ' + (v/1000).toFixed(0) + 'K';
                        return 'R$ ' + v;
                    }
                },
                title: { display: true, text: 'Ticket Médio (R$)', font: { size: 12 } }
            },
            x: {
                ticks: { font: { size: 10, weight: 'bold' }, maxRotation: 45, minRotation: 20 }
            }
        }
    }
});

// === VISUAL 3: Categorias Top 10 ===
<?php if (!empty($categoriaTop10)): ?>
const catLabels = <?= json_encode(array_column($categoriaTop10, 'category')) ?>;
const catQtd = <?= json_encode(array_map(fn($c) => (int)$c['quantidade_total'], $categoriaTop10)) ?>;
const coresCat = {
    'propulsao':   {bg: 'rgba(26, 115, 167, 0.7)',  border: 'rgba(26, 115, 167, 1)'},
    'eletronicos': {bg: 'rgba(46, 204, 113, 0.7)',   border: 'rgba(39, 174, 96, 1)'},
    'ancoragem':   {bg: 'rgba(243, 156, 18, 0.7)',   border: 'rgba(230, 126, 34, 1)'}
};
const fallbackCor = {bg: 'rgba(155, 89, 182, 0.7)', border: 'rgba(142, 68, 173, 1)'};

new Chart(document.getElementById('chartCategorias').getContext('2d'), {
    type: 'bar',
    plugins: [ChartDataLabels],
    data: {
        labels: catLabels,
        datasets: [{
            label: 'Quantidade Vendida',
            data: catQtd,
            backgroundColor: catLabels.map(c => (coresCat[c] || fallbackCor).bg),
            borderColor: catLabels.map(c => (coresCat[c] || fallbackCor).border),
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: {
                color: '#fff',
                anchor: 'center',
                align: 'center',
                font: { size: 13, weight: 'bold' },
                formatter: v => v.toLocaleString('pt-BR')
            },
            tooltip: {
                callbacks: {
                    label: ctx => 'Qtd: ' + ctx.parsed.y.toLocaleString('pt-BR')
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: { display: true, text: 'Quantidade Total', font: { size: 12 } }
            },
            x: {
                ticks: { font: { size: 13, weight: 'bold' } }
            }
        }
    }
});
<?php endif; ?>
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
