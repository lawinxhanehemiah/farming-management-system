<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo=getDB(); $flash=''; $flashType='success';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id=(int)($_POST['id']??0);
        $params=[trim($_POST['description']??''),trim($_POST['creditor']??''),(float)($_POST['amount']??0),$_POST['due_date']??null,isset($_POST['is_settled'])?1:0,$_POST['settled_date']??null];
        if ($id>0) {
            $pdo->prepare("UPDATE debts SET description=?,creditor=?,amount=?,due_date=?,is_settled=?,settled_date=? WHERE id=?")->execute([...$params,$id]);
            audit('UPDATE','debts',"Debt ID $id updated");
            $flash='Rekodi ya deni imesasishwa.';
        } else {
            $pdo->prepare("INSERT INTO debts (description,creditor,amount,due_date,is_settled,settled_date) VALUES (?,?,?,?,?,?)")->execute($params);
            audit('CREATE','debts','New debt added');
            $flash='Deni jipya limeongezwa.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    if (csrf_verify()) { $pdo->prepare("DELETE FROM debts WHERE id=?")->execute([(int)$_POST['id']]); $flash='Imefutwa.'; }
}
$editRow=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM debts WHERE id=?"); $s->execute([(int)$_GET['edit']]); $editRow=$s->fetch(); }

$rows=$pdo->query("SELECT * FROM debts ORDER BY is_settled ASC, due_date ASC")->fetchAll();
$totalOwed=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM debts WHERE is_settled=0")->fetchColumn();
$totalPaid=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM debts WHERE is_settled=1")->fetchColumn();
$overdue=array_filter($rows,fn($r)=>!$r['is_settled']&&$r['due_date']&&strtotime($r['due_date'])<strtotime('today'));
?>
<?php $pageTitle = 'Debt Register';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='debts.php'; require __DIR__.'/includes/nav.php'; ?>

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
    
    .c-red { background: #c62828; }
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
        
        .field[style*="display:flex"] {
            flex-wrap: wrap !important;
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
    }
    
    /* Flash message mobile */
    @media (max-width: 576px) {
        .flash {
            font-size: 13px;
            padding: 10px;
        }
    }
</style>

<div class="page-title">Debt / Loan Register</div>
<p class="page-sub mb-0">Mikopo na madeni yote ya shamba.</p>

<div class="kpi-grid">
    <div class="kpi-card c-red">
        <div class="kpi-icon">&#9888;</div>
        <div>
            <div class="kpi-value"><?=money($totalOwed)?></div>
            <div class="kpi-label">Madeni Yanayodaiwa</div>
        </div>
    </div>
    <div class="kpi-card c-green">
        <div class="kpi-icon">&#9989;</div>
        <div>
            <div class="kpi-value"><?=money($totalPaid)?></div>
            <div class="kpi-label">Yaliyolipwa</div>
        </div>
    </div>
    <div class="kpi-card <?=count($overdue)>0?'c-red':'c-green'?>">
        <div class="kpi-icon">&#128197;</div>
        <div>
            <div class="kpi-value"><?=count($overdue)?></div>
            <div class="kpi-label">Zilizochelewa (Overdue)</div>
        </div>
    </div>
</div>

<?php if (count($overdue)>0): ?>
    <div class="flash flash-error">&#9888; Madeni <?=count($overdue)?> yamepita tarehe ya kulipa! Angalia chini.</div>
<?php endif; ?>
<?php if ($flash): ?><div class="flash <?=$flashType==='error'?'flash-error':'flash-success'?>"><?=h($flash)?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?=$editRow?'Hariri Deni':'Ongeza Deni Jipya'?></h6></div>
    <div class="card-body">
        <form method="post" action="debts.php<?=isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:''?>">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?=h($editRow['id']??0)?>">
            <div class="form-grid">
                <div class="field">
                    <label>Maelezo ya Deni</label>
                    <input type="text" name="description" value="<?=h($editRow['description']??'')?>" placeholder="mfano: Mkopo wa benki" required>
                </div>
                <div class="field">
                    <label>Mkopeshaji / Creditor</label>
                    <input type="text" name="creditor" value="<?=h($editRow['creditor']??'')?>" placeholder="mfano: CRDB Bank">
                </div>
                <div class="field">
                    <label>Kiasi (TZS)</label>
                    <input type="number" step="0.01" min="0" name="amount" value="<?=h($editRow['amount']??0)?>" required>
                </div>
                <div class="field">
                    <label>Tarehe ya Kulipa (Due Date)</label>
                    <input type="date" name="due_date" value="<?=h($editRow['due_date']??'')?>">
                </div>
                <div class="field" style="display:flex;align-items:center;gap:8px;margin-top:22px;">
                    <input type="checkbox" name="is_settled" id="is_settled" style="width:18px;height:18px;" <?=($editRow['is_settled']??0)?'checked':''?>>
                    <label for="is_settled" style="margin:0;font-weight:600;">Deni Limelipwa</label>
                </div>
                <div class="field">
                    <label>Tarehe ya Kulipa (Actual)</label>
                    <input type="date" name="settled_date" value="<?=h($editRow['settled_date']??'')?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?=$editRow?'Hifadhi':'Ongeza Deni'?></button>
                <?php if ($editRow): ?><a href="debts.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Madeni (<?=count($rows)?>)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?><div class="empty-state py-5">Hakuna madeni yaliyorekodiwa.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Maelezo</th>
                            <th>Mkopeshaji</th>
                            <th>Kiasi</th>
                            <th>Tarehe ya Kulipa</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $isOverdue=!$r['is_settled']&&$r['due_date']&&strtotime($r['due_date'])<strtotime('today');
                        ?>
                        <tr style="<?=$isOverdue?'background:#FDEDEE':''?>">
                            <td><?=h($r['description'])?></td>
                            <td><?=h($r['creditor']??'-')?></td>
                            <td><b><?=number_format($r['amount'])?></b></td>
                            <td>
                                <?=$r['due_date']?h(date('d/m/Y',strtotime($r['due_date']))):'-'?>
                                <?=$isOverdue?' <span class="badge badge-red">OVERDUE</span>':''?>
                            </td>
                            <td>
                                <?php if ($r['is_settled']): ?>
                                    <span class="badge badge-green">Imelipwa <?=$r['settled_date']?'('.h(date('d/m/Y',strtotime($r['settled_date']))).')':''?></span>
                                <?php else: ?><span class="badge badge-red">Bado Haijalipiwa</span><?php endif; ?>
                            </td>
                            <td class="row-actions">
                                <a href="debts.php?edit=<?=(int)$r['id']?>" class="btn-action btn-edit">Hariri</a>
                                <form method="post" action="debts.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?=(int)$r['id']?>">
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