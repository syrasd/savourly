<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

require_admin();

$activeAdmin = 'members';
$pdo = db();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf()) {
        $flash = 'Invalid security token.';
    } else {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        if ($targetId > 0) {
            if ($action === 'set_free') {
                $pdo->prepare("UPDATE users SET plan = 'free', plan_expires_at = NULL WHERE id = :id")->execute([':id' => $targetId]);
                $flash = 'Member switched to Free plan.';
            } elseif ($action === 'toggle_status') {
                $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'suspended', 'active') WHERE id = :id AND role != 'admin'")->execute([':id' => $targetId]);
                $flash = 'Member status updated.';
            }
        }
    }
}

$filterPlan = trim((string)($_GET['plan'] ?? 'all'));
$search = trim((string)($_GET['q'] ?? ''));

$members = [];
if ($pdo) {
    $sql = 'SELECT id, full_name, email, role, plan, status, preferred_lang, last_login_at, created_at FROM users WHERE 1=1';
    $params = [];
    if (in_array($filterPlan, ['free', 'premium'], true)) {
        $sql .= ' AND plan = :plan';
        $params[':plan'] = $filterPlan;
    }
    if ($search !== '') {
        $sql .= ' AND (full_name LIKE :q OR email LIKE :q)';
        $params[':q'] = '%' . $search . '%';
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $members = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Members Tracker — <?= e(APP_NAME) ?> Admin</title>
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
        <h1 class="dash-title">Free &amp; Premium Members</h1>
      </div>
      <span class="badge badge-info">Total Listed: <?= count($members) ?></span>
    </header>

    <div class="dash-content">
      <?php if ($flash !== ''): ?>
        <div class="form-alert success"><?= e($flash) ?></div>
      <?php endif; ?>

      <div class="dash-panel">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
          <input type="search" name="q" value="<?= e($search) ?>" class="input-control" style="max-width:340px;" placeholder="Search member name or email...">
          <select name="plan" class="input-control" style="max-width:190px;">
            <option value="all" <?= $filterPlan === 'all' ? 'selected' : '' ?>>All Plans</option>
            <option value="free" <?= $filterPlan === 'free' ? 'selected' : '' ?>>Free Plan Only</option>
            <option value="premium" <?= $filterPlan === 'premium' ? 'selected' : '' ?>>Premium Plan Only</option>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">Filter</button>
          <a href="<?= e(url('admin/members.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
        </form>
      </div>

      <section class="dash-panel">
        <div class="dash-panel-head">
          <h2>Members Directory</h2>
          <span style="font-size:0.84rem;color:var(--text-muted);">Tracks every Free &amp; Premium account</span>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Plan</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Controls</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($members)): ?>
                <tr><td colspan="8">No members found matching your filter.</td></tr>
              <?php else: ?>
                <?php foreach ($members as $m): ?>
                  <tr>
                    <td>#<?= (int)$m['id'] ?></td>
                    <td><strong><?= e($m['full_name']) ?></strong></td>
                    <td><?= e($m['email']) ?></td>
                    <td><?= e(ucfirst($m['role'])) ?></td>
                    <td><span class="badge <?= $m['plan'] === 'premium' ? 'badge-premium' : 'badge-free' ?>"><?= e($m['plan']) ?></span></td>
                    <td><span class="badge <?= $m['status'] === 'active' ? 'badge-success' : 'badge-pending' ?>"><?= e($m['status']) ?></span></td>
                    <td><?= e($m['last_login_at'] ?: $m['created_at']) ?></td>
                    <td>
                      <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                        <?php if ($m['plan'] === 'premium' && $m['role'] !== 'admin'): ?>
                          <button type="submit" name="action" value="set_free" class="btn btn-outline btn-sm" style="padding:6px 12px;font-size:0.76rem;">Set Free</button>
                        <?php endif; ?>
                        <?php if ($m['role'] !== 'admin'): ?>
                          <button type="submit" name="action" value="toggle_status" class="btn btn-outline btn-sm" style="padding:6px 12px;font-size:0.76rem;">
                            <?= $m['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                          </button>
                        <?php endif; ?>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
