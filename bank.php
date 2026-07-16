<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin','Manager']);

$pdo = getDB(); $flash=''; $flashType='success';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    if (!csrf_verify()) { $flash='CSRF error.'; $flashType='error'; }
    else {
        $id=(int)($_POST['id']??0);
        $params=[
            $_POST['txn_date']??date('Y-m-d'),
            trim($_POST['description']??''),
            (float)($_POST['deposit']??0),
            (float)($_POST['withdrawal']??0),
            (float)($_POST['transfer']??0),
            trim($_POST['notes']??''),
        ];
        if ($id>0) {
            $pdo->prepare("UPDATE bank_register SET txn_date=?,description=?,deposit=?,withdrawal=?,transfer=?,notes=? WHERE id=?")
                ->execute([...$params,$id]);
            audit('UPDATE','bank_register',"ID $id updated");
            $flash='Rekodi ya benki imesasishwa.';
        } else {
            $pdo->prepare("INSERT INTO bank_register (txn_date,description,deposit,withdrawal,transfer,notes) VALUES (?,?,?,?,?,?)")
                ->execute($params);
            audit('CREATE','bank_register','New bank transaction');
            $flash='Muamala wa benki umeongezwa.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    if (csrf_verify()) {
        $pdo->prepare("DELETE FROM bank_register WHERE id=?")->execute([(int)$_POST['id']]);
        audit('DELETE','bank_register','ID '.(int)$_POST['id']);
        $flash='Imefutwa.';
    }
}
$editRow=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM bank_register WHERE id=?"); $s->execute([(int)$_GET['edit']]); $editRow=$s->fetch(); }

$rows=$pdo->query("SELECT * FROM bank_register ORDER BY txn_date DESC, id DESC LIMIT 100")->fetchAll();
$allRows=$pdo->query("SELECT * FROM bank_register ORDER BY txn_date ASC, id ASC")->fetchAll();
$bal=0; foreach ($allRows as &$r){ $bal+=$r['deposit']-$r['withdrawal']+$r['transfer']; $r['balance']=$bal; } unset($r);
$balMap=array_column($allRows,'balance','id');
$totalDep=(float)$pdo->query("SELECT COALESCE(SUM(deposit),0) FROM bank_register")->fetchColumn();
$totalWith=(float)$pdo->query("SELECT COALESCE(SUM(withdrawal),0) FROM bank_register")->fetchColumn();
?>
<?php $pageTitle = 'Bank Register';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='bank.php'; require __DIR__.'/includes/nav.php'; ?>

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
    
    .c-green { background: #2e7d32; }
    .c-red { background: #c62828; }
    .c-navy { background: #1a237e; }
    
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

<div class="page-title">Bank Register</div>
<p class="page-sub mb-0">Amana, Ulipaji na Uhamishaji wa Fedha za Benki.</p>

<div class="kpi-grid">
    <div class="kpi-card c-green">
        <div class="kpi-icon">&#8679;</div>
        <div>
            <div class="kpi-value"><?=money($totalDep)?></div>
            <div class="kpi-label">Jumla Imewekwa</div>
        </div>
    </div>
    <div class="kpi-card c-red">
        <div class="kpi-icon">&#8681;</div>
        <div>
            <div class="kpi-value"><?=money($totalWith)?></div>
            <div class="kpi-label">Jumla Imetolewa</div>
        </div>
    </div>
    <div class="kpi-card c-navy">
        <div class="kpi-icon">&#127974;</div>
        <div>
            <div class="kpi-value"><?=money($bal)?></div>
            <div class="kpi-label">Bakaa ya Benki</div>
        </div>
    </div>
</div>

<?php if ($flash): ?><div class="flash <?=$flashType==='error'?'flash-error':'flash-success'?>"><?=h($flash)?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?=$editRow?'Hariri Rekodi':'Ongeza Muamala Mpya'?></h6></div>
    <div class="card-body">
        <form method="post" action="bank.php<?=isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:''?>">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?=h($editRow['id']??0)?>">
            <div class="form-grid">
                <div class="field">
                    <label>Tarehe</label>
                    <input type="date" name="txn_date" value="<?=h($editRow['txn_date']??todayYMD())?>" required>
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="description" value="<?=h($editRow['description']??'')?>" placeholder="mfano: Malipo ya mauzo" required>
                </div>
                <div class="field">
                    <label>Amana / Deposit (TZS)</label>
                    <input type="number" step="0.01" min="0" name="deposit" value="<?=h($editRow['deposit']??0)?>">
                </div>
                <div class="field">
                    <label>Ulipaji / Withdrawal (TZS)</label>
                    <input type="number" step="0.01" min="0" name="withdrawal" value="<?=h($editRow['withdrawal']??0)?>">
                </div>
                <div class="field">
                    <label>Uhamishaji / Transfer (TZS)</label>
                    <input type="number" step="0.01" name="transfer" value="<?=h($editRow['transfer']??0)?>" placeholder="+ au - kwa uhamishaji">
                </div>
                <div class="field">
                    <label>Maelezo ya Ziada</label>
                    <input type="text" name="notes" value="<?=h($editRow['notes']??'')?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?=$editRow?'Hifadhi':'Ongeza Muamala'?></button>
                <?php if ($editRow): ?><a href="bank.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Miamala ya Benki (<?=count($rows)?>)</h6></div>
    <div class="card-body">
        <?php if (!$rows): ?><div class="empty-state py-5">Hakuna rekodi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Maelezo</th>
                            <th>Amana</th>
                            <th>Ulipaji</th>
                            <th>Uhamishaji</th>
                            <th>Bakaa</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?=h(date('d/m/Y',strtotime($r['txn_date'])))?></td>
                            <td><?=h($r['description'])?></td>
                            <td style="color:var(--green, #2e7d32);font-weight:600;"><?=$r['deposit']>0?number_format($r['deposit']):'-'?></td>
                            <td style="color:var(--red, #c62828);font-weight:600;"><?=$r['withdrawal']>0?number_format($r['withdrawal']):'-'?></td>
                            <td><?=$r['transfer']!=0?number_format($r['transfer']):'-'?></td>
                            <td><b><?=number_format($balMap[$r['id']]??0)?></b></td>
                            <td class="row-actions">
                                <a href="bank.php?edit=<?=(int)$r['id']?>" class="btn-action btn-edit">Hariri</a>
                                <form method="post" action="bank.php" data-confirm="Futa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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