<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

$employees = $pdo->query("SELECT id, full_name, monthly_salary FROM employees WHERE is_active = 1 ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $empId   = (int)($_POST['employee_id'] ?? 0);
        $month   = trim($_POST['pay_month'] ?? '');
        $advance = (float)($_POST['advance'] ?? 0);
        $other   = (float)($_POST['other_deductions'] ?? 0);
        $nssfPct = (float)($_POST['nssf_pct'] ?? 10) / 100;

        $stmt = $pdo->prepare("SELECT monthly_salary FROM employees WHERE id = ?");
        $stmt->execute([$empId]);
        $gross = (float)$stmt->fetchColumn();

        $nssf = $gross * $nssfPct;
        $net  = $gross - $advance - $other - $nssf;

        $stmt = $pdo->prepare("INSERT INTO payroll (employee_id, pay_month, gross_salary, advance, other_deductions, nssf_deduction, net_salary)
                                VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$empId, $month, $gross, $advance, $other, $nssf, $net]);
        $flash = 'Mshahara umehifadhiwa kwenye Payroll.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM payroll WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$rows = $pdo->query("SELECT p.*, e.full_name FROM payroll p
                      JOIN employees e ON e.id = p.employee_id
                      ORDER BY p.id DESC LIMIT 100")->fetchAll();
$totalNetThisMonth = $pdo->query("SELECT COALESCE(SUM(net_salary),0) FROM payroll
                                   WHERE pay_month = '" . date('F Y') . "'")->fetchColumn();
?>
<?php $activePage = 'payroll.php'; $pageTitle = 'Payroll';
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
        
        #grossDisplay {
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

<div class="page-title">Payroll</div>
<p class="page-sub mb-0">Mishahara - Net Salary inahesabiwa kiotomatiki (Gross - Advance - Deductions - NSSF).</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<?php if (count($employees) === 0): ?>
    <div class="flash flash-error">Hakuna mfanyakazi aliye Active. Nenda "Wafanyakazi" kwanza uongeze mfanyakazi.</div>
<?php else: ?>
<div class="card">
    <div class="card-header"><h6>Ongeza Mshahara Mpya</h6></div>
    <div class="card-body">
        <form method="post" action="payroll.php" id="payrollForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <div class="form-grid">
                <div class="field">
                    <label>Mfanyakazi</label>
                    <select name="employee_id" id="employee_id" required>
                        <?php foreach ($employees as $e): ?>
                            <option value="<?= (int)$e['id'] ?>" data-salary="<?= (float)$e['monthly_salary'] ?>"><?= h($e['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Mwezi</label>
                    <input type="text" name="pay_month" value="<?= h(date('F Y')) ?>" required>
                </div>
                <div class="field">
                    <label>Gross Salary (Auto)</label>
                    <input type="text" id="grossDisplay" readonly value="<?= count($employees) > 0 ? number_format($employees[0]['monthly_salary']) : '0' ?>" style="background:#f0f0f0;width:100%;">
                </div>
                <div class="field">
                    <label>Advance (TZS)</label>
                    <input type="number" step="0.01" min="0" name="advance" value="0">
                </div>
                <div class="field">
                    <label>Other Deductions (TZS)</label>
                    <input type="number" step="0.01" min="0" name="other_deductions" value="0">
                </div>
                <div class="field">
                    <label>NSSF (%)</label>
                    <input type="number" step="0.1" min="0" max="100" name="nssf_pct" value="10">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm">Hifadhi Mshahara</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6>Mishahara Iliyolipwa - Mwezi Huu: <b><?= money($totalNetThisMonth) ?></b></h6></div>
    <div class="card-body">
        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5">Hakuna rekodi ya mishahara bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Mwezi</th>
                            <th>Mfanyakazi</th>
                            <th>Gross</th>
                            <th>Advance</th>
                            <th>Deductions</th>
                            <th>NSSF</th>
                            <th>Net</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= h($r['pay_month']) ?></td>
                                <td><?= h($r['full_name']) ?></td>
                                <td><?= number_format($r['gross_salary']) ?></td>
                                <td><?= number_format($r['advance']) ?></td>
                                <td><?= number_format($r['other_deductions']) ?></td>
                                <td><?= number_format($r['nssf_deduction']) ?></td>
                                <td><b><?= number_format($r['net_salary']) ?></b></td>
                                <td class="row-actions">
                                    <form method="post" action="payroll.php" data-confirm="Futa rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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

<script>
    var empSelect = document.getElementById('employee_id');
    var grossDisplay = document.getElementById('grossDisplay');
    if (empSelect && grossDisplay) {
        // Set initial value
        var initialOpt = empSelect.options[empSelect.selectedIndex];
        if (initialOpt) {
            var initialSalary = parseFloat(initialOpt.getAttribute('data-salary') || '0');
            grossDisplay.value = initialSalary.toLocaleString();
        }
        
        empSelect.addEventListener('change', function () {
            var opt = empSelect.options[empSelect.selectedIndex];
            var salary = parseFloat(opt.getAttribute('data-salary') || '0');
            grossDisplay.value = salary.toLocaleString();
        });
    }
</script>

<?php require __DIR__ . '/includes/layout_end.php'; ?>