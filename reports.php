<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireRole(['Admin', 'Manager']);

$pdo  = getDB();
$year = (int)($_GET['year'] ?? date('Y'));

/* ============================================================
   P&L: income and expense by month for the selected year
   ============================================================ */
$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

$salesByMonth = [];
$expenseByMonth = [];
for ($m = 1; $m <= 12; $m++) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE YEAR(sale_date)=? AND MONTH(sale_date)=?");
    $stmt->execute([$year, $m]);
    $salesByMonth[$m] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date)=? AND MONTH(expense_date)=?");
    $stmt->execute([$year, $m]);
    $expenseByMonth[$m] = (float)$stmt->fetchColumn();
}
$totalIncome  = array_sum($salesByMonth);
$totalExpense = array_sum($expenseByMonth);
$totalProfit  = $totalIncome - $totalExpense;

/* ============================================================
   Income breakdown by category (this year)
   ============================================================ */
$stmt = $pdo->prepare("SELECT category, COALESCE(SUM(total_amount),0) AS total FROM sales WHERE YEAR(sale_date)=? GROUP BY category ORDER BY total DESC");
$stmt->execute([$year]);
$incomeCats = $stmt->fetchAll();

/* ============================================================
   Expense breakdown by category (this year)
   ============================================================ */
$stmt = $pdo->prepare("SELECT category, COALESCE(SUM(amount),0) AS total FROM expenses WHERE YEAR(expense_date)=? GROUP BY category ORDER BY total DESC");
$stmt->execute([$year]);
$expenseCats = $stmt->fetchAll();

/* ============================================================
   Cash Flow
   ============================================================ */
$totalCashIn   = (float)$pdo->query("SELECT COALESCE(SUM(amount_in),0)  FROM cashbook")->fetchColumn();
$totalCashOut  = (float)$pdo->query("SELECT COALESCE(SUM(amount_out),0) FROM cashbook")->fetchColumn();
$closingBalance = $totalCashIn - $totalCashOut;

/* ============================================================
   Balance Sheet
   ============================================================ */
$cashOnHand    = $closingBalance;
$totalInvest   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments")->fetchColumn();
$outstandingDebt = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM debts WHERE is_settled=0")->fetchColumn();
$totalAssets   = $cashOnHand + $totalInvest;
$ownersEquity  = $totalAssets - $outstandingDebt;

/* Available financial years for dropdown */
$yearsStmt = $pdo->query("SELECT DISTINCT YEAR(sale_date) AS y FROM sales UNION SELECT DISTINCT YEAR(expense_date) FROM expenses ORDER BY y DESC");
$availYears = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($availYears)) $availYears = [date('Y')];
if (!in_array($year, $availYears)) $availYears[] = $year;
rsort($availYears);
?>
<?php $activePage = 'reports.php'; $pageTitle = 'Ripoti za Fedha';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>

<!-- Mobile Responsive CSS -->
<style>
    /* Report table wrapper */
    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 1rem;
    }
    
    .table-responsive-wrapper table {
        width: 100%;
        min-width: 700px;
        margin-bottom: 0;
    }
    
    /* Page head row - responsive */
    .page-head-row {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }
    
    .page-head-row > div:first-child {
        flex: 1;
        min-width: 200px;
    }
    
    .page-head-row > div:last-child {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    
    .page-head-row form {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
    
    /* Balance Sheet - responsive */
    .bs-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .bs-col {
        display: flex;
        flex-direction: column;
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
        transition: width 0.3s ease;
    }
    
    .bar-value {
        font-size: 12px;
        font-weight: 600;
        text-align: right;
        margin-top: 2px;
    }
    
    /* Report table styling */
    .rpt-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }
    
    .rpt-table th,
    .rpt-table td {
        padding: 8px 12px;
        text-align: left;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .rpt-table th {
        background: #f5f5f5;
        font-weight: 700;
        color: #1F4E78;
    }
    
    .rpt-table .total-row td {
        font-weight: 700;
        background: #e8eaf6;
    }
    
    .rpt-table .net-row td {
        font-weight: 700;
        background: #e8f5e9;
        color: #2e7d32;
    }
    
    .rpt-table .loss-row td {
        font-weight: 700;
        background: #ffebee;
        color: #c62828;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .page-head-row {
            flex-direction: column;
            align-items: stretch;
        }
        
        .page-head-row > div:last-child {
            flex-direction: column;
            width: 100%;
        }
        
        .page-head-row form {
            width: 100%;
        }
        
        .page-head-row form select {
            flex: 1;
        }
        
        .page-head-row .btn {
            width: 100%;
            text-align: center;
        }
        
        .bs-row {
            grid-template-columns: 1fr;
            gap: 16px;
        }
        
        .panel.report-section {
            margin-bottom: 16px;
        }
        
        .rpt-table {
            font-size: 13px;
        }
        
        .rpt-table th,
        .rpt-table td {
            padding: 6px 8px;
        }
    }
    
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 550px;
            font-size: 11px;
        }
        
        .rpt-table {
            font-size: 12px;
        }
        
        .rpt-table th,
        .rpt-table td {
            padding: 4px 6px;
        }
        
        .bar-label {
            font-size: 11px;
        }
        
        .bar-outer {
            height: 14px;
        }
        
        .bar-value {
            font-size: 10px;
        }
        
        .page-title {
            font-size: 18px;
        }
    }
    
    /* Print styles */
    @media print {
        .no-print {
            display: none !important;
        }
        .page-head-row {
            display: none !important;
        }
        .panel {
            page-break-inside: avoid;
        }
        body {
            font-size: 11px;
        }
        .rpt-table {
            font-size: 11px;
        }
        .rpt-table th,
        .rpt-table td {
            padding: 4px 6px;
        }
        .bs-row {
            page-break-inside: avoid;
        }
    }
</style>

<div class="page-head-row no-print">
    <div>
        <div class="page-title">Ripoti za Fedha</div>
        <p class="page-sub mb-0">Taarifa za kila mwaka — zinatoka moja kwa moja kwenye data uliyoingiza.</p>
    </div>
    <div>
        <form method="get" action="reports.php">
            <label style="font-weight:600;font-size:13px;">Mwaka:</label>
            <select name="year" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid #ddd;border-radius:8px;">
                <?php foreach ($availYears as $y): ?>
                    <option value="<?= (int)$y ?>" <?= $y == $year ? 'selected' : '' ?>><?= (int)$y ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button class="btn btn-primary btn-sm no-print" onclick="window.print()">&#128424; Chapisha</button>
    </div>
</div>

<!-- ===== P&L ===== -->
<div class="panel report-section">
    <div class="card-header"><h6>&#128200; Profit &amp; Loss — <?= (int)$year ?></h6></div>
    <div class="card-body">
        <div class="table-responsive-wrapper">
            <table class="rpt-table">
                <thead>
                    <tr><th>Mwezi</th><th>Mapato (Income)</th><th>Matumizi (Expense)</th><th>Faida/(Hasara)</th></tr>
                </thead>
                <tbody>
                    <?php for ($m = 1; $m <= 12; $m++):
                        $profit = $salesByMonth[$m] - $expenseByMonth[$m]; ?>
                        <tr>
                            <td><?= $months[$m - 1] ?></td>
                            <td><?= $salesByMonth[$m] > 0 ? number_format($salesByMonth[$m]) : '-' ?></td>
                            <td><?= $expenseByMonth[$m] > 0 ? number_format($expenseByMonth[$m]) : '-' ?></td>
                            <td style="<?= $profit < 0 ? 'color:#C00000;' : ($profit > 0 ? 'color:#2E7D32;' : '') ?>;font-weight:600;">
                                <?= $profit != 0 ? number_format(abs($profit)) . ($profit < 0 ? ' (Hasara)' : ' Faida') : '-' ?>
                            </td>
                        </tr>
                    <?php endfor; ?>
                    <tr class="total-row">
                        <td>JUMLA</td>
                        <td><?= number_format($totalIncome) ?></td>
                        <td><?= number_format($totalExpense) ?></td>
                        <td></td>
                    </tr>
                    <tr class="<?= $totalProfit >= 0 ? 'net-row' : 'loss-row' ?>">
                        <td colspan="3"><?= $totalProfit >= 0 ? 'FAIDA HALISI / NET PROFIT' : 'HASARA HALISI / NET LOSS' ?></td>
                        <td><?= number_format(abs($totalProfit)) ?> TZS</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== Breakdown Charts ===== -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:22px;">
    <div class="panel report-section" style="margin-bottom:0;">
        <div class="card-header"><h6>&#128200; Mapato kwa Aina</h6></div>
        <div class="card-body">
            <?php foreach ($incomeCats as $ic):
                $pct = $totalIncome > 0 ? ($ic['total'] / $totalIncome) * 100 : 0; ?>
                <div class="bar-wrap">
                    <div class="bar-label" title="<?= h($ic['category']) ?>"><?= h($ic['category']) ?></div>
                    <div class="bar-outer"><div class="bar-inner" style="width:<?= min(100, $pct) ?>%;background:#2E7D32;"></div></div>
                    <div class="bar-value"><?= number_format($ic['total'] / 1000) ?>k</div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($incomeCats)): ?><div class="empty-state py-3">Hakuna data.</div><?php endif; ?>
        </div>
    </div>
    <div class="panel report-section" style="margin-bottom:0;">
        <div class="card-header"><h6>&#128201; Matumizi kwa Aina</h6></div>
        <div class="card-body">
            <?php foreach ($expenseCats as $ec):
                $pct = $totalExpense > 0 ? ($ec['total'] / $totalExpense) * 100 : 0; ?>
                <div class="bar-wrap">
                    <div class="bar-label" title="<?= h($ec['category']) ?>"><?= h($ec['category']) ?></div>
                    <div class="bar-outer"><div class="bar-inner" style="width:<?= min(100, $pct) ?>%;background:#C00000;"></div></div>
                    <div class="bar-value"><?= number_format($ec['total'] / 1000) ?>k</div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($expenseCats)): ?><div class="empty-state py-3">Hakuna data.</div><?php endif; ?>
        </div>
    </div>
</div>

<!-- ===== Cash Flow ===== -->
<div class="panel report-section">
    <div class="card-header"><h6>&#128167; Cash Flow</h6></div>
    <div class="card-body">
        <div class="table-responsive-wrapper">
            <table class="rpt-table">
                <thead><tr><th>Kipengele</th><th>Kiasi (TZS)</th></tr></thead>
                <tbody>
                    <tr><td>Jumla Pesa Iliyoingia (Cashbook)</td><td><?= number_format($totalCashIn) ?></td></tr>
                    <tr><td>Jumla Pesa Iliyotoka (Cashbook)</td><td><?= number_format($totalCashOut) ?></td></tr>
                    <tr class="<?= $closingBalance >= 0 ? 'net-row' : 'loss-row' ?>">
                        <td>BAKAA (CLOSING BALANCE)</td>
                        <td><?= number_format($closingBalance) ?> TZS</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== Balance Sheet ===== -->
<div class="panel report-section">
    <div class="card-header"><h6>&#9878; Balance Sheet — <?= h(date('d/m/Y')) ?></h6></div>
    <div class="card-body">
        <div class="bs-row">
            <div class="bs-col">
                <div style="font-weight:700;color:#fff;background:#1F4E78;padding:8px 12px;border-radius:8px 8px 0 0;">MALI (ASSETS)</div>
                <table class="rpt-table">
                    <tbody>
                        <tr><td>Fedha Zilizopo (Cash/Bank/Mobile)</td><td><?= number_format($cashOnHand) ?></td></tr>
                        <tr><td>Jumla ya Uwekezaji</td><td><?= number_format($totalInvest) ?></td></tr>
                        <tr class="total-row"><td>JUMLA YA MALI</td><td><?= number_format($totalAssets) ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="bs-col">
                <div style="font-weight:700;color:#fff;background:#C00000;padding:8px 12px;border-radius:8px 8px 0 0;">MADENI (LIABILITIES)</div>
                <table class="rpt-table">
                    <tbody>
                        <tr><td>Madeni Yanayodaiwa</td><td><?= number_format($outstandingDebt) ?></td></tr>
                        <tr class="total-row"><td>JUMLA YA MADENI</td><td><?= number_format($outstandingDebt) ?></td></tr>
                    </tbody>
                </table>
                <div style="margin-top:14px;background:#1F4E78;color:#fff;padding:12px;border-radius:8px;font-weight:700;font-size:14px;">
                    HISA YA MMILIKI (EQUITY)<br>
                    <span style="font-size:20px;"><?= number_format($ownersEquity) ?> TZS</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?> &mdash; Ripoti iliyotengenezwa kiotomatiki.</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>