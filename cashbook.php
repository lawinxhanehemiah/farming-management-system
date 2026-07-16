<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireLogin();

$pdo = getDB();
$flash = '';
$flashType = 'success';

$accounts = ['Pig Sales','Piglet Sales','Cow Sales','Milk Sales','Manure Sales','Egg Sales',
             'Fuel','Transport','Veterinary','Feed','Salaries','Repairs','Electricity','Water',
             'Construction','Breeding','Insurance','Security','Office Supplies'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $date     = $_POST['txn_date'] ?? date('Y-m-d');
        $desc     = trim($_POST['description'] ?? '');
        $account  = $_POST['account_name'] ?? '';
        $type     = $_POST['txn_type'] ?? 'Income';
        $method   = $_POST['payment_method'] ?? 'Cash';
        $amount   = (float)($_POST['amount'] ?? 0);

        $amountIn  = $type === 'Income' ? $amount : 0;
        $amountOut = $type === 'Expense' ? $amount : 0;

        $stmt = $pdo->prepare("INSERT INTO cashbook (txn_date, description, account_name, txn_type, payment_method, amount_in, amount_out)
                                VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$date, $desc, $account, $type, $method, $amountIn, $amountOut]);
        $flash = 'Muamala umeongezwa kwenye Cashbook.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM cashbook WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Muamala umefutwa.';
    }
}

/* ---------- Fetch all, compute running balance ascending, then reverse for display ---------- */
$allRows = $pdo->query("SELECT * FROM cashbook ORDER BY txn_date ASC, id ASC")->fetchAll();
$balance = 0;
foreach ($allRows as &$row) {
    $balance += (float)$row['amount_in'] - (float)$row['amount_out'];
    $row['running_balance'] = $balance;
}
unset($row);
$displayRows = array_reverse($allRows);
$displayRows = array_slice($displayRows, 0, 100); // limit to latest 100 on screen

$totalIn  = array_sum(array_column($allRows, 'amount_in'));
$totalOut = array_sum(array_column($allRows, 'amount_out'));
?>
<?php $activePage = 'cashbook.php'; $pageTitle = 'Daily Cashbook';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>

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

<div class="page-title">Daily Cashbook</div>
<p class="page-sub mb-0">Andika kila pesa inayoingia au kutoka - Balance inajiongeza yenyewe.</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="kpi-grid">
    <div class="kpi-card c-green">
        <div class="kpi-icon">&#128200;</div>
        <div>
            <div class="kpi-value"><?= money($totalIn) ?></div>
            <div class="kpi-label">Jumla Imeingia</div>
        </div>
    </div>
    <div class="kpi-card c-red">
        <div class="kpi-icon">&#128201;</div>
        <div>
            <div class="kpi-value"><?= money($totalOut) ?></div>
            <div class="kpi-label">Jumla Imetoka</div>
        </div>
    </div>
    <div class="kpi-card c-navy">
        <div class="kpi-icon">&#127974;</div>
        <div>
            <div class="kpi-value"><?= money($balance) ?></div>
            <div class="kpi-label">Balance ya Sasa</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Ongeza Muamala Mpya</h6></div>
    <div class="card-body">
        <form method="post" action="cashbook.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <div class="form-grid">
                <div class="field">
                    <label>Tarehe</label>
                    <input type="date" name="txn_date" value="<?= h(todayYMD()) ?>" required>
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="description" placeholder="mfano: Mauzo ya leo" required>
                </div>
                <div class="field">
                    <label>Account</label>
                    <select name="account_name">
                        <?php foreach ($accounts as $a): ?><option value="<?= h($a) ?>"><?= h($a) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Aina</label>
                    <select name="txn_type">
                        <option value="Income">Income (Pesa Imeingia)</option>
                        <option value="Expense">Expense (Pesa Imetoka)</option>
                    </select>
                </div>
                <div class="field">
                    <label>Njia ya Malipo</label>
                    <select name="payment_method">
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Mobile Money">Mobile Money</option>
                    </select>
                </div>
                <div class="field">
                    <label>Kiasi (TZS)</label>
                    <input type="number" step="0.01" min="0" name="amount" placeholder="0" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm">Hifadhi Muamala</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Miamala ya Hivi Karibuni (Latest 100)</h6></div>
    <div class="card-body">
        <?php if (count($displayRows) === 0): ?>
            <div class="empty-state py-5">Hakuna muamala bado. Anza kwa fomu hapo juu.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Maelezo</th>
                            <th>Account</th>
                            <th>Aina</th>
                            <th>In</th>
                            <th>Out</th>
                            <th>Balance</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($displayRows as $r): ?>
                            <tr>
                                <td><?= h(date('d/m/Y', strtotime($r['txn_date']))) ?></td>
                                <td><?= h($r['description']) ?></td>
                                <td><?= h($r['account_name']) ?></td>
                                <td><span class="badge <?= $r['txn_type'] === 'Income' ? 'badge-green' : 'badge-red' ?>"><?= h($r['txn_type']) ?></span></td>
                                <td><?= $r['amount_in'] > 0 ? number_format($r['amount_in']) : '-' ?></td>
                                <td><?= $r['amount_out'] > 0 ? number_format($r['amount_out']) : '-' ?></td>
                                <td><b><?= number_format($r['running_balance']) ?></b></td>
                                <td class="row-actions">
                                    <form method="post" action="cashbook.php" data-confirm="Futa muamala huu?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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