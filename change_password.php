<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
requireLogin();

$pdo=getDB(); $user=currentUser();
$flash=''; $flashType='success';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!csrf_verify()) { $flash='CSRF error. Jaribu tena.'; $flashType='error'; }
    else {
        $current  = $_POST['current_password']??'';
        $newPwd   = $_POST['new_password']??'';
        $confirm  = $_POST['confirm_password']??'';

        $stmt=$pdo->prepare("SELECT password_hash FROM users WHERE id=?");
        $stmt->execute([$user['id']]);
        $dbHash=$stmt->fetchColumn();

        if (!password_verify($current,$dbHash)) {
            $flash='Password ya sasa si sahihi.'; $flashType='error';
        } elseif (strlen($newPwd)<6) {
            $flash='Password mpya lazima iwe na herufi 6 au zaidi.'; $flashType='error';
        } elseif ($newPwd!==$confirm) {
            $flash='Password mpya hazifanani. Jaribu tena.'; $flashType='error';
        } else {
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($newPwd,PASSWORD_DEFAULT),$user['id']]);
            audit('CHANGE_PASSWORD','users','User changed own password');
            $flash='Password imebadilishwa kwa mafanikio!';
        }
    }
}
?>
<?php $pageTitle = 'Badilisha Password';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='change_password.php'; require __DIR__.'/includes/nav.php'; ?>
  <div class="page-title">Badilisha Password</div>
  <p class="page-sub mb-0">Badilisha password yako ya kuingia kwenye mfumo.</p>

  <?php if ($flash): ?><div class="flash <?=$flashType==='error'?'flash-error':'flash-success'?>"><?=h($flash)?></div><?php endif; ?>

  <div class="card" style="max-width:420px;">
    <div class="card-header"><h6>&#128274; Badilisha Password — <?=h($user['full_name'])?></h6></div>
      <div class="card-body"><form method="post" action="change_password.php">
      <?=csrf_field()?>
      <div class="field"><label>Password ya Sasa</label><input type="password" name="current_password" required autocomplete="current-password"></div>
      <div class="field"><label>Password Mpya (angalau herufi 6)</label><input type="password" name="new_password" required autocomplete="new-password" id="np"></div>
      <div class="field"><label>Thibitisha Password Mpya</label><input type="password" name="confirm_password" required autocomplete="new-password"></div>
      <div class="form-actions">
        <button type="submit" class="btn btn-success btn-sm">&#128274; Badilisha Password</button>
      </div>
    </form>
    <div style="margin-top:18px;font-size:12.5px;color:var(--grey);background:#f5f7fa;border-radius:8px;padding:10px 12px;">
      <b>Vidokezo:</b><br>
      &#10003; Tumia herufi kubwa, ndogo, namba na alama<br>
      &#10003; Usitumie jina lako kama password<br>
      &#10003; Badilisha password mara kwa mara
    </div>
  
  <div class="footnote mt-4">&copy; <?=date('Y')?> <?=h(FARM_NAME)?></div>
</div>
<?php require __DIR__.'/includes/layout_end.php'; ?>
</div>
