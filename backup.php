<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin']);

$pdo = getDB();
$flash = '';
$flashType = 'success';

/* ---------- Download SQL Backup ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'backup') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $sql = "-- M&M Agriventures Database Backup\n";
        $sql .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET NAMES utf8mb4;\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $sql .= "-- Table: $table\n";
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
            $sql .= $create['Create Table'] . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_NUM);
            if ($rows) {
                // FIX: Safely get column names using SHOW COLUMNS
                $colStmt = $pdo->query("SHOW COLUMNS FROM `$table`");
                if ($colStmt !== false) {
                    $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN, 0);
                    if (!empty($cols)) {
                        $colList = '`' . implode('`, `', $cols) . '`';
                        foreach ($rows as $row) {
                            $vals = array_map(fn($v) => is_null($v) ? 'NULL' : $pdo->quote($v), $row);
                            $sql .= "INSERT INTO `$table` ($colList) VALUES (" . implode(', ', $vals) . ");\n";
                        }
                        $sql .= "\n";
                    }
                }
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'mm_agriventures_backup_' . date('Ymd_Hi') . '.sql';
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=$filename");
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }
}

/* ---------- Restore from uploaded SQL file ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'restore') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    elseif (empty($_FILES['sql_file']['tmp_name'])) {
        $flash = 'Tafadhali chagua faili la SQL kwanza.'; $flashType = 'error';
    } else {
        $sqlContent = file_get_contents($_FILES['sql_file']['tmp_name']);
        if (!$sqlContent) {
            $flash = 'Faili tupu au linaweza kusomwa. Jaribu tena.'; $flashType = 'error';
        } else {
            try {
                $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
                $statements = array_filter(array_map('trim', explode(";\n", $sqlContent)));
                $count = 0;
                foreach ($statements as $stmt) {
                    if ($stmt && !str_starts_with(ltrim($stmt), '--')) {
                        $pdo->exec($stmt);
                        $count++;
                    }
                }
                $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
                $flash = "Restore imefanikishwa — statement $count zimetekelezwa.";
            } catch (PDOException $e) {
                $flash = 'Hitilafu wakati wa Restore: ' . htmlspecialchars($e->getMessage());
                $flashType = 'error';
            }
        }
    }
}

/* ---------- Simple row counts for summary ---------- */
$tables = ['users','cattle','pigs','piglets','cashbook','sales','expenses','employees','invoices','medicines','feed_stock'];
$counts = [];
foreach ($tables as $t) {
    try { 
        $counts[$t] = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); 
    }
    catch (Exception $e) { 
        $counts[$t] = '?'; 
    }
}
?>
<?php $activePage = 'backup.php'; $pageTitle = 'Backup & Restore';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>
  <div class="page-title">Backup &amp; Restore</div>
  <p class="page-sub mb-0">Hifadhi nakala salama ya data yote, au rejesha kutoka kwa nakala ya zamani.</p>

  <?php if ($flash): ?><div class="flash <?= $flashType==='error'?'flash-error':'flash-success' ?>"><?= h($flash) ?></div><?php endif; ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:22px;">
    <!-- BACKUP -->
    <div class="card" style="margin-bottom:0;">
      <h2>&#128190; Hifadhi Nakala (Backup)</h2>
      <p style="font-size:13.5px;color:#595959;margin-bottom:16px;">
        Pakua faili la SQL lenye data yote. Hifadhi kwenye kompyuta yako au flash disk. Fanya hivi mara kwa mara — angalau mara moja kwa wiki.
      </p>
      <form method="post" action="backup.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="backup">
        <button type="submit" class="btn btn-primary btn-sm" style="background:#2E7D32;">&#11123; Pakua Backup ya Sasa (SQL)</button>
      </form>
    </div>

    <!-- RESTORE -->
    <div class="card" style="margin-bottom:0;">
      <h2>&#9851; Rejesha Data (Restore)</h2>
      <p style="font-size:13.5px;color:#C00000;font-weight:600;margin-bottom:8px;">
        &#9888; TAHADHARI: Restore itafuta data yote iliyopo na kuibadilisha na ya backup. Fanya backup kwanza!
      </p>
      <form method="post" action="backup.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="restore">
        <div class="field" style="margin-bottom:12px;">
          <label>Chagua Faili la Backup (.sql)</label>
          <input type="file" name="sql_file" accept=".sql" required style="padding:6px;border:1.5px solid #ddd;border-radius:8px;width:100%;">
        </div>
        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Una uhakika? Data yote ya sasa itabadilishwa!');">&#9851; Rejesha Data</button>
      </form>
    </div>
  </div>

  <!-- DATA SUMMARY -->
  <div class="card">
    <div class="card-header"><h6>&#128202; Muhtasari wa Data Iliyopo</h6></div>
      <div class="card-body"><div class="table-responsive">
      <table class="table table-hover table-striped mb-0" style="min-width:600px;">
        <thead><tr><th>Jedwali (Table)</th><th>Rekodi Zilizopo</th></tr></thead>
        <tbody>
          <?php foreach ($counts as $table => $count): ?>
            <tr>
              <td><?= h(ucwords(str_replace('_', ' ', $table))) ?></td>
              <td><b><?= h($count) ?></b></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  
  <div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?></div>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>