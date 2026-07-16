<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo=getDB(); $flash=''; $flashType='success';
$groups=['Cattle','Calves','Pigs','Piglets','Mixed'];
$feedTypes=['Dairy Meal','Pig Grower Meal','Pig Finisher Meal','Sow & Weaner Meal','Maize Bran','Hay/Forage','Mineral Supplement'];

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id=(int)($_POST['id']??0);
        $params=[$_POST['cons_date']??date('Y-m-d'),$_POST['animal_group']??'Pigs',trim($_POST['feed_type']??''),(float)($_POST['quantity_kg']??0),(int)($_POST['number_of_animals']??0),trim($_POST['notes']??'')];
        if ($id>0) {
            $pdo->prepare("UPDATE feed_consumption SET cons_date=?,animal_group=?,feed_type=?,quantity_kg=?,number_of_animals=?,notes=? WHERE id=?")->execute([...$params,$id]);
            $flash='Rekodi ya chakula imesasishwa.';
        } else {
            $pdo->prepare("INSERT INTO feed_consumption (cons_date,animal_group,feed_type,quantity_kg,number_of_animals,notes) VALUES (?,?,?,?,?,?)")->execute($params);
            // Deduct from feed_stock automatically
            try {
                $pdo->prepare("UPDATE feed_stock SET remaining_kg=GREATEST(0,remaining_kg-?) WHERE feed_type=?")->execute([$params[3],$params[2]]);
            } catch (Exception $e) {}
            audit('CREATE','feed_consumption','Feed used: '.$params[3].' '.$params[2]);
            $flash='Matumizi ya chakula yameongezwa. Stock imesasishwa kiotomatiki.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM feed_consumption WHERE id=?")->execute([(int)$_POST['id']]); $flash='Imefutwa.'; }
}
$editRow=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM feed_consumption WHERE id=?"); $s->execute([(int)$_GET['edit']]); $editRow=$s->fetch(); }

$filterGroup=$_GET['fg']??'';
$sql="SELECT * FROM feed_consumption"; $params=[];
if ($filterGroup) { $sql.=" WHERE animal_group=?"; $params[]=$filterGroup; }
$sql.=" ORDER BY cons_date DESC, id DESC LIMIT 100";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();

$monthUsage=(float)$pdo->query("SELECT COALESCE(SUM(quantity_kg),0) FROM feed_consumption WHERE MONTH(cons_date)=MONTH(CURDATE()) AND YEAR(cons_date)=YEAR(CURDATE())")->fetchColumn();

// Per-animal-group summary this month
$groupSummary=$pdo->query("SELECT animal_group, SUM(quantity_kg) AS total FROM feed_consumption WHERE MONTH(cons_date)=MONTH(CURDATE()) AND YEAR(cons_date)=YEAR(CURDATE()) GROUP BY animal_group ORDER BY total DESC")->fetchAll();

$groupColors=['Cattle'=>'c-purple','Calves'=>'c-purple','Pigs'=>'c-orange','Piglets'=>'c-orange','Mixed'=>'c-gold'];
?>
<?php $pageTitle = 'Feed Consumption';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='feed_consumption.php'; require __DIR__.'/includes/nav.php'; ?>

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
    
    .c-gold { background: #f57f17; }
    .c-navy { background: #1a237e; }
    .c-purple { background: #6a1b9a; }
    .c-orange { background: #e65100; }
    .c-grey { background: #616161; }
    
    /* Table wrapper for horizontal scroll */
    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 1rem;
    }
    
    .table-responsive-wrapper table {
        width: 100%;
        min-width: 900px;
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
            min-width: 750px;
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

<div class="page-title">Feed Consumption Register</div>
<p class="page-sub mb-0">Chakula kinachotumika kila siku. Inapungua kwenye Feed Stock kiotomatiki.</p>

<div class="kpi-grid">
    <div class="kpi-card c-gold">
        <div class="kpi-icon">&#127806;</div>
        <div>
            <div class="kpi-value"><?=number_format($monthUsage,1)?> kg</div>
            <div class="kpi-label">Chakula Mwezi Huu</div>
        </div>
    </div>
    <div class="kpi-card c-navy">
        <div class="kpi-icon">&#128202;</div>
        <div>
            <div class="kpi-value"><?=count($rows)?></div>
            <div class="kpi-label">Rekodi (Latest 100)</div>
        </div>
    </div>
    <?php foreach ($groupSummary as $gs): ?>
    <div class="kpi-card <?=$groupColors[$gs['animal_group']]??'c-grey'?>">
        <div class="kpi-icon">&#127806;</div>
        <div>
            <div class="kpi-value" style="font-size:18px;"><?=number_format($gs['total'],0)?> kg</div>
            <div class="kpi-label"><?=h($gs['animal_group'])?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($flash): ?><div class="flash <?=$flashType==='error'?'flash-error':'flash-success'?>"><?=h($flash)?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?=$editRow?'Hariri Rekodi':'Rekodi Chakula Kilichotumika Leo'?></h6></div>
    <div class="card-body">
        <form method="post" action="feed_consumption.php<?=isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:''?>">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?=h($editRow['id']??0)?>">
            <div class="form-grid">
                <div class="field">
                    <label>Tarehe</label>
                    <input type="date" name="cons_date" value="<?=h($editRow['cons_date']??todayYMD())?>" required>
                </div>
                <div class="field">
                    <label>Kundi la Wanyama</label>
                    <select name="animal_group">
                        <?php foreach ($groups as $g): ?><option value="<?=h($g)?>" <?=($editRow['animal_group']??'')===$g?'selected':''?>><?=h($g)?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Aina ya Chakula</label>
                    <select name="feed_type">
                        <?php foreach ($feedTypes as $f): ?><option value="<?=h($f)?>" <?=($editRow['feed_type']??'')===$f?'selected':''?>><?=h($f)?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Kiasi Kilichotumika (kg)</label>
                    <input type="number" step="0.01" min="0" name="quantity_kg" value="<?=h($editRow['quantity_kg']??0)?>" required>
                </div>
                <div class="field">
                    <label>Idadi ya Wanyama</label>
                    <input type="number" min="0" name="number_of_animals" value="<?=h($editRow['number_of_animals']??0)?>">
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="notes" value="<?=h($editRow['notes']??'')?>" placeholder="mfano: Chakula cha asubuhi">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?=$editRow?'Hifadhi':'Hifadhi Rekodi'?></button>
                <?php if ($editRow): ?><a href="feed_consumption.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
        <?php if (!$editRow): ?><p style="font-size:12px;color:#595959;margin-top:10px;">&#128161; Kiasi unachoweka hapa kinapunguzwa moja kwa moja kutoka kwenye Feed Stock Register.</p><?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Historia ya Matumizi ya Chakula (<?=count($rows)?>)</h6></div>
    <div class="card-body">
        <form method="get" class="filter-bar">
            <select name="fg" onchange="this.form.submit()">
                <option value="">Vikundi Vyote</option>
                <?php foreach ($groups as $g): ?><option value="<?=h($g)?>" <?=$filterGroup===$g?'selected':''?>><?=h($g)?></option><?php endforeach; ?>
            </select>
        </form>
        
        <?php if (!$rows): ?><div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Kundi</th>
                            <th>Chakula</th>
                            <th>Kilichotumika</th>
                            <th>Wanyama</th>
                            <th>Wastani/Mnyama</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): $avg=$r['number_of_animals']>0?$r['quantity_kg']/$r['number_of_animals']:0; ?>
                        <tr>
                            <td><?=h(date('d/m/Y',strtotime($r['cons_date'])))?></td>
                            <td><span class="badge <?=$groupColors[$r['animal_group']]??'badge-grey'?>"><?=h($r['animal_group'])?></span></td>
                            <td><?=h($r['feed_type'])?></td>
                            <td><b><?=number_format($r['quantity_kg'],1)?> kg</b></td>
                            <td><?=(int)$r['number_of_animals']?></td>
                            <td><?=$avg>0?number_format($avg,2).' kg':'-'?></td>
                            <td class="row-actions">
                                <a href="feed_consumption.php?edit=<?=(int)$r['id']?>" class="btn-action btn-edit">Hariri</a>
                                <form method="post" action="feed_consumption.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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