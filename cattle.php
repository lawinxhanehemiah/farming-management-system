<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin', 'Manager']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

// Handle AJAX requests for statistics
if (isset($_GET['ajax']) && $_GET['ajax'] === 'stats') {
    header('Content-Type: application/json');
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM cattle")->fetchColumn(),
        'cows' => $pdo->query("SELECT COUNT(*) FROM cattle WHERE category='Cow'")->fetchColumn(),
        'bulls' => $pdo->query("SELECT COUNT(*) FROM cattle WHERE category='Bull'")->fetchColumn(),
        'calves' => $pdo->query("SELECT COUNT(*) FROM cattle WHERE category='Calf'")->fetchColumn(),
        'pregnant' => $pdo->query("SELECT COUNT(*) FROM cattle WHERE pregnancy_status='Pregnant'")->fetchColumn(),
        'sick' => $pdo->query("SELECT COUNT(*) FROM cattle WHERE health_status IN ('Sick','Treatment')")->fetchColumn(),
        'due_vaccination' => $pdo->query("
            SELECT COUNT(*) FROM cattle c 
            LEFT JOIN health_records h ON c.id = h.cattle_id AND h.record_type = 'Vaccination'
            WHERE h.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            OR c.vaccination_status IN ('Due','Overdue')
        ")->fetchColumn()
    ];
    echo json_encode($stats);
    exit;
}

/* ---------- Handle Add / Update ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $flash = 'Ombi halikuthibitishwa (CSRF). Jaribu tena.';
        $flashType = 'error';
    } else {
        $id        = (int)($_POST['id'] ?? 0);
        $category  = $_POST['category'] ?? 'Cow';
        $breed     = trim($_POST['breed'] ?? '');
        $tag       = trim($_POST['tag_number'] ?? '');
        $sex       = $_POST['sex'] ?? 'Female';
        $dob       = $_POST['date_of_birth'] ?: null;
        $weight    = $_POST['weight_kg'] ?: null;
        $color     = trim($_POST['color'] ?? '');
        $preg      = $_POST['pregnancy_status'] ?? 'Unknown';
        $vacc      = $_POST['vaccination_status'] ?? 'Up to date';
        $health    = $_POST['health_status'] ?? 'Healthy';
        $status    = $_POST['status'] ?? 'Alive';
        $location  = trim($_POST['farm_location'] ?? '');
        $mother_id = $_POST['mother_id'] ? (int)$_POST['mother_id'] : null;
        $father_id = $_POST['father_id'] ? (int)$_POST['father_id'] : null;
        $purchase_date = $_POST['purchase_date'] ?: null;
        $purchase_price = $_POST['purchase_price'] ?: null;
        $current_value = $_POST['current_value'] ?: null;
        $notes     = trim($_POST['notes'] ?? '');
        $userId    = (int)($_SESSION['user_id'] ?? 0);

        // Handle image upload
        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/cattle/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'cattle_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                $imagePath = 'uploads/cattle/' . $filename;
            }
        }

        if ($id > 0) {
            // Update
            $sql = "UPDATE cattle SET 
                    category=?, breed=?, tag_number=?, sex=?, date_of_birth=?,
                    weight_kg=?, color=?, pregnancy_status=?, vaccination_status=?,
                    health_status=?, status=?, farm_location=?, mother_id=?,
                    father_id=?, purchase_date=?, purchase_price=?, current_value=?,
                    notes=?, updated_by=?
                    WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $category, $breed, $tag, $sex, $dob,
                $weight, $color, $preg, $vacc,
                $health, $status, $location, $mother_id,
                $father_id, $purchase_date, $purchase_price, $current_value,
                $notes, $userId, $id
            ]);
            
            // Update image if provided
            if ($imagePath) {
                $stmt = $pdo->prepare("UPDATE cattle SET image_path=? WHERE id=?");
                $stmt->execute([$imagePath, $id]);
            }
            
            $flash = 'Taarifa za ng\'ombe zimesasishwa.';
        } else {
            // Insert
            $sql = "INSERT INTO cattle (
                category, breed, tag_number, sex, date_of_birth,
                weight_kg, color, pregnancy_status, vaccination_status,
                health_status, status, farm_location, mother_id,
                father_id, purchase_date, purchase_price, current_value,
                image_path, notes, created_by, updated_by
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $category, $breed, $tag, $sex, $dob,
                $weight, $color, $preg, $vacc,
                $health, $status, $location, $mother_id,
                $father_id, $purchase_date, $purchase_price, $current_value,
                $imagePath, $notes, $userId, $userId
            ]);
            $id = $pdo->lastInsertId();
            $flash = 'Ng\'ombe mpya ameongezwa kwenye Register.';
        }
    }
}

/* ---------- Handle Delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_verify()) {
        $stmt = $pdo->prepare("DELETE FROM cattle WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Rekodi imefutwa.';
    }
}

/* ---------- Load record for editing ---------- */
$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM cattle WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

/* ---------- Search and Filter ---------- */
$searchTerm = $_GET['search'] ?? '';
$filterCategory = $_GET['filter_category'] ?? '';
$filterStatus = $_GET['filter_status'] ?? '';
$filterHealth = $_GET['filter_health'] ?? '';

$sql = "SELECT * FROM cattle WHERE 1=1";
$params = [];

if ($searchTerm) {
    $sql .= " AND (tag_number LIKE ? OR breed LIKE ? OR category LIKE ?)";
    $params[] = "%$searchTerm%";
    $params[] = "%$searchTerm%";
    $params[] = "%$searchTerm%";
}
if ($filterCategory) {
    $sql .= " AND category = ?";
    $params[] = $filterCategory;
}
if ($filterStatus) {
    $sql .= " AND status = ?";
    $params[] = $filterStatus;
}
if ($filterHealth) {
    $sql .= " AND health_status = ?";
    $params[] = $filterHealth;
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

/* ---------- Get cattle list for dropdown (mother/father) ---------- */
$cattleList = $pdo->query("SELECT id, tag_number, category, breed FROM cattle ORDER BY tag_number")->fetchAll();

/* ---------- Helper Functions ---------- */
function pregBadge($status) {
    $map = ['Pregnant' => 'badge-green', 'Open' => 'badge-gold', 'Unknown' => 'badge-grey'];
    return '<span class="badge ' . ($map[$status] ?? 'badge-grey') . '">' . h($status) . '</span>';
}
function vaccBadge($status) {
    $map = ['Up to date' => 'badge-green', 'Due' => 'badge-gold', 'Overdue' => 'badge-red'];
    return '<span class="badge ' . ($map[$status] ?? 'badge-grey') . '">' . h($status) . '</span>';
}
function healthBadge($status) {
    $map = ['Healthy' => 'badge-green', 'Sick' => 'badge-red', 'Treatment' => 'badge-gold', 'Quarantine' => 'badge-purple'];
    return '<span class="badge ' . ($map[$status] ?? 'badge-grey') . '">' . h($status) . '</span>';
}
function statusBadge($status) {
    $map = ['Alive' => 'badge-green', 'Sold' => 'badge-blue', 'Dead' => 'badge-red'];
    return '<span class="badge ' . ($map[$status] ?? 'badge-grey') . '">' . h($status) . '</span>';
}
function calculateAge($dob) {
    if (!$dob) return 'Unknown';
    $birth = new DateTime($dob);
    $now = new DateTime();
    $diff = $birth->diff($now);
    $years = $diff->y;
    $months = $diff->m;
    if ($years > 0) return $years . 'y ' . $months . 'm';
    return $months . ' months';
}

/* ---------- Load dynamic stats via AJAX ---------- */
?>
<?php $activePage = 'cattle.php'; $pageTitle = 'Cattle Register - ' . h(FARM_NAME);
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>

<style>
    /* Statistics Grid */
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
        transition: transform 0.2s;
    }
    .stat-card:hover { transform: translateY(-3px); }
    .stat-number { font-size: 28px; font-weight: bold; color: #2c3e50; }
    .stat-label { font-size: 13px; color: #7f8c8d; margin-top: 5px; }
    .stat-card.cows { border-left-color: #2ecc71; }
    .stat-card.bulls { border-left-color: #e74c3c; }
    .stat-card.calves { border-left-color: #f39c12; }
    .stat-card.pregnant { border-left-color: #9b59b6; }
    .stat-card.sick { border-left-color: #e67e22; }
    .stat-card.vaccine { border-left-color: #1abc9c; }
    
    /* Search Bar */
    .search-bar { margin-bottom: 20px; }
    .search-form {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .search-input {
        flex: 1;
        min-width: 200px;
        padding: 10px 15px;
        border: 2px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
    }
    .search-input:focus {
        border-color: #3498db;
        outline: none;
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
    
    /* Table responsive */
    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .table-responsive-wrapper table {
        min-width: 800px;
        width: 100%;
    }
    .table-responsive-wrapper td,
    .table-responsive-wrapper th {
        padding: 10px 8px;
        vertical-align: middle;
    }
    
    /* Action buttons */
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
    
    /* Image thumbnail */
    .cattle-thumb {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid #ddd;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }
    .badge-green { background: #d4edda; color: #155724; }
    .badge-red { background: #f8d7da; color: #721c24; }
    .badge-gold { background: #fff3cd; color: #856404; }
    .badge-grey { background: #e2e3e5; color: #383d41; }
    .badge-blue { background: #d1ecf1; color: #0c5460; }
    .badge-purple { background: #e8daef; color: #6c3483; }
    
    /* Mobile */
    @media (max-width: 768px) {
        .stats-grid { grid-template-columns: repeat(3, 1fr); }
        .stat-number { font-size: 20px; }
        .search-form { flex-direction: column; }
        .search-input { min-width: auto; }
        .filter-bar { flex-direction: column; }
        .filter-bar select { width: 100%; }
        .row-actions { flex-wrap: wrap; }
    }
    @media (max-width: 480px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
        .stat-card { padding: 10px; }
        .stat-number { font-size: 18px; }
    }
</style>

<!-- Page Header -->
<div class="page-header">
    <div>
        <div class="page-title">🐄 Cattle Register</div>
        <p class="page-sub mb-0">Kumbukumbu kamili ya ng'ombe wote shambani</p>
    </div>
    <div>
        <a href="cattle.php?export=csv" class="btn btn-secondary btn-sm">📥 CSV</a>
        <a href="cattle.php?export=pdf" class="btn btn-secondary btn-sm">📄 PDF</a>
        <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print</button>
    </div>
</div>

<?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
<?php endif; ?>

<!-- Statistics Dashboard -->
<div class="stats-grid" id="statsContainer">
    <div class="stat-card">
        <div class="stat-number">...</div>
        <div class="stat-label">Jumla</div>
    </div>
    <div class="stat-card cows">
        <div class="stat-number">...</div>
        <div class="stat-label">Ng'ombe</div>
    </div>
    <div class="stat-card bulls">
        <div class="stat-number">...</div>
        <div class="stat-label">Madume</div>
    </div>
    <div class="stat-card calves">
        <div class="stat-number">...</div>
        <div class="stat-label">Ndama</div>
    </div>
    <div class="stat-card pregnant">
        <div class="stat-number">...</div>
        <div class="stat-label">Wajawazito</div>
    </div>
    <div class="stat-card sick">
        <div class="stat-number">...</div>
        <div class="stat-label">Wagonjwa</div>
    </div>
    <div class="stat-card vaccine">
        <div class="stat-number">...</div>
        <div class="stat-label">Chanjo Due</div>
    </div>
</div>

<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header"><h6><?= $editRow ? '✏️ Hariri Rekodi' : '➕ Ongeza Ng\'ombe Mpya' ?></h6></div>
    <div class="card-body">
        <form method="post" action="cattle.php<?= isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : '' ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editRow['id'] ?? 0) ?>">
            
            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <!-- Basic Info -->
                <div class="field">
                    <label>Aina (Category) *</label>
                    <select name="category" required>
                        <?php foreach (['Cow','Bull','Calf','Heifer','Steer'] as $c): ?>
                            <option value="<?= $c ?>" <?= ($editRow['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Jinsia (Sex) *</label>
                    <select name="sex" required>
                        <option value="Female" <?= ($editRow['sex'] ?? 'Female') === 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Male" <?= ($editRow['sex'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                    </select>
                </div>
                <div class="field">
                    <label>Breed</label>
                    <input type="text" name="breed" value="<?= h($editRow['breed'] ?? '') ?>" placeholder="mfano: Friesian">
                </div>
                <div class="field">
                    <label>Tag Number *</label>
                    <input type="text" name="tag_number" value="<?= h($editRow['tag_number'] ?? '') ?>" placeholder="mfano: T-001" required>
                </div>
                <div class="field">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" value="<?= h($editRow['date_of_birth'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Weight (kg)</label>
                    <input type="number" step="0.01" name="weight_kg" value="<?= h($editRow['weight_kg'] ?? '') ?>" placeholder="420.5">
                </div>
                <div class="field">
                    <label>Color</label>
                    <input type="text" name="color" value="<?= h($editRow['color'] ?? '') ?>" placeholder="Black & White">
                </div>
                <div class="field">
                    <label>Farm Location</label>
                    <input type="text" name="farm_location" value="<?= h($editRow['farm_location'] ?? '') ?>" placeholder="Boma A">
                </div>
                
                <!-- Health & Status -->
                <div class="field">
                    <label>Pregnancy Status</label>
                    <select name="pregnancy_status">
                        <?php foreach (['Unknown','Pregnant','Open'] as $p): ?>
                            <option value="<?= $p ?>" <?= ($editRow['pregnancy_status'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Vaccination Status</label>
                    <select name="vaccination_status">
                        <?php foreach (['Up to date','Due','Overdue'] as $v): ?>
                            <option value="<?= $v ?>" <?= ($editRow['vaccination_status'] ?? '') === $v ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Health Status</label>
                    <select name="health_status">
                        <?php foreach (['Healthy','Sick','Treatment','Quarantine'] as $h): ?>
                            <option value="<?= $h ?>" <?= ($editRow['health_status'] ?? '') === $h ? 'selected' : '' ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Overall Status</label>
                    <select name="status">
                        <?php foreach (['Alive','Sold','Dead'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($editRow['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Parent Info -->
                <div class="field">
                    <label>Mother (Tag)</label>
                    <select name="mother_id">
                        <option value="">-- Select --</option>
                        <?php foreach ($cattleList as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($editRow['mother_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                <?= h($c['tag_number']) ?> (<?= h($c['category']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Father (Tag)</label>
                    <select name="father_id">
                        <option value="">-- Select --</option>
                        <?php foreach ($cattleList as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($editRow['father_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                <?= h($c['tag_number']) ?> (<?= h($c['category']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Financial Info -->
                <div class="field">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" value="<?= h($editRow['purchase_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Purchase Price (TSh)</label>
                    <input type="number" step="0.01" name="purchase_price" value="<?= h($editRow['purchase_price'] ?? '') ?>" placeholder="1,500,000">
                </div>
                <div class="field">
                    <label>Current Value (TSh)</label>
                    <input type="number" step="0.01" name="current_value" value="<?= h($editRow['current_value'] ?? '') ?>" placeholder="2,000,000">
                </div>
                
                <!-- Image & Notes -->
                <div class="field" style="grid-column: 1 / -1;">
                    <label>Picture</label>
                    <input type="file" name="image" accept="image/*" class="form-control">
                    <?php if ($editRow && !empty($editRow['image_path'])): ?>
                        <div style="margin-top:10px;">
                            <img src="<?= h($editRow['image_path']) ?>" alt="Cattle" style="max-width:120px; border-radius:8px; border:2px solid #ddd;">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label>Notes</label>
                    <textarea name="notes" rows="3" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;"><?= h($editRow['notes'] ?? '') ?></textarea>
                </div>
            </div>
            
            <div class="form-actions" style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary"><?= $editRow ? '💾 Hifadhi Mabadiliko' : '➕ Ongeza Ng\'ombe' ?></button>
                <?php if ($editRow): ?>
                    <a href="cattle.php" class="btn btn-secondary">❌ Ghairi</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Cattle List -->
<div class="card">
    <div class="card-header">
        <h6>📋 Orodha ya Ng'ombe (<?= count($rows) ?>)</h6>
    </div>
    <div class="card-body">
        <!-- Search -->
        <div class="search-bar">
            <form method="get" class="search-form">
                <input type="text" name="search" placeholder="🔍 Tafuta kwa Tag, Breed, au Aina..." 
                       value="<?= h($searchTerm) ?>" class="search-input">
                <button type="submit" class="btn btn-primary">Tafuta</button>
                <?php if ($searchTerm): ?>
                    <a href="cattle.php" class="btn btn-secondary">Ondoa</a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Filters -->
        <div class="filter-bar">
            <select name="filter_category" onchange="this.form.submit()">
                <option value="">Aina Zote</option>
                <?php foreach (['Cow','Bull','Calf','Heifer','Steer'] as $c): ?>
                    <option value="<?= $c ?>" <?= $filterCategory === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
            </select>
            <select name="filter_status" onchange="this.form.submit()">
                <option value="">Hali Yote</option>
                <?php foreach (['Alive','Sold','Dead'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <select name="filter_health" onchange="this.form.submit()">
                <option value="">Afya Yote</option>
                <?php foreach (['Healthy','Sick','Treatment','Quarantine'] as $h): ?>
                    <option value="<?= $h ?>" <?= $filterHealth === $h ? 'selected' : '' ?>><?= $h ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (count($rows) === 0): ?>
            <div class="empty-state py-5 text-center">
                <p style="font-size:18px; color:#999;">🐄 Hakuna rekodi bado.</p>
                <p class="text-muted">Ongeza ng'ombe wa kwanza kwa fomu hapo juu.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive-wrapper">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Picha</th>
                            <th>Aina</th>
                            <th>Breed</th>
                            <th>Tag</th>
                            <th>Jinsia</th>
                            <th>Age</th>
                            <th>Weight</th>
                            <th>Mimba</th>
                            <th>Chanjo</th>
                            <th>Afya</th>
                            <th>Hali</th>
                            <th>Vitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>#<?= (int)$r['id'] ?></td>
                                <td>
                                    <?php if (!empty($r['image_path'])): ?>
                                        <img src="<?= h($r['image_path']) ?>" class="cattle-thumb" alt="Cattle">
                                    <?php else: ?>
                                        <span style="font-size:24px;">🐄</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= h($r['category']) ?></td>
                                <td><?= h($r['breed']) ?></td>
                                <td><strong><?= h($r['tag_number']) ?></strong></td>
                                <td><?= h($r['sex'] ?? 'N/A') ?></td>
                                <td><?= calculateAge($r['date_of_birth'] ?? null) ?></td>
                                <td><?= $r['weight_kg'] ? h($r['weight_kg']) . ' kg' : 'N/A' ?></td>
                                <td><?= pregBadge($r['pregnancy_status']) ?></td>
                                <td><?= vaccBadge($r['vaccination_status']) ?></td>
                                <td><?= healthBadge($r['health_status'] ?? 'Healthy') ?></td>
                                <td><?= statusBadge($r['status'] ?? 'Alive') ?></td>
                                <td class="row-actions">
                                    <a href="cattle.php?edit=<?= (int)$r['id'] ?>" class="btn-action btn-edit">✏️</a>
                                    <a href="cattle_view.php?id=<?= (int)$r['id'] ?>" class="btn-action btn-view">👁️</a>
                                    <form method="post" action="cattle.php" data-confirm="Una uhakika unataka kufuta rekodi hii?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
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
        <?php endif; ?>
    </div>
</div>

<!-- Load stats via AJAX -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    fetch('cattle.php?ajax=stats')
        .then(response => response.json())
        .then(data => {
            const cards = document.querySelectorAll('.stat-number');
            if (cards.length >= 7) {
                cards[0].textContent = data.total || 0;
                cards[1].textContent = data.cows || 0;
                cards[2].textContent = data.bulls || 0;
                cards[3].textContent = data.calves || 0;
                cards[4].textContent = data.pregnant || 0;
                cards[5].textContent = data.sick || 0;
                cards[6].textContent = data.due_vaccination || 0;
            }
        })
        .catch(error => console.error('Error loading stats:', error));
});
</script>

<div class="footnote mt-4 text-center text-muted">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?> - Cattle Management System v2.0</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>