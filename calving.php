<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

$cows = $pdo->query("SELECT id, CONCAT('CT-', LPAD(id,3,'0'), ' (', COALESCE(breed,'?'), ' - ', COALESCE(tag_number,'?'), ')') AS label FROM cattle WHERE category='Cow' ORDER BY id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            (int)$_POST['cow_id'],
            $_POST['expected_calving_date'] ?: null,
            $_POST['actual_calving_date'] ?: null,
            $_POST['calf_gender'] ?? 'Unknown',
            (float)($_POST['birth_weight'] ?? 0),
            $_POST['alive'] ?? 'Alive',
            trim($_POST['complications'] ?? ''),
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE calving SET cow_id=?,expected_calving_date=?,actual_calving_date=?,calf_gender=?,birth_weight=?,alive=?,complications=? WHERE id=?");
            $stmt->execute([...$params, $id]);
            $flash = 'Rekodi ya kuzaa imesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO calving (cow_id,expected_calving_date,actual_calving_date,calf_gender,birth_weight,alive,complications) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute($params);
            $flash = 'Rekodi mpya ya kuzaa imeongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM calving WHERE id=?")->execute([(int)$_POST['id']]); $flash = 'Imefutwa.'; }
}

$editRow = null;
if (isset($_GET['edit'])) { $stmt = $pdo->prepare("SELECT * FROM calving WHERE id=?"); $stmt->execute([(int)$_GET['edit']]); $editRow = $stmt->fetch(); }

$rows = $pdo->query("SELECT cv.*, c.tag_number, c.breed FROM calving cv LEFT JOIN cattle c ON c.id=cv.cow_id ORDER BY cv.expected_calving_date ASC")->fetchAll();
$upcoming = array_filter($rows, fn($r) => !$r['actual_calving_date'] && $r['expected_calving_date'] && strtotime($r['expected_calving_date']) <= strtotime('+14 days'));
?>
<?php $activePage = 'calving.php'; $pageTitle = 'Calving Register';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>

<!-- Custom CSS for mobile responsiveness -->
<style>
    /* Mobile responsive table */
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
            min-width: 720px;
            font-size: 12px;
        }
        
        .table-responsive-wrapper td,
        .table-responsive-wrapper th {
            padding: 6px 4px;
            white-space: nowrap;
        }
        
        .btn-action {
            font-size: 11px;
            padding: 2px 6px;
        }
        
        .row-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 3px;
        }
        
        .row-actions form {
            display: inline-block;
            margin: 0;
        }
        
        .badge {
            font-size: 10px;
            padding: 2px 6px;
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

<div class="page-title">Calving Register</div>
<p class="page-sub mb-0">Kuzaa kunakotarajiwa na kilichotokea.</p>

<?php if (count($upcoming) > 0): ?>
    <div class="flash flash-error">&#9888; Ng'ombe <?= count($upcoming) ?> wanatarajiwa kuzaa ndani ya siku 14!</div>
<?php endif; ?>
<?php if ($flash): ?><div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Rekodi' : 'Ongeza Rekodi Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="calving.php<?= isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:'' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Ng'ombe (Cow)</label>
                    <select name="cow_id" required>
                        <option value="">— Chagua —</option>
                        <?php foreach ($cows as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($editRow['cow_id'] ?? '') == $c['id'] ? 'selected':'' ?>><?= h($c['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Tarehe Inayotarajiwa</label>
                    <input type="date" name="expected_calving_date" value="<?= h($editRow['expected_calving_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Tarehe Halisi (Baada ya Kuzaa)</label>
                    <input type="date" name="actual_calving_date" value="<?= h($editRow['actual_calving_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Jinsia ya Ndama</label>
                    <select name="calf_gender">
                        <?php foreach (['Unknown','Male','Female'] as $g): ?>
                            <option value="<?= $g ?>" <?= ($editRow['calf_gender'] ?? 'Unknown') === $g ? 'selected':'' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Uzito wa Kuzaliwa (kg)</label>
                    <input type="number" step="0.01" min="0" name="birth_weight" value="<?= h($editRow['birth_weight'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Hali ya Ndama</label>
                    <select name="alive">
                        <option value="Alive" <?= ($editRow['alive'] ?? '') === 'Alive' ? 'selected':'' ?>>Hai</option>
                        <option value="Dead" <?= ($editRow['alive'] ?? '') === 'Dead' ? 'selected':'' ?>>Amekufa</option>
                    </select>
                </div>
                <div class="field">
                    <label>Matatizo (Complications)</label>
                    <input type="text" name="complications" value="<?= h($editRow['complications'] ?? '') ?>" placeholder="mfano: Hakuna">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi':'Ongeza Rekodi' ?></button>
                <?php if ($editRow): ?><a href="calving.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Kuzaa (<?= count($rows) ?>)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?>
            <div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Ng'ombe</th>
                            <th>Inayotarajiwa</th>
                            <th>Halisi</th>
                            <th>Jinsia</th>
                            <th>Uzito</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $isPending = !$r['actual_calving_date'] && $r['expected_calving_date'] && strtotime($r['expected_calving_date']) <= strtotime('+14 days');
                        ?>
                            <tr style="<?= $isPending?'background:#FFF6E0':'' ?>">
                                <td>CT-<?= str_pad($r['cow_id'],3,'0',STR_PAD_LEFT) ?> <?= h($r['tag_number']??'') ?></td>
                                <td><?= $r['expected_calving_date'] ? h(date('d/m/Y',strtotime($r['expected_calving_date']))) : '-' ?></td>
                                <td><?= $r['actual_calving_date'] ? h(date('d/m/Y',strtotime($r['actual_calving_date']))) : '<span class="badge badge-gold">Inasubiriwa</span>' ?></td>
                                <td><?= h($r['calf_gender']) ?></td>
                                <td><?= number_format($r['birth_weight'],1) ?> kg</td>
                                <td><span class="badge <?= $r['alive']==='Alive'?'badge-green':'badge-red' ?>"><?= $r['alive']==='Alive'?'Hai':'Amekufa' ?></span></td>
                                <td class="row-actions">
                                    <a href="calving.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="calving.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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