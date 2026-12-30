<?php
declare(strict_types=1);

$activeLang = current_lang();
$toggleLang = $activeLang === 'ur' ? 'en' : 'ur';
$user = current_user();
$isHome = basename($_SERVER['PHP_SELF'] ?? '') === 'index.php';
$anchorPrefix = $isHome ? '' : url('index.php');
?>
<header class="site-header" id="siteHeader">
  <nav class="nav-bar" aria-label="Primary navigation">
    <a href="<?= e(url('index.php')) ?>" class="brand-link" aria-label="<?= e(APP_NAME) ?> Home">
      <span class="brand-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M2 17h20"></path>
          <path d="M12 4a2 2 0 0 1 2 2c3.86 1 6 4.1 6 8H4c0-3.9 2.14-7 6-8a2 2 0 0 1 2-2Z"></path>
          <path d="M5 20h14"></path>
        </svg>
      </span>
      <span class="brand-wordmark"><?= e(APP_NAME) ?></span>
    </a>

    <ul class="nav-links">
      <li><a href="<?= e($anchorPrefix . '#home') ?>"><?= e(t('nav_home')) ?></a></li>
      <li><a href="<?= e($anchorPrefix . '#about') ?>"><?= e(t('nav_about')) ?></a></li>
      <li><a href="<?= e($anchorPrefix . '#how-it-works') ?>"><?= e(t('nav_how')) ?></a></li>
      <li><a href="<?= e($anchorPrefix . '#recipes') ?>"><?= e(t('nav_recipes')) ?></a></li>
      <li><a href="<?= e($anchorPrefix . '#founders') ?>"><?= e(t('nav_founders')) ?></a></li>
      <li><a href="<?= e($anchorPrefix . '#pricing') ?>"><?= e(t('nav_pricing')) ?></a></li>
      <li><a href="<?= e($anchorPrefix . '#contact') ?>"><?= e(t('nav_contact')) ?></a></li>
    </ul>

    <div class="nav-actions">
      <div class="lang-toggle" role="group" aria-label="Language switch">
        <a href="<?= e(lang_switch_url('en')) ?>" class="<?= $activeLang === 'en' ? 'active' : '' ?>" hreflang="en">EN</a>
        <a href="<?= e(lang_switch_url('ur')) ?>" class="<?= $activeLang === 'ur' ? 'active' : '' ?>" hreflang="ur">اردو</a>
      </div>

      <?php if ($user): ?>
        <a href="<?= e(is_admin() ? url('admin/index.php') : url('user/dashboard.php')) ?>" class="nav-login-pill">
          <span><?= e(is_admin() ? t('admin_panel') : t('dashboard')) ?></span>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
      <?php else: ?>
        <a href="<?= e(url('auth/login.php')) ?>" class="nav-login-pill">
          <span><?= e(t('login_signup')) ?></span>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </a>
      <?php endif; ?>

      <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </nav>

  <div class="nav-drawer" id="mobileNavDrawer">
    <a href="<?= e($anchorPrefix . '#home') ?>"><?= e(t('nav_home')) ?></a>
    <a href="<?= e($anchorPrefix . '#about') ?>"><?= e(t('nav_about')) ?></a>
    <a href="<?= e($anchorPrefix . '#how-it-works') ?>"><?= e(t('nav_how')) ?></a>
    <a href="<?= e($anchorPrefix . '#recipes') ?>"><?= e(t('nav_recipes')) ?></a>
    <a href="<?= e($anchorPrefix . '#founders') ?>"><?= e(t('nav_founders')) ?></a>
    <a href="<?= e($anchorPrefix . '#pricing') ?>"><?= e(t('nav_pricing')) ?></a>
    <a href="<?= e($anchorPrefix . '#contact') ?>"><?= e(t('nav_contact')) ?></a>
    <a href="<?= e(url('payment.php')) ?>">Go Premium / Payment</a>
    <?php if ($user): ?>
      <a href="<?= e(is_admin() ? url('admin/index.php') : url('user/dashboard.php')) ?>" class="btn btn-primary btn-sm"><?= e(is_admin() ? t('admin_panel') : t('dashboard')) ?></a>
    <?php else: ?>
      <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-primary btn-sm"><?= e(t('login_signup')) ?></a>
    <?php endif; ?>
  </div>
</header>
