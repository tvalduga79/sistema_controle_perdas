<?php
require_once 'config/database.php';

$pageTitle = 'Cotação Dólar';
$pageIcon = 'fas fa-dollar-sign';
$msg = '';
$msgType = '';

// DELETE
if (isset($_GET['delete'])) {
    $data = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM app_cotacao_dolar WHERE data = ?");
    $stmt->execute([$data]);
    $msg = 'Cotação excluída com sucesso!';
    $msgType = 'success';
}

// INSERT / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST['data'];
    $valor = (float)str_replace(',', '.', $_POST['valor']);
    $isEdit = isset($_POST['is_edit']) && $_POST['is_edit'] == '1';
    $originalData = isset($_POST['original_data']) ? $_POST['original_data'] : '';

    if ($isEdit) {
        $stmt = $pdo->prepare("UPDATE app_cotacao_dolar SET data = ?, valor = ? WHERE data = ?");
        $stmt->execute([$data, $valor, $originalData]);
        $msg = 'Cotação atualizada com sucesso!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO app_cotacao_dolar (data, valor) VALUES (?, ?)");
        $stmt->execute([$data, $valor]);
        $msg = 'Cotação cadastrada com sucesso!';
    }
    $msgType = 'success';
}

// LISTAR
$cotacoes = $pdo->query("SELECT * FROM app_cotacao_dolar ORDER BY data DESC")->fetchAll();

// EDITAR
$editData = null;
if (isset($_GET['edit'])) {
    $editDate = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM app_cotacao_dolar WHERE data = ?");
    $stmt->execute([$editDate]);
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
                <h5><i class="fas fa-<?= $editData ? 'edit' : 'plus-circle' ?>" style="color:var(--accent);margin-right:6px;"></i> <?= $editData ? 'Editar Cotação' : 'Nova Cotação' ?></h5>
                <?php if ($editData): ?>
                    <a href="cotacao_dolar.php" class="btn-sm-action btn-edit"><i class="fas fa-times"></i> Cancelar</a>
                <?php endif; ?>
            </div>
            <div class="card-body-custom">
                <form method="POST">
                    <?php if ($editData): ?>
                        <input type="hidden" name="is_edit" value="1">
                        <input type="hidden" name="original_data" value="<?= htmlspecialchars($editData['data']) ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label-custom">Data</label>
                        <input type="date" name="data" class="form-control form-control-custom" required
                               value="<?= $editData['data'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Valor (R$)</label>
                        <input type="text" name="valor" class="form-control form-control-custom" required
                               value="<?= $editData ? number_format($editData['valor'], 4, ',', '') : '' ?>"
                               placeholder="Ex: 5,2340">
                    </div>
                    <button type="submit" class="btn-accent w-100">
                        <i class="fas fa-<?= $editData ? 'save' : 'plus' ?>"></i>
                        <?= $editData ? 'Salvar Alterações' : 'Cadastrar Cotação' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- LISTAGEM -->
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-list" style="color:var(--primary);margin-right:6px;"></i> Histórico de Cotações</h5>
                <span style="font-size:0.8rem;color:var(--text-muted);">Total: <?= count($cotacoes) ?></span>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <?php if (empty($cotacoes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-dollar-sign"></i>
                        <p>Nenhuma cotação cadastrada</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Valor (R$)</th>
                                    <th style="width:120px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cotacoes as $cot): ?>
                                    <tr>
                                        <td><i class="far fa-calendar" style="color:var(--primary);margin-right:4px;"></i><?= date('d/m/Y', strtotime($cot['data'])) ?></td>
                                        <td><strong style="color:var(--accent-dark);">R$ <?= number_format($cot['valor'], 4, ',', '.') ?></strong></td>
                                        <td>
                                            <a href="cotacao_dolar.php?edit=<?= urlencode($cot['data']) ?>" class="btn-sm-action btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                            <a href="cotacao_dolar.php?delete=<?= urlencode($cot['data']) ?>" class="btn-sm-action btn-delete" title="Excluir" onclick="return confirm('Deseja excluir esta cotação?')"><i class="fas fa-trash"></i></a>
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
