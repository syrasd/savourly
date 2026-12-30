<?php
declare(strict_types=1);

/**
 * Bilingual Language Helper (English / Urdu with RTL direction support)
 * Covers UI, categories, regions, difficulties, ingredients, and dish names.
 */

function current_lang(): string
{
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ur'], true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    if (!empty($_SESSION['lang']) && in_array($_SESSION['lang'], ['en', 'ur'], true)) {
        return $_SESSION['lang'];
    }
    $user = current_user();
    if ($user && !empty($user['preferred_lang']) && in_array($user['preferred_lang'], ['en', 'ur'], true)) {
        return $user['preferred_lang'];
    }
    return 'en';
}

function is_rtl(): bool
{
    return current_lang() === 'ur';
}

/**
 * Build a language-switch URL preserving current query parameters (e.g. ?slug=...).
 */
function lang_switch_url(string $targetLang): string
{
    $params = $_GET;
    $params['lang'] = $targetLang;
    return '?' . http_build_query($params);
}

function translate_category(string $cat, string $lang = 'en'): string
{
    if ($lang !== 'ur') {
        return ucwords(str_replace('-', ' ', $cat));
    }
    $map = [
        'main-course' => 'مین کورس',
        'appetizer' => 'اسٹارٹر',
        'snack' => 'اسنیکس',
        'dessert' => 'میٹھا',
        'breakfast' => 'ناشتہ',
        'bread' => 'روٹی اور نان',
        'beverage' => 'مشروبات',
        'side-dish' => 'سائیڈ ڈش',
    ];
    return $map[$cat] ?? ucwords(str_replace('-', ' ', $cat));
}

function translate_region(string $region, string $lang = 'en'): string
{
    if ($lang !== 'ur') {
        return $region;
    }
    $map = [
        'Sindh' => 'سندھ',
        'Punjab' => 'پنجاب',
        'KP' => 'خیبر پختونخوا',
        'Balochistan' => 'بلوچستان',
        'Azad Kashmir' => 'آزاد کشمیر',
        'Gilgit-Baltistan' => 'گلگت بلتستان',
        'Gilgit-Baltistan (Hunza Valley)' => 'گلگت بلتستان (ہنزہ)',
        'South Punjab' => 'جنوبی پنجاب',
        'South Punjab (Multan)' => 'جنوبی پنجاب (ملتان)',
        'Sindh (Karachi — Parsi/Zoroastrian community)' => 'سندھ (کراچی)',
        'KP (Peshawar — Afghan Community)' => 'خیبر پختونخوا (پشاور)',
    ];
    return $map[$region] ?? $region;
}

function translate_difficulty(string $diff, string $lang = 'en'): string
{
    $d = strtolower(trim($diff));
    if ($lang !== 'ur') {
        return ucfirst($d);
    }
    return match ($d) {
        'easy' => 'آسان',
        'hard' => 'مشکل',
        default => 'درمیانہ',
    };
}

function translate_ingredient(string $ing, string $lang = 'en'): string
{
    if ($lang !== 'ur') {
        return $ing;
    }
    $map = [
        'Basmati Rice' => 'باسمتی چاول',
        'Chicken' => 'چکن (مرغی)',
        'Beef' => 'بیف (بڑا گوشت)',
        'Mutton / Lamb' => 'مٹن (چھوٹا گوشت)',
        'Minced Meat (Qeema)' => 'قیمہ',
        'Potatoes (Aloo)' => 'آلو',
        'Tomatoes' => 'ٹماٹر',
        'Onions' => 'پیاز',
        'Ginger & Garlic' => 'ادرک اور لہسن',
        'Yogurt (Dahi)' => 'دہی',
        'Lentils (Daal)' => 'دالیں',
        'Chickpeas (Chana)' => 'چنے',
        'Green Chilies' => 'ہری مرچیں',
        'Fresh Coriander & Mint' => 'تازہ دھنیا اور پودینہ',
        'Garam Masala & Whole Spices' => 'گرم مصالحہ اور ثابت مصالحے',
        'Ghee / Oil' => 'گھی / تیل',
        'Wheat Flour (Atta / Maida)' => 'آٹا / میدہ',
        'Milk & Cream' => 'دودھ اور کریم',
        'Sugar / Jaggery (Gur)' => 'چینی / گڑ',
        'Fish / Prawns' => 'مچھلی / جھینگے',
        'Egg' => 'انڈا',
        'Pakistani Spice Blend' => 'پاکستانی مصالحہ جات',
    ];
    return $map[$ing] ?? $ing;
}

function translate_dish_label(string $title, string $dishName = '', string $lang = 'en'): string
{
    if ($lang !== 'ur') {
        return $title;
    }
    $terms = [
        'Karachi' => 'کراچی',
        'Lahori' => 'لاہوری',
        'Peshawari' => 'پشاوری',
        'Sindhi' => 'سندھی',
        'Punjabi' => 'پنجابی',
        'Balochi' => 'بلوچی',
        'Kashmiri' => 'کشمیری',
        'Multani' => 'ملتانی',
        'Biryani' => 'بریانی',
        'Pulao' => 'پلاؤ',
        'Nihari' => 'نہاری',
        'Karahi' => 'کڑاہی',
        'Chapli Kebab' => 'چپلی کباب',
        'Seekh Kebab' => 'سیخ کباب',
        'Shami Kebab' => 'شامی کباب',
        'Kebab' => 'کباب',
        'Haleem' => 'حلیم',
        'Korma' => 'قورمہ',
        'Handi' => 'ہانڈی',
        'Tikka' => 'تکہ',
        'Kheer' => 'کھیر',
        'Halwa' => 'حلوہ',
        'Zarda' => 'زردہ',
        'Jalebi' => 'جلیبی',
        'Gulab Jamun' => 'گلاب جامن',
        'Samosa' => 'سموسہ',
        'Pakora' => 'پکوڑے',
        'Chaat' => 'چاٹ',
        'Paratha' => 'پراٹھا',
        'Naan' => 'نان',
        'Roti' => 'روٹی',
        'Puri' => 'پوری',
        'Lassi' => 'لسی',
        'Chai' => 'چائے',
        'Sharbat' => 'شربت',
        'Chicken' => 'چکن',
        'Beef' => 'بیف',
        'Mutton' => 'مٹن',
        'Aloo' => 'آلو',
        'Daal' => 'دال',
        'Chana' => 'چنا',
        'Qeema' => 'قیمہ',
        'Paye' => 'پائے',
        'Paya' => 'پائے',
        'Fish' => 'مچھلی',
        'Authentic' => 'مستند',
        'Classic' => 'کلاسک',
        'Traditional' => 'روایتی',
        'Street Style' => 'اسٹریٹ اسٹائل',
        'Pakistani' => 'پاکستانی',
    ];

    $base = $dishName !== '' ? $dishName : $title;
    $translated = $title;
    foreach ($terms as $en => $ur) {
        $translated = preg_replace('/\b' . preg_quote($en, '/') . '\b/i', $ur, $translated) ?? $translated;
    }
    return $translated !== $title ? $translated : $title . ' (' . $base . ')';
}

function build_urdu_recipe_summary(array $recipe): string
{
    $reg = translate_region($recipe['regionName'] ?? 'Pakistan', 'ur');
    $cat = translate_category($recipe['category'] ?? 'main-course', 'ur');
    $titleUr = translate_dish_label($recipe['title'] ?? '', $recipe['dishName'] ?? '', 'ur');
    $total = (int)($recipe['prepTime'] ?? 0) + (int)($recipe['cookTime'] ?? 0);
    $servings = (int)($recipe['servings'] ?? 4);
    return "{$reg} کی مستند {$cat} ترکیب: {$titleUr} — کل وقت {$total} منٹ، {$servings} افراد کے لیے۔";
}

function translations(): array
{
    return [
        'en' => [
            'nav_home' => 'Home',
            'nav_about' => 'About',
            'nav_how' => 'How it Works',
            'nav_recipes' => 'Recipes',
            'nav_founders' => 'Founders',
            'nav_pricing' => 'Pricing',
            'nav_contact' => 'Contact',
            'login_signup' => 'Login / Sign up',
            'dashboard' => 'Dashboard',
            'admin_panel' => 'Admin Panel',

            'hero_vertical' => 'ANY PAKISTANI DISH YOU NEED',
            'hero_title' => 'Authentic Pakistani taste',
            'hero_desc' => 'Discover 346+ heritage Pakistani recipes powered by live culinary data, bilingual English & Urdu guidance, smart ingredient search, and our trained Savourly AI kitchen assistant.',
            'stat_recipes' => 'RECIPES',
            'stat_regions' => 'REGIONS',
            'stat_regions_val' => 'Regions',
            'stat_languages' => 'LANGUAGES',
            'hero_cta_price' => '346+ Dishes',
            'hero_cta_label' => 'EXPLORE RECIPES',
            'hero_cta_secondary' => 'Ask Savourly AI',

            'about_eyebrow' => 'About Savourly',
            'about_badge' => 'Live Pakistani Recipes',
            'about_title' => 'Every Pakistani kitchen, thoughtfully connected.',
            'about_subtitle' => 'Savourly is a dedicated Pakistani recipe platform powered by the open pakistani.recipes API. From Karachi street-style biryani and Lahori nihari to Peshawari chapli kebab and Hunza valley specialties, every dish is organized for clarity, speed, and cultural authenticity.',
            'pillar_1_t' => 'Live API Catalog',
            'pillar_1_d' => 'Connected directly to pakistani.recipes/api/recipes.json with prep/cook timings and regional tags.',
            'pillar_2_t' => 'English & Urdu (RTL)',
            'pillar_2_d' => 'Switch seamlessly between English and right-to-left Urdu across the entire interface.',
            'pillar_3_t' => 'Smart Ingredient Search',
            'pillar_3_d' => 'Understands English, Urdu, Roman Urdu (chawal, gosht, aloo, daal), and common typos.',
            'pillar_4_t' => 'Trained AI Assistant',
            'pillar_4_d' => 'Answers questions about every dish, plan, payment option, and Savourly feature 24/7.',

            'how_eyebrow' => 'How it Works',
            'how_title' => 'From craving to dastarkhwan in three steps',
            'how_subtitle' => 'Browse freely as a visitor or create your account for a personal dashboard, saved favourites, and step-by-step Premium videos.',
            'step_1_t' => 'Search by Dish or Ingredient',
            'step_1_d' => 'Type any ingredient like "rice", "chicken", or "chawal", or filter by province and category to discover matching Pakistani dishes immediately.',
            'step_2_t' => 'Ask Savourly AI Anytime',
            'step_2_d' => 'Open our trained AI assistant to get recipe suggestions, cooking tips, pricing details, or instant answers about how Savourly works.',
            'step_3_t' => 'Save Favourites & Unlock Videos',
            'step_3_d' => 'Log in to access your 5-tab personal kitchen workspace, bookmark favourite dishes, and upgrade to Premium for guided recipe videos.',

            'rec_eyebrow' => 'Live API • pakistani.recipes',
            'rec_title' => 'Explore Authentic Pakistani Recipes',
            'rec_subtitle' => 'Search across 346+ verified dishes. Try typing an ingredient like rice, chicken, daal, aloo, or biryani.',
            'search_placeholder' => 'Search dishes, ingredients (e.g. rice, chawal, chicken, karahi)...',
            'all_regions' => 'All Regions',
            'all_levels' => 'All Levels',
            'easy' => 'Easy',
            'medium' => 'Medium',
            'hard' => 'Hard',
            'reset' => 'Reset',
            'all_cat' => 'All',
            'load_more' => 'Load More Recipes',
            'view_recipe' => 'View Recipe →',
            'loading_recipes' => 'Loading authentic Pakistani recipes...',
            'api_synced_note' => 'Data synced from pakistani.recipes/api/recipes.json',

            'founders_title' => 'Message from Founders',
            'founders_subtitle' => 'Meet the three creators behind Savourly — united by a shared love for Pakistani culinary heritage and thoughtful digital craft.',

            'pricing_title' => 'Simple, transparent plans for every home chef',
            'pricing_subtitle' => 'Almost the entire platform is free forever. Upgrade to Premium anytime to unlock step-by-step cooking videos for every recipe.',
            'free_name' => 'Free',
            'free_desc' => 'Everything you need to discover, search, and cook authentic Pakistani dishes.',
            'free_period' => '/ forever',
            'free_f1' => 'All 346+ Pakistani recipes & ingredients',
            'free_f2' => 'Smart English, Urdu & Roman-Urdu search',
            'free_f3' => 'Personal Dashboard, Favourites & Profile',
            'free_f4' => '24/7 Trained Savourly AI Assistant',
            'free_f5' => 'Step-by-step video with each recipe',
            'free_btn_guest' => 'Start Free Account',
            'free_btn_user' => 'Open My Dashboard',
            'prem_badge' => 'Most Popular',
            'prem_name' => 'Premium',
            'prem_desc' => 'For food lovers who want guided, chef-style video walkthroughs on every dish.',
            'prem_f1' => 'Everything included in Free forever',
            'prem_f2' => 'Video walkthrough with every recipe',
            'prem_f3' => 'Server-verified HD video streaming access',
            'prem_f4' => 'Pay via JazzCash, Easypaisa, Card, Bank or Raast',
            'prem_f5' => 'Priority recipe requests & instant receipt tracking',
            'prem_btn' => 'Go Premium — Choose Payment Method →',

            'contact_title' => 'Have a recipe request or question?',
            'contact_subtitle' => 'Send us a note anytime. Our team reviews every message directly inside the Savourly Admin Dashboard.',
            'contact_c1_t' => 'Editorial & Recipe Curation',
            'contact_c1_d' => 'Regional Pakistani dishes synced from pakistani.recipes API',
            'contact_c2_t' => 'Instant AI Support',
            'contact_c2_d' => 'Click the red Savourly AI button at the bottom corner for 24/7 help',
            'contact_c3_t' => 'Premium Billing Support',
            'contact_c3_d' => 'JazzCash, Easypaisa, Visa/Mastercard, Bank IBAN & Raast verified',
            'contact_name' => 'Your Name',
            'contact_name_ph' => 'e.g. Ali Raza',
            'contact_email' => 'Email Address',
            'contact_subject' => 'Subject',
            'contact_subject_ph' => 'Recipe suggestion, feedback, or support',
            'contact_msg' => 'Message',
            'contact_msg_ph' => 'Write your message here...',
            'contact_send' => 'Send Message',

            'premium_payment_link' => 'Premium Payment',
            'rights_reserved' => 'All rights reserved',

            // Recipe Detail Page
            'back_to_recipes' => '← Back to All Recipes',
            'prep_time' => 'Prep Time',
            'cook_time' => 'Cook Time',
            'total_servings' => 'Total / Servings',
            'difficulty' => 'Difficulty',
            'min_unit' => 'min',
            'ppl_unit' => 'servings',
            'key_ingredients' => 'Key Ingredients',
            'step_method' => 'Step-by-Step Method',
            'video_unlocked' => 'Premium Video Unlocked',
            'video_heading' => 'Step-by-Step Cooking Video',
            'video_verified_desc' => 'Your Premium membership is verified on the server.',
            'launch_video' => '▶ Launch Verified Video Stream',
            'premium_feature' => 'Premium Feature',
            'watch_chef_video' => 'Watch Chef Video',
            'video_locked_desc' => 'Video walkthroughs are exclusive to Savourly Premium members and verified on the server.',
            'unlock_premium_btn' => 'Unlock Premium Videos →',
            'view_source_link' => 'View full source entry on pakistani.recipes →',

            // Payment Page
            'checkout_eyebrow' => 'Savourly Premium Checkout',
            'checkout_title' => 'Upgrade to Savourly Premium',
            'checkout_sub' => 'Choose your billing cycle and preferred Pakistani or international payment method. Once verified by our admin team, Premium cooking videos unlock automatically.',
            'pay_step_1' => '1. Select Billing Cycle',
            'monthly_plan' => 'Monthly Plan',
            'yearly_plan' => 'Yearly Plan',
            'save_25' => '(Save 25%)',
            'monthly_desc' => 'Billed monthly • Cancel anytime',
            'yearly_desc' => 'Full 12 months of HD recipe videos',
            'pay_step_2' => '2. Choose Payment Method',
            'pay_step_3' => '3. Payer & Verification Details',
            'full_name' => 'Full Name',
            'account_email' => 'Account Email',
            'mobile_number' => 'Mobile / WhatsApp Number',
            'tx_id' => 'Transaction / Reference ID',
            'optional_note' => 'Optional Note',
            'complete_checkout' => 'Complete Premium Checkout',
            'order_summary' => 'Order Summary',
            'total_payable' => 'Total Payable',

            // Auth Pages
            'welcome_back' => 'Welcome Back',
            'sign_in_title' => 'Sign in to Savourly',
            'sign_in_sub' => 'Access your recipes, saved favourites, profile, or admin control center.',
            'password_label' => 'Password',
            'login_btn' => 'Login',
            'no_account' => "Don't have an account?",
            'create_free_link' => 'Create one free',
            'join_free' => 'Join Savourly Free',
            'create_account_title' => 'Create Your Account',
            'create_account_sub' => 'Save favourite Pakistani recipes, customize your profile, and explore 346+ dishes.',
            'confirm_password' => 'Confirm Password',
            'create_account_btn' => 'Create Free Account',
            'already_registered' => 'Already registered?',
            'sign_in_link' => 'Sign in',

            // User Sidebar & Dashboard
            'menu_dashboard' => 'Dashboard',
            'menu_recipes' => 'Recipes',
            'menu_favourites' => 'Favourites',
            'menu_profile' => 'Profile',
            'menu_logout' => 'Log out',
            'upgrade_premium' => 'Upgrade to Premium',
        ],
        'ur' => [
            'nav_home' => 'ہوم',
            'nav_about' => 'ہمارے بارے میں',
            'nav_how' => 'طریقہ کار',
            'nav_recipes' => 'ترکیبیں',
            'nav_founders' => 'بانیان',
            'nav_pricing' => 'پرائسنگ',
            'nav_contact' => 'رابطہ',
            'login_signup' => 'لاگ ان / سائن اپ',
            'dashboard' => 'ڈیش بورڈ',
            'admin_panel' => 'ایڈمن پینل',

            'hero_vertical' => 'ہر پاکستانی پکوان ایک جگہ',
            'hero_title' => 'اصل پاکستانی ذائقہ',
            'hero_desc' => 'لائیو ڈیٹا سے چلنے والی 346 سے زائد مستند پاکستانی ترکیبیں، اردو اور انگریزی رہنمائی، اسمارٹ اجزاء سرچ اور سیورلی اے آئی کچن اسسٹنٹ کے ساتھ دریافت کریں۔',
            'stat_recipes' => 'ترکیبیں',
            'stat_regions' => 'علاقے',
            'stat_regions_val' => 'علاقے',
            'stat_languages' => 'زبانیں',
            'hero_cta_price' => '346+ پکوان',
            'hero_cta_label' => 'ترکیبیں دیکھیں',
            'hero_cta_secondary' => 'سیورلی اے آئی سے پوچھیں',

            'about_eyebrow' => 'سیورلی کا تعارف',
            'about_badge' => 'لائیو پاکستانی ترکیبیں',
            'about_title' => 'ہر پاکستانی باورچی خانے کا مستند ساتھی۔',
            'about_subtitle' => 'سیورلی پاکستانی کھانوں کا ایک مکمل پلیٹ فارم ہے جو لائیو اے پی آئی کے ذریعے چلتا ہے۔ کراچی بریانی اور لاہوری نہاری سے لے کر پشاوری چپلی کباب اور ہنزہ کے پکوانوں تک، ہر ترکیب آسان اور مستند انداز میں پیش کی گئی ہے۔',
            'pillar_1_t' => 'لائیو اے پی آئی کیٹلاگ',
            'pillar_1_d' => 'تیاری کے وقت اور علاقائی تفصیلات کے ساتھ براہِ راست پاکستانی ریسیپیز اے پی آئی سے منسلک۔',
            'pillar_2_t' => 'اردو اور انگریزی (RTL)',
            'pillar_2_d' => 'پوری ویب سائٹ پر بآسانی اردو اور انگریزی کے درمیان زبان تبدیل کریں۔',
            'pillar_3_t' => 'اسمارٹ اجزاء سرچ',
            'pillar_3_d' => 'انگریزی، اردو اور رومن اردو الفاظ (مثلاً چاول، گوشت، آلو، دال) فوراً سمجھتا ہے۔',
            'pillar_4_t' => 'تربیت یافتہ اے آئی اسسٹنٹ',
            'pillar_4_d' => 'ہر پکوان، پلان، ادائیگی اور ویب سائٹ فیچر کے بارے میں چوبیس گھنٹے رہنمائی۔',

            'how_eyebrow' => 'یہ کیسے کام کرتا ہے',
            'how_title' => 'تین آسان مراحل میں دسترخوان تک پہنچیں',
            'how_subtitle' => 'بغیر لاگ ان کے ترکیبیں دیکھیں یا اپنا اکاؤنٹ بنا کر ذاتی ڈیش بورڈ، پسندیدہ فہرست اور پریمیم ویڈیوز حاصل کریں۔',
            'step_1_t' => 'پکوان یا اجزاء سے تلاش کریں',
            'step_1_d' => 'کوئی بھی جزو جیسے چاول، چکن یا آلو لکھیں، یا صوبے اور قسم کے لحاظ سے فوراً پاکستانی ترکیبیں تلاش کریں۔',
            'step_2_t' => 'کسی بھی وقت سیورلی اے آئی سے پوچھیں',
            'step_2_d' => 'کھانے کے مشوروں، پکانے کے طریقے، پلانز یا ویب سائٹ کی معلومات کے لیے اے آئی اسسٹنٹ استعمال کریں۔',
            'step_3_t' => 'پسندیدہ محفوظ کریں اور ویڈیوز دیکھیں',
            'step_3_d' => 'لاگ ان کر کے اپنا 5 آپشنز والا کچن ڈیش بورڈ استعمال کریں اور پریمیم کے ساتھ مکمل کوکنگ ویڈیوز دیکھیں۔',

            'rec_eyebrow' => 'لائیو اے پی آئی • pakistani.recipes',
            'rec_title' => 'مستند پاکستانی ترکیبیں دریافت کریں',
            'rec_subtitle' => '346 سے زائد تصدیق شدہ پکوانوں میں تلاش کریں۔ چاول، چکن، دال، آلو یا بریانی لکھ کر دیکھیں۔',
            'search_placeholder' => 'پکوان یا اجزاء تلاش کریں (مثلاً rice, chawal, chicken, karahi)...',
            'all_regions' => 'تمام علاقے',
            'all_levels' => 'تمام درجے',
            'easy' => 'آسان',
            'medium' => 'درمیانہ',
            'hard' => 'مشکل',
            'reset' => 'ری سیٹ',
            'all_cat' => 'سب',
            'load_more' => 'مزید ترکیبیں دیکھیں',
            'view_recipe' => 'ترکیب دیکھیں ←',
            'loading_recipes' => 'مستند پاکستانی ترکیبیں لوڈ ہو رہی ہیں...',
            'api_synced_note' => 'ڈیٹا pakistani.recipes/api/recipes.json سے حاصل کیا گیا ہے',

            'founders_title' => 'بانیان کا پیغام',
            'founders_subtitle' => 'سیورلی کے بانیان سے ملیں — جو پاکستانی کھانوں کی روایت کو جدید ٹیکنالوجی کے ساتھ جوڑنے کے لیے پرعزم ہیں۔',

            'pricing_title' => 'ہر گھر کے لیے سادہ اور شفاف پلانز',
            'pricing_subtitle' => 'تقریباً پوری ویب سائٹ ہمیشہ کے لیے مفت ہے۔ ہر ترکیب کی مکمل کوکنگ ویڈیو دیکھنے کے لیے پریمیم پلان حاصل کریں۔',
            'free_name' => 'فری پلان',
            'free_desc' => 'مستند پاکستانی پکوان تلاش کرنے اور پکانے کے لیے تمام بنیادی سہولیات۔',
            'free_period' => '/ ہمیشہ مفت',
            'free_f1' => 'تمام 346+ پاکستانی ترکیبیں اور اجزاء',
            'free_f2' => 'اردو، انگریزی اور رومن اردو اسمارٹ سرچ',
            'free_f3' => 'ذاتی ڈیش بورڈ، پسندیدہ فہرست اور پروفائل',
            'free_f4' => 'چوبیس گھنٹے دستیاب سیورلی اے آئی اسسٹنٹ',
            'free_f5' => 'ہر ترکیب کے ساتھ مکمل کوکنگ ویڈیو',
            'free_btn_guest' => 'مفت اکاؤنٹ بنائیں',
            'free_btn_user' => 'میرا ڈیش بورڈ کھولیں',
            'prem_badge' => 'سب سے مقبول',
            'prem_name' => 'پریمیم پلان',
            'prem_desc' => 'ان شوقین افراد کے لیے جو ہر پکوان کی مکمل ویڈیو رہنمائی چاہتے ہیں۔',
            'prem_f1' => 'فری پلان کی تمام سہولیات شامل ہیں',
            'prem_f2' => 'ہر ترکیب کے ساتھ مرحلہ وار کوکنگ ویڈیو',
            'prem_f3' => 'سرور سے تصدیق شدہ ایچ ڈی ویڈیو اسٹریمنگ',
            'prem_f4' => 'جاز کیش، ایزی پیسہ، کارڈ، بینک یا راسٹ سے ادائیگی',
            'prem_f5' => 'ترجیحی ریسیپی درخواست اور فوری آرڈر ٹریکنگ',
            'prem_btn' => 'پریمیم حاصل کریں — ادائیگی کا طریقہ منتخب کریں ←',

            'contact_title' => 'کوئی سوال یا نئی ترکیب کی درخواست؟',
            'contact_subtitle' => 'کسی بھی وقت ہمیں پیغام بھیجیں۔ ہماری ٹیم ایڈمن ڈیش بورڈ میں ہر پیغام کا جائزہ لیتی ہے۔',
            'contact_c1_t' => 'ترکیبوں کا انتخاب',
            'contact_c1_d' => 'علاقائی پاکستانی پکوان براہِ راست اے پی آئی سے منسلک',
            'contact_c2_t' => 'فوری اے آئی مدد',
            'contact_c2_d' => 'چوبیس گھنٹے مدد کے لیے نیچے بائیں کونے میں موجود سیورلی اے آئی بٹن دبائیں',
            'contact_c3_t' => 'پریمیم ادائیگی معاونت',
            'contact_c3_d' => 'جاز کیش، ایزی پیسہ، ویزا/ماسٹر کارڈ، بینک اور راسٹ کی سہولت',
            'contact_name' => 'آپ کا نام',
            'contact_name_ph' => 'مثلاً علی رضا',
            'contact_email' => 'ای میل ایڈریس',
            'contact_subject' => 'موضوع',
            'contact_subject_ph' => 'ترکیب کی تجویز، رائے یا مدد',
            'contact_msg' => 'پیغام',
            'contact_msg_ph' => 'اپنا پیغام یہاں لکھیں...',
            'contact_send' => 'پیغام بھیجیں',

            'premium_payment_link' => 'پریمیم ادائیگی',
            'rights_reserved' => 'جملہ حقوق محفوظ ہیں',

            // Recipe Detail Page
            'back_to_recipes' => '← تمام ترکیبوں پر واپس جائیں',
            'prep_time' => 'تیاری کا وقت',
            'cook_time' => 'پکنے کا وقت',
            'total_servings' => 'کل وقت / افراد',
            'difficulty' => 'درجہ',
            'min_unit' => 'منٹ',
            'ppl_unit' => 'افراد',
            'key_ingredients' => 'اہم اجزاء',
            'step_method' => 'پکانے کا مرحلہ وار طریقہ',
            'video_unlocked' => 'پریمیم ویڈیو فعال ہے',
            'video_heading' => 'مرحلہ وار کوکنگ ویڈیو',
            'video_verified_desc' => 'آپ کی پریمیم رکنیت سرور پر تصدیق شدہ ہے۔',
            'launch_video' => '▶ ویڈیو چلائیں',
            'premium_feature' => 'پریمیم فیچر',
            'watch_chef_video' => 'شیف کوکنگ ویڈیو دیکھیں',
            'video_locked_desc' => 'کوکنگ ویڈیوز صرف سیورلی پریمیم ممبرز کے لیے ہیں اور سرور پر چیک کی جاتی ہیں۔',
            'unlock_premium_btn' => 'پریمیم ویڈیوز کھولیں ←',
            'view_source_link' => 'pakistani.recipes پر مکمل اصل ترکیب دیکھیں ←',

            // Payment Page
            'checkout_eyebrow' => 'سیورلی پریمیم چیک آؤٹ',
            'checkout_title' => 'سیورلی پریمیم حاصل کریں',
            'checkout_sub' => 'اپنا ماہانہ یا سالانہ پلان اور پسندیدہ پاکستانی یا بین الاقوامی ادائیگی کا طریقہ منتخب کریں۔ ایڈمن کی تصدیق کے بعد پریمیم ویڈیوز خودکار طور پر کھل جائیں گی۔',
            'pay_step_1' => '1. پلان منتخب کریں',
            'monthly_plan' => 'ماہانہ پلان',
            'yearly_plan' => 'سالانہ پلان',
            'save_25' => '(25% بچت)',
            'monthly_desc' => 'ماہانہ بلنگ • کسی بھی وقت منسوخ کریں',
            'yearly_desc' => 'پورے 12 ماہ کے لیے ایچ ڈی کوکنگ ویڈیوز',
            'pay_step_2' => '2. ادائیگی کا طریقہ منتخب کریں',
            'pay_step_3' => '3. ادائیگی اور تصدیق کی تفصیلات',
            'full_name' => 'پورا نام',
            'account_email' => 'اکاؤنٹ ای میل',
            'mobile_number' => 'موبائل / واٹس ایپ نمبر',
            'tx_id' => 'ٹرانزیکشن / ریفرنس آئی ڈی',
            'optional_note' => 'اضافی نوٹ (اختیاری)',
            'complete_checkout' => 'پریمیم ادائیگی مکمل کریں',
            'order_summary' => 'آرڈر کا خلاصہ',
            'total_payable' => 'کل قابلِ ادائیگی رقم',

            // Auth Pages
            'welcome_back' => 'خوش آمدید',
            'sign_in_title' => 'سیورلی میں لاگ ان کریں',
            'sign_in_sub' => 'اپنی ترکیبیں، پسندیدہ فہرست، پروفائل یا ایڈمن پینل کھولیں۔',
            'password_label' => 'پاس ورڈ',
            'login_btn' => 'لاگ ان',
            'no_account' => 'اکاؤنٹ نہیں بنایا؟',
            'create_free_link' => 'مفت اکاؤنٹ بنائیں',
            'join_free' => 'مفت شامل ہوں',
            'create_account_title' => 'نیا اکاؤنٹ بنائیں',
            'create_account_sub' => 'اپنی پسندیدہ پاکستانی ترکیبیں محفوظ کریں اور 346+ پکوان دیکھیں۔',
            'confirm_password' => 'پاس ورڈ کی تصدیق کریں',
            'create_account_btn' => 'مفت اکاؤنٹ بنائیں',
            'already_registered' => 'پہلے سے اکاؤنٹ موجود ہے؟',
            'sign_in_link' => 'لاگ ان کریں',

            // User Sidebar & Dashboard
            'menu_dashboard' => 'ڈیش بورڈ',
            'menu_recipes' => 'ترکیبیں',
            'menu_favourites' => 'پسندیدہ',
            'menu_profile' => 'پروفائل',
            'menu_logout' => 'لاگ آؤٹ',
            'upgrade_premium' => 'پریمیم حاصل کریں',
        ],
    ];
}

function t(string $key, string $fallback = ''): string
{
    $lang = current_lang();
    $dict = translations();
    return $dict[$lang][$key] ?? ($dict['en'][$key] ?? $fallback);
}
