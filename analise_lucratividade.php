<?php
require_once 'config/database.php';

$pageTitle = 'Análise de Lucratividade';
$pageIcon = 'fas fa-chart-bar';

// Filtros
$filtroCategoria = $_GET['categoria'] ?? '';
$filtroProduto = $_GET['produto'] ?? '';
$filtroStatus = $_GET['status'] ?? '';

// Buscar dados separadamente para performance
$vendasQuery = "
    SELECT v.id AS venda_id, v.sale_date, v.qtd,
           CAST(v.total AS DECIMAL(12,2)) AS total_venda,
           v.id_client, v.id_product,
           c.full_name AS cliente_nome,
           p.name AS produto_nome, p.code AS produto_code, p.category
    FROM app_vendas v
    LEFT JOIN app_clientes c ON v.id_client = c.id
    LEFT JOIN app_produtos p ON v.id_product = p.code
    WHERE v.sale_date IS NOT NULL AND v.sale_date > '0000-00-00'
";
$params = [];
if ($filtroCategoria) {
    $vendasQuery .= " AND p.category = ?";
    $params[] = $filtroCategoria;
}
if ($filtroProduto) {
    $vendasQuery .= " AND p.code = ?";
    $params[] = (int)$filtroProduto;
}
$vendasQuery .= " ORDER BY v.sale_date DESC, v.id DESC";
$stmtV = $pdo->prepare($vendasQuery);
$stmtV->execute($params);
$vendas = $stmtV->fetchAll();

// Custos de importação indexados por product_id (ordenados por start_date)
$custosRaw = $pdo->query("SELECT product_id, start_date, usd_price FROM app_custos_importacao ORDER BY product_id, start_date")->fetchAll();
$custosPorProduto = [];
foreach ($custosRaw as $cr) {
    $custosPorProduto[$cr['product_id']][] = $cr;
}

// Cotações indexadas por data (array ordenado)
$cotacoesRaw = $pdo->query("SELECT data, valor FROM app_cotacao_dolar ORDER BY data")->fetchAll();
$cotacoesDatas = array_column($cotacoesRaw, 'data');
$cotacoesValores = array_column($cotacoesRaw, 'valor');

// Função: buscar cotação mais próxima <= data
function buscarCotacao($saleDate, $cotacoesDatas, $cotacoesValores) {
    $idx = -1;
    $lo = 0; $hi = count($cotacoesDatas) - 1;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        if ($cotacoesDatas[$mid] <= $saleDate) {
            $idx = $mid;
            $lo = $mid + 1;
        } else {
            $hi = $mid - 1;
        }
    }
    return $idx >= 0 ? ['data' => $cotacoesDatas[$idx], 'valor' => (float)$cotacoesValores[$idx]] : null;
}

// Função: buscar custo vigente (start_date <= sale_date mais recente)
function buscarCusto($productId, $saleDate, $custosPorProduto) {
    if (!isset($custosPorProduto[$productId])) return null;
    $custos = $custosPorProduto[$productId];
    $melhor = null;
    foreach ($custos as $c) {
        if ($c['start_date'] <= $saleDate) {
            $melhor = $c;
        }
    }
    return $melhor;
}

// Montar resultados
$resultados = [];
foreach ($vendas as $v) {
    $cotacao = buscarCotacao($v['sale_date'], $cotacoesDatas, $cotacoesValores);
    $custo = buscarCusto($v['id_product'], $v['sale_date'], $custosPorProduto);
    if (!$cotacao || !$custo) continue;

    $usdPrice = (float)$custo['usd_price'];
    $cotacaoValor = $cotacao['valor'];
    $qtd = (int)$v['qtd'];
    $custoUnitBrl = round($usdPrice * $cotacaoValor, 2);
    $custoTotalBrl = round($custoUnitBrl * $qtd, 2);
    $totalVenda = (float)$v['total_venda'];
    $lucroPrejuizo = round($totalVenda - $custoTotalBrl, 2);

    $resultados[] = [
        'venda_id' => $v['venda_id'],
        'sale_date' => $v['sale_date'],
        'qtd' => $v['qtd'],
        'total_venda' => $totalVenda,
        'cliente_nome' => $v['cliente_nome'],
        'produto_nome' => $v['produto_nome'],
        'produto_code' => $v['produto_code'],
        'category' => $v['category'],
        'usd_price' => $usdPrice,
        'custo_vigente_desde' => $custo['start_date'],
        'cotacao_dolar' => $cotacaoValor,
        'cotacao_data' => $cotacao['data'],
        'custo_unit_brl' => $custoUnitBrl,
        'custo_total_brl' => $custoTotalBrl,
        'lucro_prejuizo' => $lucroPrejuizo,
    ];
}

// Filtrar por status (lucro/prejuízo) após consulta
if ($filtroStatus === 'lucro') {
    $resultados = array_filter($resultados, fn($r) => $r['lucro_prejuizo'] > 0);
} elseif ($filtroStatus === 'prejuizo') {
    $resultados = array_filter($resultados, fn($r) => $r['lucro_prejuizo'] < 0);
} elseif ($filtroStatus === 'neutro') {
    $resultados = array_filter($resultados, fn($r) => $r['lucro_prejuizo'] == 0);
}

// Totalizadores
$totalVendas = array_sum(array_column($resultados, 'total_venda'));
$totalCusto = array_sum(array_column($resultados, 'custo_total_brl'));
$totalLucro = array_sum(array_column($resultados, 'lucro_prejuizo'));
$qtdPrejuizo = count(array_filter($resultados, fn($r) => $r['lucro_prejuizo'] < 0));
$qtdLucro = count(array_filter($resultados, fn($r) => $r['lucro_prejuizo'] > 0));

// Listas para filtros
$categorias = $pdo->query("SELECT DISTINCT category FROM app_produtos WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$produtos = $pdo->query("SELECT code, name FROM app_produtos ORDER BY name")->fetchAll();

// Resumo por produto (para tabela agregada)
$resumoPorProduto = [];
foreach ($resultados as $r) {
    $key = $r['produto_code'];
    if (!isset($resumoPorProduto[$key])) {
        $resumoPorProduto[$key] = [
            'nome' => $r['produto_nome'],
            'categoria' => $r['category'],
            'total_vendas' => 0,
            'total_custo' => 0,
            'total_lucro' => 0,
            'qtd_vendas' => 0,
        ];
    }
    $resumoPorProduto[$key]['total_vendas'] += $r['total_venda'];
    $resumoPorProduto[$key]['total_custo'] += $r['custo_total_brl'];
    $resumoPorProduto[$key]['total_lucro'] += $r['lucro_prejuizo'];
    $resumoPorProduto[$key]['qtd_vendas']++;
}

// Ordenar por lucro (prejuízos primeiro)
uasort($resumoPorProduto, fn($a, $b) => $a['total_lucro'] <=> $b['total_lucro']);

require_once 'includes/header.php';
?>

<!-- STAT CARDS -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark));">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1.2rem;">R$ <?= number_format($totalVendas, 2, ',', '.') ?></h3>
                <small>Total de Vendas</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #e67e22, #d35400);">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1.2rem;">R$ <?= number_format($totalCusto, 2, ',', '.') ?></h3>
                <small>Custo Total (Importação)</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, <?= $totalLucro >= 0 ? 'var(--accent), var(--accent-dark)' : '#e74c3c, #c0392b' ?>);">
                <i class="fas fa-<?= $totalLucro >= 0 ? 'arrow-trend-up' : 'arrow-trend-down' ?>"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1.2rem; color:<?= $totalLucro >= 0 ? 'var(--accent-dark)' : '#e74c3c' ?>;">
                    R$ <?= number_format($totalLucro, 2, ',', '.') ?>
                </h3>
                <small><?= $totalLucro >= 0 ? 'Lucro Total' : 'Prejuízo Total' ?></small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1.2rem;"><?= $qtdPrejuizo ?> <small style="font-size:0.7rem;color:var(--text-muted);">/ <?= count($resultados) ?></small></h3>
                <small>Vendas com Prejuízo</small>
            </div>
        </div>
    </div>
</div>

<!-- FILTROS -->
<div class="card-custom mb-4">
    <div class="card-body-custom" style="padding:16px 24px;">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            <div>
                <label class="form-label-custom">Categoria</label>
                <select name="categoria" class="form-control form-control-custom" style="min-width:160px;">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $filtroCategoria === $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label-custom">Produto</label>
                <select name="produto" class="form-control form-control-custom" style="min-width:220px;">
                    <option value="">Todos</option>
                    <?php foreach ($produtos as $prod): ?>
                        <option value="<?= $prod['code'] ?>" <?= $filtroProduto == $prod['code'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($prod['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label-custom">Status</label>
                <select name="status" class="form-control form-control-custom" style="min-width:140px;">
                    <option value="">Todos</option>
                    <option value="lucro" <?= $filtroStatus === 'lucro' ? 'selected' : '' ?>>✅ Lucro</option>
                    <option value="prejuizo" <?= $filtroStatus === 'prejuizo' ? 'selected' : '' ?>>❌ Prejuízo</option>
                    <option value="neutro" <?= $filtroStatus === 'neutro' ? 'selected' : '' ?>>➖ Neutro</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn-primary-custom">
                    <i class="fas fa-filter"></i> Filtrar
                </button>
            </div>
            <?php if ($filtroCategoria || $filtroProduto || $filtroStatus): ?>
                <div>
                    <a href="analise_lucratividade.php" class="btn-sm-action btn-edit" style="padding:10px 16px;">
                        <i class="fas fa-times"></i> Limpar
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- RESUMO POR PRODUTO -->
<div class="card-custom mb-4">
    <div class="card-header-custom">
        <h5><i class="fas fa-chart-pie" style="color:var(--accent);margin-right:6px;"></i> Resumo por Produto</h5>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= count($resumoPorProduto) ?> produtos analisados</span>
    </div>
    <div class="card-body-custom" style="padding:0;">
        <?php if (empty($resumoPorProduto)): ?>
            <div class="empty-state">
                <i class="fas fa-chart-bar"></i>
                <p>Nenhum dado para análise</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Nº Vendas</th>
                            <th>Total Vendas (R$)</th>
                            <th>Custo Importação (R$)</th>
                            <th>Resultado (R$)</th>
                            <th>Margem</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resumoPorProduto as $rp): ?>
                            <?php
                                $margem = $rp['total_vendas'] > 0 ? ($rp['total_lucro'] / $rp['total_vendas']) * 100 : 0;
                                $isLucro = $rp['total_lucro'] > 0;
                                $isPrejuizo = $rp['total_lucro'] < 0;
                            ?>
                            <tr style="<?= $isPrejuizo ? 'background:rgba(231,76,60,0.04);' : '' ?>">
                                <td><strong><?= htmlspecialchars($rp['nome']) ?></strong></td>
                                <td><span class="badge-category" style="background:rgba(26,115,167,0.1);color:var(--primary);"><?= htmlspecialchars($rp['categoria']) ?></span></td>
                                <td style="text-align:center;"><?= $rp['qtd_vendas'] ?></td>
                                <td>R$ <?= number_format($rp['total_vendas'], 2, ',', '.') ?></td>
                                <td>R$ <?= number_format($rp['total_custo'], 2, ',', '.') ?></td>
                                <td>
                                    <strong style="color:<?= $isPrejuizo ? '#e74c3c' : 'var(--accent-dark)' ?>;">
                                        <?= $isPrejuizo ? '' : '+' ?>R$ <?= number_format($rp['total_lucro'], 2, ',', '.') ?>
                                    </strong>
                                </td>
                                <td>
                                    <strong style="color:<?= $isPrejuizo ? '#e74c3c' : 'var(--accent-dark)' ?>;">
                                        <?= number_format($margem, 1, ',', '.') ?>%
                                    </strong>
                                </td>
                                <td style="text-align:center;">
                                    <?php if ($isPrejuizo): ?>
                                        <span style="background:rgba(231,76,60,0.12);color:#e74c3c;padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">
                                            <i class="fas fa-arrow-down"></i> Prejuízo
                                        </span>
                                    <?php elseif ($isLucro): ?>
                                        <span style="background:rgba(46,204,113,0.12);color:var(--accent-dark);padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">
                                            <i class="fas fa-arrow-up"></i> Lucro
                                        </span>
                                    <?php else: ?>
                                        <span style="background:rgba(127,140,141,0.12);color:var(--text-muted);padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">
                                            <i class="fas fa-minus"></i> Neutro
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- DETALHAMENTO POR VENDA -->
<div class="card-custom">
    <div class="card-header-custom">
        <h5><i class="fas fa-magnifying-glass-chart" style="color:var(--primary);margin-right:6px;"></i> Detalhamento por Venda</h5>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= count($resultados) ?> vendas analisadas</span>
    </div>
    <div class="card-body-custom" style="padding:0;">
        <?php if (empty($resultados)): ?>
            <div class="empty-state">
                <i class="fas fa-magnifying-glass"></i>
                <p>Nenhuma venda encontrada com os filtros aplicados</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Produto</th>
                            <th>Qtd</th>
                            <th>Custo USD</th>
                            <th>Cotação</th>
                            <th>Custo Total R$</th>
                            <th>Venda R$</th>
                            <th>Resultado</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resultados as $r): ?>
                            <?php
                                $isLucro = $r['lucro_prejuizo'] > 0;
                                $isPrejuizo = $r['lucro_prejuizo'] < 0;
                            ?>
                            <tr style="<?= $isPrejuizo ? 'background:rgba(231,76,60,0.04);' : '' ?>">
                                <td><strong>#<?= $r['venda_id'] ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($r['sale_date'])) ?></td>
                                <td><?= htmlspecialchars($r['cliente_nome'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['produto_nome'] ?? 'N/A') ?></td>
                                <td style="text-align:center;"><?= $r['qtd'] ?></td>
                                <td style="color:var(--text-muted);">$ <?= number_format($r['usd_price'], 2, ',', '.') ?></td>
                                <td style="color:var(--text-muted);">R$ <?= number_format($r['cotacao_dolar'], 4, ',', '.') ?></td>
                                <td>R$ <?= number_format($r['custo_total_brl'], 2, ',', '.') ?></td>
                                <td><strong>R$ <?= number_format($r['total_venda'], 2, ',', '.') ?></strong></td>
                                <td>
                                    <strong style="color:<?= $isPrejuizo ? '#e74c3c' : 'var(--accent-dark)' ?>;">
                                        <?= $isPrejuizo ? '' : '+' ?>R$ <?= number_format($r['lucro_prejuizo'], 2, ',', '.') ?>
                                    </strong>
                                </td>
                                <td style="text-align:center;">
                                    <?php if ($isPrejuizo): ?>
                                        <span title="Custo vigente desde <?= date('d/m/Y', strtotime($r['custo_vigente_desde'])) ?>" style="background:rgba(231,76,60,0.12);color:#e74c3c;padding:4px 8px;border-radius:20px;font-size:0.72rem;font-weight:600;">
                                            <i class="fas fa-arrow-down"></i>
                                        </span>
                                    <?php elseif ($isLucro): ?>
                                        <span title="Custo vigente desde <?= date('d/m/Y', strtotime($r['custo_vigente_desde'])) ?>" style="background:rgba(46,204,113,0.12);color:var(--accent-dark);padding:4px 8px;border-radius:20px;font-size:0.72rem;font-weight:600;">
                                            <i class="fas fa-arrow-up"></i>
                                        </span>
                                    <?php else: ?>
                                        <span style="background:rgba(127,140,141,0.12);color:var(--text-muted);padding:4px 8px;border-radius:20px;font-size:0.72rem;font-weight:600;">
                                            <i class="fas fa-minus"></i>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
