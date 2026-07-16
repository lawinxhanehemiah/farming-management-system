<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

$cows = $pdo->query("SELECT id, CONCAT('CT-', LPAD(id,3,'0'), ' (', COALESCE(breed,'?'), ')') AS label FROM cattle WHERE category='Cow' ORDER BY id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            (int)$_POST['cattle_id'],
            $_POST['prod_date'] ?: date('Y-m-d'),
            (float)($_POST['morning_litres'] ?? 0),
            (float)($_POST['evening_litres'] ?? 0),
            (float)($_POST['sold_litres'] ?? 0),
            (float)($_POST['consumed_litres'] ?? 0),
            (float)($_POST['price_per_litre'] ?? 0),
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE milk_production SET cattle_id=?,prod_date=?,morning_litres=?,evening_litres=?,sold_litres=?,consumed_litres=?,price_per_litre=? WHERE id=?");
            $stmt->execute([...$params, $id]);
            $flash = 'Rekodi ya maziwa imesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO milk_production (cattle_id,prod_date,morning_litres,evening_litres,sold_litres,consumed_litres,price_per_litre) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute($params);
            $flash = 'Rekodi mpya ya maziwa imeongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM milk_production WHERE id=?")->execute([(int)$_POST['id']]); $flash = 'Imefutwa.'; }
}

$editRow = null;
if (isset($_GET['edit'])) { $stmt = $pdo->prepare("SELECT * FROM milk_production WHERE id=?"); $stmt->execute([(int)$_GET['edit']]); $editRow = $stmt->fetch(); }

$rows = $pdo->query("SELECT m.*, c.tag_number, c.breed FROM milk_production m LEFT JOIN cattle c ON c.id=m.cattle_id ORDER BY m.prod_date DESC, m.id DESC LIMIT 100")->fetchAll();

$monthLitres = (float)$pdo->query("SELECT COALESCE(SUM(morning_litres+evening_litres),0) FROM milk_production WHERE MONTH(prod_date)=MONTH(CURDATE()) AND YEAR(prod_date)=YEAR(CURDATE())")->fetchColumn();
$monthIncome = (float)$pdo->query("SELECT COALESCE(SUM(sold_litres*price_per_litre),0) FROM milk_production WHERE MONTH(prod_date)=MONTH(CURDATE()) AND YEAR(prod_date)=YEAR(CURDATE())")->fetchColumn();
?>
<?php $activePage = 'milk.php'; $pageTitle = 'Milk Production';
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
        min-width: 950px;
        margin-bottom: 0;
    }
    
    /* KPI Cards responsive */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .kpi-card {
        padding: 15px;
        border-radius: 10px;
        color: white;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .kpi-icon {
        font-size: 28px;
    }
    
    .kpi-value {
        font-size: 22px;
        font-weight: 700;
    }
    
    .kpi-label {
        font-size: 12px;
        opacity: 0.9;
    }
    
    .c-navy { background: #1a237e; }
    .c-green { background: #2e7d32; }
    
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
        
        .kpi-grid {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .kpi-card {
            padding: 12px;
        }
        
        .kpi-value {
            font-size: 18px;
        }
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 800px;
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
        
        .kpi-grid {
            grid-template-columns: 1fr;
        }
        
        .kpi-card {
            padding: 10px;
        }
        
        .kpi-value {
            font-size: 16px;
        }
        
        .kpi-icon {
            font-size: 22px;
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

<div class="page-title">Milk Production Register</div>

<div class="kpi-grid">
    <div class="kpi-card c-navy">
        <div class="kpi-icon">&#129371;</div>
        <div>
            <div class="kpi-value"><?= number_format($monthLitres,1) ?> L</div>
            <div class="kpi-label">Maziwa Mwezi Huu</div>
        </div>
    </div>
    <div class="kpi-card c-green">
        <div class="kpi-icon">&#128200;</div>
        <div>
            <div class="kpi-value"><?= money($monthIncome) ?></div>
            <div class="kpi-label">Mapato ya Maziwa</div>
        </div>
    </div>
</div>

<?php if ($flash): ?><div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Rekodi' : 'Ingiza Maziwa ya Leo' ?></h6></div>
    <div class="card-body">
        <form method="post" action="milk.php<?= isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:'' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Ng'ombe</label>
                    <select name="cattle_id" required>
                        <option value="">— Chagua —</option>
                        <?php foreach ($cows as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($editRow['cattle_id'] ?? '') == $c['id'] ? 'selected':'' ?>><?= h($c['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Tarehe</label>
                    <input type="date" name="prod_date" value="<?= h($editRow['prod_date'] ?? todayYMD()) ?>" required>
                </div>
                <div class="field">
                    <label>Asubuhi (Litres)</label>
                    <input type="number" step="0.01" min="0" name="morning_litres" value="<?= h($editRow['morning_litres'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Jioni (Litres)</label>
                    <input type="number" step="0.01" min="0" name="evening_litres" value="<?= h($editRow['evening_litres'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Yaliyouzwa (Litres)</label>
                    <input type="number" step="0.01" min="0" name="sold_litres" value="<?= h($editRow['sold_litres'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Yaliyotumiwa Nyumbani</label>
                    <input type="number" step="0.01" min="0" name="consumed_litres" value="<?= h($editRow['consumed_litres'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Bei kwa Litre (TZS)</label>
                    <input type="number" step="0.01" min="0" name="price_per_litre" value="<?= h($editRow['price_per_litre'] ?? 1600) ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi':'Hifadhi Rekodi' ?></button>
                <?php if ($editRow): ?><a href="milk.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Historia ya Maziwa (Latest 100)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?>
            <div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Ng'ombe</th>
                            <th>Asubuhi</th>
                            <th>Jioni</th>
                            <th>Jumla</th>
                            <th>Yaliyouzwa</th>
                            <th>Bei</th>
                            <th>Mapato</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $total = $r['morning_litres'] + $r['evening_litres'];
                            $income = $r['sold_litres'] * $r['price_per_litre'];
                        ?>
                            <tr>
                                <td><?= h(date('d/m/Y',strtotime($r['prod_date']))) ?></td>
                                <td>CT-<?= str_pad($r['cattle_id'],3,'0',STR_PAD_LEFT) ?></td>
                                <td><?= number_format($r['morning_litres'],1) ?> L</td>
                                <td><?= number_format($r['evening_litres'],1) ?> L</td>
                                <td><b><?= number_format($total,1) ?> L</b></td>
                                <td><?= number_format($r['sold_litres'],1) ?> L</td>
                                <td><?= number_format($r['price_per_litre']) ?>/L</td>
                                <td><b><?= number_format($income) ?></b></td>
                                <td class="row-actions">
                                    <a href="milk.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="milk.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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