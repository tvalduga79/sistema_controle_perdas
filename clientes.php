<?php
require_once 'config/database.php';

$pageTitle = 'Clientes';
$pageIcon = 'fas fa-users';
$msg = '';
$msgType = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM app_clientes WHERE id = ?");
    $stmt->execute([$id]);
    $msg = 'Cliente excluído com sucesso!';
    $msgType = 'success';
}

// INSERT / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
    $full_name = trim($_POST['full_name']);
    $location = trim($_POST['location']);
    $email = trim($_POST['email']);

    if ($id) {
        $stmt = $pdo->prepare("UPDATE app_clientes SET full_name = ?, location = ?, email = ? WHERE id = ?");
        $stmt->execute([$full_name, $location, $email, $id]);
        $msg = 'Cliente atualizado com sucesso!';
    } else {
        // Pegar próximo ID
        $maxId = $pdo->query("SELECT IFNULL(MAX(id),0)+1 AS next_id FROM app_clientes")->fetch();
        $newId = $maxId['next_id'];
        $stmt = $pdo->prepare("INSERT INTO app_clientes (id, full_name, location, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$newId, $full_name, $location, $email]);
        $msg = 'Cliente cadastrado com sucesso!';
    }
    $msgType = 'success';
}

// LISTAR
$clientes = $pdo->query("SELECT * FROM app_clientes ORDER BY id")->fetchAll();

// EDITAR
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM app_clientes WHERE id = ?");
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
                <h5><i class="fas fa-<?= $editData ? 'edit' : 'plus-circle' ?>" style="color:var(--accent);margin-right:6px;"></i> <?= $editData ? 'Editar Cliente' : 'Novo Cliente' ?></h5>
                <?php if ($editData): ?>
                    <a href="clientes.php" class="btn-sm-action btn-edit"><i class="fas fa-times"></i> Cancelar</a>
                <?php endif; ?>
            </div>
            <div class="card-body-custom">
                <form method="POST">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label-custom">Nome Completo</label>
                        <input type="text" name="full_name" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['full_name'] ?? '') ?>"
                               placeholder="Nome do cliente">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Localização</label>
                        <input type="text" name="location" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['location'] ?? '') ?>"
                               placeholder="Cidade / Estado">
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">E-mail</label>
                        <input type="email" name="email" class="form-control form-control-custom" required
                               value="<?= htmlspecialchars($editData['email'] ?? '') ?>"
                               placeholder="email@exemplo.com">
                    </div>
                    <button type="submit" class="btn-accent w-100">
                        <i class="fas fa-<?= $editData ? 'save' : 'plus' ?>"></i>
                        <?= $editData ? 'Salvar Alterações' : 'Cadastrar Cliente' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- LISTAGEM -->
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-list" style="color:var(--primary);margin-right:6px;"></i> Lista de Clientes</h5>
                <span style="font-size:0.8rem;color:var(--text-muted);">Total: <?= count($clientes) ?></span>
            </div>
            <div class="card-body-custom" style="padding:0;">
                <?php if (empty($clientes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>Nenhum cliente cadastrado</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Localização</th>
                                    <th>E-mail</th>
                                    <th style="width:120px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientes as $c): ?>
                                    <tr>
                                        <td><strong>#<?= $c['id'] ?></strong></td>
                                        <td><?= htmlspecialchars($c['full_name']) ?></td>
                                        <td><i class="fas fa-map-marker-alt" style="color:var(--accent);margin-right:4px;"></i><?= htmlspecialchars($c['location']) ?></td>
                                        <td><i class="fas fa-envelope" style="color:var(--primary);margin-right:4px;"></i><?= htmlspecialchars($c['email']) ?></td>
                                        <td>
                                            <a href="clientes.php?edit=<?= $c['id'] ?>" class="btn-sm-action btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                            <a href="clientes.php?delete=<?= $c['id'] ?>" class="btn-sm-action btn-delete" title="Excluir" onclick="return confirm('Deseja excluir este cliente?')"><i class="fas fa-trash"></i></a>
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
