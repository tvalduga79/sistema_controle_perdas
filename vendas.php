<?php
require_once 'config/database.php';

$pageTitle = 'Vendas';
$pageIcon = 'fas fa-cart-shopping';
$msg = '';
$msgType = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM app_vendas WHERE id = ?");
    $stmt->execute([$id]);
    $msg = 'Venda excluída com sucesso!';
    $msgType = 'success';
}

// INSERT / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
    $isEdit = isset($_POST['is_edit']) && $_POST['is_edit'] == '1';
    $id_client = (int)$_POST['id_client'];
    $id_product = (int)$_POST['id_product'];
    $qtd = (int)$_POST['qtd'];
    $sale_date = $_POST['sale_date'];

    // Buscar preço do produto
    $stmtProd = $pdo->prepare("SELECT price FROM app_produtos WHERE code = ?");
    $stmtProd->execute([$id_product]);
    $prod = $stmtProd->fetch();
    $total = $prod ? number_format($prod['price'] * $qtd, 2, '.', '') : '0.00';

    if ($isEdit && $id) {
        $stmt = $pdo->prepare("UPDATE app_vendas SET id_client = ?, id_product = ?, qtd = ?, total = ?, sale_date = ? WHERE id = ?");
        $stmt->execute([$id_client, $id_product, $qtd, $total, $sale_date, $id]);
        $msg = 'Venda atualizada com sucesso!';
    } else {
        $maxId = $pdo->query("SELECT IFNULL(MAX(id),0)+1 AS next_id FROM app_vendas")->fetch();
        $newId = $maxId['next_id'];
        $stmt = $pdo->prepare("INSERT INTO app_vendas (id, id_client, id_product, qtd, total, sale_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$newId, $id_client, $id_product, $qtd, $total, $sale_date]);
        $msg = 'Venda registrada com sucesso!';
    }
    $msgType = 'success';
}

// LISTAR com JOINs
$filtroProduct = isset($_GET['filtro_produto']) && $_GET['filtro_produto'] !== '' ? (int)$_GET['filtro_produto'] : null;
$sqlVendas = "
    SELECT v.*, c.full_name AS cliente_nome, p.name AS produto_nome, p.price AS produto_preco
    FROM app_vendas v
    LEFT JOIN app_clientes c ON v.id_client = c.id
    LEFT JOIN app_produtos p ON v.id_product = p.code
";
if ($filtroProduct) {
    $sqlVendas .= " WHERE v.id_product = " . $filtroProduct;
}
$sqlVendas .= " ORDER BY v.sale_date DESC, v.id DESC";
$vendas = $pdo->query($sqlVendas)->fetchAll();

// Buscar cotações e custos para as colunas extras
$cotacoesRaw = $pdo->query("SELECT data, valor FROM app_cotacao_dolar ORDER BY data")->fetchAll();
$cotDatas = array_column($cotacoesRaw, 'data');
$cotValores = array_column($cotacoesRaw, 'valor');

$custosRaw = $pdo->query("SELECT product_id, start_date, usd_price FROM app_custos_importacao ORDER BY product_id, start_date")->fetchAll();
$custosPorProduto = [];
foreach ($custosRaw as $cr) {
    $custosPorProduto[$cr['product_id']][] = $cr;
}

function vendasBuscarCotacao($saleDate, $datas, $valores) {
    $idx = -1; $lo = 0; $hi = count($datas) - 1;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        if ($datas[$mid] <= $saleDate) { $idx = $mid; $lo = $mid + 1; } else { $hi = $mid - 1; }
    }
    return $idx >= 0 ? (float)$valores[$idx] : null;
}

function vendasBuscarCusto($productId, $saleDate, $custos) {
    if (!isset($custos[$productId])) return null;
    $melhor = null;
    foreach ($custos[$productId] as $c) {
        if ($c['start_date'] <= $saleDate) $melhor = $c;
    }
    return $melhor ? (float)$melhor['usd_price'] : null;
}

// Calcular totalizadores
$totalVendasFiltro = count($vendas);
$somaReceitaFiltro = 0;
$somaCustoFiltro = 0;
foreach ($vendas as &$v) {
    $cotacao = vendasBuscarCotacao($v['sale_date'], $cotDatas, $cotValores);
    $custoUsd = vendasBuscarCusto($v['id_product'], $v['sale_date'], $custosPorProduto);
    $v['cotacao_dia'] = $cotacao;
    $v['custo_usd'] = $custoUsd;
    $v['custo_total_brl'] = ($cotacao && $custoUsd) ? round($custoUsd * $cotacao * (int)$v['qtd'], 2) : null;
    $somaReceitaFiltro += (float)$v['total'];
    $somaCustoFiltro += $v['custo_total_brl'] ?? 0;
}
unset($v);

// SELECTS
$clientes = $pdo->query("SELECT id, full_name FROM app_clientes ORDER BY full_name")->fetchAll();
$produtos = $pdo->query("SELECT code, name, price FROM app_produtos ORDER BY name")->fetchAll();

// EDITAR
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM app_vendas WHERE id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch();
}

require_once 'includes/header.php';
?>

<?php if ($msg): ?>
    <div class="alert-custom alert-<?= $msgType ?>-custom">
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- FORMULÁRIO -->
    <div class="col-lg-4">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-<?= $editData ? 'edit' : 'plus-circle' ?>" style="color:var(--accent);margin-right:6px;"></i> <?= $editData ? 'Editar Venda' : 'Nova Venda' ?></h5>
                <?php if ($editData): ?>
                    <a href="vendas.php" class="btn-sm-action btn-edit"><i class="fas fa-times"></i> Cancelar</a>
                <?php endif; ?>
            </div>
            <div class="card-body-custom">
                <form method="POST">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                        <input type="hidden" name="is_edit" value="1">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label-custom">Cliente</label>
                        <select name="id_client" class="form-control form-control-custom" required>
                            <option value="">Selecione o cliente</option>
                            <?php foreach ($clientes as $cli): ?>
                                <option value="<?= $cli['id'] ?>" <?= ($editData && $editData['id_client'] == $cli['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cli['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Produto</label>
                        <select name="id_product" class="form-control form-control-custom" required id="selectProduto" onchange="calcularTotal()">
                            <option value="" data-price="0">Selecione o produto</option>
                            <?php foreach ($produtos as $prod): ?>
                                <option value="<?= $prod['code'] ?>" data-price="<?= $prod['price'] ?>" <?= ($editData && $editData['id_product'] == $prod['code']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prod['name']) ?> - R$ <?= number_format($prod['price'], 2, ',', '.') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Quantidade</label>
                        <input type="number" name="qtd" class="form-control form-control-custom" required min="1"
                               value="<?= htmlspecialchars($editData['qtd'] ?? '1') ?>"
                               id="inputQtd" onchange="calcularTotal()" oninput="calcularTotal()">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Data da Venda</label>
                        <input type="date" name="sale_date" class="form-control form-control-custom" required
                               value="<?= $editData['sale_date'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3" style="background:rgba(46,204,113,0.08);padding:12px;border-radius:8px;">
                        <label class="form-label-custom" style="margin-bottom:0;">Total Estimado:</label>
                        <span id="totalEstimado" style="font-size:1.2rem;font-weight:700;color:var(--accent-dark);">R$ 0,00</span>
                    </div>
                    <button type="submit" class="btn-accent w-100">
                        <i class="fas fa-<?= $editData ? 'save' : 'plus' ?>"></i>
                        <?= $editData ? 'Salvar Alterações' : 'Registrar Venda' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- LISTAGEM -->
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-list" style="color:var(--primary);margin-right:6px;"></i> Histórico de Vendas</h5>
                <span style="font-size:0.8rem;color:var(--text-muted);">Total: <?= $totalVendasFiltro ?></span>
            </div>
            <div class="card-body-custom">
                <!-- FILTRO POR PRODUTO -->
                <form method="GET" class="mb-3" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
                    <div style="flex:1;min-width:200px;">
                        <label class="form-label-custom">Filtrar por Produto</label>
                        <select name="filtro_produto" class="form-control form-control-custom">
                            <option value="">Todos os produtos</option>
                            <?php foreach ($produtos as $prod): ?>
                                <option value="<?= $prod['code'] ?>" <?= ($filtroProduct == $prod['code']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prod['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary-custom" style="height:38px;"><i class="fas fa-filter"></i> Filtrar</button>
                    <?php if ($filtroProduct): ?>
                        <a href="vendas.php" class="btn-accent" style="height:38px;display:flex;align-items:center;text-decoration:none;font-size:0.85rem;"><i class="fas fa-times" style="margin-right:4px;"></i> Limpar</a>
                    <?php endif; ?>
                </form>

                <!-- TOTALIZADORES -->
                <div style="display:flex;gap:15px;flex-wrap:wrap;margin-bottom:15px;">
                    <div style="background:rgba(26,115,167,0.08);padding:10px 16px;border-radius:8px;flex:1;min-width:150px;">
                        <small style="color:var(--text-muted);">Vendas</small>
                        <div style="font-size:1.1rem;font-weight:700;color:var(--primary);"><?= $totalVendasFiltro ?></div>
                    </div>
                    <div style="background:rgba(46,204,113,0.08);padding:10px 16px;border-radius:8px;flex:1;min-width:150px;">
                        <small style="color:var(--text-muted);">Receita Total</small>
                        <div style="font-size:1.1rem;font-weight:700;color:var(--accent-dark);">R$ <?= number_format($somaReceitaFiltro, 2, ',', '.') ?></div>
                    </div>
                    <div style="background:rgba(231,76,60,0.08);padding:10px 16px;border-radius:8px;flex:1;min-width:150px;">
                        <small style="color:var(--text-muted);">Custo Total</small>
                        <div style="font-size:1.1rem;font-weight:700;color:#e74c3c;">R$ <?= number_format($somaCustoFiltro, 2, ',', '.') ?></div>
                    </div>
                    <div style="background:<?= ($somaReceitaFiltro >= $somaCustoFiltro) ? 'rgba(46,204,113,0.08)' : 'rgba(231,76,60,0.08)' ?>;padding:10px 16px;border-radius:8px;flex:1;min-width:150px;">
                        <small style="color:var(--text-muted);">Resultado</small>
                        <div style="font-size:1.1rem;font-weight:700;color:<?= ($somaReceitaFiltro >= $somaCustoFiltro) ? 'var(--accent-dark)' : '#e74c3c' ?>;">
                            R$ <?= number_format($somaReceitaFiltro - $somaCustoFiltro, 2, ',', '.') ?>
                        </div>
                    </div>
                </div>

                <?php if (empty($vendas)): ?>
                    <div class="empty-state">
                        <i class="fas fa-cart-shopping"></i>
                        <p>Nenhuma venda registrada</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Produto</th>
                                    <th>Qtd</th>
                                    <th>Total Venda</th>
                                    <th>Cotação USD</th>
                                    <th>Custo Total (R$)</th>
                                    <th>Data</th>
                                    <th style="width:120px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vendas as $v): ?>
                                    <tr>
                                        <td><strong>#<?= $v['id'] ?></strong></td>
                                        <td><i class="fas fa-user" style="color:var(--primary);margin-right:4px;"></i><?= htmlspecialchars($v['cliente_nome'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($v['produto_nome'] ?? 'N/A') ?></td>
                                        <td><span class="badge-category" style="background:rgba(26,115,167,0.1);color:var(--primary);"><?= $v['qtd'] ?></span></td>
                                        <td><strong style="color:var(--accent-dark);">R$ <?= number_format((float)$v['total'], 2, ',', '.') ?></strong></td>
                                        <td>
                                            <?php if ($v['cotacao_dia']): ?>
                                                <span style="color:var(--primary);font-weight:600;">R$ <?= number_format($v['cotacao_dia'], 4, ',', '.') ?></span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($v['custo_total_brl'] !== null): ?>
                                                <?php $temPrejuizo = (float)$v['total'] < $v['custo_total_brl']; ?>
                                                <strong style="color:<?= $temPrejuizo ? '#e74c3c' : 'var(--accent-dark)' ?>;">R$ <?= number_format($v['custo_total_brl'], 2, ',', '.') ?></strong>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $v['sale_date'] ? date('d/m/Y', strtotime($v['sale_date'])) : '-' ?></td>
                                        <td>
                                            <a href="vendas.php?edit=<?= $v['id'] ?>" class="btn-sm-action btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                            <a href="vendas.php?delete=<?= $v['id'] ?>" class="btn-sm-action btn-delete" title="Excluir" onclick="return confirm('Deseja excluir esta venda?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function calcularTotal() {
    var select = document.getElementById('selectProduto');
    var option = select.options[select.selectedIndex];
    var price = parseFloat(option.getAttribute('data-price')) || 0;
    var qtd = parseInt(document.getElementById('inputQtd').value) || 0;
    var total = price * qtd;
    document.getElementById('totalEstimado').textContent = 'R$ ' + total.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
document.addEventListener('DOMContentLoaded', calcularTotal);
</script>

<?php require_once 'includes/footer.php'; ?>
