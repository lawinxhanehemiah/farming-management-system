<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin', 'Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

$sows = $pdo->query("SELECT id, CONCAT('PG-', LPAD(id,3,'0'), ' (', COALESCE(breed,'?'), ')') AS label FROM pigs WHERE status IN ('Lactating','Pregnant','Dry Sow') ORDER BY id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa. Jaribu tena.';
        $flashType = 'error';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            (int)($_POST['mother_id'] ?? 0) ?: null,
            trim($_POST['father_tag'] ?? ''),
            $_POST['birth_date'] ?: null,
            (float)($_POST['birth_weight'] ?? 0),
            $_POST['gender'] ?? 'Male',
            trim($_POST['color'] ?? ''),
            $_POST['vaccination_status'] ?? 'Due',
            (float)($_POST['current_weight'] ?? 0),
            $_POST['status'] ?? 'Alive',
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE piglets SET mother_id=?,father_tag=?,birth_date=?,birth_weight=?,gender=?,color=?,vaccination_status=?,current_weight=?,status=? WHERE id=?");
            $stmt->execute([...$params, $id]);
            $flash = 'Taarifa za kitoto zimesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO piglets (mother_id,father_tag,birth_date,birth_weight,gender,color,vaccination_status,current_weight,status) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute($params);
            $flash = 'Kitoto kipya kimeongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $pdo->prepare("DELETE FROM piglets WHERE id=?")->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM piglets WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$filterStatus = $_GET['fs'] ?? '';
$sql = "SELECT p.*, CONCAT('PG-',LPAD(p.mother_id,3,'0')) AS mom_tag FROM piglets p";
$params = [];
if ($filterStatus !== '') { $sql .= " WHERE p.status=?"; $params[] = $filterStatus; }
$sql .= " ORDER BY p.id DESC";
$rows = $pdo->prepare($sql);
$rows->execute($params);
$rows = $rows->fetchAll();

$counts = ['Alive'=>0,'Weaned'=>0,'Sold'=>0,'Dead'=>0];
foreach ($rows as $r) { if (isset($counts[$r['status']])) $counts[$r['status']]++; }
?>
<?php $activePage = 'piglets.php'; $pageTitle = 'Piglet Register';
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
    
    /* Status badges in page sub - responsive */
    .status-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 4px;
    }
    
    .status-badges .badge {
        font-size: 12px;
        padding: 4px 10px;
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
            min-width: 700px;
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
        
        .status-badges .badge {
            font-size: 10px;
            padding: 3px 8px;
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

<div class="page-title">Piglet Register</div>
<p class="page-sub mb-0">
    <span class="status-badges">
        <span class="badge badge-green">Hai: <?= $counts['Alive'] ?></span>
        <span class="badge badge-gold">Waliisha kunyonya: <?= $counts['Weaned'] ?></span>
        <span class="badge badge-grey">Waliouzwa: <?= $counts['Sold'] ?></span>
        <span class="badge badge-red">Waliokufa: <?= $counts['Dead'] ?></span>
    </span>
</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Kitoto' : 'Ongeza Kitoto Kipya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="piglets.php<?= isset($_GET['edit']) ? '?edit='.(int)$_GET['edit'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Mama (Sow)</label>
                    <select name="mother_id">
                        <option value="">— Chagua —</option>
                        <?php foreach ($sows as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= ($editRow['mother_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= h($s['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Baba (Boar Tag)</label>
                    <input type="text" name="father_tag" value="<?= h($editRow['father_tag'] ?? '') ?>" placeholder="mfano: E-201">
                </div>
                <div class="field">
                    <label>Tarehe ya Kuzaliwa</label>
                    <input type="date" name="birth_date" value="<?= h($editRow['birth_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Uzito wa Kuzaliwa (kg)</label>
                    <input type="number" step="0.01" min="0" name="birth_weight" value="<?= h($editRow['birth_weight'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Jinsia</label>
                    <select name="gender">
                        <option value="Male" <?= ($editRow['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Dume</option>
                        <option value="Female" <?= ($editRow['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Jike</option>
                    </select>
                </div>
                <div class="field">
                    <label>Rangi</label>
                    <input type="text" name="color" value="<?= h($editRow['color'] ?? '') ?>" placeholder="mfano: White">
                </div>
                <div class="field">
                    <label>Chanjo</label>
                    <select name="vaccination_status">
                        <?php foreach (['Up to date','Due','Overdue'] as $v): ?>
                            <option value="<?= $v ?>" <?= ($editRow['vaccination_status'] ?? '') === $v ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Uzito wa Sasa (kg)</label>
                    <input type="number" step="0.01" min="0" name="current_weight" value="<?= h($editRow['current_weight'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Hali</label>
                    <select name="status">
                        <?php foreach (['Alive','Weaned','Sold','Dead'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($editRow['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza Kitoto' ?></button>
                <?php if ($editRow): ?><a href="piglets.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Watoto (<?= count($rows) ?>)</h6></div>
    <div class="card-body">
        <form method="get" class="filter-bar">
            <select name="fs" onchange="this.form.submit()">
                <option value="">Hali Zote</option>
                <?php foreach (['Alive','Weaned','Sold','Dead'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        
        <?php if (!$rows): ?>
            <div class="empty-state py-5">Hakuna watoto bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Mama</th>
                            <th>Tarehe</th>
                            <th>Uzito (kg)</th>
                            <th>Jinsia</th>
                            <th>Chanjo</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>PL-<?= str_pad($r['id'],3,'0',STR_PAD_LEFT) ?></td>
                                <td><?= h($r['mom_tag'] ?? '-') ?></td>
                                <td><?= $r['birth_date'] ? h(date('d/m/Y',strtotime($r['birth_date']))) : '-' ?></td>
                                <td><?= number_format($r['current_weight'],1) ?></td>
                                <td><?= h($r['gender']) ?></td>
                                <td><span class="badge <?= $r['vaccination_status']==='Up to date'?'badge-green':($r['vaccination_status']==='Due'?'badge-gold':'badge-red') ?>"><?= h($r['vaccination_status']) ?></span></td>
                                <td><span class="badge <?= $r['status']==='Alive'?'badge-green':($r['status']==='Dead'?'badge-red':'badge-grey') ?>"><?= h($r['status']) ?></span></td>
                                <td class="row-actions">
                                    <a href="piglets.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="piglets.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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