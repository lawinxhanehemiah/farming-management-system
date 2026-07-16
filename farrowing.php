<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo   = getDB();
$flash = '';
$flashType = 'success';
$tab = $_GET['tab'] ?? 'farrowing';

/* ============ FARROWING CRUD ============ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_farrow') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            (int)$_POST['sow_id'],
            trim($_POST['breed'] ?? ''),
            $_POST['farrowing_date'],
            (int)$_POST['live_born'],
            (int)$_POST['stillborn'],
            (int)$_POST['mummified'],
            (int)$_POST['weak_piglets'],
            (float)$_POST['avg_birth_weight'],
            (int)$_POST['fostered'],
            (int)$_POST['deaths'],
            $_POST['weaning_date'] ?: null,
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE farrowing SET sow_id=?,breed=?,farrowing_date=?,live_born=?,stillborn=?,mummified=?,weak_piglets=?,avg_birth_weight=?,fostered=?,deaths=?,weaning_date=? WHERE id=?");
            $stmt->execute([...$params, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO farrowing (sow_id,breed,farrowing_date,live_born,stillborn,mummified,weak_piglets,avg_birth_weight,fostered,deaths,weaning_date) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute($params);
        }
        $flash = 'Rekodi ya kuzalia imehifadhiwa.';
        $tab   = 'farrowing';
    }
}

/* ============ PIGLET CRUD ============ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_piglet') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            $_POST['mother_id'] ? (int)$_POST['mother_id'] : null,
            trim($_POST['father_tag'] ?? ''),
            $_POST['birth_date'] ?: null,
            (float)$_POST['birth_weight'],
            $_POST['gender'],
            trim($_POST['color'] ?? ''),
            $_POST['vaccination_status'],
            (float)$_POST['current_weight'],
            $_POST['status'],
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE piglets SET mother_id=?,father_tag=?,birth_date=?,birth_weight=?,gender=?,color=?,vaccination_status=?,current_weight=?,status=? WHERE id=?");
            $stmt->execute([...$params, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO piglets (mother_id,father_tag,birth_date,birth_weight,gender,color,vaccination_status,current_weight,status) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute($params);
        }
        $flash = 'Rekodi ya mwananguruwe imehifadhiwa.';
        $tab   = 'piglets';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action']??'', ['delete_farrow','delete_piglet'])) {
    if (csrf_verify()) {
        $tbl = $_POST['action'] === 'delete_farrow' ? 'farrowing' : 'piglets';
        $pdo->prepare("DELETE FROM $tbl WHERE id=?")->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
        $tab   = $_POST['action'] === 'delete_farrow' ? 'farrowing' : 'piglets';
    }
}

$editFarrow = null;
$editPiglet = null;
if (isset($_GET['edit_farrow'])) {
    $stmt = $pdo->prepare("SELECT * FROM farrowing WHERE id=?");
    $stmt->execute([(int)$_GET['edit_farrow']]);
    $editFarrow = $stmt->fetch();
    $tab = 'farrowing';
}
if (isset($_GET['edit_piglet'])) {
    $stmt = $pdo->prepare("SELECT * FROM piglets WHERE id=?");
    $stmt->execute([(int)$_GET['edit_piglet']]);
    $editPiglet = $stmt->fetch();
    $tab = 'piglets';
}

$sows       = $pdo->query("SELECT id, CONCAT('PG-',LPAD(id,3,'0'),' (',breed,')') AS label FROM pigs ORDER BY id")->fetchAll();
$farrowRows = $pdo->query("SELECT f.*, CONCAT('PG-',LPAD(f.sow_id,3,'0')) AS sow_label,
                            (f.live_born+f.stillborn+f.mummified) AS total_born
                            FROM farrowing f ORDER BY f.farrowing_date DESC")->fetchAll();
$pigletRows = $pdo->query("SELECT p.*, CONCAT('PG-',LPAD(IFNULL(p.mother_id,0),3,'0')) AS mother_label
                            FROM piglets p ORDER BY p.birth_date DESC")->fetchAll();
$alivePiglets = array_sum(array_map(fn($p) => $p['status'] === 'Alive' ? 1 : 0, $pigletRows));
?>
<?php $activePage = 'farrowing.php'; $pageTitle = 'Farrowing Register';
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
    
    .table-responsive-wrapper.piglets-table table {
        min-width: 750px;
    }
    
    /* Tab buttons responsive */
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }
    
    .filter-bar .btn {
        flex: 1;
        min-width: 120px;
        text-align: center;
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
        
        .filter-bar .btn {
            flex: 1 1 100%;
        }
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 720px;
            font-size: 11px;
        }
        
        .table-responsive-wrapper.piglets-table table {
            min-width: 650px;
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
            font-size: 14px;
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

<div class="page-title">Farrowing &amp; Piglet Register</div>
<p class="page-sub mb-0">Watoto wa nguruwe hai sasa hivi: <b><?= $alivePiglets ?></b></p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<!-- Tab nav -->
<div class="filter-bar">
    <a href="farrowing.php?tab=farrowing" class="btn <?= $tab==='farrowing' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Farrowing Register</a>
    <a href="farrowing.php?tab=piglets" class="btn <?= $tab==='piglets' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Piglet Register</a>
</div>

<?php if ($tab === 'farrowing'): ?>
<!-- ====== FARROWING ====== -->
<div class="card">
    <div class="card-header"><h6><?= $editFarrow ? 'Hariri Kuzalia' : 'Rekodi ya Kuzalia Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="farrowing.php?tab=farrowing<?= $editFarrow ? '&edit_farrow='.(int)$editFarrow['id'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_farrow">
            <input type="hidden" name="id" value="<?= (int)($editFarrow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Nguruwe Jike (Sow)</label>
                    <select name="sow_id" required>
                        <option value="">-- Chagua --</option>
                        <?php foreach ($sows as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= ($editFarrow['sow_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= h($s['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Breed</label><input type="text" name="breed" value="<?= h($editFarrow['breed'] ?? '') ?>"></div>
                <div class="field"><label>Tarehe ya Kuzalia</label><input type="date" name="farrowing_date" value="<?= h($editFarrow['farrowing_date'] ?? todayYMD()) ?>" required></div>
                <div class="field"><label>Waliozaliwa Hai</label><input type="number" min="0" name="live_born" value="<?= (int)($editFarrow['live_born'] ?? 0) ?>"></div>
                <div class="field"><label>Waliozaliwa Wafi</label><input type="number" min="0" name="stillborn" value="<?= (int)($editFarrow['stillborn'] ?? 0) ?>"></div>
                <div class="field"><label>Waliomumifikwa</label><input type="number" min="0" name="mummified" value="<?= (int)($editFarrow['mummified'] ?? 0) ?>"></div>
                <div class="field"><label>Waliodhaifu</label><input type="number" min="0" name="weak_piglets" value="<?= (int)($editFarrow['weak_piglets'] ?? 0) ?>"></div>
                <div class="field"><label>Uzito wa Kuzaliwa (kg avg)</label><input type="number" step="0.01" min="0" name="avg_birth_weight" value="<?= (float)($editFarrow['avg_birth_weight'] ?? 0) ?>"></div>
                <div class="field"><label>Waliohamishiwa (Fostered)</label><input type="number" min="0" name="fostered" value="<?= (int)($editFarrow['fostered'] ?? 0) ?>"></div>
                <div class="field"><label>Vifo</label><input type="number" min="0" name="deaths" value="<?= (int)($editFarrow['deaths'] ?? 0) ?>"></div>
                <div class="field"><label>Tarehe ya Kuachishwa</label><input type="date" name="weaning_date" value="<?= h($editFarrow['weaning_date'] ?? '') ?>"></div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editFarrow ? 'Hifadhi' : 'Ongeza Rekodi' ?></button>
                <?php if ($editFarrow): ?><a href="farrowing.php?tab=farrowing" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Kuzalia Kuliofanyika (<?= count($farrowRows) ?>)</h6></div>
    <div class="card-body">
        <?php if (!$farrowRows): ?><div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Sow</th>
                            <th>Tarehe</th>
                            <th>Jumla Born</th>
                            <th>Hai</th>
                            <th>Wafi</th>
                            <th>Vifo</th>
                            <th>Kuachishwa</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($farrowRows as $r): ?>
                            <tr>
                                <td><?= h($r['sow_label']) ?></td>
                                <td><?= h(date('d/m/Y', strtotime($r['farrowing_date']))) ?></td>
                                <td><b><?= (int)$r['total_born'] ?></b></td>
                                <td><span class="badge badge-green"><?= (int)$r['live_born'] ?></span></td>
                                <td><?= (int)$r['stillborn'] ?></td>
                                <td><?= (int)$r['deaths'] ?></td>
                                <td><?= $r['weaning_date'] ? h(date('d/m/Y', strtotime($r['weaning_date']))) : '-' ?></td>
                                <td class="row-actions">
                                    <a href="farrowing.php?tab=farrowing&edit_farrow=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="farrowing.php?tab=farrowing" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="delete_farrow"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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

<?php else: ?>
<!-- ====== PIGLETS ====== -->
<div class="card">
    <div class="card-header"><h6><?= $editPiglet ? 'Hariri Mwananguruwe' : 'Ongeza Mwananguruwe' ?></h6></div>
    <div class="card-body">
        <form method="post" action="farrowing.php?tab=piglets<?= $editPiglet ? '&edit_piglet='.(int)$editPiglet['id'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_piglet">
            <input type="hidden" name="id" value="<?= (int)($editPiglet['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Mama (Mother Sow)</label>
                    <select name="mother_id">
                        <option value="">-- Sio lazima --</option>
                        <?php foreach ($sows as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= ($editPiglet['mother_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= h($s['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Baba Tag (Boar)</label><input type="text" name="father_tag" value="<?= h($editPiglet['father_tag'] ?? '') ?>"></div>
                <div class="field"><label>Tarehe ya Kuzaliwa</label><input type="date" name="birth_date" value="<?= h($editPiglet['birth_date'] ?? todayYMD()) ?>"></div>
                <div class="field"><label>Uzito wa Kuzaliwa (kg)</label><input type="number" step="0.01" min="0" name="birth_weight" value="<?= (float)($editPiglet['birth_weight'] ?? 0) ?>"></div>
                <div class="field">
                    <label>Jinsia</label>
                    <select name="gender">
                        <option value="Male" <?= ($editPiglet['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($editPiglet['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="field"><label>Rangi</label><input type="text" name="color" value="<?= h($editPiglet['color'] ?? '') ?>"></div>
                <div class="field">
                    <label>Hali ya Chanjo</label>
                    <select name="vaccination_status">
                        <?php foreach (['Due','Up to date','Overdue'] as $v): ?>
                            <option value="<?= $v ?>" <?= ($editPiglet['vaccination_status'] ?? 'Due') === $v ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Uzito wa Sasa (kg)</label><input type="number" step="0.01" min="0" name="current_weight" value="<?= (float)($editPiglet['current_weight'] ?? 0) ?>"></div>
                <div class="field">
                    <label>Hali</label>
                    <select name="status">
                        <?php foreach (['Alive','Weaned','Sold','Dead'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($editPiglet['status'] ?? 'Alive') === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editPiglet ? 'Hifadhi' : 'Ongeza Mwananguruwe' ?></button>
                <?php if ($editPiglet): ?><a href="farrowing.php?tab=piglets" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Watoto wa Nguruwe (<?= count($pigletRows) ?>) &mdash; Hai: <?= $alivePiglets ?></h6></div>
    <div class="card-body">
        <?php if (!$pigletRows): ?><div class="empty-state py-5">Hakuna mwananguruwe bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper piglets-table">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Mama</th>
                            <th>Tarehe</th>
                            <th>Jinsia</th>
                            <th>Uzito Born</th>
                            <th>Uzito Sasa</th>
                            <th>Chanjo</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pigletRows as $r): ?>
                            <tr>
                                <td><?= h($r['mother_label']) ?></td>
                                <td><?= $r['birth_date'] ? h(date('d/m/Y', strtotime($r['birth_date']))) : '-' ?></td>
                                <td><?= h($r['gender']) ?></td>
                                <td><?= number_format($r['birth_weight'], 2) ?> kg</td>
                                <td><?= number_format($r['current_weight'], 2) ?> kg</td>
                                <td><span class="badge <?= $r['vaccination_status']==='Up to date'?'badge-green':($r['vaccination_status']==='Overdue'?'badge-red':'badge-gold') ?>"><?= h($r['vaccination_status']) ?></span></td>
                                <td><span class="badge <?= $r['status']==='Alive'?'badge-green':($r['status']==='Dead'?'badge-red':'badge-grey') ?>"><?= h($r['status']) ?></span></td>
                                <td class="row-actions">
                                    <a href="farrowing.php?tab=piglets&edit_piglet=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="farrowing.php?tab=piglets" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="delete_piglet"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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
<?php endif; ?>

<div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?></div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>