<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireRole(['Admin']);

$pdo   = getDB();
$me    = currentUser();
$flash = '';
$flashType = 'success';

/* ---------- Save (add/edit) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!csrf_verify()) { $flash = 'CSRF error. Jaribu tena.'; $flashType = 'error'; }
    else {
        $id        = (int)($_POST['id'] ?? 0);
        $username  = trim($_POST['username'] ?? '');
        $fullName  = trim($_POST['full_name'] ?? '');
        $role      = $_POST['role'] ?? 'Cashier';
        $isActive  = isset($_POST['is_active']) ? 1 : 0;
        $newPwd    = $_POST['new_password'] ?? '';

        if ($username === '' || $fullName === '') {
            $flash = 'Jaza Username na Jina Kamili.';
            $flashType = 'error';
        } else {
            if ($id > 0) {
                // Edit existing
                $stmt = $pdo->prepare("UPDATE users SET username=?, full_name=?, role=?, is_active=? WHERE id=?");
                $stmt->execute([$username, $fullName, $role, $isActive, $id]);
                if ($newPwd !== '') {
                    $stmt2 = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?");
                    $stmt2->execute([password_hash($newPwd, PASSWORD_DEFAULT), $id]);
                }
                $flash = 'Mtumiaji amesasishwa.';
            } else {
                // New user - password required
                if ($newPwd === '') { $flash = 'Weka password kwa mtumiaji mpya.'; $flashType = 'error'; }
                else {
                    $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username=?");
                    $check->execute([$username]);
                    if ($check->fetchColumn() > 0) {
                        $flash = "Username '$username' tayari ipo. Chagua jingine.";
                        $flashType = 'error';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?,?,?,?,?)");
                        $stmt->execute([$username, password_hash($newPwd, PASSWORD_DEFAULT), $fullName, $role, $isActive]);
                        $flash = 'Mtumiaji mpya ameongezwa.';
                    }
                }
            }
        }
    }
}

/* ---------- Delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    elseif ((int)$_POST['id'] === $me['id']) {
        $flash = 'Huwezi kufuta akaunti yako mwenyewe.';
        $flashType = 'error';
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([(int)$_POST['id']]);
        $flash = 'Mtumiaji amefutwa.';
    }
}

/* ---------- Change own password ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_own_pwd') {
    if (!csrf_verify()) { $flash = 'CSRF error.'; $flashType = 'error'; }
    else {
        $current = $_POST['current_password'] ?? '';
        $newP    = $_POST['new_password_own'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
        $stmt->execute([$me['id']]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            $flash = 'Password ya sasa sio sahihi.';
            $flashType = 'error';
        } elseif ($newP !== $confirm) {
            $flash = 'Password mpya hazilingani.';
            $flashType = 'error';
        } elseif (strlen($newP) < 6) {
            $flash = 'Password lazima iwe herufi 6 au zaidi.';
            $flashType = 'error';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?");
            $stmt->execute([password_hash($newP, PASSWORD_DEFAULT), $me['id']]);
            $flash = 'Password imebadilishwa.';
        }
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT id,username,full_name,role,is_active FROM users WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$users = $pdo->query("SELECT id,username,full_name,role,is_active,created_at FROM users ORDER BY role,full_name")->fetchAll();
?>
<?php $activePage = 'users.php'; $pageTitle = 'User Management';
require __DIR__ . '/includes/head.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>
  <div class="page-title">User Management</div>
  <p class="page-sub mb-0">Ongeza, hariri au futa watumiaji. Admin pekee anaona ukurasa huu.</p>

  <?php if ($flash): ?>
    <div class="flash <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>"><?= h($flash) ?></div>
  <?php endif; ?>

  <!-- Add / Edit Form -->
  <div class="card">
    <div class="card-header"><h6><?= $editRow ? 'Hariri Mtumiaji' : 'Ongeza Mtumiaji Mpya' ?></h6></div>
      <div class="card-body"><form method="post" action="users.php<?= $editRow ? '?edit=' . (int)$editRow['id'] : '' ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="field">
          <label>Username</label>
          <input type="text" name="username" value="<?= h($editRow['username'] ?? '') ?>" required autocomplete="off">
        </div>
        <div class="field">
          <label>Jina Kamili</label>
          <input type="text" name="full_name" value="<?= h($editRow['full_name'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label>Role</label>
          <select name="role">
            <?php foreach (['Admin','Manager','Cashier'] as $r): ?>
              <option value="<?= $r ?>" <?= ($editRow['role'] ?? 'Cashier') === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label><?= $editRow ? 'Password Mpya (acha wazi kutobadilisha)' : 'Password *' ?></label>
          <input type="password" name="new_password" autocomplete="new-password"
                 <?= $editRow ? '' : 'required' ?> minlength="6">
        </div>
        <div class="field" style="display:flex;align-items:center;gap:8px;margin-top:22px;">
          <input type="checkbox" name="is_active" id="is_active" style="width:18px;height:18px;"
                 <?= ($editRow === null || $editRow['is_active']) ? 'checked' : '' ?>>
          <label for="is_active" style="margin:0;">Active (anaweza kuingia)</label>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Hifadhi Mabadiliko' : 'Ongeza Mtumiaji' ?></button>
        <?php if ($editRow): ?><a href="users.php" class="btn btn-secondary btn-sm">Ghairi</a><?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Users list -->
  <div class="card">
    <div class="card-header"><h6>Watumiaji Wote (<?= count($users) ?>)</h6></div>
      <div class="card-body"><div class="table-responsive">
      <table class="table table-hover table-striped mb-0" style="min-width:600px;">
        <thead><tr><th>Jina</th><th>Username</th><th>Role</th><th>Hali</th><th>Aliundwa</th><th>Vitendo</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= h($u['full_name']) ?> <?= $u['id'] === $me['id'] ? '<span class="badge badge-gold">Wewe</span>' : '' ?></td>
              <td><?= h($u['username']) ?></td>
              <td><span class="badge <?= $u['role'] === 'Admin' ? 'badge-red' : ($u['role'] === 'Manager' ? 'badge-purple' : 'badge-grey') ?>"><?= h($u['role']) ?></span></td>
              <td><?= $u['is_active'] ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-grey">Inactive</span>' ?></td>
              <td><?= h(date('d/m/Y', strtotime($u['created_at']))) ?></td>
              <td class="row-actions">
                <a href="users.php?edit=<?= (int)$u['id'] ?>" class="btn-action btn-edit">Hariri</a>
                <?php if ($u['id'] !== $me['id']): ?>
                  <form method="post" action="users.php" data-confirm="Futa mtumiaji huyu kabisa?" onsubmit="return confirm(this.dataset.confirm);" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <button type="submit" class="btn-action btn-del">Futa</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Change own password -->
  <div class="card">
    <div class="card-header"><h6>Badilisha Password Yangu</h6></div>
      <div class="card-body"><form method="post" action="users.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_own_pwd">
      <div class="form-grid">
        <div class="field">
          <label>Password ya Sasa</label>
          <input type="password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="field">
          <label>Password Mpya (herufi 6+)</label>
          <input type="password" name="new_password_own" required minlength="6" autocomplete="new-password">
        </div>
        <div class="field">
          <label>Thibitisha Password Mpya</label>
          <input type="password" name="confirm_password" required minlength="6">
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-sm">Badilisha Password</button>
      </div>
    </form>
  
  <div class="footnote mt-4">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?></div>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
