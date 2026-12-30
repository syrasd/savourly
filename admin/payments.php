<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

require_admin();

$activeAdmin = 'payments';
$pdo = db();
$u = current_user();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf()) {
        $flash = 'Invalid security token.';
    } else {
        $payId = (int)($_POST['payment_id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? '');

        if ($payId > 0 && in_array($decision, ['approved', 'rejected'], true)) {
            $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $payId]);
            $pay = $stmt->fetch();

            if ($pay) {
                if ($pay['status'] !== 'pending') {
                    $flash = "Order {$pay['order_ref']} was already {$pay['status']}. Double-approval is blocked.";
                } else {
                    $upd = $pdo->prepare("UPDATE payments SET status = :st, reviewed_by = :admin, reviewed_at = NOW() WHERE id = :id AND status = 'pending'");
                    $upd->execute([':st' => $decision, ':admin' => (int)$u['id'], ':id' => $payId]);

                    if ($upd->rowCount() === 1) {
                        if ($decision === 'approved') {
                            $interval = ($pay['billing_cycle'] === 'yearly') ? '1 YEAR' : '1 MONTH';
                            if (!empty($pay['user_id'])) {
                                $pdo->prepare("UPDATE users SET plan = 'premium', plan_expires_at = DATE_ADD(NOW(), INTERVAL {$interval}) WHERE id = :uid")
                                    ->execute([':uid' => (int)$pay['user_id']]);
                            } else {
                                $pdo->prepare("UPDATE users SET plan = 'premium', plan_expires_at = DATE_ADD(NOW(), INTERVAL {$interval}) WHERE email = :email")
                                    ->execute([':email' => $pay['payer_email']]);
                            }
                            $flash = "Payment received for {$pay['order_ref']} — Premium activated!";
                        } else {
                            $flash = "Order {$pay['order_ref']} marked as rejected.";
                        }
                    } else {
                        $flash = "Order {$pay['order_ref']} was already processed.";
                    }
                }
            }
        }
    }
}

$statusFilter = trim((string)($_GET['status'] ?? 'all'));
$payments = [];
if ($pdo) {
    $sql = 'SELECT * FROM payments';
    $params = [];
    if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
        $sql .= ' WHERE status = :st';
        $params[':st'] = $statusFilter;
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payments &amp; Orders — <?= e(APP_NAME) ?> Admin</title>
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
        <h1 class="dash-title">Premium Payments &amp; Orders</h1>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="?status=all" class="btn <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-outline' ?> btn-sm">All</a>
        <a href="?status=pending" class="btn <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Pending</a>
        <a href="?status=approved" class="btn <?= $statusFilter === 'approved' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Approved</a>
        <a href="?status=rejected" class="btn <?= $statusFilter === 'rejected' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Rejected</a>
      </div>
    </header>

    <div class="dash-content">
      <?php if ($flash !== ''): ?>
        <div class="form-alert success"><?= e($flash) ?></div>
      <?php endif; ?>

      <section class="dash-panel">
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order Ref</th>
                <th>Payer</th>
                <th>Method &amp; TX ID</th>
                <th>Cycle</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Admin Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($payments)): ?>
                <tr><td colspan="7">No payment records found.</td></tr>
              <?php else: ?>
                <?php foreach ($payments as $p): ?>
                  <tr>
                    <td><strong><?= e($p['order_ref']) ?></strong><br><small><?= e($p['created_at']) ?></small></td>
                    <td><strong><?= e($p['payer_name']) ?></strong><br><small><?= e($p['payer_email']) ?></small></td>
                    <td><?= e(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?><br><small>TX: <?= e($p['transaction_id']) ?></small></td>
                    <td><?= e(ucfirst($p['billing_cycle'])) ?></td>
                    <td><strong>PKR <?= number_format((float)$p['amount_pkr']) ?></strong></td>
                    <td><span class="badge <?= $p['status'] === 'approved' ? 'badge-success' : ($p['status'] === 'pending' ? 'badge-pending' : 'badge-free') ?>"><?= e($p['status']) ?></span></td>
                    <td>
                      <?php if ($p['status'] === 'pending'): ?>
                        <form method="POST" style="display:flex;gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                          <button type="submit" name="decision" value="approved" class="btn btn-primary btn-sm" style="padding:6px 12px;font-size:0.76rem;">Payment received</button>
                          <button type="submit" name="decision" value="rejected" class="btn btn-outline btn-sm" style="padding:6px 12px;font-size:0.76rem;">Reject</button>
                        </form>
                      <?php else: ?>
                        <span style="font-size:0.8rem;color:var(--text-muted);">Reviewed</span>
                      <?php endif; ?>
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
