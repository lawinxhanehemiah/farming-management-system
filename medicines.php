<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin', 'Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            trim($_POST['medicine_name'] ?? ''),
            trim($_POST['supplier'] ?? ''),
            $_POST['purchase_date'] ?: null,
            $_POST['expiry_date'] ?: null,
            (float)($_POST['cost'] ?? 0),
            (int)($_POST['animals_treated'] ?? 0),
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE medicines SET medicine_name=?, supplier=?, purchase_date=?, expiry_date=?, cost=?, animals_treated=? WHERE id=?");
            $stmt->execute([...$params, $id]);
            $flash = 'Taarifa za dawa zimesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO medicines (medicine_name, supplier, purchase_date, expiry_date, cost, animals_treated) VALUES (?,?,?,?,?,?)");
            $stmt->execute($params);
            $flash = 'Dawa mpya imeongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM medicines WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$rows = $pdo->query("SELECT * FROM medicines ORDER BY expiry_date ASC")->fetchAll();

function expiryBadge($expiry) {
    if (!$expiry) return '<span class="badge badge-grey">HAIJULIKANI</span>';
    $days = (strtotime($expiry) - strtotime(date('Y-m-d'))) / 86400;
    if ($days < 0) return '<span class="badge badge-red">EXPIRED</span>';
    if ($days <= 30) return '<span class="badge badge-gold">INAKARIBIA KUISHA</span>';
    return '<span class="badge badge-green">OK</span>';
}
?>
<?php $activePage = 'medicines.php'; $pageTitle = 'Medicine Register';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>

<!-- Mobile Responsive CSS -->
<style>
    /* Table wrapper for horizontal scroll */
    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 1rem;
    }
    
    .table-responsive-wrapper table {
        width: 100%;
        min-width: 850px;
        margin-bottom: 0;
    }
    
    /* Form grid responsive */
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr !important;
        }
        
        .form-actions {
            flex-wrap: wrap;
        }
        
        .form-actions .btn {
            width: 100%;
            margin-bottom: 8px;
        }
        
        .page-title {
            font-size: 20px;
        }
        
        .card-body {
            padding: 12px;
        }
        
        .card-header h6 {
            font-size: 16px;
        }
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 680px;
            font-size: 11px;
        }
        
        .table-responsive-wrapper td,
        .table-responsive-wrapper th {
            padding: 5px 3px;
            white-space: nowrap;
        }
        
        .btn-action {
            font-size: 10px;
            padding: 2px 5px;
        }
        
        .row-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 2px;
        }
        
        .row-actions form {
            display: inline-block;
            margin: 0;
        }
        
        .badge {
            font-size: 9px;
            padding: 2px 5px;
        }
        
        .page-sub {
            font-size: 13px;
        }
    }
    
    /* Flash message mobile */
    @media (max-width: 576px) {
        .flash {
            font-size: 13px;
            padding: 10px;
        }
    }
</style>

<div class="page-title">Medicine Register</div>
<p class="page-sub mb-0">Tarehe za kuisha muda zinafuatiliwa kiotomatiki.</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Dawa' : 'Ongeza Dawa Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="medicines.php<?= isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Jina la Dawa</label>
                    <input type="text" name="medicine_name" value="<?= h($editRow['medicine_name'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label>Muuzaji (Supplier)</label>
                    <input type="text" name="supplier" value="<?= h($editRow['supplier'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Tarehe ya Kununua</label>
                    <input type="date" name="purchase_date" value="<?= h($editRow['purchase_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Tarehe ya Kuisha Muda</label>
                    <input type="date" name="expiry_date" value="<?= h($editRow['expiry_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Gharama (TZS)</label>
                    <input type="number" step="0.01" min="0" name="cost" value="<?= h($editRow['cost'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Wanyama Walitibiwa</label>
                    <input type="number" min="0" name="animals_treated" value="<?= h($editRow['animals_treated'] ?? 0) ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza Dawa' ?></button>
                <?php if ($editRow): ?><a href="medicines.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Dawa (<?= count($rows) ?>)</h6></div>
    <div class="card-body">
        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5">Hakuna dawa bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Jina</th>
                            <th>Muuzaji</th>
                            <th>Kuisha Muda</th>
                            <th>Gharama</th>
                            <th>Walitibiwa</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= h($r['medicine_name']) ?></td>
                                <td><?= h($r['supplier']) ?></td>
                                <td><?= $r['expiry_date'] ? h(date('d/m/Y', strtotime($r['expiry_date']))) : '-' ?></td>
                                <td><?= number_format($r['cost']) ?></td>
                                <td><?= (int)$r['animals_treated'] ?></td>
                                <td><?= expiryBadge($r['expiry_date']) ?></td>
                                <td class="row-actions">
                                    <a href="medicines.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="medicines.php" data-confirm="Futa rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn-action btn-del">Futa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?></div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>