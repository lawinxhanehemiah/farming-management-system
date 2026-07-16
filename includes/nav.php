<?php
/**
 * includes/nav.php
 * NXL-style Sidebar + Header — inherited by every protected page
 * Set $activePage and $pageTitle before including
 */
$activePage  = $activePage  ?? '';
$pageTitle   = $pageTitle   ?? 'Dashboard';
$navUser     = currentUser();

// Load farm name from settings if available
$_farmName = defined('FARM_NAME') ? FARM_NAME : 'M&M Agriventures';
try {
    $__s = getDB()->query("SELECT setting_value FROM farm_settings WHERE setting_key='farm_name' LIMIT 1");
    if ($__s) { $__v = $__s->fetchColumn(); if ($__v) $_farmName = $__v; }
} catch (Exception $e) {}

// Helper: is any child of this group the active page?
function isGroupActive(array $items, string $activePage): bool {
    foreach ($items as $item) {
        if ($item[0] === $activePage) return true;
        if (isset($item[4]) && isGroupActive($item[4], $activePage)) return true;
    }
    return false;
}

// Nav groups: [href, icon, label, roles, ?subItems]
// Sub items: [href, icon, label, roles, ?subItems]
$navGroups = [
    '' => [
        ['dashboard.php', 'home', __r('dashboard'), ['Admin','Manager','Cashier']],
    ],
    __r('nav_cattle') => [
        ['cattle.php',       'tag',         __r('cattle_register'),    ['Admin','Manager'],
            [
                ['cattle.php',        'list',      __r('cattle_register'),   ['Admin','Manager']],
                ['cattle_health.php', 'activity',  __r('cattle_health'),     ['Admin','Manager']],
                ['calving.php',       'sun',       __r('calving_register'),  ['Admin','Manager']],
                ['milk.php',          'droplet',   __r('milk_production'),   ['Admin','Manager']],
            ]
        ],
    ],
    __r('nav_pigs') => [
        ['pigs.php', 'grid', __r('nav_pigs').' Mgmt', ['Admin','Manager'],
            [
                ['pigs.php',      'list',       __r('pig_master'),         ['Admin','Manager']],
                ['breeding.php',  'heart',      __r('breeding_register'),  ['Admin','Manager']],
                ['farrowing.php', 'star',       __r('farrowing_register'), ['Admin','Manager']],
                ['piglets.php',   'circle',     __r('piglet_register'),    ['Admin','Manager']],
                ['weaning.php',   'loader',     __r('weaning_register'),   ['Admin','Manager']],
                ['growth.php',    'trending-up',__r('growth_register'),    ['Admin','Manager']],
            ]
        ],
    ],
    __r('nav_finance') => [
        ['cashbook.php', 'book-open', __r('nav_finance'), ['Admin','Manager','Cashier'],
            [
                ['cashbook.php',    'book-open',    __r('daily_cashbook'),       ['Admin','Manager','Cashier']],
                ['sales.php',       'shopping-bag', __r('sales_register'),       ['Admin','Manager','Cashier']],
                ['expenses.php',    'minus-circle', __r('expense_register'),     ['Admin','Manager','Cashier']],
                ['bank.php',        'credit-card',  __r('bank_register'),        ['Admin','Manager']],
                ['mobile_money.php','smartphone',   __r('mobile_money'),         ['Admin','Manager','Cashier']],
                ['investments.php', 'briefcase',    __r('investment_register'),  ['Admin','Manager']],
                ['debts.php',       'alert-circle', __r('debt_loan'),            ['Admin','Manager']],
                ['invoice.php',     'file-text',    __r('invoice_receipt'),      ['Admin','Manager','Cashier']],
            ]
        ],
    ],
    __r('nav_feed') => [
        ['feed.php', 'package', __r('nav_feed'), ['Admin','Manager'],
            [
                ['feed.php',             'package',    __r('feed_stock'),        ['Admin','Manager']],
                ['feed_consumption.php', 'coffee',     __r('feed_consumption'),  ['Admin','Manager']],
                ['medicines.php',        'thermometer',__r('medicine_register'), ['Admin','Manager']],
            ]
        ],
    ],
    __r('nav_staff') => [
        ['employees.php', 'users', 'HR '.__r('nav_staff'), ['Admin','Manager'],
            [
                ['employees.php', 'user',        __r('employee_register'), ['Admin','Manager']],
                ['payroll.php',   'dollar-sign', __r('payroll'),           ['Admin']],
            ]
        ],
    ],
    __r('nav_reports') => [
        ['reports.php', 'bar-chart-2', __r('financial_reports'), ['Admin','Manager']],
    ],
    __r('nav_settings') => [
        ['users.php', 'settings', 'System Admin', ['Admin'],
            [
                ['users.php',           'user-check', __r('user_management'),  ['Admin']],
                ['settings.php',        'settings',   __r('farm_settings'),    ['Admin']],
                ['backup.php',          'database',   __r('backup_restore'),   ['Admin']],
                ['audit_log.php',       'shield',     __r('audit_log'),        ['Admin']],
                ['change_password.php', 'lock',       __r('change_password'),  ['Admin','Manager','Cashier']],
            ]
        ],
        ['change_password.php', 'lock', __r('change_password'), ['Manager','Cashier']],
    ],
];

// Feather icon helper
function ficon(string $name, string $classes = ''): string {
    return '<i data-feather="' . htmlspecialchars($name) . '" class="' . $classes . '"></i>';
}

// Get initials for avatar
$initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', trim($navUser['full_name'])), 0, 2)));

// Notifications data (live)
$notifItems = [];
try {
    $pdo = getDB();
    $lowFeed   = (int)$pdo->query("SELECT COUNT(*) FROM feed_stock WHERE remaining_kg < min_stock_alert")->fetchColumn();
    $expMeds   = (int)$pdo->query("SELECT COUNT(*) FROM medicines WHERE expiry_date < CURDATE()")->fetchColumn();
    $soonMeds  = (int)$pdo->query("SELECT COUNT(*) FROM medicines WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)")->fetchColumn();
    $vaccDue   = (int)$pdo->query("SELECT COUNT(*) FROM cattle_health WHERE next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)")->fetchColumn();
    $farrow    = (int)$pdo->query("SELECT COUNT(*) FROM breeding WHERE expected_farrowing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 14 DAY)")->fetchColumn();
    $calvings  = (int)$pdo->query("SELECT COUNT(*) FROM calving WHERE expected_calving_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 14 DAY) AND actual_calving_date IS NULL")->fetchColumn();
    if ($lowFeed)  $notifItems[] = ['danger',  'package',      "Malisho chini ya kiwango",     "$lowFeed aina"];
    if ($expMeds)  $notifItems[] = ['danger',  'thermometer',  "Dawa zilizoisha muda",         "$expMeds dawa"];
    if ($soonMeds) $notifItems[] = ['warning', 'clock',        "Dawa zinakaribia kuisha",      "$soonMeds dawa (siku 30)"];
    if ($vaccDue)  $notifItems[] = ['warning', 'activity',     "Chanjo zinastahili",           "$vaccDue (siku 30)"];
    if ($farrow)   $notifItems[] = ['info',    'sun',          "Farrowings zinakokaribia",     "$farrow (siku 14)"];
    if ($calvings) $notifItems[] = ['info',    'tag',          "Calvings zinakokaribia",       "$calvings (siku 14)"];
} catch (Exception $e) {}
$totalNotifs = count($notifItems);
?>
<body>

<!-- Mobile Overlay -->
<div class="mobile-overlay" id="mobileOverlay"></div>

<!-- ============================================================
     SIDEBAR — NXL NAVIGATION
     ============================================================ -->
<nav class="nxl-navigation" id="nxlNavigation">
  <!-- Brand -->
  <div class="m-header">
    <a href="dashboard.php" class="b-brand text-decoration-none">
      <div class="brand-logo">MM</div>
      <div class="brand-name">
        <?= htmlspecialchars($_farmName) ?>
        <small>Farm Management System</small>
      </div>
    </a>
  </div>

  <!-- Nav Items -->
  <div class="navbar-content">
    <ul class="nxl-navbar">
      <?php foreach ($navGroups as $groupLabel => $items): ?>
        <?php if ($groupLabel): ?>
          <li class="nxl-item nxl-caption"><label><?= htmlspecialchars($groupLabel) ?></label></li>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
          <?php
            [$href, $icon, $label, $roles] = $item;
            $subItems = $item[4] ?? [];
            if (!in_array($navUser['role'], $roles, true)) continue;
            $hasSubmenu = !empty($subItems);
            $isActive   = $activePage === $href || ($hasSubmenu && isGroupActive($subItems, $activePage));
            $hasSub     = $hasSubmenu;
          ?>
          <li class="nxl-item <?= $hasSub ? 'nxl-hasmenu' : '' ?> <?= $isActive ? 'pc-trigger' : '' ?>">
            <a href="<?= $hasSub ? 'javascript:void(0);' : htmlspecialchars($href) ?>"
               class="nxl-link <?= (!$hasSub && $isActive) ? 'active' : '' ?>"
               <?= $hasSub ? 'data-submenu-toggle="true"' : '' ?>>
              <span class="nxl-micon"><?= ficon($icon) ?></span>
              <span class="nxl-mtext"><?= htmlspecialchars($label) ?></span>
              <?php if ($hasSub): ?>
                <span class="nxl-arrow"><?= ficon('chevron-right') ?></span>
              <?php endif; ?>
            </a>

            <?php if ($hasSub): ?>
              <ul class="nxl-submenu" <?= $isActive ? 'style="display:block"' : '' ?>>
                <?php foreach ($subItems as $sub):
                  [$sHref, $sIcon, $sLabel, $sRoles] = $sub;
                  $sSubItems = $sub[4] ?? [];
                  if (!in_array($navUser['role'], $sRoles, true)) continue;
                  $sIsActive = $activePage === $sHref || (!empty($sSubItems) && isGroupActive($sSubItems, $activePage));
                  $sSub = !empty($sSubItems);
                ?>
                  <li class="nxl-item <?= $sSub ? 'nxl-hasmenu' : '' ?> <?= $sIsActive && $sSub ? 'pc-trigger' : '' ?>">
                    <a href="<?= $sSub ? 'javascript:void(0);' : htmlspecialchars($sHref) ?>"
                       class="nxl-link <?= (!$sSub && $sIsActive) ? 'active' : '' ?>"
                       <?= $sSub ? 'data-submenu-toggle="true"' : '' ?>>
                      <?= ficon($sIcon) ?>
                      <span><?= htmlspecialchars($sLabel) ?></span>
                      <?php if ($sSub): ?><span class="nxl-arrow"><?= ficon('chevron-right') ?></span><?php endif; ?>
                    </a>
                    <?php if ($sSub): ?>
                      <ul class="nxl-submenu" <?= $sIsActive ? 'style="display:block"' : '' ?>>
                        <?php foreach ($sSubItems as $ss):
                          if (!in_array($navUser['role'], $ss[3], true)) continue;
                          $ssActive = $activePage === $ss[0];
                        ?>
                          <li class="nxl-item <?= $ssActive ? 'active' : '' ?>">
                            <a href="<?= htmlspecialchars($ss[0]) ?>" class="nxl-link <?= $ssActive ? 'active' : '' ?>">
                              <?= ficon($ss[1]) ?> <span><?= htmlspecialchars($ss[2]) ?></span>
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      <?php endforeach; ?>

      <!-- Logout -->
      <li class="nxl-item nxl-caption"><label>AKAUNTI</label></li>
      <li class="nxl-item">
        <a href="logout.php" class="nxl-link">
          <span class="nxl-micon"><?= ficon('log-out') ?></span>
          <span class="nxl-mtext">\<?= __('logout') ?></span>
        </a>
      </li>
    </ul>
  </div>

  <!-- Sidebar user strip -->
  <div class="sidebar-footer-strip">
    <div class="sidebar-user-avatar"><?= htmlspecialchars($initials) ?></div>
    <div style="overflow:hidden;flex:1;">
      <div class="sidebar-user-name"><?= htmlspecialchars($navUser['full_name']) ?></div>
      <div class="sidebar-user-role"><?= htmlspecialchars($navUser['role']) ?></div>
    </div>
  </div>
</nav>

<!-- ============================================================
     HEADER — NXL HEADER
     ============================================================ -->
<header class="nxl-header" id="nxlHeader">
  <div class="header-wrapper">
    <!-- Left -->
    <div class="header-left">
      <!-- Mobile hamburger -->
      <a href="javascript:void(0);" class="nxl-head-mobile-toggler" id="mobileToggle" aria-label="Menu">
        <div class="hamburger-box" style="display:flex;flex-direction:column;gap:4px;width:20px;">
          <span style="display:block;height:2px;background:currentColor;border-radius:2px;transition:transform .2s;"></span>
          <span style="display:block;height:2px;background:currentColor;border-radius:2px;"></span>
          <span style="display:block;height:2px;background:currentColor;border-radius:2px;transition:transform .2s;"></span>
        </div>
      </a>
      <!-- Desktop collapse/expand -->
      <div class="nxl-navigation-toggle">
        <a href="javascript:void(0);" id="menuMiniBtn" title="Punja Sidebar">
          <?= ficon('menu') ?>
        </a>
      </div>
      <!-- Breadcrumb -->
      <div class="nxl-breadcrumb d-none d-md-flex">
        <?= ficon('home', 'me-1') ?>
        <a href="dashboard.php" class="text-muted text-decoration-none">Home</a>
        <span class="mx-1">/</span>
        <span class="page-name"><?= htmlspecialchars($pageTitle) ?></span>
      </div>
    </div>

    <!-- Right -->
    <div class="header-right">

      <!-- Language Switcher -->
      <?php
        $currentLang = $GLOBALS['__lang'] ?? 'sw';
        $otherLang   = $currentLang === 'sw' ? 'en' : 'sw';
        $langLabels  = ['sw' => ['flag'=>'🇹🇿','short'=>'SW'], 'en' => ['flag'=>'🇬🇧','short'=>'EN']];
      ?>
      <div class="dropdown">
        <a class="nxl-head-link px-2 d-flex align-items-center gap-1" data-bs-toggle="dropdown"
           href="#" role="button" style="font-size:13px;font-weight:700;">
          <span><?= $langLabels[$currentLang]['flag'] ?></span>
          <span class="d-none d-md-inline"><?= $langLabels[$currentLang]['short'] ?></span>
          <i data-feather="chevron-down" style="width:13px;height:13px;"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-end" style="min-width:160px;">
          <div class="px-3 py-2" style="font-size:11px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:.8px;">Language / Lugha</div>
          <a href="?setlang=sw<?= isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? '&' . http_build_query(array_filter(array_diff_key($_GET, ['setlang'=>1]))) : '' ?>"
             class="dropdown-item <?= $currentLang==='sw'?'fw-bold text-primary':'' ?>">
            🇹🇿 Kiswahili <?= $currentLang==='sw'?'<span class="badge bg-primary ms-auto" style="font-size:10px;">Active</span>':'' ?>
          </a>
          <a href="?setlang=en<?= isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? '&' . http_build_query(array_filter(array_diff_key($_GET, ['setlang'=>1]))) : '' ?>"
             class="dropdown-item <?= $currentLang==='en'?'fw-bold text-primary':'' ?>">
            🇬🇧 English <?= $currentLang==='en'?'<span class="badge bg-primary ms-auto" style="font-size:10px;">Active</span>':'' ?>
          </a>
        </div>
      </div>

      <!-- Notifications -->
      <div class="dropdown">
        <a class="nxl-head-link" data-bs-toggle="dropdown" href="#" role="button">
          <?= ficon('bell') ?>
          <?php if ($totalNotifs > 0): ?>
            <span class="nxl-h-badge"><?= $totalNotifs ?></span>
          <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-end nxl-notifications-menu" style="width:320px;max-height:380px;overflow-y:auto;">
          <div class="dropdown-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">\<?= __('hdr_notifications') ?></h6>
            <span class="badge bg-danger" style="font-size:11px;"><?= $totalNotifs ?> new</span>
          </div>
          <div class="dropdown-divider mt-0"></div>
          <?php if (empty($notifItems)): ?>
            <div class="px-3 py-3 text-center text-muted" style="font-size:13px;">
              <?= ficon('check-circle') ?> \<?= __('hdr_no_notifs') ?>
            </div>
          <?php else: ?>
            <?php foreach ($notifItems as [$type, $icon, $title, $detail]): ?>
              <div class="notif-drop-item">
                <div class="notif-drop-icon" style="background:<?= $type==='danger'?'#fdecea':($type==='warning'?'#fff8e1':'#dbe9f4') ?>;color:<?= $type==='danger'?'#C00000':($type==='warning'?'#BF8F00':'#1F4E78') ?>">
                  <?= ficon($icon) ?>
                </div>
                <div class="notif-drop-text">
                  <b><?= htmlspecialchars($title) ?></b>
                  <span><?= htmlspecialchars($detail) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
          <div class="dropdown-divider mb-0"></div>
          <a href="dashboard.php" class="dropdown-item justify-content-center py-2" style="font-size:13px;font-weight:600;">
            \<?= __('hdr_view_dashboard') ?>
          </a>
        </div>
      </div>

      <!-- User dropdown -->
      <div class="dropdown">
        <a href="javascript:void(0);" data-bs-toggle="dropdown" role="button" class="d-flex align-items-center gap-2 text-decoration-none ps-2">
          <div class="sidebar-user-avatar" style="width:36px;height:36px;font-size:13px;">
            <?= htmlspecialchars($initials) ?>
          </div>
          
      
        </a>
        <div class="dropdown-menu dropdown-menu-end" style="min-width:220px;">
          <div class="dropdown-header">
            <h6><?= htmlspecialchars($navUser['full_name']) ?></h6>
            <small><?= htmlspecialchars($navUser['role']) ?> &mdash; <?= htmlspecialchars($_farmName) ?></small>
          </div>
          <div class="dropdown-divider"></div>
          <a href="change_password.php" class="dropdown-item">
            <?= ficon('lock') ?> <span>Badilisha Password</span>
          </a>
          <?php if ($navUser['role'] === 'Admin'): ?>
            <a href="settings.php" class="dropdown-item">
              <?= ficon('settings') ?> <span>Farm Settings</span>
            </a>
            <a href="audit_log.php" class="dropdown-item">
              <?= ficon('shield') ?> <span>Audit Log</span>
            </a>
          <?php endif; ?>
          <div class="dropdown-divider"></div>
          <a href="logout.php" class="dropdown-item text-danger">
            <?= ficon('log-out') ?> <span>\<?= __('logout') ?></span>
          </a>
        </div>
      </div>

    </div><!-- /header-right -->
  </div><!-- /header-wrapper -->
</header>

<!-- ============================================================
     MAIN WRAPPER opens here (closed in layout_end.php)
     ============================================================ -->
<div class="nxl-wrapper" id="nxlWrapper">
<div class="nxl-content">
