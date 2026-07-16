<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin', 'Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';
$userId = (int)($_SESSION['user_id'] ?? 0);

// Get cattle list for dropdown
$cattle = $pdo->query("SELECT id, CONCAT('CT-', LPAD(id,3,'0'), ' (', COALESCE(breed,'?'), ' - ', COALESCE(tag_number,'?'), ')') AS label FROM cattle ORDER BY id")->fetchAll();

// Get veterinarians list
$vets = $pdo->query("SELECT id, name FROM veterinarians ORDER BY name")->fetchAll();

/* ---------- Handle Save ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'CSRF error. Jaribu tena.';
        $flashType = 'error';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $cattleId = (int)$_POST['cattle_id'];
        $eventDate = $_POST['event_date'] ?: date('Y-m-d');
        $eventType = $_POST['event_type'] ?? 'Vaccination';
        $description = trim($_POST['description'] ?? '');
        $medicine = trim($_POST['medicine'] ?? '');
        $veterinarianId = !empty($_POST['veterinarian_id']) ? (int)$_POST['veterinarian_id'] : null;
        $veterinarianName = trim($_POST['veterinarian_name'] ?? '');
        $cost = (float)($_POST['cost'] ?? 0);
        $withdrawalDays = (int)($_POST['withdrawal_days'] ?? 0);
        $nextDueDate = $_POST['next_due_date'] ?: null;
        $notes = trim($_POST['notes'] ?? '');

        if ($id > 0) {
            // Update
            $stmt = $pdo->prepare("UPDATE cattle_health SET 
                cattle_id = ?, event_date = ?, event_type = ?, description = ?, 
                medicine = ?, veterinarian_id = ?, veterinarian_name = ?, 
                cost = ?, withdrawal_days = ?, next_due_date = ?, notes = ?,
                updated_by = ?, updated_at = NOW()
                WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([
                $cattleId, $eventDate, $eventType, $description,
                $medicine, $veterinarianId, $veterinarianName,
                $cost, $withdrawalDays, $nextDueDate, $notes,
                $userId, $id
            ]);
            
            // Handle file uploads
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                handleAttachments($pdo, $id, $_FILES['attachments'], $userId);
            }
            
            $flash = 'Rekodi ya afya imesasishwa.';
            $flashType = 'success';
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO cattle_health (
                cattle_id, event_date, event_type, description, 
                medicine, veterinarian_id, veterinarian_name, 
                cost, withdrawal_days, next_due_date, notes,
                created_by, updated_by
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $cattleId, $eventDate, $eventType, $description,
                $medicine, $veterinarianId, $veterinarianName,
                $cost, $withdrawalDays, $nextDueDate, $notes,
                $userId, $userId
            ]);
            $newId = $pdo->lastInsertId();
            
            // Handle file uploads
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                handleAttachments($pdo, $newId, $_FILES['attachments'], $userId);
            }
            
            // Log expense if cost > 0
            if ($cost > 0) {
                logHealthExpense($pdo, $newId, $cattleId, $cost, $description, $userId);
            }
            
            // Create reminder if next_due_date is set
            if ($nextDueDate) {
                createHealthReminder($pdo, $newId, $cattleId, $eventType, $nextDueDate, $userId);
            }
            
            $flash = 'Rekodi mpya ya afya imeongezwa.';
            $flashType = 'success';
        }
    }
}

/* ---------- Handle Soft Delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("UPDATE cattle_health SET deleted_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt->execute([$userId, (int)$_POST['id']]);
        $flash = 'Rekodi imeondolewa kwenye orodha kuu.';
        $flashType = 'success';
    }
}

/* ---------- Load edit record ---------- */
$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM cattle_health WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

/* ---------- Pagination ---------- */
$page = (int)($_GET['page'] ?? 1);
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Filters
$filterType = $_GET['filter_type'] ?? '';
$filterCattle = $_GET['filter_cattle'] ?? '';

$whereClause = "WHERE h.deleted_at IS NULL";
$params = [];

if ($filterType) {
    $whereClause .= " AND h.event_type = ?";
    $params[] = $filterType;
}
if ($filterCattle) {
    $whereClause .= " AND h.cattle_id = ?";
    $params[] = (int)$filterCattle;
}

// Count total
$countSql = "SELECT COUNT(*) FROM cattle_health h $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Fetch records with pagination
$sql = "SELECT h.*, c.tag_number, c.breed, c.category,
        CONCAT('CT-', LPAD(h.cattle_id,3,'0')) AS cattle_tag,
        v.name AS vet_name
        FROM cattle_health h 
        LEFT JOIN cattle c ON c.id = h.cattle_id 
        LEFT JOIN veterinarians v ON v.id = h.veterinarian_id
        $whereClause
        ORDER BY h.event_date DESC, h.id DESC 
        LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Due soon records (all, not just paginated)
$dueSql = "SELECT h.*, c.tag_number 
           FROM cattle_health h 
           LEFT JOIN cattle c ON c.id = h.cattle_id 
           WHERE h.deleted_at IS NULL 
           AND h.next_due_date IS NOT NULL 
           AND h.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
           AND h.next_due_date >= CURDATE()
           ORDER BY h.next_due_date";
$dueStmt = $pdo->query($dueSql);
$dueSoon = $dueStmt->fetchAll();

/* ---------- Helper Functions ---------- */
function handleAttachments($pdo, $healthId, $files, $userId) {
    $uploadDir = __DIR__ . '/uploads/health/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg', 
                     'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    
    foreach ($files['tmp_name'] as $key => $tmpName) {
        if ($files['error'][$key] !== UPLOAD_ERR_OK) continue;
        
        $fileType = mime_content_type($tmpName);
        if (!in_array($fileType, $allowedTypes)) continue;
        
        $fileName = basename($files['name'][$key]);
        $safeName = 'health_' . time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $fileName);
        $filePath = $uploadDir . $safeName;
        
        if (move_uploaded_file($tmpName, $filePath)) {
            $stmt = $pdo->prepare("INSERT INTO health_documents 
                (health_record_id, document_type, file_path, file_name, file_size, uploaded_by) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $healthId,
                $_POST['document_type'] ?? 'Other',
                'uploads/health/' . $safeName,
                $fileName,
                $files['size'][$key],
                $userId
            ]);
        }
    }
}

function logHealthExpense($pdo, $healthId, $cattleId, $amount, $description, $userId) {
    // Check if expenses table exists
    try {
        $stmt = $pdo->prepare("INSERT INTO expenses 
            (category, description, amount, expense_date, related_id, related_type, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'Veterinary',
            'Health: ' . $description . ' (CT-' . str_pad($cattleId, 3, '0', STR_PAD_LEFT) . ')',
            $amount,
            date('Y-m-d'),
            $healthId,
            'health_record',
            $userId
        ]);
    } catch (PDOException $e) {
        // Table might not exist yet - silently skip
    }
}

function createHealthReminder($pdo, $healthId, $cattleId, $eventType, $dueDate, $userId) {
    try {
        $stmt = $pdo->prepare("INSERT INTO health_reminders 
            (health_record_id, cattle_id, reminder_date, reminder_type, message, created_by) 
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $healthId,
            $cattleId,
            $dueDate,
            $eventType,
            'Chanjo/Matibabu ya ' . $eventType . ' imekaribia kwa CT-' . str_pad($cattleId, 3, '0', STR_PAD_LEFT),
            $userId
        ]);
    } catch (PDOException $e) {
        // Table might not exist yet - silently skip
    }
}

function getEventTypeBadge($type) {
    $map = [
        'Vaccination' => ['class' => 'badge-vaccination', 'icon' => '💉'],
        'Deworming' => ['class' => 'badge-deworming', 'icon' => '🐛'],
        'Disease' => ['class' => 'badge-disease', 'icon' => '🤒'],
        'Treatment' => ['class' => 'badge-treatment', 'icon' => '💊'],
        'Checkup' => ['class' => 'badge-checkup', 'icon' => '🩺'],
        'Surgery' => ['class' => 'badge-surgery', 'icon' => '🔪'],
        'Pregnancy Test' => ['class' => 'badge-pregnancy', 'icon' => '🤰'],
        'Birth' => ['class' => 'badge-birth', 'icon' => '🐄'],
        'Injury' => ['class' => 'badge-injury', 'icon' => '🤕'],
        'Other' => ['class' => 'badge-other', 'icon' => '📋']
    ];
    return $map[$type] ?? ['class' => 'badge-other', 'icon' => '📋'];
}
?>
<?php $activePage = 'cattle_health.php'; $pageTitle = 'Cattle Health';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>

<style>
    /* Statistics Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }
    .stat-card {
        background: white;
        padding: 15px 20px;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border-left: 4px solid #3498db;
    }
    .stat-number { font-size: 28px; font-weight: bold; color: #2c3e50; }
    .stat-label { font-size: 13px; color: #7f8c8d; margin-top: 5px; }
    .stat-card.vaccine { border-left-color: #2ecc71; }
    .stat-card.disease { border-left-color: #e74c3c; }
    .stat-card.treatment { border-left-color: #f39c12; }
    .stat-card.due { border-left-color: #e67e22; }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }
    .badge-vaccination { background: #d4edda; color: #155724; }
    .badge-deworming { background: #d1ecf1; color: #0c5460; }
    .badge-disease { background: #f8d7da; color: #721c24; }
    .badge-treatment { background: #fff3cd; color: #856404; }
    .badge-checkup { background: #e8daef; color: #6c3483; }
    .badge-surgery { background: #f5b7b1; color: #7b2d26; }
    .badge-pregnancy { background: #d5f5e3; color: #1a6e3b; }
    .badge-birth { background: #fdebd0; color: #935e38; }
    .badge-injury { background: #fadbd8; color: #922b21; }
    .badge-other { background: #e2e3e5; color: #383d41; }
    
    /* Table responsive */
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
    
    /* Filter bar */
    .filter-bar {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }
    .filter-bar select {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: white;
    }
    
    .row-actions {
        display: flex;
        gap: 5px;
        flex-wrap: nowrap;
    }
    .btn-action {
        padding: 4px 12px;
        border-radius: 4px;
        border: none;
        font-size: 12px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .btn-edit { background: #3498db; color: white; }
    .btn-edit:hover { background: #2980b9; color: white; }
    .btn-del { background: #e74c3c; color: white; }
    .btn-del:hover { background: #c0392b; color: white; }
    .btn-view { background: #2ecc71; color: white; }
    .btn-view:hover { background: #27ae60; color: white; }
    
    /* Pagination */
    .pagination {
        display: flex;
        gap: 5px;
        margin-top: 15px;
        flex-wrap: wrap;
    }
    .page-link {
        padding: 8px 14px;
        border: 1px solid #ddd;
        border-radius: 6px;
        text-decoration: none;
        color: #333;
        background: white;
    }
    .page-link:hover { background: #f0f0f0; }
    .page-link.active {
        background: #3498db;
        color: white;
        border-color: #3498db;
    }
    
    /* Flash types */
    .flash-warning {
        background: #fff3cd;
        border-color: #ffc107;
        color: #856404;
    }
    .flash-success {
        background: #d4edda;
        border-color: #28a745;
        color: #155724;
    }
    .flash-error {
        background: #f8d7da;
        border-color: #dc3545;
        color: #721c24;
    }
    .flash-info {
        background: #d1ecf1;
        border-color: #17a2b8;
        color: #0c5460;
    }
    
    /* Mobile */
    @media (max-width: 768px) {
        .stats-grid { grid-template-columns: repeat(3, 1fr); }
        .stat-number { font-size: 20px; }
        .filter-bar { flex-direction: column; }
        .filter-bar select { width: 100%; }
        .form-grid { grid-template-columns: 1fr !important; }
        .form-actions { flex-wrap: wrap; }
        .form-actions .btn { width: 100%; margin-bottom: 8px; }
    }
    @media (max-width: 480px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
        .stat-card { padding: 10px; }
        .stat-number { font-size: 18px; }
        .table-responsive-wrapper table { min-width: 780px; font-size: 12px; }
        .table-responsive-wrapper td,
        .table-responsive-wrapper th { padding: 6px 4px; white-space: nowrap; }
        .btn-action { font-size: 11px; padding: 2px 6px; }
        .row-actions { flex-wrap: wrap; gap: 3px; }
        .badge { font-size: 10px; padding: 2px 6px; }
    }
</style>

<!-- Page Header -->
<div class="page-header">
    <div>
        <div class="page-title">🏥 Cattle Health Register</div>
        <p class="page-sub mb-0">Chanjo, magonjwa, matibabu na rekodi za afya za ng'ombe.</p>
    </div>
    <div>
        <a href="cattle_health.php?export=csv" class="btn btn-secondary btn-sm">📥 CSV</a>
        <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print</button>
    </div>
</div>

<!-- Statistics -->
<?php
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM cattle_health WHERE deleted_at IS NULL")->fetchColumn(),
    'vaccinations' => $pdo->query("SELECT COUNT(*) FROM cattle_health WHERE deleted_at IS NULL AND event_type='Vaccination'")->fetchColumn(),
    'diseases' => $pdo->query("SELECT COUNT(*) FROM cattle_health WHERE deleted_at IS NULL AND event_type='Disease'")->fetchColumn(),
    'treatments' => $pdo->query("SELECT COUNT(*) FROM cattle_health WHERE deleted_at IS NULL AND event_type IN ('Treatment','Surgery')")->fetchColumn(),
    'due' => count($dueSoon),
];
?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?= $stats['total'] ?></div>
        <div class="stat-label">📋 Jumla ya Rekodi</div>
    </div>
    <div class="stat-card vaccine">
        <div class="stat-number"><?= $stats['vaccinations'] ?></div>
        <div class="stat-label">💉 Chanjo</div>
    </div>
    <div class="stat-card disease">
        <div class="stat-number"><?= $stats['diseases'] ?></div>
        <div class="stat-label">🤒 Magonjwa</div>
    </div>
    <div class="stat-card treatment">
        <div class="stat-number"><?= $stats['treatments'] ?></div>
        <div class="stat-label">💊 Matibabu</div>
    </div>
    <div class="stat-card due">
        <div class="stat-number"><?= $stats['due'] ?></div>
        <div class="stat-label">⏰ Inakaribia</div>
    </div>
</div>

<!-- Alerts -->
<?php if (count($dueSoon) > 0): ?>
    <div class="flash flash-warning">
        ⚠️ <strong>Chanjo/Matibabu <?= count($dueSoon) ?> yanastahili ndani ya siku 30!</strong>
        <div style="margin-top:5px; font-size:13px;">
            <?php foreach (array_slice($dueSoon, 0, 3) as $r): ?>
                <div>• CT-<?= str_pad($r['cattle_id'],3,'0',STR_PAD_LEFT) ?> - <?= h($r['event_type']) ?> inastahili <?= h(date('d/m/Y', strtotime($r['next_due_date']))) ?></div>
            <?php endforeach; ?>
            <?php if (count($dueSoon) > 3): ?>
                <div>... na <?= count($dueSoon) - 3 ?> nyingine</div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($flash): ?>
    <div class="flash <?= $flashType ?>"><?= h($flash) ?></div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header"><h6><?= $editRow ? '✏️ Hariri Rekodi' : '➕ Ongeza Rekodi Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="cattle_health.php<?= isset($_GET['edit'])?'?edit='.(int)$_GET['edit']:'' ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            
            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div class="field">
                    <label>Ng'ombe *</label>
                    <select name="cattle_id" required>
                        <option value="">— Chagua —</option>
                        <?php foreach ($cattle as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($editRow['cattle_id'] ?? '') == $c['id'] ? 'selected':'' ?>>
                                <?= h($c['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Tarehe *</label>
                    <input type="date" name="event_date" value="<?= h($editRow['event_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="field">
                    <label>Aina ya Tukio *</label>
                    <select name="event_type" required>
                        <?php 
                        $eventTypes = [
                            'Vaccination' => '💉 Chanjo',
                            'Deworming' => '🐛 Kudumisha',
                            'Disease' => '🤒 Ugonjwa',
                            'Treatment' => '💊 Matibabu',
                            'Checkup' => '🩺 Ukaguzi',
                            'Surgery' => '🔪 Upasuaji',
                            'Pregnancy Test' => '🤰 Mtihani wa Mimba',
                            'Birth' => '🐄 Kuzaliwa',
                            'Injury' => '🤕 Jeraha',
                            'Other' => '📋 Nyingine'
                        ];
                        foreach ($eventTypes as $value => $label): 
                        ?>
                            <option value="<?= $value ?>" <?= ($editRow['event_type'] ?? '') === $value ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Maelezo</label>
                    <input type="text" name="description" value="<?= h($editRow['description'] ?? '') ?>" placeholder="mfano: FMD Vaccine">
                </div>
                <div class="field">
                    <label>Dawa Iliyotumika</label>
                    <input type="text" name="medicine" value="<?= h($editRow['medicine'] ?? '') ?>" placeholder="mfano: Antibiotic">
                </div>
                <div class="field">
                    <label>Daktari wa Mifugo</label>
                    <select name="veterinarian_id">
                        <option value="">— Chagua Daktari —</option>
                        <?php foreach ($vets as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= ($editRow['veterinarian_id'] ?? '') == $v['id'] ? 'selected' : '' ?>>
                                <?= h($v['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="veterinarian_name" value="<?= h($editRow['veterinarian_name'] ?? '') ?>" placeholder="Au ingiza jina" style="margin-top:5px; width:100%;">
                </div>
                <div class="field">
                    <label>Gharama (TZS)</label>
                    <input type="number" step="0.01" min="0" name="cost" value="<?= h($editRow['cost'] ?? 0) ?>" placeholder="0">
                </div>
                <div class="field">
                    <label>Siku za Kutolewa</label>
                    <input type="number" min="0" name="withdrawal_days" value="<?= h($editRow['withdrawal_days'] ?? 0) ?>" placeholder="0">
                    <small class="text-muted">Siku za kusubiri kabla ya kuvuna maziwa/nyama</small>
                </div>
                <div class="field">
                    <label>Tarehe Inayofuata</label>
                    <input type="date" name="next_due_date" value="<?= h($editRow['next_due_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Aina ya Dokumenti</label>
                    <select name="document_type">
                        <option value="Other">Nyingine</option>
                        <option value="Prescription">Dawa</option>
                        <option value="Invoice">Invoice</option>
                        <option value="Lab Report">Matokeo ya Maabara</option>
                        <option value="Vaccination Card">Kadi ya Chanjo</option>
                        <option value="X-Ray">X-Ray</option>
                    </select>
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label>Viambatisho (Dokumenti)</label>
                    <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    <small class="text-muted">Weka ripoti, maagizo, au invoice (PDF, JPG, PNG, DOC)</small>
                    <?php if ($editRow): ?>
                        <?php
                        $docs = $pdo->prepare("SELECT * FROM health_documents WHERE health_record_id = ?");
                        $docs->execute([$editRow['id']]);
                        $docFiles = $docs->fetchAll();
                        ?>
                        <?php if ($docFiles): ?>
                            <div style="margin-top:10px;">
                                <strong>Dokumenti zilizopo:</strong>
                                <?php foreach ($docFiles as $doc): ?>
                                    <div style="display:inline-block; margin:5px; padding:5px 10px; background:#f0f0f0; border-radius:4px;">
                                        <a href="<?= h($doc['file_path']) ?>" target="_blank">📎 <?= h($doc['file_name']) ?></a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label>Maelezo ya Ziada</label>
                    <textarea name="notes" rows="2" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;"><?= h($editRow['notes'] ?? '') ?></textarea>
                </div>
            </div>
            
            <div class="form-actions" style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary"><?= $editRow ? '💾 Hifadhi' : '➕ Ongeza Rekodi' ?></button>
                <?php if ($editRow): ?>
                    <a href="cattle_health.php" class="btn btn-secondary">❌ Ghairi</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Health Records List -->
<div class="card">
    <div class="card-header">
        <h6>📋 Historia ya Afya (<?= number_format($totalRecords) ?>)</h6>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <div class="filter-bar">
            <select name="filter_type" onchange="this.form.submit()">
                <option value="">Aina Zote</option>
                <?php foreach (array_keys($eventTypes) as $type): ?>
                    <option value="<?= $type ?>" <?= $filterType === $type ? 'selected' : '' ?>>
                        <?= $type ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="filter_cattle" onchange="this.form.submit()">
                <option value="">Ng'ombe Wote</option>
                <?php foreach ($cattle as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filterCattle == $c['id'] ? 'selected' : '' ?>>
                        <?= h($c['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="cattle_health.php" class="btn btn-secondary btn-sm">Ondoa Filters</a>
        </div>

        <?php if (!$rows): ?>
            <div class="empty-state py-5 text-center">
                <p style="font-size:18px; color:#999;">🏥 Hakuna rekodi bado.</p>
                <p class="text-muted">Ongeza rekodi ya afya kwa fomu hapo juu.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tarehe</th>
                            <th>Ng'ombe</th>
                            <th>Aina</th>
                            <th>Maelezo</th>
                            <th>Dawa</th>
                            <th>Daktari</th>
                            <th>Gharama</th>
                            <th>Due Tena</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $badge = getEventTypeBadge($r['event_type']);
                            $isDue = $r['next_due_date'] && strtotime($r['next_due_date']) <= strtotime('+30 days') && strtotime($r['next_due_date']) >= strtotime('today');
                            $isOverdue = $r['next_due_date'] && strtotime($r['next_due_date']) < strtotime('today');
                        ?>
                            <tr style="<?= $isOverdue ? 'background:#FFE8E8;' : ($isDue ? 'background:#FFF6E0;' : '') ?>">
                                <td><?= h(date('d/m/Y', strtotime($r['event_date']))) ?></td>
                                <td>
                                    <strong><?= h($r['cattle_tag'] ?? 'CT-' . str_pad($r['cattle_id'], 3, '0', STR_PAD_LEFT)) ?></strong>
                                    <?= h($r['tag_number'] ?? '') ?>
                                    <?php if ($r['category']): ?>
                                        <span style="font-size:11px; color:#999;">(<?= h($r['category']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $badge['class'] ?>">
                                        <?= $badge['icon'] ?> <?= h($r['event_type']) ?>
                                    </span>
                                </td>
                                <td><?= h($r['description'] ?: '-') ?></td>
                                <td><?= h($r['medicine'] ?: '-') ?></td>
                                <td><?= h($r['vet_name'] ?? $r['veterinarian_name'] ?? '-') ?></td>
                                <td><?= number_format($r['cost']) ?></td>
                                <td>
                                    <?php if ($r['next_due_date']): ?>
                                        <?= h(date('d/m/Y', strtotime($r['next_due_date']))) ?>
                                        <?php if ($isOverdue): ?>
                                            <span class="badge badge-disease">⚠️ Imechelewa</span>
                                        <?php elseif ($isDue): ?>
                                            <span class="badge badge-treatment">⏰ Inakaribia</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="row-actions">
                                    <a href="cattle_health.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">✏️</a>
                                    <form method="post" action="cattle_health.php" data-confirm="Una uhakika unataka kufuta rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn-action btn-del">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&filter_type=<?= urlencode($filterType) ?>&filter_cattle=<?= urlencode($filterCattle) ?>" class="page-link">‹ Prev</a>
                    <?php endif; ?>
                    
                    <?php 
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    for ($i = $startPage; $i <= $endPage; $i++): 
                    ?>
                        <a href="?page=<?= $i ?>&filter_type=<?= urlencode($filterType) ?>&filter_cattle=<?= urlencode($filterCattle) ?>" class="page-link <?= $i == $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&filter_type=<?= urlencode($filterType) ?>&filter_cattle=<?= urlencode($filterCattle) ?>" class="page-link">Next ›</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="footnote mt-4 text-center text-muted">
    &copy; <?= date('Y') ?> <?= h(FARM_NAME) ?> - Cattle Health Management System v2.0
</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>