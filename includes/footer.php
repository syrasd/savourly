<?php
declare(strict_types=1);
$activeLang = current_lang();
$isHome = basename($_SERVER['PHP_SELF'] ?? '') === 'index.php';
$prefix = $isHome ? '' : url('index.php');
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid-cols">
      <div>
        <a href="<?= e(url('index.php')) ?>" class="brand-link" style="margin-bottom:12px;">
          <span class="brand-icon" style="background:var(--brand-primary);" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M2 17h20"></path>
              <path d="M12 4a2 2 0 0 1 2 2c3.86 1 6 4.1 6 8H4c0-3.9 2.14-7 6-8a2 2 0 0 1 2-2Z"></path>
            </svg>
          </span>
          <span class="brand-wordmark"><?= e(APP_NAME) ?></span>
        </a>
        <p style="font-size:0.86rem;opacity:0.85;max-width:260px;">
          <?= $activeLang === 'ur' ? 'سمارٹ پاکستانی کچن — مستند ترکیبیں اور اے آئی رہنمائی۔' : 'Smarter cooking. Brighter Pakistani kitchens. Powered by Savourly.' ?>
        </p>
      </div>

      <div>
        <div class="footer-col-title"><?= $activeLang === 'ur' ? 'ایکسپلور' : 'Explore' ?></div>
        <ul class="footer-col-list footer-links">
          <li><a href="<?= e($prefix . '#recipes') ?>"><?= e(t('nav_recipes')) ?></a></li>
          <li><a href="<?= e($prefix . '#how-it-works') ?>"><?= e(t('nav_how')) ?></a></li>
          <li><a href="<?= e($prefix . '#pricing') ?>"><?= e(t('nav_pricing')) ?></a></li>
          <li><a href="<?= e(url('ai_kitchen.php')) ?>"><?= $activeLang === 'ur' ? 'اے آئی کچن ٹولز' : 'AI Kitchen Tools' ?></a></li>
        </ul>
      </div>

      <div>
        <div class="footer-col-title"><?= $activeLang === 'ur' ? 'پلیٹ فارم' : 'Platform' ?></div>
        <ul class="footer-col-list footer-links">
          <li><a href="<?= e($prefix . '#about') ?>"><?= e(t('nav_about')) ?></a></li>
          <li><a href="<?= e($prefix . '#founders') ?>"><?= e(t('nav_founders')) ?></a></li>
          <li><a href="<?= e($prefix . '#contact') ?>"><?= e(t('nav_contact')) ?></a></li>
        </ul>
      </div>

      <div>
        <div class="footer-col-title"><?= $activeLang === 'ur' ? 'سپورٹ' : 'Account' ?></div>
        <ul class="footer-col-list footer-links">
          <li><a href="<?= e(url('payment.php')) ?>"><?= e(t('premium_payment_link')) ?></a></li>
          <li><a href="<?= e(url('auth/login.php')) ?>"><?= e(t('login_btn')) ?></a></li>
          <li><a href="<?= e(url('auth/register.php')) ?>"><?= e($activeLang === 'ur' ? 'سائن اپ' : 'Sign up') ?></a></li>
        </ul>
      </div>
    </div>

    <div class="footer-inner" style="border-top:1px solid rgba(255,255,255,0.12);padding-top:20px;">
      <p class="footer-copy">© <?= date('Y') ?> <?= e(APP_NAME) ?> (Savourly). <?= e(t('rights_reserved')) ?>. Recipe data via pakistani.recipes (CC BY 4.0).</p>
    </div>
  </div>
</footer>

<!-- Floating AI Kitchen Assistant -->
<button type="button" class="chatbot-launcher" id="chatbotToggle" aria-label="Open AI Kitchen Assistant">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
  <span><?= $activeLang === 'ur' ? 'اے آئی کچن' : 'Ask AI Kitchen' ?></span>
</button>

<aside class="chatbot-drawer" id="chatbotDrawer" aria-label="AI Kitchen Assistant" data-endpoint="<?= e(url('api/chatbot.php')) ?>" data-csrf="<?= e($publicCsrf ?? csrf_token()) ?>" data-lang="<?= e($activeLang) ?>">
  <div class="chat-header">
    <div>
      <strong><?= $activeLang === 'ur' ? 'اے آئی کچن اسسٹنٹ' : 'AI Kitchen Assistant' ?></strong>
      <small><?= $activeLang === 'ur' ? 'پاکستانی ترکیبیں، ککنگ موڈ اور رہنمائی' : 'Recipes, Cooking Mode, Substitutions & Help' ?></small>
    </div>
    <button type="button" class="chat-close" id="chatbotClose" aria-label="Close chat">×</button>
  </div>

  <div class="chat-messages" id="chatMessages">
    <div class="chat-bubble bot">
      <?= $activeLang === 'ur'
        ? "السلام علیکم! میں اے آئی کچن اسسٹنٹ ہوں۔ آپ مجھ سے کسی بھی پاکستانی ترکیب، اجزاء کے متبادل، کھانا پکانے کے مسائل، یا پریمیم پلان کے بارے میں پوچھ سکتے ہیں۔"
        : "Assalam-o-Alaikum! I'm your AI Kitchen Assistant. Ask me about any of our 346+ Pakistani recipes, ingredient substitutions, cooking rescue, plans, or WhatsApp checkout!" ?>
    </div>
  </div>

  <div class="chat-suggestions" id="chatSuggestions">
    <button type="button" class="chat-chip" data-prompt="Show me rice recipes">Rice recipes</button>
    <button type="button" class="chat-chip" data-prompt="What can I use instead of fresh cream?">Substitute cream</button>
    <button type="button" class="chat-chip" data-prompt="My curry has become too salty">Too salty rescue</button>
    <button type="button" class="chat-chip" data-prompt="Who are the founders?">Founders</button>
  </div>

  <form class="chat-input-row" id="chatForm">
    <input type="text" id="chatInput" maxlength="600" placeholder="<?= $activeLang === 'ur' ? 'سوال لکھیں...' : 'Ask AI Kitchen anything...' ?>" autocomplete="off" required>
    <button type="submit" class="chat-send-btn" aria-label="Send message">➤</button>
  </form>
</aside>
