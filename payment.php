<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/i18n.php';

require_login();
refresh_current_user();

$lang = current_lang();
$isRtl = is_rtl();
$user = current_user();
$pdo = db();

$monthlyPrice = (int)get_setting('premium_price_monthly', (string)PREMIUM_PRICE_MONTHLY);
$yearlyPrice = (int)get_setting('premium_price_yearly', (string)PREMIUM_PRICE_YEARLY);

// WhatsApp number strictly from .env (never hard-coded)
$whatsappRaw = env_val('WHATSAPP_NUMBER', '');
$whatsappDigits = preg_replace('/\D+/', '', $whatsappRaw) ?: '';

$errorMsg = '';
$activeOrder = null;
$whatsappUrl = '';
$selectedCycle = ($_POST['billing_cycle'] ?? ($_GET['cycle'] ?? 'monthly')) === 'yearly' ? 'yearly' : 'monthly';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = $isRtl
            ? 'سیکیورٹی ٹوکن کی میعاد ختم ہو گئی ہے۔ براہ کرم صفحہ ریفریش کریں۔'
            : 'Security token expired. Please refresh the page and try again.';
    } elseif (is_premium()) {
        $errorMsg = $isRtl
            ? 'آپ کا پریمیم پلان پہلے سے فعال ہے۔'
            : 'Your account already has Premium active.';
    } else {
        $amount = $selectedCycle === 'yearly' ? $yearlyPrice : $monthlyPrice;
        $uid = (int)$user['id'];
        $reused = false;

        if ($pdo) {
            try {
                // 1. Reuse existing open pending WhatsApp order for the same billing cycle
                $existingStmt = $pdo->prepare(
                    "SELECT * FROM payments
                     WHERE user_id = :uid AND payment_method = 'whatsapp' AND billing_cycle = :cycle AND status = 'pending'
                     ORDER BY created_at DESC LIMIT 1"
                );
                $existingStmt->execute([':uid' => $uid, ':cycle' => $selectedCycle]);
                $existing = $existingStmt->fetch();

                if ($existing) {
                    $activeOrder = $existing;
                    $reused = true;
                } else {
                    // 2. Enforce max 5 orders per hour per user
                    $rateStmt = $pdo->prepare(
                        "SELECT COUNT(*) FROM payments
                         WHERE user_id = :uid AND created_at >= (NOW() - INTERVAL 1 HOUR)"
                    );
                    $rateStmt->execute([':uid' => $uid]);
                    if ((int)$rateStmt->fetchColumn() >= 5) {
                        $errorMsg = $isRtl
                            ? 'آپ ایک گھنٹے میں زیادہ سے زیادہ 5 آرڈرز بنا سکتے ہیں۔ براہ کرم کچھ دیر بعد کوشش کریں۔'
                            : 'Maximum 5 orders per hour reached. Please wait a little before creating another order.';
                    } else {
                        $orderRef = 'SAV-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        $ins = $pdo->prepare(
                            "INSERT INTO payments (order_ref, user_id, payer_name, payer_email, payer_phone, billing_cycle, amount_pkr, payment_method, transaction_id, status, notes)
                             VALUES (:ref, :uid, :name, :email, :phone, :cycle, :amt, 'whatsapp', 'WHATSAPP-PENDING', 'pending', 'WhatsApp checkout initiated')"
                        );
                        $ins->execute([
                            ':ref' => $orderRef,
                            ':uid' => $uid,
                            ':name' => mb_substr((string)$user['full_name'], 0, 120),
                            ':email' => mb_substr((string)$user['email'], 0, 190),
                            ':phone' => mb_substr((string)($user['phone'] ?? ''), 0, 40),
                            ':cycle' => $selectedCycle,
                            ':amt' => $amount,
                        ]);

                        $activeOrder = [
                            'order_ref' => $orderRef,
                            'billing_cycle' => $selectedCycle,
                            'amount_pkr' => $amount,
                            'status' => 'pending',
                            'created_at' => date('Y-m-d H:i:s'),
                        ];
                    }
                }
            } catch (Throwable $e) {
                error_log('[Savourly WhatsApp Payment] ' . $e->getMessage());
                $errorMsg = 'Database error while creating order. Please ensure MySQL is running and migrations are applied.';
            }
        } else {
            $errorMsg = 'Database connection is unavailable. Please start MySQL.';
        }

        if ($activeOrder && $errorMsg === '') {
            $planLabel = ucfirst((string)$activeOrder['billing_cycle']);
            $amtFormatted = number_format((float)$activeOrder['amount_pkr']);
            $waMessage = "Assalam-o-Alaikum & Welcome to Savourly Premium!\n\n"
                . "Thank you for choosing Savourly. Please send this message to complete your Premium upgrade:\n\n"
                . "Order Ref: {$activeOrder['order_ref']}\n"
                . "Name: {$user['full_name']}\n"
                . "Email: {$user['email']}\n"
                . "Plan: {$planLabel} (PKR {$amtFormatted})\n\n"
                . "Our team will share the payment details and activate your Premium videos right away!";

            if ($whatsappDigits !== '') {
                $whatsappUrl = 'https://wa.me/' . $whatsappDigits . '?text=' . rawurlencode($waMessage);
            }
            $activeOrder['reused'] = $reused;
        }
    }
}

$myPayments = [];
if ($pdo && $user) {
    try {
        $st = $pdo->prepare(
            "SELECT order_ref, billing_cycle, amount_pkr, payment_method, status, created_at
             FROM payments
             WHERE user_id = :uid
             ORDER BY created_at DESC LIMIT 8"
        );
        $st->execute([':uid' => (int)$user['id']]);
        $myPayments = $st->fetchAll();
    } catch (Throwable $e) {
        $myPayments = [];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('checkout_title')) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css?v=20261226b')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=20261226b')) ?>">
</head>
<body class="<?= $isRtl ? 'rtl' : '' ?>">
<div class="site-frame">
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="section">
    <div class="container">
      <div class="section-header" style="margin-bottom:36px;">
        <span class="eyebrow"><?= $isRtl ? 'واٹس ایپ پریمیم چیک آؤٹ' : 'Savourly WhatsApp Checkout' ?></span>
        <h1 class="section-title"><?= e(t('checkout_title')) ?></h1>
        <p class="section-subtitle">
          <?= $isRtl
            ? 'ماہانہ یا سالانہ پلان منتخب کریں، تفصیلات پڑھیں اور واٹس ایپ پر جاری رکھیں۔ ایڈمن کی جانب سے ادائیگی کی تصدیق کے فوراً بعد آپ کا پریمیم پلان فعال ہو جائے گا۔'
            : 'Pick Monthly or Yearly, review the instructions below, and tap Continue on WhatsApp. Your Premium plan activates as soon as an admin confirms your payment.' ?>
        </p>
      </div>

      <?php if ($activeOrder): ?>
        <div class="payment-panel" style="max-width:720px;margin:0 auto;border-top:5px solid var(--brand-primary);">
          <span class="eyebrow"><?= !empty($activeOrder['reused']) ? ($isRtl ? 'موجودہ زیرِ التواء آرڈر' : 'Existing Pending Order Reused') : ($isRtl ? 'آرڈر محفوظ ہو گیا' : 'Pending Order Created') ?></span>
          <h2 class="section-title" style="font-size:2rem;"><?= $isRtl ? 'آرڈر نمبر: ' : 'Order Ref: ' ?><?= e($activeOrder['order_ref']) ?></h2>
          <p class="section-subtitle" style="margin-bottom:20px;">
            <?= $isRtl
              ? 'آپ کا آرڈر محفوظ کر لیا گیا ہے۔ نیچے دیے گئے بٹن پر کلک کر کے واٹس ایپ پر پیغام بھیجیں۔ ادائیگی موصول ہونے پر ایڈمن آپ کا پریمیم پلان فعال کر دیں گے۔'
              : 'Your pending order is saved. Tap the button below to send your order details on WhatsApp. Once our admin confirms payment received, Premium unlocks automatically.' ?>
          </p>

          <div class="form-alert success" style="margin-bottom:20px;">
            <?= $isRtl
              ? 'سیورلی پریمیم میں خوش آمدید! آپ کا آرڈر محفوظ ہو گیا ہے۔ براہِ کرم نیچے دیے گئے بٹن پر کلک کر کے واٹس ایپ پر پیغام بھیجیں — ہماری ٹیم ادائیگی کی تصدیق کے بعد آپ کا پریمیم پلان فعال کر دے گی۔'
              : 'Welcome to Savourly Premium! Your order is ready — tap the button below to continue on WhatsApp and our team will guide you through payment and unlock your videos.' ?>
          </div>

          <div style="background:var(--bg-canvas);border-radius:16px;padding:20px;display:grid;gap:10px;margin-bottom:24px;border:1px solid var(--border-light);">
            <div><strong><?= $isRtl ? 'نام:' : 'Name:' ?></strong> <?= e($user['full_name']) ?></div>
            <div><strong><?= $isRtl ? 'ای میل:' : 'Email:' ?></strong> <?= e($user['email']) ?></div>
            <div><strong><?= $isRtl ? 'پلان:' : 'Plan:' ?></strong> <?= e(APP_NAME) ?> Premium (<?= e(ucfirst((string)$activeOrder['billing_cycle'])) ?>)</div>
            <div><strong><?= $isRtl ? 'رقم:' : 'Amount:' ?></strong> PKR <?= number_format((float)$activeOrder['amount_pkr']) ?></div>
            <div><strong><?= $isRtl ? 'طریقہ:' : 'Method:' ?></strong> WhatsApp</div>
            <div><strong><?= $isRtl ? 'اسٹیٹس:' : 'Status:' ?></strong> <span style="color:var(--brand-primary);font-weight:700;"><?= $isRtl ? 'ایڈمن کی تصدیق کا انتظار' : 'Pending Admin Confirmation' ?></span></div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
            <?php if ($whatsappUrl !== ''): ?>
              <a href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener" id="waLaunchBtn" class="btn btn-primary">
                <?= $isRtl ? 'واٹس ایپ پر جاری رکھیں →' : 'Open WhatsApp Now →' ?>
              </a>
            <?php else: ?>
              <div class="form-alert error" style="margin-bottom:0;width:100%;">
                WhatsApp number is not configured yet. Please set <code>WHATSAPP_NUMBER</code> in your <code>.env</code> file (e.g. <code>923001234567</code>).
              </div>
            <?php endif; ?>
            <a href="<?= e(url('user/dashboard.php')) ?>" class="btn btn-outline"><?= e(t('dashboard')) ?></a>
          </div>
        </div>
        <?php if ($whatsappUrl !== ''): ?>
          <script>
            window.addEventListener('DOMContentLoaded', () => {
              const btn = document.getElementById('waLaunchBtn');
              if (btn) window.open(btn.href, '_blank', 'noopener');
            });
          </script>
        <?php endif; ?>
      <?php else: ?>
        <div class="payment-grid">
          <div class="payment-panel">
            <?php if ($errorMsg !== ''): ?>
              <div class="form-alert error"><?= e($errorMsg) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('payment.php')) ?>" id="paymentForm">
              <?= csrf_field() ?>
              <input type="hidden" name="billing_cycle" id="billingCycleInput" value="<?= e($selectedCycle) ?>">

              <h2 style="font-family:var(--font-serif);font-size:1.35rem;margin-bottom:14px;"><?= e(t('pay_step_1')) ?></h2>
              <div class="billing-toggle">
                <div class="billing-option <?= $selectedCycle === 'monthly' ? 'active' : '' ?>" data-cycle="monthly" data-price="<?= $monthlyPrice ?>">
                  <div style="font-weight:700;font-size:1rem;"><?= e(t('monthly_plan')) ?></div>
                  <div style="font-size:1.35rem;font-weight:800;color:var(--brand-primary);margin:4px 0;">PKR <?= number_format($monthlyPrice) ?></div>
                  <div style="font-size:0.8rem;color:var(--text-muted);"><?= e(t('monthly_desc')) ?></div>
                </div>
                <div class="billing-option <?= $selectedCycle === 'yearly' ? 'active' : '' ?>" data-cycle="yearly" data-price="<?= $yearlyPrice ?>">
                  <div style="font-weight:700;font-size:1rem;"><?= e(t('yearly_plan')) ?> <span style="color:var(--brand-primary);font-size:0.78rem;"><?= e(t('save_25')) ?></span></div>
                  <div style="font-size:1.35rem;font-weight:800;color:var(--brand-primary);margin:4px 0;">PKR <?= number_format($yearlyPrice) ?></div>
                  <div style="font-size:0.8rem;color:var(--text-muted);"><?= e(t('yearly_desc')) ?></div>
                </div>
              </div>

              <div class="method-instructions">
                <strong><?= $isRtl ? 'واٹس ایپ ادائیگی کا طریقہ' : 'How WhatsApp Payment Works' ?></strong>
                <div style="margin-top:6px;">
                  <?= $isRtl
                    ? '1. اوپر ماہانہ یا سالانہ پلان منتخب کریں۔ 2. "واٹس ایپ پر جاری رکھیں" بٹن دبائیں — آپ کے آرڈر نمبر کے ساتھ واٹس ایپ خودکار کھل جائے گا۔ 3. ادائیگی بھیجنے کے بعد ایڈمن تصدیق کر کے آپ کا پریمیم پلان فعال کر دیں گے۔'
                    : '1. Select Monthly or Yearly above. 2. Tap "Continue on WhatsApp" — your order reference and account details will pre-fill in WhatsApp. 3. Once you pay and our admin marks "Payment received", your Premium videos unlock automatically.' ?>
                </div>
              </div>

              <div style="background:var(--bg-canvas-alt);border-radius:12px;padding:16px;margin-bottom:22px;font-size:0.9rem;">
                <div><strong><?= $isRtl ? 'اکاؤنٹ ہولڈر:' : 'Account:' ?></strong> <?= e($user['full_name']) ?> (<?= e($user['email']) ?>)</div>
              </div>

              <button type="submit" class="btn btn-primary btn-block">
                <?= $isRtl ? 'واٹس ایپ پر جاری رکھیں' : 'Continue on WhatsApp' ?> — <span id="submitAmountLabel">PKR <?= number_format($selectedCycle === 'yearly' ? $yearlyPrice : $monthlyPrice) ?></span>
              </button>
            </form>
          </div>

          <aside class="order-summary-card">
            <span class="eyebrow"><?= e(t('order_summary')) ?></span>
            <h3 style="font-family:var(--font-serif);font-size:1.5rem;margin-bottom:16px;"><?= e(APP_NAME) ?> <?= e(t('prem_name')) ?></h3>
            <ul class="plan-features" style="margin:16px 0 24px;">
              <li><span class="plan-check">✓</span> <span><?= e(t('prem_f2')) ?></span></li>
              <li><span class="plan-check">✓</span> <span><?= e(t('prem_f3')) ?></span></li>
              <li><span class="plan-check">✓</span> <span><?= e(t('pillar_2_t')) ?></span></li>
              <li><span class="plan-check">✓</span> <span><?= e(t('free_f4')) ?></span></li>
            </ul>
            <div style="border-top:1px solid var(--border-light);padding-top:16px;display:flex;justify-content:space-between;align-items:center;">
              <strong><?= e(t('total_payable')) ?></strong>
              <strong id="summaryTotal" style="font-size:1.6rem;color:var(--brand-primary);">PKR <?= number_format($selectedCycle === 'yearly' ? $yearlyPrice : $monthlyPrice) ?></strong>
            </div>
            <p style="font-size:0.8rem;color:var(--text-muted);margin-top:14px;">
              <?= $isRtl
                ? 'پریمیم صرف اس وقت فعال ہوتا ہے جب ایڈمن واٹس ایپ پر ادائیگی کی تصدیق کر دیں۔'
                : 'Premium is activated only after an admin confirms "Payment received" on your WhatsApp order.' ?>
            </p>
          </aside>
        </div>

        <?php if (!empty($myPayments)): ?>
          <section class="payment-panel" style="margin-top:32px;">
            <h2 style="font-family:var(--font-serif);font-size:1.4rem;margin-bottom:16px;"><?= $isRtl ? 'میرے آرڈرز کی تفصیل' : 'My Order History' ?></h2>
            <div style="overflow-x:auto;">
              <table style="width:100%;border-collapse:collapse;font-size:0.88rem;min-width:520px;">
                <thead>
                  <tr style="border-bottom:1px solid var(--border-medium);text-align:<?= $isRtl ? 'right' : 'left' ?>;">
                    <th style="padding:10px;"><?= $isRtl ? 'آرڈر نمبر' : 'Order Ref' ?></th>
                    <th style="padding:10px;"><?= $isRtl ? 'پلان' : 'Cycle' ?></th>
                    <th style="padding:10px;"><?= $isRtl ? 'رقم' : 'Amount' ?></th>
                    <th style="padding:10px;"><?= $isRtl ? 'طریقہ' : 'Method' ?></th>
                    <th style="padding:10px;"><?= $isRtl ? 'اسٹیٹس' : 'Status' ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($myPayments as $mp): ?>
                    <tr style="border-bottom:1px solid var(--border-light);">
                      <td style="padding:10px;"><strong><?= e($mp['order_ref']) ?></strong></td>
                      <td style="padding:10px;"><?= e(ucfirst($mp['billing_cycle'])) ?></td>
                      <td style="padding:10px;">PKR <?= number_format((float)$mp['amount_pkr']) ?></td>
                      <td style="padding:10px;"><?= e(ucfirst($mp['payment_method'])) ?></td>
                      <td style="padding:10px;font-weight:700;color:var(--brand-primary);"><?= e(ucfirst($mp['status'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
</div>

<script src="<?= e(url('assets/js/app.min.js?v=20261226b')) ?>" defer></script>
<script>
(() => {
  const cycleInput = document.getElementById('billingCycleInput');
  const summaryTotal = document.getElementById('summaryTotal');
  const submitLabel = document.getElementById('submitAmountLabel');

  document.querySelectorAll('.billing-option').forEach((opt) => {
    opt.addEventListener('click', () => {
      document.querySelectorAll('.billing-option').forEach((o) => o.classList.remove('active'));
      opt.classList.add('active');
      cycleInput.value = opt.dataset.cycle;
      const formatted = `PKR ${Number(opt.dataset.price).toLocaleString()}`;
      if (summaryTotal) summaryTotal.textContent = formatted;
      if (submitLabel) submitLabel.textContent = formatted;
    });
  });
})();
</script>
</body>
</html>
