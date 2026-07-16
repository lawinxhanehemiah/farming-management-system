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
        $id   = (int)($_POST['id'] ?? 0);
        $type = trim($_POST['feed_type'] ?? '');
        $rem  = (float)($_POST['remaining_kg'] ?? 0);
        $alert = (float)($_POST['min_stock_alert'] ?? 200);

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE feed_stock SET feed_type=?, remaining_kg=?, min_stock_alert=? WHERE id=?");
            $stmt->execute([$type, $rem, $alert, $id]);
            $flash = 'Stock ya malisho imesasishwa.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO feed_stock (feed_type, remaining_kg, min_stock_alert) VALUES (?,?,?)");
            $stmt->execute([$type, $rem, $alert]);
            $flash = 'Aina mpya ya malisho imeongezwa.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM feed_stock WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM feed_stock WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$rows = $pdo->query("SELECT * FROM feed_stock ORDER BY remaining_kg ASC")->fetchAll();
$totalRemaining = array_sum(array_column($rows, 'remaining_kg'));
$lowCount = count(array_filter($rows, fn($r) => $r['remaining_kg'] < $r['min_stock_alert']));
?>
<?php $activePage = 'feed.php'; $pageTitle = 'Feed Stock Register';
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
            min-width: 580px;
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
        
        .page-sub b {
            display: inline-block;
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

<div class="page-title">Feed Stock Register</div>
<p class="page-sub mb-0">Jumla ya malisho yaliyobaki: <b><?= number_format($totalRemaining) ?> kg</b>
     <?php if ($lowCount > 0): ?> &mdash; <span style="color:#C00000;font-weight:700;"><?= $lowCount ?> aina ziko chini ya kiwango</span><?php endif; ?>
</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Stock' : 'Ongeza Aina Mpya ya Malisho' ?></h6></div>
    <div class="card-body">
        <form method="post" action="feed.php<?= isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Aina ya Malisho</label>
                    <input type="text" name="feed_type" value="<?= h($editRow['feed_type'] ?? '') ?>" placeholder="mfano: Dairy Meal" required>
                </div>
                <div class="field">
                    <label>Kiasi Kilichobaki (kg)</label>
                    <input type="number" step="0.01" min="0" name="remaining_kg" value="<?= h($editRow['remaining_kg'] ?? 0) ?>" required>
                </div>
                <div class="field">
                    <label>Kiwango cha Tahadhari (kg)</label>
                    <input type="number" step="0.01" min="0" name="min_stock_alert" value="<?= h($editRow['min_stock_alert'] ?? 200) ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza' ?></button>
                <?php if ($editRow): ?><a href="feed.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Stock Iliyopo</h6></div>
    <div class="card-body">
        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5">Hakuna aina ya malisho bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Aina</th>
                            <th>Kilichobaki</th>
                            <th>Kiwango cha Tahadhari</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): $low = $r['remaining_kg'] < $r['min_stock_alert']; ?>
                            <tr style="<?= $low ? 'background:#FDEDEE' : '' ?>">
                                <td><?= h($r['feed_type']) ?></td>
                                <td><b><?= number_format($r['remaining_kg'], 1) ?> kg</b></td>
                                <td><?= number_format($r['min_stock_alert'], 1) ?> kg</td>
                                <td><?= $low ? '<span class="badge badge-red">CHINI YA KIWANGO</span>' : '<span class="badge badge-green">OK</span>' ?></td>
                                <td class="row-actions">
                                    <a href="feed.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">Hariri</a>
                                    <form method="post" action="feed.php" data-confirm="Futa rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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