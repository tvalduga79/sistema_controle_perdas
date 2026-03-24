<?php
require_once 'config/database.php';

$pageTitle = 'Custos de Importação';
$pageIcon = 'fas fa-ship';
$msg = '';
$msgType = '';

// DELETE
if (isset($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    $start_date = $_GET['date'] ?? '';
    $stmt = $pdo->prepare("DELETE FROM app_custos_importacao WHERE product_id = ? AND start_date = ?");
    $stmt->execute([$product_id, $start_date]);
    $msg = 'Custo de importação excluído com sucesso!';
    $msgType = 'success';
}

// INSERT / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $product_name = trim($_POST['product_name']);
    $category = trim($_POST['category']);
    $start_date = $_POST['start_date'];
    $usd_price = (float)str_replace(',', '.', $_POST['usd_price']);
    $isEdit = isset($_POST['is_edit']) && $_POST['is_edit'] == '1';
    $original_product_id = isset($_POST['original_product_id']) ? (int)$_POST['original_product_id'] : 0;
    $original_start_date = isset($_POST['original_start_date']) ? $_POST['original_start_date'] : '';

    if ($isEdit) {
        $stmt = $pdo->prepare("UPDATE app_custos_importacao SET product_id = ?, product_name = ?, category = ?, start_date = ?, usd_price = ? WHERE product_id = ? AND start_date = ?");
        $stmt->execute([$product_id, $product_name, $category, $start_date, $usd_price, $original_product_id, $original_start_date]);
        $msg = 'Custo atualizado com sucesso!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO app_custos_importacao (product_id, product_name, category, start_date, usd_price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$product_id, $product_name, $category, $start_date, $usd_price]);
        $msg = 'Custo de importação cadastrado com sucesso!';
    }
    $msgType = 'success';
}

// LISTAR
$custos = $pdo->query("SELECT * FROM app_custos_importacao ORDER BY start_date DESC, product_id")->fetchAll();

// EDITAR
$editData = null;
if (isset($_GET['edit']) && isset($_GET['date'])) {
    $editProdId = (int)$_GET['edit'];
    $editDate = $_GET['date'];
    $stmt = $pdo->prepare("SELECT * FROM app_custos_importacao WHERE product_id = ? AND start_date = ?");
    $stmt->execute([$editProdId, $editDate]);
    $editData = $stmt->fetch();
}

// Produtos para autocomplete
$produtos = $pdo->query("SELECT code, name, category FROM app_produtos ORDER BY name")->fetchAll();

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
                <h5><i class="fas fa-<?= $editData ? 'edit' : 'plus-circle' ?>" style="color:var(--accent);margin-right:6px;"></i> <?= $editData ? 'Editar Custo' : 'Novo Custo' ?></h5>
                <?php if ($editData): ?>
                    <a href="custos_importacao.php" class="btn-sm-action btn-edit"><i class="fas fa-times"></i> Cancelar</a>
                <?php endif; ?>
            </div>
            <div class="card-body-custom">
                <form method="POST">
                    <?php if ($editData): ?>
                        <input type="hidden" name="is_edit" value="1">
                        <input type="hidden" name="original_product_id" value="<?= $editData['product_id'] ?>">
                        <input type="hidden" name="original_start_date" value="<?= htmlspecialchars($editData['start_date']) ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label-custom">Produto</label>
                        <select name="product_id" class="form-control form-control-custom" required id="selectProdutoImport" onchange="preencherProduto()">
                            <option value="">Selecione o produto</option>
                            <?php foreach ($produtos as $prod): ?>
                                <option value="<?= $prod['code'] ?>" data-name="<?= htmlspecialchars($prod['name']) ?>" data-category="<?= htmlspecialchars($prod['category']) ?>" <?= ($editData && $editData['product_id'] == $prod['code']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prod['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Nome do Produto</label>
                        <input type="text" name="product_name" id="inputProdName" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['product_name'] ?? '') ?>" placeholder="Nome do produto">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Categoria</label>
                        <input type="text" name="category" id="inputCategory" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['category'] ?? '') ?>" placeholder="Categoria">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Data Início</label>
                        <input type="date" name="start_date" class="form-control form-control-custom" required
                               value="<?= $editData['start_date'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Preço USD ($)</label>
                        <input type="text" name="usd_price" class="form-control form-control-custom" required
                               value="<?= $editData ? number_format($editData['usd_price'], 2, ',', '') : '' ?>"
                               placeholder="0,00">
                    </div>
                    <button type="submit" class="btn-accent w-100">
                        <i class="fas fa-<?= $editData ? 'save' : 'plus' ?>"></i>
                        <?= $editData ? 'Salvar Alterações' : 'Cadastrar Custo' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- LISTAGEM -->
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-list" style="color:var(--primary);margin-right:6px;"></i> Custos de Importação</h5>
                <span style="font-size:0.8rem;color:var(--text-muted);">Total: <?= count($custos) ?></span>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <?php if (empty($custos)): ?>
                    <div class="empty-state">
                        <i class="fas fa-ship"></i>
                        <p>Nenhum custo de importação cadastrado</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Produto ID</th>
                                    <th>Nome</th>
                                    <th>Categoria</th>
                                    <th>Data Início</th>
                                    <th>Preço USD</th>
                                    <th style="width:120px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($custos as $ci): ?>
                                    <tr>
                                        <td><strong>#<?= $ci['product_id'] ?></strong></td>
                                        <td><?= htmlspecialchars($ci['product_name']) ?></td>
                                        <td><span class="badge-category" style="background:rgba(26,115,167,0.1);color:var(--primary);"><?= htmlspecialchars($ci['category']) ?></span></td>
                                        <td><i class="far fa-calendar" style="color:var(--primary);margin-right:4px;"></i><?= date('d/m/Y', strtotime($ci['start_date'])) ?></td>
                                        <td><strong style="color:var(--accent-dark);">$ <?= number_format($ci['usd_price'], 2, ',', '.') ?></strong></td>
                                        <td>
                                            <a href="custos_importacao.php?edit=<?= $ci['product_id'] ?>&date=<?= urlencode($ci['start_date']) ?>" class="btn-sm-action btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                            <a href="custos_importacao.php?delete=<?= $ci['product_id'] ?>&date=<?= urlencode($ci['start_date']) ?>" class="btn-sm-action btn-delete" title="Excluir" onclick="return confirm('Deseja excluir este custo?')"><i class="fas fa-trash"></i></a>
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
function preencherProduto() {
    var select = document.getElementById('selectProdutoImport');
    var option = select.options[select.selectedIndex];
    document.getElementById('inputProdName').value = option.getAttribute('data-name') || '';
    document.getElementById('inputCategory').value = option.getAttribute('data-category') || '';
}
</script>

<?php require_once 'includes/footer.php'; ?>
