<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo = getDB();
$flash = ''; $flashType = 'success';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id = (int)($_POST['id']??0);
        $params = [
            $_POST['animal_type']??'Pig',
            (int)$_POST['animal_id'],
            $_POST['weigh_date']??date('Y-m-d'),
            (float)($_POST['weight_kg']??0),
            (float)($_POST['feed_used_kg']??0),
            trim($_POST['notes']??''),
        ];
        if ($id>0) {
            $stmt=$pdo->prepare("UPDATE growth SET animal_type=?,animal_id=?,weigh_date=?,weight_kg=?,feed_used_kg=?,notes=? WHERE id=?");
            $stmt->execute([...$params,$id]);
            $flash='Rekodi ya ukuaji imesasishwa.';
        } else {
            $stmt=$pdo->prepare("INSERT INTO growth (animal_type,animal_id,weigh_date,weight_kg,feed_used_kg,notes) VALUES (?,?,?,?,?,?)");
            $stmt->execute($params);
            $flash='Rekodi mpya ya uzito imeongezwa.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM growth WHERE id=?")->execute([(int)$_POST['id']]); $flash='Imefutwa.'; }
}

$editRow=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM growth WHERE id=?"); $s->execute([(int)$_GET['edit']]); $editRow=$s->fetch(); }

$filterType = $_GET['ft']??'';
$sql = "SELECT g.* FROM growth g";
$params=[];
if ($filterType) { $sql.=" WHERE g.animal_type=?"; $params[]=$filterType; }
$sql.=" ORDER BY g.animal_id, g.weigh_date ASC";
$stmt=$pdo->prepare($sql); $stmt->execute($params);
$rawRows=$stmt->fetchAll();

// Compute ADG and FCR between consecutive records per animal
$byAnimal=[]; foreach ($rawRows as $r) { $byAnimal[$r['animal_id']][]=$r; }
$rows=[];
foreach ($byAnimal as $animalId=>$recs) {
    foreach ($recs as $i=>$r) {
        $adg=$fcr=null;
        if ($i>0) {
            $prev=$recs[$i-1];
            $days=max(1,(strtotime($r['weigh_date'])-strtotime($prev['weigh_date']))/86400);
            $gain=$r['weight_kg']-$prev['weight_kg'];
            $adg=$gain/$days;
            if ($gain>0 && $r['feed_used_kg']>0) $fcr=$r['feed_used_kg']/$gain;
        }
        $rows[]=array_merge($r,['adg'=>$adg,'fcr'=>$fcr]);
    }
}
$rows=array_reverse($rows);
?>
<?php $pageTitle = 'Growth Register';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='growth.php'; require __DIR__.'/includes/nav.php'; ?>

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
            min-width: 780px;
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

<div class="page-title">Growth Register</div>
<p class="page-sub mb-0">Uzito wa kila mwezi, ADG (Average Daily Gain) na FCR (Feed Conversion Ratio) — vinakokotolewa kiotomatiki.</p>

<?php if ($flash): ?><div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow?'Hariri Rekodi':'Ingiza Uzito Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="growth.php<?= isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:'' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id']??0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Aina ya Mnyama</label>
                    <select name="animal_type" id="animalType">
                        <option value="Pig"    <?=($editRow['animal_type']??$filterType)==='Pig'   ?'selected':''?>>Nguruwe</option>
                        <option value="Cattle" <?=($editRow['animal_type']??$filterType)==='Cattle'?'selected':''?>>Ng'ombe</option>
                    </select>
                </div>
                <div class="field">
                    <label>Namba ya Mnyama (ID)</label>
                    <input type="number" name="animal_id" min="1" value="<?=h($editRow['animal_id']??'')?>" placeholder="mfano: 1" required>
                </div>
                <div class="field">
                    <label>Tarehe ya Kupima</label>
                    <input type="date" name="weigh_date" value="<?=h($editRow['weigh_date']??todayYMD())?>" required>
                </div>
                <div class="field">
                    <label>Uzito (kg)</label>
                    <input type="number" step="0.01" min="0" name="weight_kg" value="<?=h($editRow['weight_kg']??0)?>" required>
                </div>
                <div class="field">
                    <label>Chakula Kilichotumika (kg)</label>
                    <input type="number" step="0.01" min="0" name="feed_used_kg" value="<?=h($editRow['feed_used_kg']??0)?>">
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="notes" value="<?=h($editRow['notes']??'')?>" placeholder="mfano: Uzito wa kawaida">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="action" value="save" class="btn btn-primary btn-sm"><?=$editRow?'Hifadhi':'Ongeza Uzito'?></button>
                <?php if ($editRow): ?><a href="growth.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Historia ya Ukuaji (<?=count($rows)?>)</h6></div>
    <div class="card-body">
        <form method="get" class="filter-bar">
            <select name="ft" onchange="this.form.submit()">
                <option value="">Aina Zote</option>
                <option value="Pig"    <?=$filterType==='Pig'   ?'selected':''?>>Nguruwe</option>
                <option value="Cattle" <?=$filterType==='Cattle'?'selected':''?>>Ng'ombe</option>
            </select>
        </form>
        
        <?php if (!$rows): ?><div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Aina</th>
                            <th>ID</th>
                            <th>Tarehe</th>
                            <th>Uzito (kg)</th>
                            <th>ADG (kg/day)</th>
                            <th>Chakula (kg)</th>
                            <th>FCR</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><span class="badge <?=$r['animal_type']==='Pig'?'badge-purple':'badge-blue'?>"><?=h($r['animal_type'])?></span></td>
                            <td><?=$r['animal_type']==='Pig'?'PG':'CT'?>-<?=str_pad($r['animal_id'],3,'0',STR_PAD_LEFT)?></td>
                            <td><?=h(date('d/m/Y',strtotime($r['weigh_date'])))?></td>
                            <td><b><?=number_format($r['weight_kg'],1)?></b> kg</td>
                            <td><?=$r['adg']!==null?'<b>'.number_format($r['adg'],3).'</b>':'-'?></td>
                            <td><?=$r['feed_used_kg']>0?number_format($r['feed_used_kg'],1):'-'?></td>
                            <td><?=$r['fcr']!==null?number_format($r['fcr'],2):'-'?></td>
                            <td class="row-actions">
                                <a href="growth.php?edit=<?=(int)$r['id']?>" class="btn-action btn-edit">Hariri</a>
                                <form method="post" action="growth.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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