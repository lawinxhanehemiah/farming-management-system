<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin']);

$pdo   = getDB();
$flash = '';
$flashType = 'success';

/* ---------- Load settings ---------- */
function getSetting(PDO $pdo, string $key, string $default = ''): string {
    $stmt = $pdo->prepare("SELECT setting_value FROM farm_settings WHERE setting_key=?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (string)$val : $default;
}

/* ---------- Save settings ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        $fields = ['farm_name','farm_location','owner_name','owner_phone','veterinarian','vet_phone','financial_year'];
        $stmt   = $pdo->prepare("INSERT INTO farm_settings (setting_key, setting_value) VALUES (?,?)
                                  ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        foreach ($fields as $key) {
            $stmt->execute([$key, trim($_POST[$key] ?? '')]);
        }
        $flash = 'Mipangilio ya shamba imehifadhiwa.';
    }
}

/* ---------- Backup ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'backup') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        // Generate a SQL dump of all tables using SELECT INTO OUTFILE alternative
        // Since OUTFILE may not be available, we build a PHP-based dump
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $sql    = "-- M&M Agriventures Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $sql .= "-- Table: $table\n";
            $sql .= "DELETE FROM `$table`;\n";
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote($v), $row);
                $sql .= "INSERT INTO `$table` VALUES (" . implode(',', $vals) . ");\n";
            }
            $sql .= "\n";
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'mm_backup_' . date('Ymd_His') . '.sql';
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }
}

$settings = [];
$keys = ['farm_name','farm_location','owner_name','owner_phone','veterinarian','vet_phone','financial_year'];
foreach ($keys as $k) {
    $settings[$k] = getSetting($pdo, $k);
}
?>
<?php $activePage = 'settings.php'; $pageTitle = 'Farm Settings';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>
  <div class="page-title">Mipangilio ya Shamba</div>
  <p class="page-sub mb-0">Taarifa za shamba na Backup ya data. Admin pekee.</p>

  <?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
  <?php endif; ?>

  <!-- Farm Profile Settings -->
  <div class="card">
    <div class="card-header"><h6>&#127968; Taarifa za Shamba (Farm Profile)</h6></div>
      <div class="card-body"><form method="post" action="settings.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_settings">
      <div class="form-grid">
        <div class="field">
          <label>Jina la Biashara</label>
          <input type="text" name="farm_name" value="<?= h($settings['farm_name']) ?>" required>
        </div>
        <div class="field">
          <label>Eneo la Shamba</label>
          <input type="text" name="farm_location" value="<?= h($settings['farm_location']) ?>">
        </div>
        <div class="field">
          <label>Jina la Mmiliki</label>
          <input type="text" name="owner_name" value="<?= h($settings['owner_name']) ?>">
        </div>
        <div class="field">
          <label>Simu ya Mmiliki</label>
          <input type="text" name="owner_phone" value="<?= h($settings['owner_phone']) ?>">
        </div>
        <div class="field">
          <label>Daktari wa Mifugo</label>
          <input type="text" name="veterinarian" value="<?= h($settings['veterinarian']) ?>">
        </div>
        <div class="field">
          <label>Simu ya Daktari</label>
          <input type="text" name="vet_phone" value="<?= h($settings['vet_phone']) ?>">
        </div>
        <div class="field">
          <label>Mwaka wa Fedha</label>
          <input type="text" name="financial_year" value="<?= h($settings['financial_year']) ?>">
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-sm">Hifadhi Mipangilio</button>
      </div>
    </form>
  </div>

  <!-- Backup -->
  <div class="card">
    <h2>&#128190; Backup na Restore ya Data</h2>
    <p style="font-size:13.5px;color:#595959;margin-bottom:14px;">
      Backup inazalisha faili la .sql ambalo unaweza kulihifadhi salama (USB, Google Drive, n.k)
      na kulirudisha baadaye ikiwa data itapotea.
    </p>
    <form method="post" action="settings.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="backup">
      <button type="submit" class="btn btn-primary btn-sm" style="background:#2E7D32;">
        &#11015; Pakua Backup ya Data Sasa (Download .sql)
      </button>
    </form>

    <hr style="margin:20px 0;border:none;border-top:1px solid #eee;">
    <h2 style="font-size:14px;margin-bottom:8px;">&#128257; Jinsi ya Kurejesha (Restore)</h2>
    <ol style="font-size:13.5px;color:#444;line-height:1.9;padding-left:20px;margin:0;">
      <li>Fungua <b>phpMyAdmin</b> kwenye browser (<code>localhost/phpmyadmin</code>)</li>
      <li>Bonyeza database <b>mm_agriventures</b> (upande wa kushoto)</li>
      <li>Bonyeza kichupo <b>"Import"</b></li>
      <li>Bonyeza <b>"Choose File"</b> — chagua faili la .sql ulilohifadhi</li>
      <li>Bonyeza <b>"Go"</b> — data itarejeshwa kikamilifu</li>
    </ol>
    <div class="flash flash-error" style="margin-top:14px;">
      &#9888; Tahadhari: Kurejesha (Restore) kutafuta data yote iliyopo sasa na kubadilisha na ile ya backup.
      Hakikisha hii ndiyo unachotaka kabla hujafanya.
    </div>
  
  <div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?></div>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
