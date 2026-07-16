<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();
$flash = '';
$flashType = 'success';

/* ---------- Save new invoice ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa. Jaribu tena.';
        $flashType = 'error';
    } else {
        $invDate   = $_POST['invoice_date'] ?? date('Y-m-d');
        $customer  = trim($_POST['customer_name'] ?? '');
        $phone     = trim($_POST['customer_phone'] ?? '');
        $method    = $_POST['payment_method'] ?? 'Cash';
        $descs     = $_POST['desc'] ?? [];
        $qtys      = $_POST['qty'] ?? [];
        $prices    = $_POST['price'] ?? [];

        $total = 0;
        $items = [];
        foreach ($descs as $i => $desc) {
            $desc  = trim($desc);
            $qty   = (float)($qtys[$i] ?? 0);
            $price = (float)($prices[$i] ?? 0);
            if ($desc === '' || $qty <= 0 || $price <= 0) continue;
            $items[] = [$desc, $qty, $price];
            $total  += $qty * $price;
        }

        if (empty($items)) {
            $flash = 'Ongeza angalau bidhaa moja yenye maelezo, idadi na bei.';
            $flashType = 'error';
        } else {
            // Auto-generate invoice number
            $lastId = $pdo->query("SELECT MAX(id) FROM invoices")->fetchColumn() ?? 0;
            $invNo  = 'RC-' . str_pad((int)$lastId + 1, 4, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare("INSERT INTO invoices (invoice_no, invoice_date, customer_name, customer_phone, payment_method, total_amount, created_by) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$invNo, $invDate, $customer, $phone, $method, $total, $user['full_name']]);
            $invId = $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, unit_price) VALUES (?,?,?,?)");
            foreach ($items as [$desc, $qty, $price]) {
                $itemStmt->execute([$invId, $desc, $qty, $price]);
            }

            header("Location: invoice.php?print=$invId");
            exit;
        }
    }
}

/* ---------- Print mode ---------- */
$printMode = isset($_GET['print']) && (int)$_GET['print'] > 0;
$printInv  = null;
$printItems = [];

if ($printMode) {
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmt->execute([(int)$_GET['print']]);
    $printInv = $stmt->fetch();
    if ($printInv) {
        $stmt2 = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
        $stmt2->execute([$printInv['id']]);
        $printItems = $stmt2->fetchAll();
    }
}

/* ---------- Recent invoices list ---------- */
$recentInvoices = $pdo->query("SELECT * FROM invoices ORDER BY id DESC LIMIT 30")->fetchAll();
?>
<?php if (!$printMode): ?>
<?php $activePage = 'invoice.php'; $pageTitle = 'Invoice / Receipt';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>
<?php endif; ?>

<?php if ($printMode && $printInv): ?>
<!-- ===== PRINT VIEW ===== -->
<div class="container print-area">
  <div class="no-print" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;">
    <button class="print-btn" onclick="window.print()">&#128424; Chapisha (Print)</button>
    <a href="invoice.php" class="btn btn-secondary btn-sm no-print">&#8592; Rudi</a>
  </div>
  <div class="invoice-box">
    <div class="inv-head">
      <div>
        <div class="inv-farm-name"><?= h(FARM_NAME) ?></div>
        <div style="font-size:12.5px;color:#595959;margin-top:3px;">Shamba linalofanya kazi kwa tija</div>
      </div>
      <div class="inv-badge">RECEIPT / RISITI</div>
    </div>
    <div class="inv-meta">
      <div><span>Namba ya Risiti:</span><br><b><?= h($printInv['invoice_no']) ?></b></div>
      <div><span>Tarehe:</span><br><b><?= h(date('d/m/Y', strtotime($printInv['invoice_date']))) ?></b></div>
      <div><span>Mteja:</span><br><b><?= h($printInv['customer_name'] ?: '-') ?></b></div>
      <div><span>Simu:</span><br><b><?= h($printInv['customer_phone'] ?: '-') ?></b></div>
      <div><span>Njia ya Malipo:</span><br><b><?= h($printInv['payment_method']) ?></b></div>
      <div><span>Ilitayarishwa na:</span><br><b><?= h($printInv['created_by']) ?></b></div>
    </div>
    <table class="inv-table">
      <thead><tr><th>#</th><th>Maelezo</th><th>Idadi</th><th>Bei/Unit</th><th>Jumla</th></tr></thead>
      <tbody>
        <?php foreach ($printItems as $i => $item): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($item['description']) ?></td>
            <td><?= number_format($item['quantity'], 1) ?></td>
            <td><?= number_format($item['unit_price']) ?></td>
            <td><?= number_format($item['line_total']) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="inv-total-row">
          <td colspan="4" style="text-align:right;">JUMLA YA KULIPA (TZS)</td>
          <td><?= number_format($printInv['total_amount']) ?></td>
        </tr>
      </tbody>
    </table>
    <div class="inv-footer">
      <div><div class="inv-sign-line">Aliyopokea: ___________________</div></div>
      <div><div class="inv-sign-line">Sahihi ya Mteja: _______________</div></div>
    </div>
    <div class="inv-thank">Asante kwa biashara yako! — <?= h(FARM_NAME) ?></div>
  </div>
</div>

<?php else: ?>
<!-- ===== CREATE MODE ===== -->

<!-- Mobile Responsive CSS -->
<style>
    /* Item rows - mobile responsive */
    .item-rows {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 10px;
    }
    
    .item-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 8px;
        align-items: center;
    }
    
    .item-row input {
        width: 100%;
        padding: 6px 8px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 14px;
    }
    
    .item-row input:focus {
        border-color: #1a237e;
        outline: none;
    }
    
    .del-row-btn {
        background: #c62828;
        color: white;
        border: none;
        border-radius: 6px;
        width: 32px;
        height: 32px;
        font-size: 18px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .del-row-btn:hover {
        background: #b71c1c;
    }
    
    .add-row-btn {
        background: #2e7d32;
        color: white;
        border: none;
        border-radius: 6px;
        padding: 8px 16px;
        font-size: 14px;
        cursor: pointer;
        width: auto;
    }
    
    .add-row-btn:hover {
        background: #1b5e20;
    }
    
    /* Item header row */
    .item-header {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 8px;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #595959;
        padding: 0 4px;
    }
    
    .item-header span:last-child {
        visibility: hidden;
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
        
        .item-row {
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .item-row input {
            font-size: 13px;
            padding: 8px;
        }
        
        .item-row input:nth-child(1) {
            grid-column: span 2;
        }
        
        .del-row-btn {
            width: 36px;
            height: 36px;
            font-size: 20px;
        }
        
        .item-header {
            display: none;
        }
        
        .add-row-btn {
            width: 100%;
        }
        
        .no-print {
            flex-direction: column;
        }
        
        .no-print .print-btn,
        .no-print .btn {
            width: 100%;
            text-align: center;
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

<div class="page-title">Invoice / Receipt</div>
<p class="page-sub mb-0">Tengeneza risiti mpya — itahifadhiwa na uweze kuichapisha.</p>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h6>Risiti Mpya</h6></div>
    <div class="card-body">
        <form method="post" action="invoice.php" id="invForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <div class="form-grid">
                <div class="field">
                    <label>Tarehe</label>
                    <input type="date" name="invoice_date" value="<?= h(todayYMD()) ?>" required>
                </div>
                <div class="field">
                    <label>Jina la Mteja</label>
                    <input type="text" name="customer_name" placeholder="mfano: Mzee Kessy">
                </div>
                <div class="field">
                    <label>Simu ya Mteja</label>
                    <input type="text" name="customer_phone" placeholder="+255...">
                </div>
                <div class="field">
                    <label>Njia ya Malipo</label>
                    <select name="payment_method">
                        <option>Cash</option>
                        <option>Bank</option>
                        <option>Mobile Money</option>
                    </select>
                </div>
            </div>

            <div style="margin-top:18px;margin-bottom:8px;font-weight:700;color:#1F4E78;">Bidhaa / Items</div>
            <div class="item-header">
                <span>Maelezo</span><span>Idadi</span><span>Bei (TZS)</span><span></span>
            </div>
            <div class="item-rows" id="itemRows">
                <?php for ($x = 0; $x < 5; $x++): ?>
                    <div class="item-row">
                        <input type="text" name="desc[]" placeholder="mfano: Nguruwe 1">
                        <input type="number" name="qty[]" step="0.01" min="0" value="1">
                        <input type="number" name="price[]" step="0.01" min="0" value="0">
                        <button type="button" class="del-row-btn" onclick="removeRow(this)">&#215;</button>
                    </div>
                <?php endfor; ?>
            </div>
            <button type="button" class="add-row-btn" onclick="addRow()">+ Ongeza Mstari</button>

            <div class="form-actions" style="margin-top:16px;">
                <button type="submit" class="btn btn-primary btn-sm">Hifadhi na Chapisha Risiti</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6>Risiti za Hivi Karibuni</h6></div>
    <div class="card-body">
        <?php if (count($recentInvoices) === 0): ?>
            <div class="empty-state py-5">Hakuna risiti bado.</div>
        <?php else: ?>
            <!-- Responsive table wrapper with horizontal scroll -->
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Namba</th>
                            <th>Tarehe</th>
                            <th>Mteja</th>
                            <th>Jumla</th>
                            <th>Njia</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentInvoices as $inv): ?>
                            <tr>
                                <td><b><?= h($inv['invoice_no']) ?></b></td>
                                <td><?= h(date('d/m/Y', strtotime($inv['invoice_date']))) ?></td>
                                <td><?= h($inv['customer_name']) ?></td>
                                <td><b><?= number_format($inv['total_amount']) ?></b></td>
                                <td><?= h($inv['payment_method']) ?></td>
                                <td><a href="invoice.php?print=<?= (int)$inv['id'] ?>" class="btn-action btn-edit">Chapisha</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?></div>

<?php endif; ?>

<script>
function addRow() {
    var rows = document.getElementById('itemRows');
    var div = document.createElement('div');
    div.className = 'item-row';
    div.innerHTML = '<input type="text" name="desc[]" placeholder="Maelezo"><input type="number" name="qty[]" step="0.01" min="0" value="1"><input type="number" name="price[]" step="0.01" min="0" value="0"><button type="button" class="del-row-btn" onclick="removeRow(this)">&#215;</button>';
    rows.appendChild(div);
}

function removeRow(btn) {
    var rows = document.getElementById('itemRows');
    if (rows.children.length > 1) btn.parentElement.remove();
}
</script>

<?php require __DIR__ . '/includes/layout_end.php'; ?>