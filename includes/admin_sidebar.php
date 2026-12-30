<?php
declare(strict_types=1);
$activeAdmin = $activeAdmin ?? 'overview';
?>
<aside class="dash-sidebar" id="dashSidebar" aria-label="Admin menu">
  <a href="<?= e(url('admin/index.php')) ?>" class="dash-brand">
    <span class="brand-icon" style="background:var(--brand-primary);" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
      </svg>
    </span>
    <div>
      <div class="brand-wordmark" style="font-size:1.25rem;"><?= e(APP_NAME) ?></div>
      <span class="dash-brand-badge">Admin Control</span>
    </div>
  </a>

  <ul class="dash-nav">
    <li><a href="<?= e(url('admin/index.php')) ?>" class="<?= $activeAdmin === 'overview' ? 'active' : '' ?>"><span>📊</span> <span>Overview</span></a></li>
    <li><a href="<?= e(url('admin/members.php')) ?>" class="<?= $activeAdmin === 'members' ? 'active' : '' ?>"><span>👥</span> <span>Free &amp; Premium Members</span></a></li>
    <li><a href="<?= e(url('admin/recipes.php')) ?>" class="<?= $activeAdmin === 'recipes' ? 'active' : '' ?>"><span>🍛</span> <span>Recipes &amp; API Sync</span></a></li>
    <li><a href="<?= e(url('admin/payments.php')) ?>" class="<?= $activeAdmin === 'payments' ? 'active' : '' ?>"><span>💳</span> <span>Payments &amp; Orders</span></a></li>
    <li><a href="<?= e(url('admin/ai.php')) ?>" class="<?= $activeAdmin === 'ai' ? 'active' : '' ?>"><span>🤖</span> <span>AI Assistant Monitor</span></a></li>
    <li><a href="<?= e(url('admin/messages.php')) ?>" class="<?= $activeAdmin === 'messages' ? 'active' : '' ?>"><span>✉️</span> <span>Contact Messages</span></a></li>
    <li><a href="<?= e(url('admin/settings.php')) ?>" class="<?= $activeAdmin === 'settings' ? 'active' : '' ?>"><span>⚙️</span> <span>Site Settings</span></a></li>
    <li><a href="<?= e(url('index.php')) ?>"><span>🌐</span> <span>View Live Site</span></a></li>
    <li><a href="<?= e(url('auth/logout.php')) ?>" class="logout-link"><span>🚪</span> <span>Log out</span></a></li>
  </ul>
</aside>
