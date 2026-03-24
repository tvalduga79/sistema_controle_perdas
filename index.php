<?php
require_once 'config/database.php';

$pageTitle = 'Dashboard';
$pageIcon = 'fas fa-home';

// Stats
$totalVendas = $pdo->query("SELECT COUNT(*) FROM app_vendas")->fetchColumn();
$totalFaturamento = $pdo->query("SELECT IFNULL(SUM(CAST(total AS DECIMAL(12,2))),0) FROM app_vendas")->fetchColumn();
$ticketMedio = $totalVendas > 0 ? $totalFaturamento / $totalVendas : 0;

// Receita mensal
$receitaMensal = $pdo->query("
    SELECT DATE_FORMAT(sale_date, '%Y-%m') AS mes,
           SUM(CAST(total AS DECIMAL(12,2))) AS receita
    FROM app_vendas
    WHERE sale_date IS NOT NULL AND sale_date > '0000-00-00'
    GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
    ORDER BY mes
")->fetchAll();
$mesesLabels = array_map(fn($r) => date('M/Y', strtotime($r['mes'].'-01')), $receitaMensal);
$mesesValores = array_map(fn($r) => round((float)$r['receita'], 2), $receitaMensal);

// Receita por categoria
$receitaCategoria = $pdo->query("
    SELECT p.category, SUM(CAST(v.total AS DECIMAL(12,2))) AS receita
    FROM app_vendas v
    LEFT JOIN app_produtos p ON v.id_product = p.code
    WHERE p.category IS NOT NULL
    GROUP BY p.category
    ORDER BY receita DESC
")->fetchAll();
$catLabels = array_column($receitaCategoria, 'category');
$catValores = array_map(fn($r) => round((float)$r['receita'], 2), $receitaCategoria);

// Top produtos (mais vendidos)
$topProdutos = $pdo->query("
    SELECT p.name, SUM(CAST(v.qtd AS UNSIGNED)) as total_qtd, SUM(CAST(v.total AS DECIMAL(10,2))) as total_valor
    FROM app_vendas v
    LEFT JOIN app_produtos p ON v.id_product = p.code
    WHERE p.name IS NOT NULL
    GROUP BY p.name
    ORDER BY total_qtd DESC
    LIMIT 10
")->fetchAll();

// === PREJUÍZO POR PRODUTO (custo importação vs venda) ===
$vendasAll = $pdo->query("
    SELECT v.id_product, v.sale_date, v.qtd, CAST(v.total AS DECIMAL(12,2)) AS total_venda
    FROM app_vendas v
    WHERE v.sale_date > '0000-00-00'
")->fetchAll();

$custosRaw = $pdo->query("SELECT product_id, start_date, usd_price FROM app_custos_importacao ORDER BY product_id, start_date")->fetchAll();
$custosPorProduto = [];
foreach ($custosRaw as $cr) {
    $custosPorProduto[$cr['product_id']][] = $cr;
}

$cotacoesRaw = $pdo->query("SELECT data, valor FROM app_cotacao_dolar ORDER BY data")->fetchAll();
$cotDatas = array_column($cotacoesRaw, 'data');
$cotValores = array_column($cotacoesRaw, 'valor');

function dashBuscarCotacao($saleDate, $datas, $valores) {
    $idx = -1; $lo = 0; $hi = count($datas) - 1;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        if ($datas[$mid] <= $saleDate) { $idx = $mid; $lo = $mid + 1; } else { $hi = $mid - 1; }
    }
    return $idx >= 0 ? (float)$valores[$idx] : null;
}

function dashBuscarCusto($productId, $saleDate, $custos) {
    if (!isset($custos[$productId])) return null;
    $melhor = null;
    foreach ($custos[$productId] as $c) {
        if ($c['start_date'] <= $saleDate) $melhor = $c;
    }
    return $melhor ? (float)$melhor['usd_price'] : null;
}

$prejuizoPorProduto = [];
$prodNomes = $pdo->query("SELECT code, name FROM app_produtos")->fetchAll(PDO::FETCH_KEY_PAIR);
$prodCategorias = $pdo->query("SELECT code, category FROM app_produtos")->fetchAll(PDO::FETCH_KEY_PAIR);

foreach ($vendasAll as $v) {
    $cotacao = dashBuscarCotacao($v['sale_date'], $cotDatas, $cotValores);
    $custoUsd = dashBuscarCusto($v['id_product'], $v['sale_date'], $custosPorProduto);
    if (!$cotacao || !$custoUsd) continue;
    $custoTotalBrl = round($custoUsd * $cotacao * (int)$v['qtd'], 2);
    $resultado = round((float)$v['total_venda'] - $custoTotalBrl, 2);
    $key = $v['id_product'];
    if (!isset($prejuizoPorProduto[$key])) {
        $prejuizoPorProduto[$key] = ['nome' => $prodNomes[$key] ?? 'Produto #'.$key, 'categoria' => $prodCategorias[$key] ?? 'Sem Categoria', 'total' => 0, 'custo_total' => 0, 'venda_total' => 0];
    }
    $prejuizoPorProduto[$key]['total'] += $resultado;
    $prejuizoPorProduto[$key]['custo_total'] += $custoTotalBrl;
    $prejuizoPorProduto[$key]['venda_total'] += (float)$v['total_venda'];
}

// Filtrar apenas produtos com prejuízo e ordenar do maior prejuízo ao menor
$prejuizoPorProduto = array_filter($prejuizoPorProduto, fn($p) => $p['total'] < 0);
uasort($prejuizoPorProduto, fn($a, $b) => $a['total'] <=> $b['total']);
$prejuizoLabels = array_column($prejuizoPorProduto, 'nome');
$prejuizoValores = array_map(fn($p) => round(abs($p['total']), 2), $prejuizoPorProduto);
$prejuizoCategorias = array_column($prejuizoPorProduto, 'categoria');
$prejuizoPerc = array_map(fn($p) => $p['custo_total'] > 0 ? round((abs($p['total']) / $p['custo_total']) * 100, 2) : 0, $prejuizoPorProduto);

// Arrays ordenados por % de perda (maior para menor)
$prejuizoOrdPerc = $prejuizoPorProduto;
uasort($prejuizoOrdPerc, fn($a, $b) => (
    ($b['custo_total'] > 0 ? abs($b['total']) / $b['custo_total'] : 0)
    <=>
    ($a['custo_total'] > 0 ? abs($a['total']) / $a['custo_total'] : 0)
));
$prejuizoOrdPerc = array_slice($prejuizoOrdPerc, 0, 35);
$percOrdLabels = array_column($prejuizoOrdPerc, 'nome');
$percOrdValores = array_map(fn($p) => round(abs($p['total']), 2), $prejuizoOrdPerc);
$percOrdCategorias = array_column($prejuizoOrdPerc, 'categoria');
$percOrdPerc = array_map(fn($p) => $p['custo_total'] > 0 ? round((abs($p['total']) / $p['custo_total']) * 100, 2) : 0, $prejuizoOrdPerc);

// Calcular % de perda (prejuízo / custo) para cada produto
$scatterData = [];
foreach ($prejuizoPorProduto as $pp) {
    $percPerda = $pp['custo_total'] > 0 ? round((abs($pp['total']) / $pp['custo_total']) * 100, 2) : 0;
    $scatterData[] = [
        'nome' => $pp['nome'],
        'prejuizo_abs' => round(abs($pp['total']), 2),
        'perc_perda' => $percPerda,
        'custo_total' => round($pp['custo_total'], 2),
        'venda_total' => round($pp['venda_total'], 2),
    ];
}
// Ordenar por % de perda desc para ranking
$rankingPerc = $scatterData;
usort($rankingPerc, fn($a, $b) => $b['perc_perda'] <=> $a['perc_perda']);

require_once 'includes/header.php';
?>

<?php
// Calcular prejuízo total a partir dos dados já processados
$prejuizoTotal = 0;
foreach ($prejuizoPorProduto as $pp) {
    $prejuizoTotal += abs($pp['total']);
}
?>

<!-- STAT CARDS -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #1abc9c, #16a085);">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-info">
                <h3>R$ <?= number_format($totalFaturamento, 2, ',', '.') ?></h3>
                <small>Faturamento Total</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                <i class="fas fa-arrow-trend-down"></i>
            </div>
            <div class="stat-info">
                <h3>R$ <?= number_format($prejuizoTotal, 2, ',', '.') ?></h3>
                <small>Prejuízo Total</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                <i class="fas fa-cart-shopping"></i>
            </div>
            <div class="stat-info">
                <h3><?= $totalVendas ?></h3>
                <small>Vendas</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-info">
                <h3>R$ <?= number_format($ticketMedio, 2, ',', '.') ?></h3>
                <small>Ticket Médio</small>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICO RECEITA AO LONGO DO TEMPO -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-chart-line" style="color:var(--primary);margin-right:6px;"></i> Receita ao Longo do Tempo</h5>
                <span style="font-size:0.75rem;color:var(--text-muted);">Agrupado por mês</span>
            </div>
            <div class="card-body-custom">
                <canvas id="chartReceitaMensal" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICO RECEITA POR CATEGORIA -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-chart-bar" style="color:var(--accent);margin-right:6px;"></i> Receita por Categoria</h5>
            </div>
            <div class="card-body-custom">
                <canvas id="chartReceitaCategoria" height="100"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- TOP PRODUTOS -->
    <div class="col-lg-6">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-trophy" style="color:var(--accent);margin-right:6px;"></i> Produtos Mais Vendidos</h5>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <?php if (empty($topProdutos)): ?>
                    <div class="empty-state">
                        <i class="fas fa-trophy"></i>
                        <p>Sem dados de vendas</p>
                    </div>
                <?php else: ?>
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Produto</th>
                                <th>Qtd</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProdutos as $i => $tp): ?>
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
                                    <td><?= htmlspecialchars($tp['name']) ?></td>
                                    <td><span class="badge-category" style="background:rgba(26,115,167,0.1);color:var(--primary);"><?= $tp['total_qtd'] ?></span></td>
                                    <td><strong style="color:var(--accent-dark);">R$ <?= number_format($tp['total_valor'], 2, ',', '.') ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RANKING: MAIOR % DE PERDA -->
    <div class="col-lg-6">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-ranking-star" style="color:#e67e22;margin-right:6px;"></i> Ranking: Maior % de Perda</h5>
                <a href="relatorio_perdas.php" target="_blank" class="btn-primary-custom" style="font-size:0.72rem;padding:5px 12px;">
                    Ver Completo <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <div style="overflow-x:auto;">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Produto</th>
                                <th>% Perda</th>
                                <th>Prejuízo (R$)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($rankingPerc, 0, 10) as $i => $rp): ?>
                                <tr>
                                    <td>
                                        <?php if ($i === 0): ?>
                                            <span style="color:#e74c3c;font-size:1.1rem;"><i class="fas fa-circle-exclamation"></i></span>
                                        <?php else: ?>
                                            <?= $i + 1 ?>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.82rem;"><?= htmlspecialchars($rp['nome']) ?></td>
                                    <td>
                                        <span style="background:rgba(231,76,60,0.12);color:#e74c3c;padding:3px 8px;border-radius:12px;font-size:0.75rem;font-weight:600;">
                                            <?= number_format($rp['perc_perda'], 1, ',', '.') ?>%
                                        </span>
                                    </td>
                                    <td style="font-size:0.82rem;color:#e74c3c;font-weight:600;">R$ <?= number_format($rp['prejuizo_abs'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICO COLUNAS - % DE PERDA ORDENADO POR % -->
<div class="row g-4 mt-2">
    <div class="col-12">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-chart-column" style="color:#e67e22;margin-right:6px;"></i> 35 Produtos com Mais Perda em %</h5>
                <span style="font-size:0.75rem;color:var(--text-muted);"><?= count($prejuizoOrdPerc) ?> produtos com prejuízo</span>
            </div>
            <div class="card-body-custom">
                <?php if (empty($prejuizoOrdPerc)): ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle" style="color:var(--accent);"></i>
                        <p>Nenhum produto com prejuízo!</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <div style="min-width:<?= max(600, count($prejuizoOrdPerc) * 30) ?>px;height:525px;position:relative;">
                            <canvas id="chartPercOrdenado"></canvas>
                        </div>
                    </div>
                    <div id="legendaCategorias2" style="margin-top:12px;display:flex;flex-wrap:wrap;gap:10px;justify-content:center;"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($receitaMensal)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script>
// === GRÁFICO RECEITA MENSAL ===
const ctxRM = document.getElementById('chartReceitaMensal').getContext('2d');
new Chart(ctxRM, {
    type: 'line',
    data: {
        labels: <?= json_encode($mesesLabels) ?>,
        datasets: [{
            label: 'Receita (R$)',
            data: <?= json_encode($mesesValores) ?>,
            borderColor: 'rgba(26, 115, 167, 1)',
            backgroundColor: 'rgba(26, 115, 167, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: 'rgba(26, 115, 167, 1)',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            datalabels: { display: false },
            tooltip: {
                callbacks: {
                    label: function(ctx) {
                        return 'Receita: R$ ' + ctx.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(v) {
                        if (v >= 1000000) return 'R$ ' + (v/1000000).toFixed(1) + 'M';
                        if (v >= 1000) return 'R$ ' + (v/1000).toFixed(0) + 'K';
                        return 'R$ ' + v;
                    }
                },
                title: { display: true, text: 'Receita (R$)', font: { size: 12 } }
            },
            x: {
                title: { display: true, text: 'Mês', font: { size: 12 } },
                ticks: { font: { size: 11 } }
            }
        }
    }
});

// === GRÁFICO RECEITA POR CATEGORIA ===
const ctxRC = document.getElementById('chartReceitaCategoria').getContext('2d');
const coresCategoria = [
    {bg: 'rgba(26, 115, 167, 0.7)', border: 'rgba(26, 115, 167, 1)'},
    {bg: 'rgba(46, 204, 113, 0.7)', border: 'rgba(39, 174, 96, 1)'},
    {bg: 'rgba(243, 156, 18, 0.7)', border: 'rgba(230, 126, 34, 1)'},
    {bg: 'rgba(155, 89, 182, 0.7)', border: 'rgba(142, 68, 173, 1)'},
    {bg: 'rgba(231, 76, 60, 0.7)', border: 'rgba(192, 57, 43, 1)'}
];
const catLabels = <?= json_encode($catLabels) ?>;
const catValores = <?= json_encode($catValores) ?>;

new Chart(ctxRC, {
    type: 'bar',
    plugins: [ChartDataLabels],
    data: {
        labels: catLabels,
        datasets: [{
            label: 'Receita (R$)',
            data: catValores,
            backgroundColor: catLabels.map((_, i) => coresCategoria[i % coresCategoria.length].bg),
            borderColor: catLabels.map((_, i) => coresCategoria[i % coresCategoria.length].border),
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            datalabels: {
                color: '#fff',
                anchor: 'center',
                align: 'center',
                font: { size: 13, weight: 'bold' },
                formatter: function(v) {
                    return 'R$ ' + v.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                }
            },
            tooltip: {
                callbacks: {
                    label: function(ctx) {
                        return 'Receita: R$ ' + ctx.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(v) {
                        if (v >= 1000000000) return 'R$ ' + (v/1000000000).toFixed(1) + 'B';
                        if (v >= 1000000) return 'R$ ' + (v/1000000).toFixed(0) + 'M';
                        if (v >= 1000) return 'R$ ' + (v/1000).toFixed(0) + 'K';
                        return 'R$ ' + v;
                    }
                },
                title: { display: true, text: 'Receita (R$)', font: { size: 12 } }
            },
            x: {
                ticks: { font: { size: 13, weight: 'bold' } }
            }
        }
    }
});
</script>
<?php endif; ?>

<?php if (!empty($prejuizoPorProduto)): ?>
<script>
const labels = <?= json_encode(array_values($prejuizoLabels)) ?>;
const valores = <?= json_encode(array_values($prejuizoValores)) ?>;
// === GRÁFICO COLUNAS ORDENADO POR % ===
// Cores fixas por categoria
const corPorCategoria = {
    'propulsao':   {bg: 'rgba(26, 115, 167, 0.7)',  border: 'rgba(26, 115, 167, 1)'},
    'eletronicos': {bg: 'rgba(46, 204, 113, 0.7)',   border: 'rgba(39, 174, 96, 1)'},
    'ancoragem':   {bg: 'rgba(243, 156, 18, 0.7)',   border: 'rgba(230, 126, 34, 1)'}
};
const categorias = <?= json_encode(array_values($prejuizoCategorias)) ?>;
const categoriasUnicas = [...new Set(categorias)];

const ctxOrd = document.getElementById('chartPercOrdenado').getContext('2d');
const labelsOrd = <?= json_encode(array_values($percOrdLabels)) ?>;
const valoresOrd = <?= json_encode(array_values($percOrdValores)) ?>;
const percOrd = <?= json_encode(array_values($percOrdPerc)) ?>;
const catsOrd = <?= json_encode(array_values($percOrdCategorias)) ?>;

const labelsOrdComPerc = labelsOrd.map((nome, i) => nome + ' (' + percOrd[i].toFixed(1) + '%)');
const bgColorsOrd = catsOrd.map(cat => corPorCategoria[cat].bg);
const borderColorsOrd = catsOrd.map(cat => corPorCategoria[cat].border);

new Chart(ctxOrd, {
    type: 'bar',
    data: {
        labels: labelsOrdComPerc,
        datasets: [{
            label: '% de Perda',
            data: percOrd,
            backgroundColor: bgColorsOrd,
            borderColor: borderColorsOrd,
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: {
        indexAxis: 'x',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: { display: false },
            tooltip: {
                callbacks: {
                    label: function(ctx) {
                        const cat = catsOrd[ctx.dataIndex];
                        const prejAbs = valoresOrd[ctx.dataIndex];
                        return [
                            cat,
                            'Perda: ' + ctx.parsed.y.toFixed(2) + '%',
                            'Prejuízo: R$ ' + prejAbs.toLocaleString('pt-BR', {minimumFractionDigits: 2})
                        ];
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { callback: v => v + '%' },
                title: { display: true, text: '% de Perda sobre Custo', font: { size: 12 } }
            },
            x: {
                ticks: { font: { size: 9, weight: 'bold' }, maxRotation: 90, minRotation: 45 }
            }
        }
    }
});

// Legenda de categorias 2
const legendDiv2 = document.getElementById('legendaCategorias2');
categoriasUnicas.forEach(cat => {
    const item = document.createElement('span');
    item.style.cssText = 'display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;color:#555;';
    item.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border-radius:3px;background:' + corPorCategoria[cat].bg + ';border:2px solid ' + corPorCategoria[cat].border + ';"></span>' + cat;
    legendDiv2.appendChild(item);
});

</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
