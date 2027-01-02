<?php
declare(strict_types=1);
$activePage = $activePage ?? 'dashboard';
$u = current_user();
?>
<aside class="dash-sidebar" id="dashSidebar" aria-label="My Kitchen menu">
  <a href="<?= e(url('index.php')) ?>" class="dash-brand">
    <span class="brand-icon" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M2 17h20"></path>
        <path d="M12 4a2 2 0 0 1 2 2c3.86 1 6 4.1 6 8H4c0-3.9 2.14-7 6-8a2 2 0 0 1 2-2Z"></path>
      </svg>
    </span>
    <div>
      <div class="brand-wordmark" style="font-size:1.18rem;"><?= e(APP_NAME) ?></div>
      <span class="dash-brand-badge"><?= e(($u['plan'] ?? 'free') === 'premium' ? 'Premium' : 'Free Plan') ?></span>
    </div>
  </a>

  <ul class="dash-nav">
    <li>
      <a href="<?= e(url('user/dashboard.php')) ?>" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <span>🏠</span> <span><?= e(t('menu_dashboard')) ?></span>
      </a>
    </li>
    <li>
      <a href="<?= e(url('user/recipes.php')) ?>" class="<?= $activePage === 'recipes' ? 'active' : '' ?>">
        <span>📖</span> <span><?= e(t('menu_recipes')) ?></span>
      </a>
    </li>
    <li>
      <a href="<?= e(url('user/favourites.php')) ?>" class="<?= $activePage === 'favourites' ? 'active' : '' ?>">
        <span>❤️</span> <span><?= e(t('menu_favourites')) ?></span>
      </a>
    </li>
    <li>
      <a href="<?= e(url('ai_kitchen.php')) ?>" class="<?= $activePage === 'ai_kitchen' ? 'active' : '' ?>">
        <span>✨</span> <span><?= current_lang() === 'ur' ? 'اے آئی کچن ٹولز' : 'AI Kitchen Tools' ?></span>
      </a>
    </li>
    <li>
      <a href="<?= e(url('user/profile.php')) ?>" class="<?= $activePage === 'profile' ? 'active' : '' ?>">
        <span>👤</span> <span><?= e(t('menu_profile')) ?></span>
      </a>
    </li>
    <?php if (is_admin()): ?>
      <li>
        <a href="<?= e(url('admin/index.php')) ?>">
          <span>🛡️</span> <span><?= e(t('admin_panel')) ?></span>
        </a>
      </li>
    <?php endif; ?>
    <li>
      <a href="<?= e(url('auth/logout.php')) ?>" class="logout-link">
        <span>🚪</span> <span><?= e(t('menu_logout')) ?></span>
      </a>
    </li>
  </ul>
</aside>
