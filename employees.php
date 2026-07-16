<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin', 'Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $params = [
            trim($_POST['full_name'] ?? ''),
            trim($_POST['position'] ?? ''),
            trim($_POST['phone'] ?? ''),
            (float)($_POST['monthly_salary'] ?? 0),
            isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE employees SET full_name=?, position=?, phone=?, monthly_salary=?, is_active=? WHERE id=?");
            $stmt->execute([...$params, $id]);
            $flash = 'Taarifa za mfanyakazi zimesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO employees (full_name, position, phone, monthly_salary, is_active) VALUES (?,?,?,?,?)");
            $stmt->execute($params);
            $flash = 'Mfanyakazi mpya ameongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$rows = $pdo->query("SELECT * FROM employees ORDER BY is_active DESC, full_name ASC")->fetchAll();
?>
<?php $activePage = 'employees.php'; $pageTitle = 'Employee Register';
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
        
        .field[style*="display:flex"] {
            flex-wrap: wrap !important;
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

<div class="page-title">Employee Register</div>
<p class="page-sub mb-0">Wafanyakazi wote wa shamba.</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Mfanyakazi' : 'Ongeza Mfanyakazi Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="employees.php<?= isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Jina Kamili</label>
                    <input type="text" name="full_name" value="<?= h($editRow['full_name'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label>Nafasi (Position)</label>
                    <input type="text" name="position" value="<?= h($editRow['position'] ?? '') ?>" placeholder="mfano: Pig Attendant">
                </div>
                <div class="field">
                    <label>Simu</label>
                    <input type="text" name="phone" value="<?= h($editRow['phone'] ?? '') ?>" placeholder="+255...">
                </div>
                <div class="field">
                    <label>Mshahara wa Mwezi (TZS)</label>
                    <input type="number" step="0.01" min="0" name="monthly_salary" value="<?= h($editRow['monthly_salary'] ?? 0) ?>">
                </div>
                <div class="field" style="display:flex;align-items:center;gap:8px;margin-top:22px;">
                    <input type="checkbox" name="is_active" id="is_active" style="width:18px;height:18px;flex-shrink:0;"
                           <?= ($editRow === null || $editRow['is_active']) ? 'checked' : '' ?>>
                    <label for="is_active" style="margin:0;">Bado Anafanya Kazi (Active)</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza Mfanyakazi' ?></button>
                <?php if ($editRow): ?><a href="employees.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Orodha ya Wafanyakazi (<?= count($rows) ?>)</h6></div>
    <div class="card-body">
        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5">Hakuna mfanyakazi bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Jina</th>
                            <th>Nafasi</th>
                            <th>Simu</th>
                            <th>Mshahara</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= h($r['full_name']) ?></td>
                                <td><?= h($r['position']) ?></td>
                                <td><?= h($r['phone']) ?></td>
                                <td><?= number_format($r['monthly_salary']) ?></td>
                                <td><?= $r['is_active'] ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-grey">Hayupo Tena</span>' ?></td>
                                <td class="row-actions">
                                    <a href="employees.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="employees.php" data-confirm="Futa mfanyakazi huyu?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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