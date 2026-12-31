<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

require_admin();

$activeAdmin = 'recipes';
$pdo = db();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $flash = 'Invalid security token.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'sync_api') {
            $syncRes = sync_recipes_from_api();
            $flash = $syncRes['message'];
        } elseif ($action === 'save_video' && $pdo) {
            $slug = trim((string)($_POST['slug'] ?? ''));
            $videoUrl = trim((string)($_POST['video_url'] ?? ''));
            $chk = $pdo->prepare('SELECT id FROM recipes WHERE slug = :s LIMIT 1');
            $chk->execute([':s' => $slug]);
            if (!$chk->fetchColumn()) {
                $rObj = find_recipe_by_slug($slug);
                if ($rObj) {
                    sync_recipes_to_db($pdo, [$rObj]);
                }
            }
            $stmt = $pdo->prepare('UPDATE recipes SET video_url = :v WHERE slug = :s');
            $stmt->execute([':v' => $videoUrl, ':s' => $slug]);
            $flash = "Updated video URL for {$slug}.";
        } elseif ($action === 'set_featured' && $pdo) {
            $slug = trim((string)($_POST['slug'] ?? ''));
            $pdo->exec('UPDATE recipes SET is_featured = 0');
            $pdo->prepare('UPDATE recipes SET is_featured = 1 WHERE slug = :s')->execute([':s' => $slug]);
            $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('featured_recipe_slug', :v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([':v' => $slug]);
            $flash = "Top Pick recipe set to {$slug}.";
        }
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$res = search_recipes($q, '', '', '', 40);
$recipes = $res['items'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recipes &amp; API Sync — <?= e(APP_NAME) ?> Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/main.min.css?v=20261231b')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.min.css?v=20261231b')) ?>">
</head>
<body class="dash-body">
<div class="dash-shell">
  <?php require dirname(__DIR__) . '/includes/admin_sidebar.php'; ?>

  <div class="dash-main">
    <header class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" class="dash-menu-toggle" id="dashMenuToggle" aria-label="Menu">☰</button>
        <h1 class="dash-title">Recipes &amp; API Sync</h1>
      </div>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sync_api">
        <button type="submit" class="btn btn-primary btn-sm">↻ Sync Now from pakistani.recipes API</button>
      </form>
    </header>

    <div class="dash-content">
      <?php if ($flash !== ''): ?>
        <div class="form-alert success"><?= e($flash) ?></div>
      <?php endif; ?>

      <div class="dash-panel">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
          <input type="search" name="q" value="<?= e($q) ?>" class="input-control" style="max-width:380px;" placeholder="Search recipes by title, region, or ingredient...">
          <button type="submit" class="btn btn-primary btn-sm">Search</button>
          <span style="font-size:0.86rem;color:var(--text-muted);">Showing <?= count($recipes) ?> of <?= $res['total'] ?> matching recipes</span>
        </form>
      </div>

      <section class="dash-panel">
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Dish</th>
                <th>Region &amp; Category</th>
                <th>Time</th>
                <th>Premium Video URL</th>
                <th>Top Pick</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recipes as $r): ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:12px;">
                      <img src="<?= e($r['image']) ?>" alt="<?= e($r['title']) ?>" width="48" height="48" style="width:48px;height:48px;border-radius:8px;object-fit:cover;">
                      <div>
                        <strong><?= e($r['title']) ?></strong>
                        <div style="font-size:0.76rem;color:var(--text-muted);"><?= e($r['slug']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><?= e($r['regionName']) ?> <br><span style="font-size:0.78rem;color:var(--brand-primary);"><?= e($r['category']) ?></span></td>
                  <td><?= (int)($r['prepTime'] + $r['cookTime']) ?> min</td>
                  <td>
                    <form method="POST" style="display:flex;gap:6px;align-items:center;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="save_video">
                      <input type="hidden" name="slug" value="<?= e($r['slug']) ?>">
                      <input type="url" name="video_url" value="<?= e($r['videoUrl']) ?>" class="input-control" style="height:34px;min-width:150px;font-size:0.8rem;" placeholder="https://.../video.mp4">
                      <button type="submit" class="btn btn-outline btn-sm" style="padding:6px 12px;font-size:0.76rem;">Save</button>
                    </form>
                  </td>
                  <td>
                    <form method="POST">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="set_featured">
                      <input type="hidden" name="slug" value="<?= e($r['slug']) ?>">
                      <button type="submit" class="btn <?= $r['isFeatured'] ? 'btn-primary' : 'btn-outline' ?> btn-sm" style="padding:6px 12px;font-size:0.76rem;">
                        <?= $r['isFeatured'] ? '★ Top Pick' : 'Set Top Pick' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.min.js?v=20261231b')) ?>" defer></script>
</body>
</html>
