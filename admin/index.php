<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

require_admin();

$u = current_user();
$activeAdmin = 'overview';
$pdo = db();

$allRecipes = load_all_recipes();
$categories = get_recipe_categories();
$regions = get_recipe_regions();

$stats = [
    'total_users' => 0,
    'free_users' => 0,
    'premium_users' => 0,
    'pending_payments' => 0,
    'approved_revenue' => 0.0,
    'chat_queries' => 0,
    'unread_messages' => 0,
];
$recentMembers = [];
$recentPayments = [];

if ($pdo) {
    $stats['total_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $stats['free_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND plan = 'free'")->fetchColumn();
    $stats['premium_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND plan = 'premium'")->fetchColumn();
    $stats['pending_payments'] = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
    $stats['approved_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(amount_pkr), 0) FROM payments WHERE status = 'approved'")->fetchColumn();
    $stats['chat_queries'] = (int)$pdo->query("SELECT COUNT(*) FROM chatbot_logs")->fetchColumn();
    $stats['unread_messages'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();

    $recentMembers = $pdo->query("SELECT id, full_name, email, role, plan, status, last_login_at, created_at FROM users ORDER BY created_at DESC LIMIT 8")->fetchAll();
    $recentPayments = $pdo->query("SELECT order_ref, payer_name, payer_email, billing_cycle, amount_pkr, payment_method, status, created_at FROM payments ORDER BY created_at DESC LIMIT 6")->fetchAll();
}

$totalMem = max(1, $stats['free_users'] + $stats['premium_users']);
$premPct = (int)round(($stats['premium_users'] / $totalMem) * 100);
$maxCat = !empty($categories) ? max($categories) : 1;
$topRegions = array_slice($regions, 0, 6, true);
$maxReg = !empty($topRegions) ? max($topRegions) : 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
</head>
<body class="dash-body">
<div class="dash-shell">
  <?php require dirname(__DIR__) . '/includes/admin_sidebar.php'; ?>

  <div class="dash-main">
    <header class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" class="dash-menu-toggle" id="dashMenuToggle" aria-label="Menu">☰</button>
        <div>
          <h1 class="dash-title">Executive Admin Dashboard</h1>
          <div style="font-size:0.82rem;color:var(--text-muted);">Signed in as <?= e($u['full_name']) ?> (<?= e($u['email']) ?>)</div>
        </div>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?= e(url('admin/recipes.php')) ?>" class="btn btn-outline btn-sm">Sync Recipe API</a>
        <a href="<?= e(url('admin/payments.php')) ?>" class="btn btn-primary btn-sm">Pending Payments (<?= $stats['pending_payments'] ?>)</a>
      </div>
    </header>

    <div class="dash-content">
      <!-- KPI Row -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-label">Registered Members</div>
          <div class="kpi-value"><?= $stats['total_users'] ?></div>
          <div class="kpi-meta"><?= $stats['free_users'] ?> Free • <?= $stats['premium_users'] ?> Premium</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Live Pakistani Recipes</div>
          <div class="kpi-value"><?= count($allRecipes) ?></div>
          <div class="kpi-meta"><?= count($regions) ?> Regions • <?= count($categories) ?> Categories</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Approved Revenue</div>
          <div class="kpi-value">PKR <?= number_format($stats['approved_revenue']) ?></div>
          <div class="kpi-meta"><?= $stats['pending_payments'] ?> pending approval</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">AI &amp; Support</div>
          <div class="kpi-value"><?= $stats['chat_queries'] ?></div>
          <div class="kpi-meta">AI queries • <?= $stats['unread_messages'] ?> unread messages</div>
        </div>
      </div>

      <!-- Analytics Row -->
      <div class="dash-grid-2">
        <section class="dash-panel">
          <div class="dash-panel-head">
            <h2>Free vs. Premium Membership Split</h2>
            <a href="<?= e(url('admin/members.php')) ?>" class="recipe-view-link">Full Table →</a>
          </div>
          <div class="donut-wrap">
            <div class="donut-ring" style="background:conic-gradient(var(--brand-primary) 0% <?= $premPct ?>%, #e5e5ea <?= $premPct ?>% 100%);">
              <div class="donut-center">
                <span style="font-size:1.3rem;"><?= $premPct ?>%</span>
                <span style="font-size:0.7rem;color:var(--text-muted);">Premium</span>
              </div>
            </div>
            <div style="display:grid;gap:10px;font-size:0.92rem;">
              <div><strong style="color:var(--brand-primary);">● Premium Members:</strong> <?= $stats['premium_users'] ?></div>
              <div><strong>● Free Members:</strong> <?= $stats['free_users'] ?></div>
              <div style="font-size:0.82rem;color:var(--text-muted);">Track every member's plan, status, and last login in the Members table.</div>
            </div>
          </div>
        </section>

        <section class="dash-panel">
          <div class="dash-panel-head">
            <h2>Recipes by Category (Live API)</h2>
          </div>
          <div class="chart-bar-list">
            <?php foreach (array_slice($categories, 0, 6, true) as $cat => $cnt): ?>
              <div class="chart-bar-row">
                <span><?= e(ucwords(str_replace('-', ' ', $cat))) ?></span>
                <div class="chart-bar-track">
                  <div class="chart-bar-fill" style="width:<?= (int)round(($cnt / $maxCat) * 100) ?>%;"></div>
                </div>
                <strong><?= (int)$cnt ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>

      <!-- Free & Premium Members Table Preview -->
      <section class="dash-panel">
        <div class="dash-panel-head">
          <h2>Free &amp; Premium Members Tracker</h2>
          <a href="<?= e(url('admin/members.php')) ?>" class="btn btn-outline btn-sm">Manage All Members</a>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Plan</th>
                <th>Status</th>
                <th>Last Login</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentMembers)): ?>
                <tr><td colspan="6">No members recorded yet. Seed admins or register a user to populate this table.</td></tr>
              <?php else: ?>
                <?php foreach ($recentMembers as $m): ?>
                  <tr>
                    <td><strong><?= e($m['full_name']) ?></strong></td>
                    <td><?= e($m['email']) ?></td>
                    <td><?= e(ucfirst($m['role'])) ?></td>
                    <td><span class="badge <?= $m['plan'] === 'premium' ? 'badge-premium' : 'badge-free' ?>"><?= e($m['plan']) ?></span></td>
                    <td><span class="badge <?= $m['status'] === 'active' ? 'badge-success' : 'badge-pending' ?>"><?= e($m['status']) ?></span></td>
                    <td><?= e($m['last_login_at'] ?: $m['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Recent Payment Orders & Regional Breakdown -->
      <div class="dash-grid-2">
        <section class="dash-panel">
          <div class="dash-panel-head">
            <h2>Recent Payment Orders</h2>
            <a href="<?= e(url('admin/payments.php')) ?>" class="recipe-view-link">Review All →</a>
          </div>
          <div class="table-wrap">
            <table class="data-table" style="min-width:460px;">
              <thead>
                <tr>
                  <th>Order Ref</th>
                  <th>Payer</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentPayments)): ?>
                  <tr><td colspan="4">No payment requests yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($recentPayments as $p): ?>
                    <tr>
                      <td><strong><?= e($p['order_ref']) ?></strong></td>
                      <td><?= e($p['payer_name']) ?></td>
                      <td>PKR <?= number_format((float)$p['amount_pkr']) ?></td>
                      <td><span class="badge <?= $p['status'] === 'approved' ? 'badge-success' : ($p['status'] === 'pending' ? 'badge-pending' : 'badge-free') ?>"><?= e($p['status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="dash-panel">
          <div class="dash-panel-head">
            <h2>Top Pakistani Regions</h2>
          </div>
          <div class="chart-bar-list">
            <?php foreach ($topRegions as $reg => $cnt): ?>
              <div class="chart-bar-row">
                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= e($reg) ?>"><?= e($reg) ?></span>
                <div class="chart-bar-track">
                  <div class="chart-bar-fill" style="width:<?= (int)round(($cnt / $maxReg) * 100) ?>%;"></div>
                </div>
                <strong><?= (int)$cnt ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
