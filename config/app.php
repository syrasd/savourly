<?php
declare(strict_types=1);

/**
 * Savourly — Central Application Configuration
 * Change site name, accent color, pricing, founders, and API settings in one place.
 */

if (!defined('SAVOURLY_ROOT')) {
    define('SAVOURLY_ROOT', dirname(__DIR__));
}

/**
 * Load .env key-value pairs once without exposing secrets.
 */
function savourly_load_env(string $path): array
{
    static $envCache = null;
    if ($envCache !== null) {
        return $envCache;
    }

    $envCache = [];
    if (!is_file($path) || !is_readable($path)) {
        return $envCache;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $envCache;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        $val = trim($val, "\"'");
        $envCache[$key] = $val;
    }

    return $envCache;
}

function env_val(string $key, string $default = ''): string
{
    $vars = savourly_load_env(SAVOURLY_ROOT . '/.env');
    if (array_key_exists($key, $vars)) {
        return $vars[$key];
    }
    $sys = getenv($key);
    return ($sys !== false) ? (string)$sys : $default;
}

// Error reporting hygiene
$isDebug = strtolower(env_val('APP_DEBUG', 'false')) === 'true';
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');
$logDir = SAVOURLY_ROOT . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('error_log', $logDir . '/php_error.log');
error_reporting($isDebug ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_STRICT);

define('APP_NAME', env_val('APP_NAME', 'AI Kitchen'));
define('APP_ENV', env_val('APP_ENV', 'development'));
define('APP_BRAND_COLOR', '#d96b27');
define('RECIPES_API_URL', env_val('RECIPES_API_URL', 'https://pakistani.recipes/api/recipes.json'));
define('PREMIUM_PRICE_MONTHLY', (int)env_val('PREMIUM_PRICE_MONTHLY', '499'));
define('PREMIUM_PRICE_YEARLY', (int)env_val('PREMIUM_PRICE_YEARLY', '4499'));

/**
 * Compute base URL dynamically so the project runs cleanly under
 * http://localhost/savourly, virtual hosts, OR php -S localhost:8000.
 */
function app_base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $appRoot = rtrim(str_replace('\\', '/', realpath(SAVOURLY_ROOT) ?: SAVOURLY_ROOT), '/');

    if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
        $rel = substr($appRoot, strlen($docRoot));
        return rtrim($rel, '/');
    }

    // Fallback by walking up known subdirectories
    foreach (['/user/', '/admin/', '/auth/', '/api/'] as $sub) {
        $pos = strpos($scriptName, $sub);
        if ($pos !== false) {
            return rtrim(substr($scriptName, 0, $pos), '/');
        }
    }

    $dir = rtrim(dirname($scriptName), '/');
    return ($dir === '.' || $dir === '/') ? '' : $dir;
}

function url(string $path = ''): string
{
    $base = app_base_url();
    $clean = ltrim($path, '/');
    return ($base === '' ? '' : $base) . ($clean === '' ? '/' : '/' . $clean);
}

/**
 * Founders data — displayed on the public landing page and known by the AI chatbot.
 */
function savourly_founders(): array
{
    return [
        [
            'name' => 'Syeda Shafia Haider',
            'initials' => 'SH',
            'role_en' => 'Co-Founder & Lead Architect',
            'role_ur' => 'شریک بانی اور لیڈ آرکیٹیکٹ',
            'message_en' => 'Every Pakistani kitchen holds stories passed down through aroma and memory. We built Savourly so anyone—whether cooking their very first karahi or perfecting Karachi biryani—can bring heritage recipes to the table with confidence and joy.',
            'message_ur' => 'ہر پاکستانی باورچی خانے میں خوشبو اور یادوں سے جڑی کہانیاں بستی ہیں۔ ہم نے سیورلی اس لیے بنایا تاکہ ہر کوئی—چاہے پہلی بار کڑاہی بنا رہا ہو یا کراچی بریانی—اعتماد اور خوشی کے ساتھ روایتی پکوان بنا سکے۔',
        ],
        [
            'name' => 'Jannat Tauseef Butt',
            'initials' => 'JB',
            'role_en' => 'Co-Founder & Culinary Director',
            'role_ur' => 'شریک بانی اور کلینری ڈائریکٹر',
            'message_en' => 'Food unites our provinces, from fiery Sindhi spice blends to comforting Kashmiri feasts. Our mission with Savourly is to celebrate authentic Pakistani flavours in both English and Urdu, making smart discovery effortless for every household.',
            'message_ur' => 'کھانا ہمارے تمام صوبوں کو جوڑتا ہے، سندھ کے ذائقہ دار مصالحوں سے کشمیر کے لذیذ پکوانوں تک۔ سیورلی کے ذریعے ہمارا مقصد انگریزی اور اردو دونوں میں مستند پاکستانی ذائقوں کو ہر گھر تک آسانی سے پہنچانا ہے۔',
        ],
        [
            'name' => 'Minahil Masood',
            'initials' => 'MM',
            'role_en' => 'Co-Founder & Experience Lead',
            'role_ur' => 'شریک بانی اور ایکسپیرینس لیڈ',
            'message_en' => 'Great recipes deserve a calm, thoughtful space where ingredients, step-by-step guidance, and AI assistance work in harmony. We designed Savourly to feel welcoming on every screen so your focus stays right where it belongs—on delicious cooking.',
            'message_ur' => 'بہترین ترکیبیں ایک ایسے سادہ اور خوبصورت پلیٹ فارم کی مستحق ہیں جہاں اجزاء، طریقہ کار اور اے آئی مدد ایک ساتھ کام کریں۔ ہم نے سیورلی کو ہر اسکرین کے لیے آسان بنایا تاکہ آپ کی توجہ صرف لذیذ کھانا پکانے پر رہے۔',
        ],
    ];
}

/**
 * Payment method details for the dedicated Payment page.
 */
function savourly_payment_methods(): array
{
    return [
        [
            'id' => 'jazzcash',
            'label' => 'JazzCash',
            'subtitle_en' => 'Instant mobile wallet transfer',
            'subtitle_ur' => 'فوری موبائل والٹ ٹرانسفر',
            'account_label' => 'JazzCash Account',
            'account_value' => env_val('JAZZCASH_NUMBER', '0300-0000000'),
        ],
        [
            'id' => 'easypaisa',
            'label' => 'Easypaisa',
            'subtitle_en' => 'Fast mobile account payment',
            'subtitle_ur' => 'تیز موبائل اکاؤنٹ ادائیگی',
            'account_label' => 'Easypaisa Account',
            'account_value' => env_val('EASYPAISA_NUMBER', '0345-0000000'),
        ],
        [
            'id' => 'card',
            'label' => 'Debit / Credit Card',
            'subtitle_en' => 'Visa, Mastercard, PayPak',
            'subtitle_ur' => 'ویزا، ماسٹر کارڈ، پے پاک',
            'account_label' => 'Card Checkout',
            'account_value' => '256-bit SSL Protected Form',
        ],
        [
            'id' => 'bank_transfer',
            'label' => 'Bank Transfer / IBAN',
            'subtitle_en' => env_val('BANK_NAME', 'Meezan Bank'),
            'subtitle_ur' => env_val('BANK_NAME', 'میزان بینک'),
            'account_label' => env_val('BANK_TITLE', 'Savourly Foods Pvt Ltd'),
            'account_value' => env_val('BANK_IBAN', 'PK00MEZN0000000000000000'),
        ],
        [
            'id' => 'raast',
            'label' => 'Raast ID',
            'subtitle_en' => 'Zero-fee State Bank instant transfer',
            'subtitle_ur' => 'بغیر فیس فوری راسٹ ٹرانسفر',
            'account_label' => 'Raast ID',
            'account_value' => env_val('JAZZCASH_NUMBER', '0300-0000000'),
        ],
    ];
}
