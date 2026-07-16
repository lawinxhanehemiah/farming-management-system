<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireLogin();

$pdo = getDB();
$flash = '';
$flashType = 'success';
$categories = ['Fuel','Transport','Veterinary','Feed','Salaries','Repairs','Electricity','Water',
               'Construction','Breeding','Insurance','Security','Office Supplies'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $stmt = $pdo->prepare("INSERT INTO expenses (expense_date, category, description, amount, payment_method) VALUES (?,?,?,?,?)");
        $stmt->execute([
            $_POST['expense_date'] ?? date('Y-m-d'),
            $_POST['category'] ?? 'Feed',
            trim($_POST['description'] ?? ''),
            (float)($_POST['amount'] ?? 0),
            $_POST['payment_method'] ?? 'Cash',
        ]);
        $flash = 'Gharama imeongezwa.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$rows = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 100")->fetchAll();
$monthTotal = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses
                            WHERE MONTH(expense_date)=MONTH(CURDATE()) AND YEAR(expense_date)=YEAR(CURDATE())")->fetchColumn();
?>
<?php $activePage = 'expenses.php'; $pageTitle = 'Expense Register';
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
        min-width: 750px;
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
    }
    
    /* Make table more compact on mobile */
    @media (max-width: 576px) {
        .table-responsive-wrapper table {
            min-width: 600px;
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
    }
    
    /* Flash message mobile */
    @media (max-width: 576px) {
        .flash {
            font-size: 13px;
            padding: 10px;
        }
    }
</style>

<div class="page-title">Expense Register</div>
<p class="page-sub mb-0">Matumizi ya mwezi huu: <b><?= money($monthTotal) ?></b></p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6>Ongeza Gharama Mpya</h6></div>
    <div class="card-body">
        <form method="post" action="expenses.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <div class="form-grid">
                <div class="field">
                    <label>Tarehe</label>
                    <input type="date" name="expense_date" value="<?= h(todayYMD()) ?>" required>
                </div>
                <div class="field">
                    <label>Aina</label>
                    <select name="category">
                        <?php foreach ($categories as $c): ?><option value="<?= h($c) ?>"><?= h($c) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="description" placeholder="mfano: chakula cha nguruwe">
                </div>
                <div class="field">
                    <label>Kiasi (TZS)</label>
                    <input type="number" step="0.01" min="0" name="amount" required>
                </div>
                <div class="field">
                    <label>Njia ya Malipo</label>
                    <select name="payment_method">
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Mobile Money">Mobile Money</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm">Hifadhi Gharama</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Matumizi ya Hivi Karibuni</h6></div>
    <div class="card-body">
        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5">Hakuna gharama bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Aina</th>
                            <th>Maelezo</th>
                            <th>Kiasi</th>
                            <th>Njia</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= h(date('d/m/Y', strtotime($r['expense_date']))) ?></td>
                                <td><span class="badge badge-red"><?= h($r['category']) ?></span></td>
                                <td><?= h($r['description']) ?></td>
                                <td><b><?= number_format($r['amount']) ?></b></td>
                                <td><?= h($r['payment_method']) ?></td>
                                <td class="row-actions">
                                    <form method="post" action="expenses.php" data-confirm="Futa rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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