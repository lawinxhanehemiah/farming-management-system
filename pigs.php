<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin', 'Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';
$statuses = ['Pregnant','Lactating','Dry Sow','Boar','Weaner','Grower','Finisher','Sold','Dead'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $id     = (int)($_POST['id'] ?? 0);
        $breed  = trim($_POST['breed'] ?? '');
        $tag    = trim($_POST['ear_tag'] ?? '');
        $status = $_POST['status'] ?? 'Weaner';

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE pigs SET breed=?, ear_tag=?, status=? WHERE id=?");
            $stmt->execute([$breed, $tag, $status, $id]);
            $flash = 'Taarifa za nguruwe zimesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO pigs (breed, ear_tag, status) VALUES (?,?,?)");
            $stmt->execute([$breed, $tag, $status]);
            $flash = 'Nguruwe mpya ameongezwa kwenye Register.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM pigs WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pigs WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$filterStatus = $_GET['filter_status'] ?? '';
$sql = "SELECT * FROM pigs";
$params = [];
if ($filterStatus !== '') {
    $sql .= " WHERE status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

function pigStatusBadge($status) {
    $map = [
        'Pregnant' => 'badge-green', 'Lactating' => 'badge-green', 'Boar' => 'badge-purple',
        'Dry Sow' => 'badge-grey', 'Weaner' => 'badge-gold', 'Grower' => 'badge-gold',
        'Finisher' => 'badge-gold', 'Sold' => 'badge-grey', 'Dead' => 'badge-red',
    ];
    return '<span class="badge ' . ($map[$status] ?? 'badge-grey') . '">' . h($status) . '</span>';
}
?>
<?php $activePage = 'pigs.php'; $pageTitle = 'Pig Master Register';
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
        min-width: 600px;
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
        
        .filter-bar {
            width: 100%;
        }
        
        .filter-bar select {
            width: 100%;
        }
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 500px;
            font-size: 12px;
        }
        
        .table-responsive-wrapper td,
        .table-responsive-wrapper th {
            padding: 6px 4px;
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
    }
    
    /* Flash message mobile */
    @media (max-width: 576px) {
        .flash {
            font-size: 13px;
            padding: 10px;
        }
    }
    
    /* Page header mobile */
    @media (max-width: 576px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }
        
        .page-header .page-title {
            font-size: 18px;
        }
    }
</style>

<div class="page-header">
    <div>
        <div class="page-title">Pig Master Register</div>
        <p class="page-sub mb-0">Kumbukumbu ya nguruwe wote shambani.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Rekodi' : 'Ongeza Nguruwe Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="pigs.php<?= isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Aina ya Nguruwe (Breed)</label>
                    <input type="text" name="breed" value="<?= h($editRow['breed'] ?? '') ?>" placeholder="mfano: Large White">
                </div>
                <div class="field">
                    <label>Ear Tag</label>
                    <input type="text" name="ear_tag" value="<?= h($editRow['ear_tag'] ?? '') ?>" placeholder="mfano: E-101">
                </div>
                <div class="field">
                    <label>Hali (Status)</label>
                    <select name="status">
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s ?>" <?= ($editRow['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza Nguruwe' ?></button>
                <?php if ($editRow): ?>
                    <a href="pigs.php" class="btn btn-secondary btn-sm">Ghairi</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Nguruwe (<?= count($rows) ?>)</h6></div>
    <div class="card-body">
        <form method="get" class="filter-bar">
            <select name="filter_status" onchange="this.form.submit()">
                <option value="">Hali Zote</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5">Hakuna rekodi bado. Ongeza nguruwe wa kwanza kwa fomu hapo juu.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Breed</th>
                            <th>Ear Tag</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>#<?= (int)$r['id'] ?></td>
                                <td><?= h($r['breed']) ?></td>
                                <td><?= h($r['ear_tag']) ?></td>
                                <td><?= pigStatusBadge($r['status']) ?></td>
                                <td class="row-actions">
                                    <a href="pigs.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="pigs.php" data-confirm="Una uhakika unataka kufuta rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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