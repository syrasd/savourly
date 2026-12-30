<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/ai.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

require_admin();

$activeAdmin = 'ai';
$pdo = db();
$testReply = null;
$testPrompt = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $testPrompt = trim((string)($_POST['test_prompt'] ?? ''));
    if ($testPrompt !== '') {
        $u = current_user();
        $testReply = savourly_ai_respond($testPrompt, 'en', (int)$u['id']);
    }
}

$logs = [];
if ($pdo) {
    $logs = $pdo->query('SELECT * FROM chatbot_logs ORDER BY created_at DESC LIMIT 40')->fetchAll();
}
$hasExternalKey = env_val('AI_API_KEY', '') !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI Assistant Monitor — <?= e(APP_NAME) ?> Admin</title>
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
        <h1 class="dash-title">AI Assistant Monitor &amp; Training</h1>
      </div>
      <span class="badge <?= $hasExternalKey ? 'badge-success' : 'badge-info' ?>">
        <?= $hasExternalKey ? 'External AI + Local RAG Active' : 'Trained Local RAG Active' ?>
      </span>
    </header>

    <div class="dash-content">
      <div class="dash-grid-2">
        <section class="dash-panel">
          <div class="dash-panel-head">
            <h2>Test Savourly AI Knowledge</h2>
          </div>
          <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
              <label for="testPrompt">Ask a test question (recipes, plans, payments, founders, or off-topic)</label>
              <input type="text" id="testPrompt" name="test_prompt" class="input-control" value="<?= e($testPrompt) ?>" placeholder="e.g. Who founded Savourly? or Show me rice dishes" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Run AI Test</button>
          </form>

          <?php if ($testReply): ?>
            <div style="margin-top:18px;padding:16px;background:var(--bg-canvas);border-radius:12px;border-left:4px solid var(--brand-primary);white-space:pre-line;font-size:0.9rem;">
              <div style="font-size:0.76rem;font-weight:700;color:var(--brand-primary);margin-bottom:6px;">
                INTENT: <?= e($testReply['intent']) ?> • ENGINE: <?= e($testReply['engine']) ?>
              </div>
              <?= e($testReply['reply']) ?>
            </div>
          <?php endif; ?>
        </section>

        <section class="dash-panel">
          <div class="dash-panel-head">
            <h2>Training Files &amp; Connector</h2>
          </div>
          <ul style="padding-left:18px;display:grid;gap:10px;font-size:0.9rem;">
            <li><strong>System Prompt:</strong> <code>ai/system_prompt.txt</code> (describes all Savourly pages, plans, founders, security &amp; scope)</li>
            <li><strong>Structured Knowledge Base:</strong> <code>ai/knowledge_base.json</code> (English + Urdu FAQs, Roman-Urdu ingredient synonyms, off-topic guardrails)</li>
            <li><strong>Single Connector File:</strong> <code>config/ai.php</code> (automatically uses <code>AI_API_KEY</code> from <code>.env</code> when added)</li>
          </ul>
        </section>
      </div>

      <section class="dash-panel">
        <div class="dash-panel-head">
          <h2>Recent Chatbot Logs (<?= count($logs) ?>)</h2>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Time</th>
                <th>Lang</th>
                <th>Intent</th>
                <th>User Question</th>
                <th>Bot Reply</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($logs)): ?>
                <tr><td colspan="5">No chatbot interactions logged yet.</td></tr>
              <?php else: ?>
                <?php foreach ($logs as $log): ?>
                  <tr>
                    <td><?= e($log['created_at']) ?></td>
                    <td><?= e(strtoupper($log['language'])) ?></td>
                    <td><span class="badge badge-free"><?= e($log['intent']) ?></span></td>
                    <td><?= e($log['user_message']) ?></td>
                    <td style="max-width:420px;"><?= e(mb_substr($log['bot_reply'], 0, 160)) ?>...</td>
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
