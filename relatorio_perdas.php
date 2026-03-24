<?php
require_once 'config/database.php';

$pageTitle = 'Relatório de Perdas';
$pageIcon = 'fas fa-file-invoice-dollar';

// Forçar modo sem sidebar
$_GET['pdf'] = 1;

// === DADOS DE PERDA POR PRODUTO ===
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

function relBuscarCotacao($saleDate, $datas, $valores) {
    $idx = -1; $lo = 0; $hi = count($datas) - 1;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        if ($datas[$mid] <= $saleDate) { $idx = $mid; $lo = $mid + 1; } else { $hi = $mid - 1; }
    }
    return $idx >= 0 ? (float)$valores[$idx] : null;
}

function relBuscarCusto($productId, $saleDate, $custos) {
    if (!isset($custos[$productId])) return null;
    $melhor = null;
    foreach ($custos[$productId] as $c) {
        if ($c['start_date'] <= $saleDate) $melhor = $c;
    }
    return $melhor ? (float)$melhor['usd_price'] : null;
}

$prodNomes = $pdo->query("SELECT code, name FROM app_produtos")->fetchAll(PDO::FETCH_KEY_PAIR);
$prodCategorias = $pdo->query("SELECT code, category FROM app_produtos")->fetchAll(PDO::FETCH_KEY_PAIR);

$porProduto = [];
foreach ($vendasAll as $v) {
    $cotacao = relBuscarCotacao($v['sale_date'], $cotDatas, $cotValores);
    $custoUsd = relBuscarCusto($v['id_product'], $v['sale_date'], $custosPorProduto);
    if (!$cotacao || !$custoUsd) continue;
    $custoTotalBrl = round($custoUsd * $cotacao * (int)$v['qtd'], 2);
    $resultado = round((float)$v['total_venda'] - $custoTotalBrl, 2);
    $key = $v['id_product'];
    if (!isset($porProduto[$key])) {
        $porProduto[$key] = [
            'nome' => $prodNomes[$key] ?? 'Produto #'.$key,
            'categoria' => $prodCategorias[$key] ?? 'Sem Categoria',
            'total' => 0,
            'custo_total' => 0,
            'venda_total' => 0,
            'qtd_vendas' => 0
        ];
    }
    $porProduto[$key]['total'] += $resultado;
    $porProduto[$key]['custo_total'] += $custoTotalBrl;
    $porProduto[$key]['venda_total'] += (float)$v['total_venda'];
    $porProduto[$key]['qtd_vendas']++;
}

// Filtrar apenas produtos com prejuízo
$porProduto = array_filter($porProduto, fn($p) => $p['total'] < 0);
// Ordenar por % de perda (maior para menor)
uasort($porProduto, fn($a, $b) => (
    ($b['custo_total'] > 0 ? abs($b['total']) / $b['custo_total'] : 0)
    <=>
    ($a['custo_total'] > 0 ? abs($a['total']) / $a['custo_total'] : 0)
));

$totalPrejuizo = array_sum(array_map(fn($p) => abs($p['total']), $porProduto));
$totalCusto = array_sum(array_column($porProduto, 'custo_total'));
$totalVenda = array_sum(array_column($porProduto, 'venda_total'));

// Intervalo de datas das vendas
$datas = $pdo->query("SELECT MIN(sale_date) AS dt_ini, MAX(sale_date) AS dt_fim FROM app_vendas WHERE sale_date > '0000-00-00'")->fetch();
$dataIni = $datas['dt_ini'] ? date('d/m/Y', strtotime($datas['dt_ini'])) : '-';
$dataFim = $datas['dt_fim'] ? date('d/m/Y', strtotime($datas['dt_fim'])) : '-';

require_once 'includes/header.php';
?>

<style>
    .print-header {
        display: none;
        text-align: center;
        margin-bottom: 16px;
    }
    .print-header h2 {
        font-size: 1.2rem;
        font-weight: 700;
        margin: 0 0 4px;
    }
    .print-header p {
        font-size: 0.85rem;
        color: #555;
        margin: 0;
    }
    @media print {
        .btn-area { display: none !important; }
        .topbar { display: none !important; }
        .content-area { padding: 0 !important; }
        .main-content { margin: 0 !important; }
        .print-header { display: block !important; }
        .stat-card { box-shadow: none; border: 1px solid #ddd; padding: 12px; }
        .stat-card .stat-icon { width: 36px; height: 36px; font-size: 0.9rem; }
        .stat-card .stat-info h3 { font-size: 1rem; }
        .card-custom { box-shadow: none; border: 1px solid #ddd; border-radius: 0; }
        .card-header-custom { padding: 10px 14px; }
        table { font-size: 0.72rem; }
        .table-modern tbody td { padding: 6px 10px; }
        .table-modern thead th { padding: 8px 10px; font-size: 0.7rem; }
        .row.g-3 { margin-bottom: 8px !important; }
        * { page-break-inside: auto !important; }
        tr { page-break-inside: avoid; }
    }
</style>

<div class="print-header">
    <h2>Relatório Completo de Perdas</h2>
    <p>Período: <?= $dataIni ?> a <?= $dataFim ?> &mdash; <?= count($porProduto) ?> produtos com prejuízo &mdash; Gerado em <?= date('d/m/Y H:i') ?></p>
</div>

<div class="btn-area" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
        <h4 style="margin:0;font-weight:700;color:var(--text-dark);">
            <i class="fas fa-file-invoice-dollar" style="color:#e74c3c;margin-right:8px;"></i>
            Relatório Completo de Perdas
        </h4>
        <small style="color:var(--text-muted);">Gerado em <?= date('d/m/Y H:i') ?> — <?= count($porProduto) ?> produtos com prejuízo</small>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="index.php" class="btn-primary-custom" style="text-decoration:none;">
            <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
        </a>
        <button onclick="window.print()" class="btn-pdf-print">
            <i class="fas fa-print"></i> Imprimir / Salvar PDF
        </button>
    </div>
</div>

<!-- RESUMO -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#e74c3c,#c0392b);">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="stat-info">
                <h3 style="color:#e74c3c;">R$ <?= number_format($totalPrejuizo, 2, ',', '.') ?></h3>
                <small>Prejuízo Total</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));">
                <i class="fas fa-boxes-stacked"></i>
            </div>
            <div class="stat-info">
                <h3><?= count($porProduto) ?></h3>
                <small>Produtos com Perda</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#e67e22,#d35400);">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-info">
                <h3>R$ <?= number_format($totalCusto, 2, ',', '.') ?></h3>
                <small>Custo Total (BRL)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,var(--accent),var(--accent-dark));">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-info">
                <h3>R$ <?= number_format($totalVenda, 2, ',', '.') ?></h3>
                <small>Receita Total (BRL)</small>
            </div>
        </div>
    </div>
</div>

<!-- TABELA COMPLETA -->
<div class="card-custom">
    <div class="card-header-custom">
        <h5><i class="fas fa-ranking-star" style="color:#e67e22;margin-right:6px;"></i> Todos os Produtos com Perda — Ordenados por % de Perda</h5>
        <span style="font-size:0.75rem;color:var(--text-muted);"><?= count($porProduto) ?> produtos</span>
    </div>
    <div class="card-body-custom" style="padding:0;">
        <table class="table-modern">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Produto</th>
                    <th>Categoria</th>
                    <th>Vendas</th>
                    <th>Custo Total (BRL)</th>
                    <th>Receita Total (BRL)</th>
                    <th>Prejuízo (R$)</th>
                    <th>% Perda</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_values($porProduto) as $i => $p):
                    $percPerda = $p['custo_total'] > 0 ? round((abs($p['total']) / $p['custo_total']) * 100, 2) : 0;
                ?>
                    <tr>
                        <td>
                            <?php if ($i === 0): ?>
                                <span style="color:#e74c3c;font-size:1.1rem;"><i class="fas fa-circle-exclamation"></i></span>
                            <?php elseif ($i <= 2): ?>
                                <span style="color:#e67e22;font-weight:700;"><?= $i + 1 ?></span>
                            <?php else: ?>
                                <?= $i + 1 ?>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.82rem;font-weight:500;"><?= htmlspecialchars($p['nome']) ?></td>
                        <td>
                            <?php
                                $catColor = match($p['categoria']) {
                                    'propulsao' => 'rgba(26,115,167,0.15);color:#1a73a7',
                                    'eletronicos' => 'rgba(46,204,113,0.15);color:#27ae60',
                                    'ancoragem' => 'rgba(243,156,18,0.15);color:#e67e22',
                                    default => 'rgba(149,165,166,0.15);color:#7f8c8d'
                                };
                            ?>
                            <span class="badge-category" style="background:<?= $catColor ?>;"><?= htmlspecialchars($p['categoria']) ?></span>
                        </td>
                        <td style="text-align:center;"><?= $p['qtd_vendas'] ?></td>
                        <td style="font-size:0.82rem;">R$ <?= number_format($p['custo_total'], 2, ',', '.') ?></td>
                        <td style="font-size:0.82rem;">R$ <?= number_format($p['venda_total'], 2, ',', '.') ?></td>
                        <td style="font-size:0.82rem;color:#e74c3c;font-weight:600;">R$ <?= number_format(abs($p['total']), 2, ',', '.') ?></td>
                        <td>
                            <span style="background:rgba(231,76,60,0.12);color:#e74c3c;padding:3px 8px;border-radius:12px;font-size:0.75rem;font-weight:600;">
                                <?= number_format($percPerda, 1, ',', '.') ?>%
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:rgba(26,115,167,0.05);font-weight:700;">
                    <td colspan="4" style="text-align:right;padding:12px 16px;font-size:0.85rem;">TOTAIS</td>
                    <td style="font-size:0.82rem;">R$ <?= number_format($totalCusto, 2, ',', '.') ?></td>
                    <td style="font-size:0.82rem;">R$ <?= number_format($totalVenda, 2, ',', '.') ?></td>
                    <td style="font-size:0.82rem;color:#e74c3c;">R$ <?= number_format($totalPrejuizo, 2, ',', '.') ?></td>
                    <td>
                        <?php $percTotal = $totalCusto > 0 ? round(($totalPrejuizo / $totalCusto) * 100, 2) : 0; ?>
                        <span style="background:rgba(231,76,60,0.12);color:#e74c3c;padding:3px 8px;border-radius:12px;font-size:0.75rem;font-weight:600;">
                            <?= number_format($percTotal, 1, ',', '.') ?>%
                        </span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
