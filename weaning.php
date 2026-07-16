<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo = getDB();
$flash = ''; $flashType = 'success';

$pigletsList = $pdo->query("SELECT p.id, CONCAT('PL-',LPAD(p.id,3,'0'), ' (', COALESCE(pg.breed,'?'), ' - ', COALESCE(p.gender,'?'), ')') AS label FROM piglets p LEFT JOIN pigs pg ON pg.id=p.mother_id WHERE p.status='Alive' ORDER BY p.id")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id = (int)($_POST['id']??0);
        $pigletId   = (int)($_POST['piglet_id']??0);
        $birthDate  = $_POST['birth_date']??null;
        $weanDate   = $_POST['weaning_date']??null;
        $weanWeight = (float)($_POST['weaning_weight']??0);
        $transferTo = trim($_POST['transferred_to']??'');

        // Calculate age at weaning in days
        $ageDays = ($birthDate && $weanDate) ? (int)floor((strtotime($weanDate)-strtotime($birthDate))/86400) : null;

        $params = [$pigletId, $birthDate, $weanDate, $ageDays, $weanWeight, $transferTo];

        if ($id>0) {
            $stmt = $pdo->prepare("UPDATE weaning SET piglet_id=?,birth_date=?,weaning_date=?,age_at_weaning=?,weaning_weight=?,transferred_to=? WHERE id=?");
            $stmt->execute([...$params,$id]);
            // Update piglet status
            $pdo->prepare("UPDATE piglets SET status='Weaned' WHERE id=?")->execute([$pigletId]);
            $flash='Rekodi ya kuacha kunyonya imesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO weaning (piglet_id,birth_date,weaning_date,age_at_weaning,weaning_weight,transferred_to) VALUES (?,?,?,?,?,?)");
            $stmt->execute($params);
            $pdo->prepare("UPDATE piglets SET status='Weaned' WHERE id=?")->execute([$pigletId]);
            $flash='Rekodi mpya imeongezwa. Hali ya kitoto imebadilishwa kuwa Weaned.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM weaning WHERE id=?")->execute([(int)$_POST['id']]); $flash='Imefutwa.'; }
}

$editRow=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM weaning WHERE id=?"); $s->execute([(int)$_GET['edit']]); $editRow=$s->fetch(); }

$rows=$pdo->query("SELECT w.*, CONCAT('PL-',LPAD(w.piglet_id,3,'0')) AS pl_tag FROM weaning w ORDER BY w.weaning_date DESC")->fetchAll();
$avgAge = count($rows) ? array_sum(array_column($rows,'age_at_weaning'))/count($rows) : 0;
$avgWt  = count($rows) ? array_sum(array_column($rows,'weaning_weight'))/count($rows) : 0;
?>
<?php $pageTitle = 'Weaning Register';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='weaning.php'; require __DIR__.'/includes/nav.php'; ?>

<!-- Mobile Responsive CSS -->
<style>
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
    
    .c-purple { background: #6a1b9a; }
    .c-gold { background: #f57f17; }
    .c-green { background: #2e7d32; }
    
    /* Table wrapper for horizontal scroll */
    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 1rem;
    }
    
    .table-responsive-wrapper table {
        width: 100%;
        min-width: 800px;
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
        
        #age_display {
            width: 100%;
        }
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 650px;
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

<div class="page-title">Weaning Register</div>

<div class="kpi-grid">
    <div class="kpi-card c-purple">
        <div class="kpi-icon">&#128021;</div>
        <div>
            <div class="kpi-value"><?= count($rows) ?></div>
            <div class="kpi-label">Walioachiwa Kunyonya</div>
        </div>
    </div>
    <div class="kpi-card c-gold">
        <div class="kpi-icon">&#128197;</div>
        <div>
            <div class="kpi-value"><?= round($avgAge) ?> siku</div>
            <div class="kpi-label">Wastani wa Umri</div>
        </div>
    </div>
    <div class="kpi-card c-green">
        <div class="kpi-icon">&#9893;</div>
        <div>
            <div class="kpi-value"><?= number_format($avgWt,1) ?> kg</div>
            <div class="kpi-label">Wastani wa Uzito</div>
        </div>
    </div>
</div>

<?php if ($flash): ?><div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow?'Hariri Rekodi':'Ongeza Rekodi Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="weaning.php<?= isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:'' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id']??0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Kitoto (Piglet)</label>
                    <select name="piglet_id" required>
                        <option value="">— Chagua —</option>
                        <?php foreach ($pigletsList as $p): ?>
                            <option value="<?=(int)$p['id']?>" <?=($editRow['piglet_id']??'')==$p['id']?'selected':''?>><?=h($p['label'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Tarehe ya Kuzaliwa</label>
                    <input type="date" name="birth_date" id="bd" value="<?=h($editRow['birth_date']??'')?>" onchange="calcAge()">
                </div>
                <div class="field">
                    <label>Tarehe ya Kuacha Kunyonya</label>
                    <input type="date" name="weaning_date" id="wd" value="<?=h($editRow['weaning_date']??'')?>" onchange="calcAge()">
                </div>
                <div class="field">
                    <label>Umri (Siku) — Auto</label>
                    <input type="number" name="age_display" id="age_display" readonly style="background:#f0f0f0;width:100%;" value="<?=h($editRow['age_at_weaning']??'')?>">
                </div>
                <div class="field">
                    <label>Uzito wa Kuacha (kg)</label>
                    <input type="number" step="0.01" min="0" name="weaning_weight" value="<?=h($editRow['weaning_weight']??0)?>">
                </div>
                <div class="field">
                    <label>Amehamishiwa (Pen/Location)</label>
                    <input type="text" name="transferred_to" value="<?=h($editRow['transferred_to']??'')?>" placeholder="mfano: Weaner Pen A">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?=$editRow?'Hifadhi':'Ongeza Rekodi'?></button>
                <?php if ($editRow): ?><a href="weaning.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Historia ya Kuacha Kunyonya (<?=count($rows)?>)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?><div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Kitoto</th>
                            <th>Alizaliwa</th>
                            <th>Aliachwa</th>
                            <th>Umri (Siku)</th>
                            <th>Uzito (kg)</th>
                            <th>Amehamishiwa</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?=h($r['pl_tag'])?></td>
                            <td><?=$r['birth_date']?h(date('d/m/Y',strtotime($r['birth_date']))):'-'?></td>
                            <td><?=$r['weaning_date']?h(date('d/m/Y',strtotime($r['weaning_date']))):'-'?></td>
                            <td><b><?=(int)$r['age_at_weaning']?></b></td>
                            <td><?=number_format($r['weaning_weight'],1)?> kg</td>
                            <td><?=h($r['transferred_to'])?></td>
                            <td class="row-actions">
                                <a href="weaning.php?edit=<?=(int)$r['id']?>" class="btn-action btn-edit">Hariri</a>
                                <form method="post" action="weaning.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                                    <?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>">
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

<div class="footnote mt-4">&copy; <?=date('Y')?> <?=h(FARM_NAME)?></div>

<?php require __DIR__.'/includes/layout_end.php'; ?>

<script>
function calcAge(){
    var b = document.getElementById('bd').value;
    var w = document.getElementById('wd').value;
    if(b && w){ 
        var d = Math.round((new Date(w) - new Date(b)) / 86400000); 
        document.getElementById('age_display').value = d > 0 ? d : ''; 
    }
}
</script>