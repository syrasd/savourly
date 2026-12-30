<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

require_admin();

$activeAdmin = 'messages';
$pdo = db();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && verify_csrf()) {
    $id = (int)($_POST['msg_id'] ?? 0);
    $st = (string)($_POST['status'] ?? '');
    if ($id > 0 && in_array($st, ['read', 'resolved'], true)) {
        $pdo->prepare('UPDATE contact_messages SET status = :st WHERE id = :id')->execute([':st' => $st, ':id' => $id]);
        $flash = 'Message status updated.';
    }
}

$messages = [];
if ($pdo) {
    $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Messages — <?= e(APP_NAME) ?> Admin</title>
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
        <h1 class="dash-title">Contact Inbox (<?= count($messages) ?>)</h1>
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
                <th>Sender</th>
                <th>Subject</th>
                <th>Message</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($messages)): ?>
                <tr><td colspan="5">No contact messages received yet.</td></tr>
              <?php else: ?>
                <?php foreach ($messages as $m): ?>
                  <tr>
                    <td><strong><?= e($m['sender_name']) ?></strong><br><small><?= e($m['sender_email']) ?></small></td>
                    <td><?= e($m['subject']) ?><br><small><?= e($m['created_at']) ?></small></td>
                    <td style="max-width:380px;"><?= e($m['message']) ?></td>
                    <td><span class="badge <?= $m['status'] === 'resolved' ? 'badge-success' : ($m['status'] === 'unread' ? 'badge-pending' : 'badge-info') ?>"><?= e($m['status']) ?></span></td>
                    <td>
                      <form method="POST" style="display:flex;gap:6px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="msg_id" value="<?= (int)$m['id'] ?>">
                        <button type="submit" name="status" value="read" class="btn btn-outline btn-sm" style="padding:6px 12px;font-size:0.76rem;">Mark Read</button>
                        <button type="submit" name="status" value="resolved" class="btn btn-primary btn-sm" style="padding:6px 12px;font-size:0.76rem;">Resolve</button>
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
