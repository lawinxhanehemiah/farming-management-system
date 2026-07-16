<?php
/**
 * reset_passwords.php
 * ============================================================
 * Endesha faili hili MARA MOJA baada ya ku-import sample_data.sql
 * ili kuweka passwords mpya zinazofanya kazi kwenye server yako.
 *
 * Jinsi ya kutumia:
 *   http://localhost/mm_agriventures/reset_passwords.php
 *
 * MUHIMU: FUTA faili hili baada ya kutumia!
 * ============================================================
 */

require_once __DIR__ . '/config.php';

// Angalia kama database ipo tayari
try {
    $pdo = getDB();
} catch (Exception $e) {
    die('<p style="color:red;font-family:Arial;">Hitilafu ya Database: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

// Watumiaji na passwords zao mpya
$users = [
    ['admin',   'Admin@2026',   'John Mwakalinga',  'Admin'],
    ['manager', 'Manager@2026', 'Halima Juma',       'Manager'],
    ['cashier', 'Cashier@2026', 'Peter Mushi',       'Cashier'],
    ['lawi',    'Owner@2026',   'Lawi Nehemiah',     'Admin'],
];

$results = [];
foreach ($users as [$username, $password, $fullname, $role]) {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Check kama mtumiaji yupo, kama hapana ongeza
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $exists = $stmt->fetchColumn();

    if ($exists) {
        $pdo->prepare("UPDATE users SET password_hash = ?, full_name = ?, role = ?, is_active = 1 WHERE username = ?")
            ->execute([$hash, $fullname, $role, $username]);
        $results[] = ['action' => 'Updated', 'user' => $username, 'password' => $password, 'name' => $fullname, 'role' => $role];
    } else {
        $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, 1)")
            ->execute([$username, $hash, $fullname, $role]);
        $results[] = ['action' => 'Created', 'user' => $username, 'password' => $password, 'name' => $fullname, 'role' => $role];
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Passwords - M&M Agriventures</title>
<style>
  body { font-family: Arial, sans-serif; background: #f0f4f8; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
  .card { background: #fff; border-radius: 14px; box-shadow: 0 4px 24px rgba(0,0,0,.12); padding: 36px 32px; max-width: 560px; width: 100%; }
  h1 { color: #1F4E78; font-size: 22px; margin: 0 0 6px; }
  .sub { color: #595959; font-size: 13px; margin-bottom: 24px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
  th { background: #1F4E78; color: #fff; padding: 10px 12px; text-align: left; font-size: 13px; }
  td { padding: 10px 12px; border-bottom: 1px solid #eee; font-size: 13.5px; }
  tr:nth-child(even) td { background: #f7f9fc; }
  .badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .admin { background: #1F4E78; color: #fff; }
  .manager { background: #2E7D32; color: #fff; }
  .cashier { background: #ED7D31; color: #fff; }
  .warn { background: #FDEDEE; border-left: 4px solid #C00000; color: #8a0000; padding: 14px 16px; border-radius: 8px; font-size: 13.5px; margin-bottom: 20px; font-weight: 600; }
  .success { background: #EAF7ED; border-left: 4px solid #2E7D32; color: #1d6b2c; padding: 14px 16px; border-radius: 8px; font-size: 13.5px; margin-bottom: 20px; }
  .btn { display: inline-block; padding: 12px 24px; background: #1F4E78; color: #fff; border-radius: 9px; font-weight: 700; font-size: 14px; text-decoration: none; }
  .btn:hover { background: #16395a; }
  code { background: #f0f4f8; padding: 2px 7px; border-radius: 5px; font-size: 13px; font-weight: 700; color: #1F4E78; }
</style>
</head>
<body>
<div class="card">
  <h1>&#128274; Password Reset — Imekamilika!</h1>
  <p class="sub">M&M Agriventures Farm Management System</p>

  <div class="success">
    &#9989; Passwords zote <?= count($results) ?> zimewekwa upya kwa mafanikio kwenye server yako.
  </div>

  <table>
    <thead>
      <tr><th>Username</th><th>Password Mpya</th><th>Jina</th><th>Role</th></tr>
    </thead>
    <tbody>
      <?php foreach ($results as $r): ?>
        <tr>
          <td><code><?= htmlspecialchars($r['user']) ?></code></td>
          <td><code><?= htmlspecialchars($r['password']) ?></code></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><span class="badge <?= strtolower($r['role']) ?>"><?= htmlspecialchars($r['role']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="warn">
    &#9888; HATUA MUHIMU SANA:<br><br>
    1. Nakili (screenshot/andika) passwords hapo juu SASA.<br>
    2. <b>FUTA faili hili (reset_passwords.php)</b> mara moja kwa usalama.<br>
    3. Badilisha passwords hizo baada ya kuingia mara ya kwanza.
  </div>

  <a href="login.php" class="btn">&#8594; Nenda Login Sasa</a>
</div>
</body>
</html>
