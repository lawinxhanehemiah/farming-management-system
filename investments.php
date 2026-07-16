<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo = getDB();
$flash = ''; $flashType = 'success';
$cats = ['Land','Buildings','Fence','Machinery','Equipment','Vehicles','Animals','Feed Stock','Solar/Water','Construction','Other'];

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id=$int=($_POST['id']??0);
        $params=[
            $_POST['item_date']??date('Y-m-d'),
            trim($_POST['item_name']??''),
            $_POST['category']??'Other',
            (float)($_POST['amount']??0),
            trim($_POST['source_supplier']??''),
        ];
        if ($id>0) {
            $stmt=$pdo->prepare("UPDATE investments SET item_date=?,item_name=?,category=?,amount=?,source_supplier=? WHERE id=?");
            $stmt->execute([...$params,$id]);
            $flash='Rekodi ya uwekezaji imesasishwa.';
        } else {
            $stmt=$pdo->prepare("INSERT INTO investments (item_date,item_name,category,amount,source_supplier) VALUES (?,?,?,?,?)");
            $stmt->execute($params);
            $flash='Uwekezaji mpya umeongezwa.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM investments WHERE id=?")->execute([(int)$_POST['id']]); $flash='Imefutwa.'; }
}

$editRow=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM investments WHERE id=?"); $s->execute([(int)$_GET['edit']]); $editRow=$s->fetch(); }

$rows=$pdo->query("SELECT * FROM investments ORDER BY item_date DESC")->fetchAll();
$totalInvestment=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments")->fetchColumn();

// Breakdown by category
$catStmt=$pdo->query("SELECT category, SUM(amount) AS total FROM investments GROUP BY category ORDER BY total DESC");
$catBreakdown=$catStmt->fetchAll();

// Running cumulative
$cumulative=0; $rows2=array_reverse($rows);
foreach ($rows2 as &$r) { $cumulative+=$r['amount']; $r['cumulative']=$cumulative; } unset($r);
$rows=array_reverse($rows2);
?>
<?php $pageTitle = 'Investment Register';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='investments.php'; require __DIR__.'/includes/nav.php'; ?>

<!-- Mobile Responsive CSS -->
<style>
    /* KPI Cards responsive */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
    
    .kpi-card.c-navy { background: #1a237e; }
    .kpi-card.c-gold { background: #f57f17; }
    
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
    
    /* Two column layout responsive */
    .two-col-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 22px;
    }
    
    .two-col-grid .card {
        margin-bottom: 0;
    }
    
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
    
    /* Bar chart styles */
    .bar-wrap {
        margin-bottom: 8px;
    }
    
    .bar-label {
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 2px;
    }
    
    .bar-outer {
        background: #e0e0e0;
        border-radius: 4px;
        height: 18px;
        overflow: hidden;
    }
    
    .bar-inner {
        height: 100%;
        border-radius: 4px;
        background: #1a237e;
        transition: width 0.3s ease;
    }
    
    .bar-value {
        font-size: 12px;
        font-weight: 600;
        text-align: right;
        margin-top: 2px;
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
        
        .two-col-grid {
            grid-template-columns: 1fr;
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
        
        .bar-label {
            font-size: 11px;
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

<div class="page-title">Farm Investment Register</div>
<p class="page-sub mb-0">Kila shilingi iliyowekwa shambani tangu siku ya kwanza.</p>

<div class="kpi-grid">
    <div class="kpi-card c-navy" style="grid-column:span 2;">
        <div class="kpi-icon">&#127959;</div>
        <div>
            <div class="kpi-value"><?=money($totalInvestment)?></div>
            <div class="kpi-label">Jumla ya Uwekezaji Wote</div>
        </div>
    </div>
    <div class="kpi-card c-gold">
        <div class="kpi-icon">&#128202;</div>
        <div>
            <div class="kpi-value"><?=count($rows)?></div>
            <div class="kpi-label">Vitu vilivyowekwa</div>
        </div>
    </div>
</div>

<?php if ($flash): ?><div class="flash <?=$flashType==='error'?'flash-error':'flash-success'?>"><?=h($flash)?></div><?php endif; ?>

<div class="two-col-grid">
    <div class="card">
        <div class="card-header"><h6>&#127891; Ongeza / Hariri Uwekezaji</h6></div>
        <div class="card-body">
            <form method="post" action="investments.php<?=isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:''?>">
                <?=csrf_field()?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?=h($editRow['id']??0)?>">
                <div class="field"><label>Tarehe</label><input type="date" name="item_date" value="<?=h($editRow['item_date']??todayYMD())?>" required></div>
                <div class="field"><label>Kitu (Item)</label><input type="text" name="item_name" value="<?=h($editRow['item_name']??'')?>" placeholder="mfano: Ujenzi wa banda" required></div>
                <div class="field">
                    <label>Jamii (Category)</label>
                    <select name="category"><?php foreach ($cats as $c): ?><option value="<?=h($c)?>" <?=($editRow['category']??'')===$c?'selected':''?>><?=h($c)?></option><?php endforeach; ?></select>
                </div>
                <div class="field"><label>Kiasi (TZS)</label><input type="number" step="0.01" min="0" name="amount" value="<?=h($editRow['amount']??0)?>" required></div>
                <div class="field"><label>Chanzo / Muuzaji</label><input type="text" name="source_supplier" value="<?=h($editRow['source_supplier']??'')?>" placeholder="mfano: Fundi wa eneo"></div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-sm"><?=$editRow?'Hifadhi':'Ongeza'?></button>
                    <?php if ($editRow): ?><a href="investments.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6>&#128202; Mgawanyo kwa Jamii</h6></div>
        <div class="card-body">
            <?php foreach ($catBreakdown as $cb):
                $pct=$totalInvestment>0?($cb['total']/$totalInvestment)*100:0; ?>
                <div class="bar-wrap">
                    <div class="bar-label" title="<?=h($cb['category'])?>"><?=h($cb['category'])?></div>
                    <div class="bar-outer"><div class="bar-inner" style="width:<?=min(100,$pct)?>%;background:#1a237e;"></div></div>
                    <div class="bar-value"><?=number_format($cb['total']/1000)?>k</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Uwekezaji (<?=count($rows)?>)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?><div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Kitu</th>
                            <th>Jamii</th>
                            <th>Kiasi</th>
                            <th>Jumla Inayoendelea</th>
                            <th>Chanzo</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?=h(date('d/m/Y',strtotime($r['item_date'])))?></td>
                            <td><?=h($r['item_name'])?></td>
                            <td><span class="badge badge-blue"><?=h($r['category'])?></span></td>
                            <td><b><?=number_format($r['amount'])?></b></td>
                            <td><?=number_format($r['cumulative'])?></td>
                            <td><?=h($r['source_supplier'])?></td>
                            <td class="row-actions">
                                <a href="investments.php?edit=<?=(int)$r['id']?>" class="btn-action btn-edit">Hariri</a>
                                <form method="post" action="investments.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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