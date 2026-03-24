<?php
require_once 'config/database.php';

$pageTitle = 'Produtos';
$pageIcon = 'fas fa-boxes-stacked';
$msg = '';
$msgType = '';

// DELETE
if (isset($_GET['delete'])) {
    $code = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM app_produtos WHERE code = ?");
    $stmt->execute([$code]);
    $msg = 'Produto excluído com sucesso!';
    $msgType = 'success';
}

// INSERT / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = isset($_POST['code']) && $_POST['code'] !== '' ? (int)$_POST['code'] : null;
    $isEdit = isset($_POST['is_edit']) && $_POST['is_edit'] == '1';
    $name = trim($_POST['name']);
    $price = (float)str_replace(',', '.', $_POST['price']);
    $category = trim($_POST['category']);

    if ($isEdit && $code) {
        $stmt = $pdo->prepare("UPDATE app_produtos SET name = ?, price = ?, category = ? WHERE code = ?");
        $stmt->execute([$name, $price, $category, $code]);
        $msg = 'Produto atualizado com sucesso!';
    } else {
        $maxCode = $pdo->query("SELECT IFNULL(MAX(code),0)+1 AS next_code FROM app_produtos")->fetch();
        $newCode = $maxCode['next_code'];
        $stmt = $pdo->prepare("INSERT INTO app_produtos (code, name, price, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$newCode, $name, $price, $category]);
        $msg = 'Produto cadastrado com sucesso!';
    }
    $msgType = 'success';
}

// LISTAR
$produtos = $pdo->query("SELECT * FROM app_produtos ORDER BY code")->fetchAll();

// EDITAR
$editData = null;
if (isset($_GET['edit'])) {
    $editCode = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM app_produtos WHERE code = ?");
    $stmt->execute([$editCode]);
    $editData = $stmt->fetch();
}

// Categorias únicas
$categorias = $pdo->query("SELECT DISTINCT category FROM app_produtos WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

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
                <h5><i class="fas fa-<?= $editData ? 'edit' : 'plus-circle' ?>" style="color:var(--accent);margin-right:6px;"></i> <?= $editData ? 'Editar Produto' : 'Novo Produto' ?></h5>
                <?php if ($editData): ?>
                    <a href="produtos.php" class="btn-sm-action btn-edit"><i class="fas fa-times"></i> Cancelar</a>
                <?php endif; ?>
            </div>
            <div class="card-body-custom">
                <form method="POST">
                    <?php if ($editData): ?>
                        <input type="hidden" name="code" value="<?= $editData['code'] ?>">
                        <input type="hidden" name="is_edit" value="1">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label-custom">Nome do Produto</label>
                        <input type="text" name="name" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['name'] ?? '') ?>"
                               placeholder="Nome do produto">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Preço (R$)</label>
                        <input type="text" name="price" class="form-control form-control-custom" required
                               value="<?= $editData ? number_format($editData['price'], 2, ',', '') : '' ?>"
                               placeholder="0,00">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Categoria</label>
                        <input type="text" name="category" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['category'] ?? '') ?>"
                               placeholder="Ex: Eletrônicos" list="categoriasList">
                        <datalist id="categoriasList">
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <button type="submit" class="btn-accent w-100">
                        <i class="fas fa-<?= $editData ? 'save' : 'plus' ?>"></i>
                        <?= $editData ? 'Salvar Alterações' : 'Cadastrar Produto' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- LISTAGEM -->
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-list" style="color:var(--primary);margin-right:6px;"></i> Lista de Produtos</h5>
                <span style="font-size:0.8rem;color:var(--text-muted);">Total: <?= count($produtos) ?></span>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <?php if (empty($produtos)): ?>
                    <div class="empty-state">
                        <i class="fas fa-boxes-stacked"></i>
                        <p>Nenhum produto cadastrado</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Nome</th>
                                    <th>Preço</th>
                                    <th>Categoria</th>
                                    <th style="width:120px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtos as $p): ?>
                                    <tr>
                                        <td><strong>#<?= $p['code'] ?></strong></td>
                                        <td><?= htmlspecialchars($p['name']) ?></td>
                                        <td><strong style="color:var(--accent-dark);">R$ <?= number_format($p['price'], 2, ',', '.') ?></strong></td>
                                        <td><span class="badge-category" style="background:rgba(26,115,167,0.1);color:var(--primary);"><?= htmlspecialchars($p['category']) ?></span></td>
                                        <td>
                                            <a href="produtos.php?edit=<?= $p['code'] ?>" class="btn-sm-action btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                            <a href="produtos.php?delete=<?= $p['code'] ?>" class="btn-sm-action btn-delete" title="Excluir" onclick="return confirm('Deseja excluir este produto?')"><i class="fas fa-trash"></i></a>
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

<?php require_once 'includes/footer.php'; ?>
