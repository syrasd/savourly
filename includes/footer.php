<?php
declare(strict_types=1);
$activeLang = current_lang();
$isHome = basename($_SERVER['PHP_SELF'] ?? '') === 'index.php';
$prefix = $isHome ? '' : url('index.php');
?>
<footer class="site-footer">
  <div class="container footer-inner">
    <a href="<?= e(url('index.php')) ?>" class="brand-link">
      <span class="brand-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M2 17h20"></path>
          <path d="M12 4a2 2 0 0 1 2 2c3.86 1 6 4.1 6 8H4c0-3.9 2.14-7 6-8a2 2 0 0 1 2-2Z"></path>
        </svg>
      </span>
      <span class="brand-wordmark"><?= e(APP_NAME) ?></span>
    </a>

    <div class="footer-links">
      <a href="<?= e($prefix . '#about') ?>"><?= e(t('nav_about')) ?></a>
      <a href="<?= e($prefix . '#recipes') ?>"><?= e(t('nav_recipes')) ?></a>
      <a href="<?= e($prefix . '#founders') ?>"><?= e(t('nav_founders')) ?></a>
      <a href="<?= e($prefix . '#pricing') ?>"><?= e(t('nav_pricing')) ?></a>
      <a href="<?= e(url('payment.php')) ?>"><?= e(t('premium_payment_link')) ?></a>
      <a href="<?= e($prefix . '#contact') ?>"><?= e(t('nav_contact')) ?></a>
    </div>

    <p class="footer-copy">© <?= date('Y') ?> <?= e(APP_NAME) ?>. <?= e(t('rights_reserved')) ?>.</p>
  </div>
</footer>

<!-- Floating Savourly AI Assistant (Trained on entire website & 346+ recipes) -->
<button type="button" class="chatbot-launcher" id="chatbotToggle" aria-label="Open Savourly AI Chatbot">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
  <span><?= $activeLang === 'ur' ? 'سیورلی اے آئی' : 'Savourly AI' ?></span>
</button>

<aside class="chatbot-drawer" id="chatbotDrawer" aria-label="Savourly AI Assistant" data-endpoint="<?= e(url('api/chatbot.php')) ?>" data-csrf="<?= e($publicCsrf ?? csrf_token()) ?>" data-lang="<?= e($activeLang) ?>">
  <div class="chat-header">
    <div>
      <strong><?= $activeLang === 'ur' ? 'سیورلی اے آئی اسسٹنٹ' : 'Savourly AI Assistant' ?></strong>
      <small><?= $activeLang === 'ur' ? 'پاکستانی ترکیبیں اور ویب سائٹ رہنمائی' : 'Knows every recipe, plan & feature' ?></small>
    </div>
    <button type="button" class="chat-close" id="chatbotClose" aria-label="Close chat">×</button>
  </div>

  <div class="chat-messages" id="chatMessages">
    <div class="chat-bubble bot">
      <?= $activeLang === 'ur'
        ? "السلام علیکم! میں سیورلی اے آئی ہوں۔ مجھ سے کسی بھی پاکستانی ترکیب (مثلاً chawal, chicken, aloo)، قیمتوں، پیمنٹ کے طریقوں، بانیان یا ویب سائٹ فیچرز کے بارے میں پوچھیں!"
        : "Assalam-o-Alaikum! I'm the trained Savourly AI Assistant. Ask me about any of our 346+ Pakistani recipes, search by ingredients (like \"rice\" or \"daal\"), pricing, payment methods, founders, or how the site works!" ?>
    </div>
  </div>

  <div class="chat-suggestions" id="chatSuggestions">
    <button type="button" class="chat-chip" data-prompt="Show me rice recipes">Rice recipes</button>
    <button type="button" class="chat-chip" data-prompt="What are the Free vs Premium plans?">Plans & Pricing</button>
    <button type="button" class="chat-chip" data-prompt="How can I pay for Premium?">Payment options</button>
    <button type="button" class="chat-chip" data-prompt="Who are the founders of Savourly?">Founders</button>
  </div>

  <form class="chat-input-row" id="chatForm">
    <input type="text" id="chatInput" maxlength="600" placeholder="<?= $activeLang === 'ur' ? 'سوال لکھیں...' : 'Ask Savourly AI anything...' ?>" autocomplete="off" required>
    <button type="submit" class="chat-send-btn" aria-label="Send message">➤</button>
  </form>
</aside>
