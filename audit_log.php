<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireRole(['Admin']);

$pdo=getDB();

$filterUser=$_GET['fu']??'';
$filterAction=$_GET['fa']??'';
$filterDate=$_GET['fd']??'';
$page=max(1,(int)($_GET['page']??1));
$perPage=50;
$offset=($page-1)*$perPage;

$where=[]; $params=[];
if ($filterUser) { $where[]="username=?"; $params[]=$filterUser; }
if ($filterAction) { $where[]="action=?"; $params[]=$filterAction; }
if ($filterDate) { $where[]="DATE(created_at)=?"; $params[]=$filterDate; }
$whereSQL=$where?'WHERE '.implode(' AND ',$where):'';

$total=(int)$pdo->prepare("SELECT COUNT(*) FROM audit_log $whereSQL")->execute($params) ? $pdo->prepare("SELECT COUNT(*) FROM audit_log $whereSQL")->execute($params) && true : 0;
// Re-run for count
$cStmt=$pdo->prepare("SELECT COUNT(*) FROM audit_log $whereSQL");
$cStmt->execute($params);
$total=(int)$cStmt->fetchColumn();
$pages=max(1,ceil($total/$perPage));

$stmt=$pdo->prepare("SELECT * FROM audit_log $whereSQL ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows=$stmt->fetchAll();

$users=$pdo->query("SELECT DISTINCT username FROM audit_log ORDER BY username")->fetchAll(PDO::FETCH_COLUMN);
$actions=$pdo->query("SELECT DISTINCT action FROM audit_log ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

$actionColors=['LOGIN'=>'badge-green','LOGOUT'=>'badge-grey','CREATE'=>'badge-blue','UPDATE'=>'badge-gold','DELETE'=>'badge-red','CHANGE_PASSWORD'=>'badge-purple'];
?>
<?php $pageTitle = 'Audit Log';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage='audit_log.php'; require __DIR__.'/includes/nav.php'; ?>
  <div class="page-title">Audit Log</div>
  <p class="page-sub mb-0">Kumbukumbu ya vitendo vyote vilivyofanyika kwenye mfumo — nani, nini, lini.</p>

  <div class="card">
    <div class="card-header"><h6>&#128269; Chuja Matokeo</h6></div>
      <div class="card-body"><form method="get" action="audit_log.php" class="filter-bar" style="align-items:flex-end;gap:10px;">
      <div>
        <div style="font-size:12px;font-weight:600;margin-bottom:4px;">Mtumiaji</div>
        <select name="fu">
          <option value="">Wote</option>
          <?php foreach ($users as $u): ?><option value="<?=h($u)?>" <?=$filterUser===$u?'selected':''?>><?=h($u)?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <div style="font-size:12px;font-weight:600;margin-bottom:4px;">Aina ya Kitendo</div>
        <select name="fa">
          <option value="">Zote</option>
          <?php foreach ($actions as $a): ?><option value="<?=h($a)?>" <?=$filterAction===$a?'selected':''?>><?=h($a)?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <div style="font-size:12px;font-weight:600;margin-bottom:4px;">Tarehe</div>
        <input type="date" name="fd" value="<?=h($filterDate)?>" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:9px;font-size:13px;">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Chuja</button>
      <a href="audit_log.php" class="btn btn-secondary btn-sm">Weka Upya</a>
    </form>
  </div>

  <div class="card">
    <h2>&#128203; Vitendo (<?=number_format($total)?> jumla, ukurasa <?=$page?> / <?=$pages?>)</h2>
    <?php if (!$rows): ?><div class="empty-state py-5">Hakuna rekodi za audit bado.</div>
    <?php else: ?>
      <div class="table-responsive"><table class="table table-hover table-striped mb-0" style="min-width:600px;">
        <thead><tr><th>Muda</th><th>Mtumiaji</th><th>Kitendo</th><th>Moduli</th><th>Maelezo</th><th>IP</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td style="white-space:nowrap;font-size:12.5px;"><?=h(date('d/m/Y H:i',strtotime($r['created_at'])))?></td>
            <td><b><?=h($r['username']??'-')?></b></td>
            <td><span class="badge <?=$actionColors[$r['action']]??'badge-grey'?>"><?=h($r['action'])?></span></td>
            <td style="font-size:12.5px;color:var(--grey);"><?=h($r['module']??'-')?></td>
            <td style="font-size:12.5px;"><?=h(mb_substr($r['details']??'',0,60))?></td>
            <td style="font-size:11.5px;color:var(--grey);"><?=h($r['ip_address']??'-')?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>

      <div class="pagination">
        <?php if ($page>1): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page-1]))?>">&#8592; Nyuma</a><?php endif; ?>
        <?php for ($p=max(1,$page-2);$p<=min($pages,$page+2);$p++): ?>
          <?php if ($p===$page): ?><span class="current"><?=$p?></span>
          <?php else: ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$p]))?>"><?=$p?></a><?php endif; ?>
        <?php endfor; ?>
        <?php if ($page<$pages): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page+1]))?>">Mbele &#8594;</a><?php endif; ?>
      </div>
    <?php endif; ?>
  
  <div class="footnote mt-4">&copy; <?=date('Y')?> <?=h(FARM_NAME)?></div>
</div>
<?php require __DIR__.'/includes/layout_end.php'; ?>
</div>
