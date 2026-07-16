<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();

function scalar(PDO $pdo, string $sql, array $params = []) {
    $s = $pdo->prepare($sql); $s->execute($params);
    $v = $s->fetchColumn(); return $v === false ? 0 : $v;
}

$totalInvestment = scalar($pdo,"SELECT COALESCE(SUM(amount),0) FROM investments");
$cashIn          = scalar($pdo,"SELECT COALESCE(SUM(amount_in),0)  FROM cashbook");
$cashOut         = scalar($pdo,"SELECT COALESCE(SUM(amount_out),0) FROM cashbook");
$cashAvailable   = $cashIn - $cashOut;
$monthIncome     = scalar($pdo,"SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE MONTH(sale_date)=MONTH(CURDATE()) AND YEAR(sale_date)=YEAR(CURDATE())");
$monthExpense    = scalar($pdo,"SELECT COALESCE(SUM(amount),0) FROM expenses WHERE MONTH(expense_date)=MONTH(CURDATE()) AND YEAR(expense_date)=YEAR(CURDATE())");
$monthProfit     = $monthIncome - $monthExpense;
$numCows         = scalar($pdo,"SELECT COUNT(*) FROM cattle WHERE category='Cow'");
$numBulls        = scalar($pdo,"SELECT COUNT(*) FROM cattle WHERE category='Bull'");
$numCalves       = scalar($pdo,"SELECT COUNT(*) FROM cattle WHERE category='Calf'");
$pregnantSows    = scalar($pdo,"SELECT COUNT(*) FROM pigs WHERE status='Pregnant'");
$numBoars        = scalar($pdo,"SELECT COUNT(*) FROM pigs WHERE status='Boar'");
$numPiglets      = scalar($pdo,"SELECT COUNT(*) FROM piglets WHERE status='Alive'");
$feedRemaining   = scalar($pdo,"SELECT COALESCE(SUM(remaining_kg),0) FROM feed_stock");
$outstandingDebts= scalar($pdo,"SELECT COALESCE(SUM(amount),0) FROM debts WHERE is_settled=0");
$numEmployees    = scalar($pdo,"SELECT COUNT(*) FROM employees WHERE is_active=1");
$vaccinationsDue = scalar($pdo,"SELECT COUNT(*) FROM cattle_health WHERE next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)");
$farrowingsDue   = scalar($pdo,"SELECT COUNT(*) FROM breeding WHERE expected_farrowing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 14 DAY)");
$calvingsDue     = scalar($pdo,"SELECT COUNT(*) FROM calving WHERE expected_calving_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 14 DAY) AND actual_calving_date IS NULL");
$expiredMeds     = scalar($pdo,"SELECT COUNT(*) FROM medicines WHERE expiry_date < CURDATE()");
$expiringSoon    = scalar($pdo,"SELECT COUNT(*) FROM medicines WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)");
$lowFeedCount    = scalar($pdo,"SELECT COUNT(*) FROM feed_stock WHERE remaining_kg < min_stock_alert");

$lowFeedRows = $pdo->query("SELECT feed_type, remaining_kg, min_stock_alert FROM feed_stock WHERE remaining_kg < min_stock_alert ORDER BY remaining_kg ASC")->fetchAll();
$recentSales = $pdo->query("SELECT sale_date, category, total_amount FROM sales WHERE sale_date >= DATE_SUB(CURDATE(),INTERVAL 7 DAY) ORDER BY sale_date DESC LIMIT 5")->fetchAll();

$monthlyData = [];
for ($i=5; $i>=0; $i--) {
    $m = date('n', strtotime("-$i months"));
    $y = date('Y', strtotime("-$i months"));
    $monthlyData[] = [
        'label'   => date('M', strtotime("-$i months")),
        'income'  => (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE MONTH(sale_date)=$m AND YEAR(sale_date)=$y")->fetchColumn(),
        'expense' => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE MONTH(expense_date)=$m AND YEAR(expense_date)=$y")->fetchColumn(),
    ];
}

$kpis = [
    [__r('kpi_investment'),    $totalInvestment,  'money', 'c-navy',   'briefcase'],
    [__r('kpi_cash'),        $cashAvailable,    'money', 'c-green',  'credit-card'],
    [__r('kpi_income'),      $monthIncome,      'money', 'c-teal',   'trending-up'],
    [__r('kpi_expense'),    $monthExpense,     'money', 'c-red',    'trending-down'],
    [__r('kpi_profit'),        $monthProfit,      'money', $monthProfit>=0?'c-green':'c-red', 'activity'],
    [__r('kpi_debts'),    $outstandingDebts, 'money', 'c-red',    'alert-circle'],
    [__r('kpi_cows'),               $numCows,          'num',   'c-purple', 'tag'],
    ['Madume (Ng\'ombe)',      $numBulls,         'num',   'c-purple', 'tag'],
    [__r('kpi_preg_sows'),    $pregnantSows,     'num',   'c-orange', 'heart'],
    [__r('kpi_piglets'),     $numPiglets,       'num',   'c-orange', 'circle'],
    [__r('kpi_feed'),$feedRemaining,   'num',   'c-gold',   'package'],
    [__r('kpi_employees'),           $numEmployees,     'num',   'c-grey',   'users'],
    [__r('kpi_vaccinations'),     $vaccinationsDue,  'num',   'c-navy',   'activity'],
    [__r('kpi_farrowings'),  $farrowingsDue,    'num',   'c-orange', 'sun'],
];

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/head.php';
?>
<?php $activePage = 'dashboard.php'; require __DIR__ . '/includes/nav.php'; ?>

<!-- Page Header -->
<div class="page-header">
  <div>
    <h1 class="page-title">Dashboard</h1>
    <p class="page-sub mb-0"><?= __('sub_dashboard') ?> &mdash; <?= date('l, d F Y') ?></p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-success px-3 py-2" style="font-size:13px;">
      <?= h($user['role']) ?> &mdash; <?= h($user['full_name']) ?>
    </span>
  </div>
</div>

<!-- KPI GRID -->
<div class="kpi-grid">
  <?php foreach ($kpis as [$label,$value,$fmt,$color,$icon]): ?>
    <div class="kpi-card <?= $color ?>">
      <div class="kpi-icon"><i data-feather="<?= $icon ?>"></i></div>
      <div class="kpi-value"><?= $fmt==='money' ? money($value) : number_format((float)$value) ?></div>
      <div class="kpi-label"><?= h($label) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Row: Notifications + Quick Links -->
<div class="row g-4 mb-4">
  <!-- Notifications -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h6><i data-feather="bell"></i> Arifa na Tahadhari</h6>
        <span class="badge bg-<?= ($lowFeedCount+$expiredMeds+$expiringSoon+$vaccinationsDue+$farrowingsDue+$calvingsDue) > 0 ? 'danger' : 'success' ?>">
          <?= ($lowFeedCount+$expiredMeds+$expiringSoon+$vaccinationsDue+$farrowingsDue+$calvingsDue) ?: 'OK' ?>
        </span>
      </div>
      <div class="card-body">
        <?php $allOk = true; ?>
        <?php if ($lowFeedCount): $allOk=false; ?>
          <div class="notif-item notif-red">
            <div class="notif-icon"><i data-feather="package"></i></div>
            <div class="notif-text"><b><?= __('notif_low_feed') ?></b><span><?= $lowFeedCount ?> aina chini ya kiwango</span></div>
            <span class="notif-count text-danger"><?= $lowFeedCount ?></span>
          </div>
        <?php endif; ?>
        <?php if ($expiredMeds): $allOk=false; ?>
          <div class="notif-item notif-red">
            <div class="notif-icon"><i data-feather="thermometer"></i></div>
            <div class="notif-text"><b><?= __('notif_expired_meds') ?></b><span>Tupa au badilisha haraka</span></div>
            <span class="notif-count text-danger"><?= $expiredMeds ?></span>
          </div>
        <?php endif; ?>
        <?php if ($expiringSoon): $allOk=false; ?>
          <div class="notif-item notif-gold">
            <div class="notif-icon"><i data-feather="clock"></i></div>
            <div class="notif-text"><b><?= __('notif_soon_meds') ?></b><span>Ndani ya siku 30</span></div>
            <span class="notif-count text-warning"><?= $expiringSoon ?></span>
          </div>
        <?php endif; ?>
        <?php if ($vaccinationsDue): $allOk=false; ?>
          <div class="notif-item notif-gold">
            <div class="notif-icon"><i data-feather="activity"></i></div>
            <div class="notif-text"><b><?= __('notif_vaccinations') ?></b><span>Ndani ya siku 30</span></div>
            <span class="notif-count text-warning"><?= $vaccinationsDue ?></span>
          </div>
        <?php endif; ?>
        <?php if ($farrowingsDue): $allOk=false; ?>
          <div class="notif-item notif-blue">
            <div class="notif-icon"><i data-feather="sun"></i></div>
            <div class="notif-text"><b><?= __('notif_farrowings') ?></b><span>Ndani ya siku 14</span></div>
            <span class="notif-count text-primary"><?= $farrowingsDue ?></span>
          </div>
        <?php endif; ?>
        <?php if ($calvingsDue): $allOk=false; ?>
          <div class="notif-item notif-blue">
            <div class="notif-icon"><i data-feather="tag"></i></div>
            <div class="notif-text"><b><?= __('notif_calvings') ?></b><span>Ndani ya siku 14</span></div>
            <span class="notif-count text-primary"><?= $calvingsDue ?></span>
          </div>
        <?php endif; ?>
        <?php if ($allOk): ?>
          <div class="notif-item notif-green">
            <div class="notif-icon"><i data-feather="check-circle"></i></div>
            <div class="notif-text"><b><?= __('notif_all_ok') ?></b><span><?= __('notif_no_alerts') ?></span></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Quick Links -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h6><i data-feather="zap"></i> Viungo vya Haraka</h6>
      </div>
      <div class="card-body p-3">
        <div class="row g-2">
          <?php
          $quickLinks = [
            ['cashbook.php', 'book-open', 'Daily Cashbook',  '#dbe9f4'],
            ['sales.php',    'shopping-bag','Sales Register','#e6f7ec'],
            ['expenses.php', 'minus-circle','Expenses',      '#fdecea'],
            ['milk.php',     'droplet',   'Milk Production', '#dbe9f4'],
            ['pigs.php',     'grid',      'Pig Register',    '#fff0e6'],
            ['cattle.php',   'tag',       'Cattle Register', '#ede9f8'],
            ['invoice.php',  'file-text', 'Invoice/Receipt', '#f8f9fa'],
            ['reports.php',  'bar-chart-2','Ripoti',         '#f0f4f8'],
          ];
          foreach ($quickLinks as [$href, $icon, $lbl, $bg]):
          ?>
            <div class="col-6">
              <a href="<?= $href ?>" class="d-flex align-items-center gap-2 p-2 rounded text-decoration-none"
                 style="background:<?= $bg ?>;transition:opacity .15s;" onmouseover="this.style.opacity='.8'" onmouseout="this.style.opacity='1'">
                <i data-feather="<?= $icon ?>" style="width:16px;height:16px;flex-shrink:0;color:#1F4E78;"></i>
                <span style="font-size:13px;font-weight:600;color:#1F4E78;"><?= $lbl ?></span>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Row: Mini Bar Chart + Recent Sales -->
<div class="row g-4 mb-4">
  <div class="col-12 col-lg-7">
    <div class="card">
      <div class="card-header">
        <h6><i data-feather="bar-chart-2"></i> Mapato vs Matumizi — Miezi 6 Iliyopita</h6>
      </div>
      <div class="card-body">
        <?php $maxVal = max(1, ...array_merge(array_column($monthlyData,'income'), array_column($monthlyData,'expense'))); ?>
        <div class="d-flex align-items-flex-end gap-3" style="height:80px;">
          <?php foreach ($monthlyData as $md):
            $ih = round(($md['income']  / $maxVal) * 70);
            $eh = round(($md['expense'] / $maxVal) * 70);
          ?>
            <div class="d-flex flex-column align-items-center flex-fill">
              <div class="d-flex gap-1 align-items-flex-end" style="height:70px;">
                <div style="width:12px;height:<?= $ih ?>px;background:#2E7D32;border-radius:3px 3px 0 0;" title="Mapato: <?= money($md['income']) ?>"></div>
                <div style="width:12px;height:<?= $eh ?>px;background:#C00000;border-radius:3px 3px 0 0;" title="Matumizi: <?= money($md['expense']) ?>"></div>
              </div>
              <div style="font-size:10px;color:#888;margin-top:4px;"><?= $md['label'] ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="d-flex gap-3 mt-2">
          <span class="d-flex align-items-center gap-1" style="font-size:12px;"><span style="width:10px;height:10px;background:#2E7D32;border-radius:2px;display:inline-block;"></span> Mapato</span>
          <span class="d-flex align-items-center gap-1" style="font-size:12px;"><span style="width:10px;height:10px;background:#C00000;border-radius:2px;display:inline-block;"></span> Matumizi</span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-5">
    <div class="card">
      <div class="card-header">
        <h6><i data-feather="shopping-bag"></i> Mauzo ya Siku 7</h6>
        <a href="sales.php" style="font-size:12.5px;color:#1F4E78;font-weight:600;">Yote →</a>
      </div>
      <div class="card-body p-0">
        <?php if (!$recentSales): ?>
          <div class="empty-state py-4 text-center text-muted" style="font-size:13.5px;">Hakuna mauzo siku 7 zilizopita.</div>
        <?php else: ?>
          <?php foreach ($recentSales as $s): ?>
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
              <div>
                <div style="font-size:13px;font-weight:600;"><?= h($s['category']) ?></div>
                <div style="font-size:11.5px;color:#888;"><?= h(date('d/m/Y',strtotime($s['sale_date']))) ?></div>
              </div>
              <div style="font-size:14px;font-weight:800;color:#2E7D32;"><?= money($s['total_amount']) ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="footnote">&copy; <?= date('Y') ?> <?= h(FARM_NAME) ?> &mdash; Farm Management System v7.0</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
