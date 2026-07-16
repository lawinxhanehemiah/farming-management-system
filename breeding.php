<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo   = getDB();
$flash = '';
$flashType = 'success';
$confirmations = ['Pending','Confirmed','Not Confirmed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            (int)$_POST['sow_id'],
            trim($_POST['boar_used'] ?? ''),
            trim($_POST['breed'] ?? ''),
            $_POST['service_date'],
            $_POST['confirmation'] ?? 'Pending',
            trim($_POST['remarks'] ?? ''),
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE breeding SET sow_id=?,boar_used=?,breed=?,service_date=?,confirmation=?,remarks=? WHERE id=?");
            $stmt->execute([...$params, $id]);
            $flash = 'Taarifa ya uzalishaji imesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO breeding (sow_id,boar_used,breed,service_date,confirmation,remarks) VALUES (?,?,?,?,?,?)");
            $stmt->execute($params);
            $flash = 'Rekodi ya uzalishaji imeongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $pdo->prepare("DELETE FROM breeding WHERE id=?")->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM breeding WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$sows = $pdo->query("SELECT id, CONCAT('PG-',LPAD(id,3,'0'),' (',breed,')') AS label FROM pigs WHERE status IN ('Pregnant','Dry Sow','Lactating') ORDER BY id")->fetchAll();
$rows = $pdo->query("SELECT b.*, CONCAT('PG-',LPAD(b.sow_id,3,'0')) AS sow_label,
                     DATEDIFF(CURDATE(), b.service_date) AS gestation_days
                     FROM breeding b ORDER BY b.service_date DESC")->fetchAll();

$dueSoon = array_filter($rows, fn($r) => $r['expected_farrowing_date'] && strtotime($r['expected_farrowing_date']) >= strtotime('today') && strtotime($r['expected_farrowing_date']) <= strtotime('+14 days'));
?>
<?php $activePage = 'breeding.php'; $pageTitle = 'Breeding Register';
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
        
        .flash.flash-error {
            font-size: 14px;
            padding: 12px;
        }
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 720px;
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
        
        .flash.flash-error {
            font-size: 12px;
            padding: 10px;
        }
        
        .flash.flash-error b {
            display: inline-block;
            margin: 2px 0;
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

<div class="page-title">Breeding Register</div>
<p class="page-sub mb-0">Kufuatilia kupandwa kwa nguruwe — tarehe ya kuzalia inajihesabu yenyewe (siku 114).</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<?php if (count($dueSoon) > 0): ?>
    <div class="flash flash-error">
        &#9888; Nguruwe <?= count($dueSoon) ?> wanatarajiwa kuzalia ndani ya siku 14!
        <?php foreach ($dueSoon as $d): ?>
            &nbsp;<b><?= h($d['sow_label']) ?></b> (<?= h(date('d/m/Y', strtotime($d['expected_farrowing_date']))) ?>)
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Rekodi' : 'Ongeza Rekodi ya Kupandwa' ?></h6></div>
    <div class="card-body">
        <form method="post" action="breeding.php<?= $editRow ? '?edit='.(int)$editRow['id'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Nguruwe Jike (Sow)</label>
                    <select name="sow_id" required>
                        <option value="">-- Chagua --</option>
                        <?php foreach ($sows as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= ($editRow['sow_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= h($s['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Nguruwe Dume (Boar Tag)</label>
                    <input type="text" name="boar_used" value="<?= h($editRow['boar_used'] ?? '') ?>" placeholder="mfano: E-201">
                </div>
                <div class="field">
                    <label>Breed</label>
                    <input type="text" name="breed" value="<?= h($editRow['breed'] ?? '') ?>" placeholder="mfano: Large White">
                </div>
                <div class="field">
                    <label>Tarehe ya Kupandwa</label>
                    <input type="date" name="service_date" value="<?= h($editRow['service_date'] ?? todayYMD()) ?>" required>
                </div>
                <div class="field">
                    <label>Uthibitisho wa Mimba</label>
                    <select name="confirmation">
                        <?php foreach ($confirmations as $c): ?>
                            <option value="<?= $c ?>" <?= ($editRow['confirmation'] ?? 'Pending') === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="remarks" value="<?= h($editRow['remarks'] ?? '') ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza Rekodi' ?></button>
                <?php if ($editRow): ?><a href="breeding.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Kupandwa (<?= count($rows) ?>)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?>
            <div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Sow</th>
                            <th>Boar</th>
                            <th>Tarehe ya Kupandwa</th>
                            <th>Kuzalia (Expected)</th>
                            <th>Siku za Ujauzito</th>
                            <th>Uthibitisho</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $daysLeft = $r['expected_farrowing_date'] ? (int)((strtotime($r['expected_farrowing_date']) - strtotime('today')) / 86400) : null;
                        ?>
                            <tr>
                                <td><?= h($r['sow_label']) ?></td>
                                <td><?= h($r['boar_used']) ?></td>
                                <td><?= h(date('d/m/Y', strtotime($r['service_date']))) ?></td>
                                <td>
                                    <?= $r['expected_farrowing_date'] ? h(date('d/m/Y', strtotime($r['expected_farrowing_date']))) : '-' ?>
                                    <?php if ($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 14): ?>
                                        <span class="badge badge-red">Siku <?= $daysLeft ?>!</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$r['gestation_days'] ?></td>
                                <td><span class="badge <?= $r['confirmation']==='Confirmed' ? 'badge-green' : ($r['confirmation']==='Not Confirmed' ? 'badge-red' : 'badge-gold') ?>"><?= h($r['confirmation']) ?></span></td>
                                <td class="row-actions">
                                    <a href="breeding.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="breeding.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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