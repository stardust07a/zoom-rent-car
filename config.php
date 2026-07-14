<?php
/**
 * ZOOM RENT A CAR — Core configuration & helpers
 * PHP 7.4+ / SQLite (PDO). No external dependencies.
 */
// Production error handling: never show raw errors to visitors, log them instead
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/data/php-errors.log');

// Hardened session cookie
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Istanbul');

define('ROOT_DIR', __DIR__);
define('DATA_DIR', ROOT_DIR . '/data');
define('UPLOAD_DIR', ROOT_DIR . '/uploads');

/* ---------------------------------------------------------- Database */

function db() {
    static $pdo = null;
    if ($pdo === null) {
        if (!is_dir(DATA_DIR)) { @mkdir(DATA_DIR, 0775, true); }
        $pdo = new PDO('sqlite:' . DATA_DIR . '/site.db');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        init_db($pdo);
    }
    return $pdo;
}

function init_db($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        skey TEXT PRIMARY KEY,
        svalue TEXT
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ckey TEXT,
        name_en TEXT, name_ar TEXT,
        active INTEGER DEFAULT 1,
        sort INTEGER DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS cars (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        brand TEXT, model TEXT, year INTEGER,
        color_en TEXT, color_ar TEXT,
        transmission TEXT, fuel TEXT,
        category_id INTEGER,
        price_daily REAL, price_weekly REAL,
        desc_en TEXT, desc_ar TEXT,
        terms_en TEXT, terms_ar TEXT,
        features_en TEXT, features_ar TEXT,
        images TEXT DEFAULT '[]',
        status TEXT DEFAULT 'available',
        sort INTEGER DEFAULT 0,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS banners (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        image TEXT,
        title_en TEXT, title_ar TEXT,
        subtitle_en TEXT, subtitle_ar TEXT,
        active INTEGER DEFAULT 1,
        sort INTEGER DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS trust_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        icon TEXT,
        title_en TEXT, title_ar TEXT,
        text_en TEXT, text_ar TEXT,
        active INTEGER DEFAULT 1,
        sort INTEGER DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS seo_pages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT UNIQUE,
        title_en TEXT, title_ar TEXT,
        meta_en TEXT, meta_ar TEXT,
        content_en TEXT, content_ar TEXT,
        active INTEGER DEFAULT 1,
        sort INTEGER DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS faqs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        question_en TEXT, question_ar TEXT,
        answer_en TEXT, answer_ar TEXT,
        active INTEGER DEFAULT 1,
        sort INTEGER DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        ip TEXT PRIMARY KEY,
        fails INTEGER DEFAULT 0,
        last_at INTEGER DEFAULT 0
    )");
    // Migration: trust_items.image (small badge image shown instead of the icon)
    $hasImage = false;
    foreach ($pdo->query("PRAGMA table_info(trust_items)")->fetchAll() as $col) {
        if ($col['name'] === 'image') { $hasImage = true; break; }
    }
    if (!$hasImage) { $pdo->exec("ALTER TABLE trust_items ADD COLUMN image TEXT DEFAULT ''"); }
    // Migration: cars.category_ids (a car can belong to several categories)
    $hasCatIds = false;
    foreach ($pdo->query("PRAGMA table_info(cars)")->fetchAll() as $col) {
        if ($col['name'] === 'category_ids') { $hasCatIds = true; break; }
    }
    if (!$hasCatIds) {
        $pdo->exec("ALTER TABLE cars ADD COLUMN category_ids TEXT DEFAULT ''");
        $pdo->exec("UPDATE cars SET category_ids = CAST(category_id AS TEXT) WHERE category_id > 0");
    }
    // Migration: cars.discount (percentage off daily & weekly prices)
    $hasDiscount = false;
    foreach ($pdo->query("PRAGMA table_info(cars)")->fetchAll() as $col) {
        if ($col['name'] === 'discount') { $hasDiscount = true; break; }
    }
    if (!$hasDiscount) { $pdo->exec("ALTER TABLE cars ADD COLUMN discount INTEGER DEFAULT 0"); }
    // Seed once
    $count = (int)$pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($count === 0) { seed_db($pdo); }
    if ((int)$pdo->query("SELECT COUNT(*) FROM faqs")->fetchColumn() === 0) { seed_faqs($pdo); }
}

/* ---------------------------------------------------------- Settings */

function settings_cache($key = null, $value = null) {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $rows = db()->query("SELECT skey, svalue FROM settings")->fetchAll();
        foreach ($rows as $r) { $cache[$r['skey']] = $r['svalue']; }
    }
    if ($key !== null && $value !== null) { $cache[$key] = $value; return null; }
    return $cache;
}

function setting($key, $default = '') {
    $cache = settings_cache();
    return isset($cache[$key]) && $cache[$key] !== '' ? $cache[$key] : $default;
}

function save_setting($key, $value) {
    $st = db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?)
        ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue");
    $st->execute([$key, $value]);
    settings_cache($key, $value); // keep in-request cache fresh
}

/* ---------------------------------------------------------- Language */

function lang() {
    static $lang = null;
    if ($lang !== null) { return $lang; }
    $allowed = ['en', 'ar'];
    if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed, true)) {
        $lang = $_GET['lang'];
        setcookie('site_lang', $lang, time() + 86400 * 365, '/');
        $_COOKIE['site_lang'] = $lang;
    } elseif (isset($_COOKIE['site_lang']) && in_array($_COOKIE['site_lang'], $allowed, true)) {
        $lang = $_COOKIE['site_lang'];
    } else {
        // Auto-detect: Arabic browsers get Arabic by default
        $accept = strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        $lang = strpos($accept, 'ar') === 0 || strpos($accept, ',ar') !== false || strpos($accept, ' ar') !== false ? 'ar' : 'en';
    }
    return $lang;
}

function is_rtl() { return lang() === 'ar'; }

/** Escape HTML */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** Bilingual field of a row: tr($car,'desc') -> desc_en / desc_ar */
function tr_field($row, $field) {
    $l = lang();
    $v = isset($row[$field . '_' . $l]) ? trim((string)$row[$field . '_' . $l]) : '';
    if ($v === '' && isset($row[$field . '_en'])) { $v = trim((string)$row[$field . '_en']); }
    return $v;
}

/** UI strings */
function t($key) {
    static $T = null;
    if ($T === null) {
        $T = [
            'en' => [
                'tagline'        => 'Premium Car Rental',
                'hero_title'     => 'Drive the Extraordinary',
                'hero_sub'       => 'Premium vehicles, transparent prices, instant WhatsApp booking.',
                'hero_cta'       => 'Explore Our Fleet',
                'hero_cta2'      => 'Contact Us',
                'our_fleet'      => 'Our Fleet',
                'fleet_sub'      => 'Choose your car, message us on WhatsApp, hit the road.',
                'filters'        => 'Filters',
                'all'            => 'All',
                'transmission'   => 'Transmission',
                'automatic'      => 'Automatic',
                'manual'         => 'Manual',
                'fuel'           => 'Fuel',
                'petrol'         => 'Petrol',
                'diesel'         => 'Diesel',
                'hybrid'         => 'Hybrid',
                'electric'       => 'Electric',
                'lpg'            => 'Petrol + LPG',
                'category'       => 'Category',
                'price_range'    => 'Daily price',
                'min'            => 'Min',
                'max'            => 'Max',
                'only_available' => 'Available only',
                'clear_filters'  => 'Clear',
                'no_results'     => 'No cars match your filters.',
                'day'            => 'day',
                'week'           => 'week',
                'per_day'        => '/ day',
                'per_week'       => '/ week',
                'details'        => 'View Details',
                'whatsapp_btn'   => 'WhatsApp',
                'whatsapp_cta'   => 'Get Info on WhatsApp',
                'available'      => 'Available',
                'rented'         => 'Currently Unavailable',
                'year'           => 'Year',
                'color'          => 'Color',
                'status'         => 'Status',
                'daily_price'    => 'Daily Price',
                'weekly_price'   => 'Weekly Price',
                'description'    => 'Description',
                'features'       => 'Features',
                'terms'          => 'Rental Terms',
                'specs'          => 'Specifications',
                'gallery'        => 'Gallery',
                'back_fleet'     => 'Back to Fleet',
                'similar'        => 'You may also like',
                'why_us'         => 'Why Choose Us',
                'campaigns'      => 'Campaigns',
                'quick_links'    => 'Quick Links',
                'contact'        => 'Contact',
                'follow'         => 'Get in touch',
                'rights'         => 'All rights reserved.',
                'wa_message'     => 'Hello, is the %s currently available? Could I get up-to-date price information?',
                'wa_float'       => 'Chat with us',
                'home'           => 'Home',
                'fleet'          => 'Fleet',
                'menu'           => 'Menu',
                'price_on_request' => 'Price on request',
                'faq'            => 'FAQ',
                'faq_title'      => 'Frequently Asked Questions',
                'faq_sub'        => 'Everything you need to know about renting a car with us.',
                'faq_all'        => 'View All Questions',
                'social_tiktok'  => 'TikTok',
                'social_instagram' => 'Instagram',
                'social_email'   => 'Email',
            ],
            'ar' => [
                'tagline'        => 'تأجير سيارات فاخرة',
                'hero_title'     => 'انطلق بتميّز',
                'hero_sub'       => 'سيارات فاخرة، أسعار واضحة، حجز فوري عبر واتساب.',
                'hero_cta'       => 'استعرض أسطولنا',
                'hero_cta2'      => 'اتصل بنا',
                'our_fleet'      => 'أسطولنا',
                'fleet_sub'      => 'اختر سيارتك، راسلنا عبر واتساب، وانطلق.',
                'filters'        => 'التصفية',
                'all'            => 'الكل',
                'transmission'   => 'ناقل الحركة',
                'automatic'      => 'أوتوماتيك',
                'manual'         => 'يدوي',
                'fuel'           => 'الوقود',
                'petrol'         => 'بنزين',
                'diesel'         => 'ديزل',
                'hybrid'         => 'هايبرد',
                'electric'       => 'كهربائي',
                'lpg'            => 'بنزين + غاز',
                'category'       => 'الفئة',
                'price_range'    => 'السعر اليومي',
                'min'            => 'الأدنى',
                'max'            => 'الأقصى',
                'only_available' => 'المتاح فقط',
                'clear_filters'  => 'مسح',
                'no_results'     => 'لا توجد سيارات مطابقة للتصفية.',
                'day'            => 'يوم',
                'week'           => 'أسبوع',
                'per_day'        => '/ يوم',
                'per_week'       => '/ أسبوع',
                'details'        => 'عرض التفاصيل',
                'whatsapp_btn'   => 'واتساب',
                'whatsapp_cta'   => 'استفسر عبر واتساب',
                'available'      => 'متاحة',
                'rented'         => 'غير متاحة حالياً',
                'year'           => 'السنة',
                'color'          => 'اللون',
                'status'         => 'الحالة',
                'daily_price'    => 'السعر اليومي',
                'weekly_price'   => 'السعر الأسبوعي',
                'description'    => 'الوصف',
                'features'       => 'المميزات',
                'terms'          => 'شروط التأجير',
                'specs'          => 'المواصفات',
                'gallery'        => 'معرض الصور',
                'back_fleet'     => 'العودة إلى الأسطول',
                'similar'        => 'قد يعجبك أيضاً',
                'why_us'         => 'لماذا نحن',
                'campaigns'      => 'العروض',
                'quick_links'    => 'روابط سريعة',
                'contact'        => 'اتصل بنا',
                'follow'         => 'تواصل معنا',
                'rights'         => 'جميع الحقوق محفوظة.',
                'wa_message'     => 'مرحباً، هل سيارة %s متاحة حالياً؟ هل يمكنني الحصول على معلومات السعر الحالية؟',
                'wa_float'       => 'تواصل معنا',
                'home'           => 'الرئيسية',
                'fleet'          => 'الأسطول',
                'menu'           => 'القائمة',
                'price_on_request' => 'السعر عند الطلب',
                'faq'            => 'الأسئلة الشائعة',
                'faq_title'      => 'الأسئلة الشائعة',
                'faq_sub'        => 'كل ما تحتاج معرفته عن استئجار سيارة معنا.',
                'faq_all'        => 'عرض جميع الأسئلة',
                'social_tiktok'  => 'تيك توك',
                'social_instagram' => 'إنستغرام',
                'social_email'   => 'البريد الإلكتروني',
            ],
        ];
    }
    $l = lang();
    return isset($T[$l][$key]) ? $T[$l][$key] : (isset($T['en'][$key]) ? $T['en'][$key] : $key);
}

/* ---------------------------------------------------------- Helpers */

function currency() { return setting('currency', '$'); }

function price_fmt($v) {
    $v = (float)$v;
    if ($v <= 0) { return ''; }
    $s = ($v == floor($v)) ? number_format($v, 0) : number_format($v, 2);
    return currency() . $s;
}

function wa_number() {
    return preg_replace('/\D+/', '', setting('whatsapp', '905000000000'));
}

function wa_link($carName = '') {
    if ($carName !== '') {
        $msg = sprintf(t('wa_message'), $carName);
    } else {
        $msg = lang() === 'ar' ? 'مرحباً، أود الاستفسار عن تأجير سيارة.' : 'Hello, I would like to ask about renting a car.';
    }
    return 'https://wa.me/' . wa_number() . '?text=' . rawurlencode($msg);
}

function car_name($car) {
    return trim($car['brand'] . ' ' . $car['model']);
}

/** Discount percentage of a car (0 if none) */
function car_discount($car) {
    $d = (int)($car['discount'] ?? 0);
    return ($d > 0 && $d < 100) ? $d : 0;
}

/** Price after discount */
function discounted_price($value, $percent) {
    return round((float)$value * (100 - $percent) / 100, 2);
}

/** Formatted final price of a car field. The discount applies to the WEEKLY price only. */
function car_price_fmt($car, $field) {
    $v = (float)($car[$field] ?? 0);
    if ($v <= 0) { return ''; }
    $d = ($field === 'price_weekly') ? car_discount($car) : 0;
    return price_fmt($d ? discounted_price($v, $d) : $v);
}

function car_images($car) {
    $imgs = json_decode(isset($car['images']) ? $car['images'] : '[]', true);
    if (!is_array($imgs)) { $imgs = []; }
    $out = [];
    foreach ($imgs as $im) {
        if (is_string($im) && $im !== '') { $out[] = $im; }
    }
    return $out;
}

function car_main_image($car) {
    $imgs = car_images($car);
    return count($imgs) ? $imgs[0] : 'assets/img/placeholder.svg';
}

function slugify($text) {
    $text = mb_strtolower(trim($text));
    $map = ['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','â'=>'a','î'=>'i','û'=>'u'];
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text);
    return trim($text, '-');
}

/** Absolute origin, e.g. https://example.com (no trailing slash) */
function site_origin() {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host;
}

/** Absolute base URL of the site incl. subfolder, with trailing slash */
function site_base() {
    $script = $_SERVER['SCRIPT_NAME'] ?? '/';
    $dir = str_replace('\\', '/', dirname($script));
    // If running inside /admin, step up one level
    if (substr($dir, -6) === '/admin') { $dir = substr($dir, 0, -6); }
    return site_origin() . rtrim($dir, '/') . '/';
}

/** ISO currency code for structured data */
function currency_code() {
    $map = ['$' => 'USD', '€' => 'EUR', '₺' => 'TRY', '£' => 'GBP', 'TL' => 'TRY', 'USD' => 'USD', 'EUR' => 'EUR', 'TRY' => 'TRY'];
    $c = trim(setting('currency', '$'));
    return $map[$c] ?? 'USD';
}

/** Pretty URL for a car: car/2-volkswagen-passat-2023?lang=xx (needs mod_rewrite) */
function car_url($car) {
    $slug = slugify(car_name($car) . ' ' . ($car['year'] ?? ''));
    return 'car/' . (int)$car['id'] . ($slug !== '' ? '-' . $slug : '') . '?lang=' . lang();
}

/** Pretty URL for a SEO page: p/istanbul-car-rental?lang=xx */
function page_url($slugOrRow) {
    $slug = is_array($slugOrRow) ? $slugOrRow['slug'] : $slugOrRow;
    return 'p/' . rawurlencode($slug) . '?lang=' . lang();
}

function url_with_lang($base, $extra = []) {
    $params = array_merge($extra, ['lang' => lang()]);
    $qs = http_build_query($params);
    return $base . ($qs ? (strpos($base, '?') === false ? '?' : '&') . $qs : '');
}

function get_categories($activeOnly = true) {
    $sql = "SELECT * FROM categories" . ($activeOnly ? " WHERE active = 1" : "") . " ORDER BY sort, id";
    return db()->query($sql)->fetchAll();
}

function category_name($categories, $id) {
    foreach ($categories as $c) {
        if ((int)$c['id'] === (int)$id) { return tr_field($c, 'name'); }
    }
    return '';
}

/** All category ids of a car (multi-category support, falls back to the old single field) */
function car_category_ids($car) {
    $ids = [];
    $raw = trim((string)($car['category_ids'] ?? ''));
    if ($raw !== '') {
        foreach (explode(',', $raw) as $p) {
            $p = (int)$p;
            if ($p > 0) { $ids[] = $p; }
        }
    }
    if (!count($ids) && (int)($car['category_id'] ?? 0) > 0) { $ids[] = (int)$car['category_id']; }
    return array_values(array_unique($ids));
}

/** Display names of all categories of a car, joined */
function car_category_names($categories, $car, $sep = ' · ') {
    $names = [];
    foreach (car_category_ids($car) as $cid) {
        $n = category_name($categories, $cid);
        if ($n !== '') { $names[] = $n; }
    }
    return implode($sep, $names);
}

function get_seo_pages($activeOnly = true) {
    $sql = "SELECT * FROM seo_pages" . ($activeOnly ? " WHERE active = 1" : "") . " ORDER BY sort, id";
    return db()->query($sql)->fetchAll();
}

function get_faqs($activeOnly = true) {
    $sql = "SELECT * FROM faqs" . ($activeOnly ? " WHERE active = 1" : "") . " ORDER BY sort, id";
    return db()->query($sql)->fetchAll();
}

function trans_label($key) { return t($key); }

/** Inline SVG icons for social buttons (tiktok / instagram / email) */
function social_icon($key) {
    $icons = [
        'tiktok'    => '<path d="M16.6 3c.36 1.97 1.62 3.32 3.6 3.45v2.6c-1.34.05-2.55-.36-3.74-1.12v5.92c0 4.06-3.34 6.31-6.62 5.05-2.06-.8-3.34-2.85-3.1-5.06.27-2.5 2.39-4.36 4.93-4.36.3 0 .6.03.92.09v2.7a2.6 2.6 0 0 0-.86-.14 2.34 2.34 0 0 0-2.36 2.39 2.36 2.36 0 0 0 2.41 2.34c1.36 0 2.32-.99 2.32-2.43V3h2.5z" fill="currentColor"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.2" fill="currentColor"/>',
        'email'     => '<rect x="3" y="5" width="18" height="14" rx="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M4 7.5l8 5.5 8-5.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
    ];
    $p = isset($icons[$key]) ? $icons[$key] : '';
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}

/** Active social/contact links: [key, href, label] */
function social_links() {
    $out = [];
    if (setting('tiktok'))    { $out[] = ['tiktok', setting('tiktok'), t('social_tiktok')]; }
    if (setting('instagram')) { $out[] = ['instagram', setting('instagram'), t('social_instagram')]; }
    if (setting('email'))     { $out[] = ['email', 'mailto:' . setting('email'), t('social_email')]; }
    return $out;
}

/* ---------------------------------------------------------- Seed data */

function seed_db($pdo) {
    // Settings
    $settings = [
        'site_name'      => 'ZOOM RENT A CAR',
        'whatsapp'       => '905000000000',
        'phone'          => '+90 500 000 00 00',
        'email'          => 'info@zoomrentacar.com',
        'address_en'     => 'Istanbul, Türkiye',
        'address_ar'     => 'إسطنبول، تركيا',
        'currency'       => '$',
        'admin_user'     => 'admin',
        'admin_pass'     => password_hash('zoom2026', PASSWORD_DEFAULT),
        'instagram'      => '',
        'tiktok'         => '',
        'footer_text_en' => 'Premium car rental in Istanbul. Clean, insured and well-maintained vehicles with fast delivery.',
        'footer_text_ar' => 'تأجير سيارات فاخرة في إسطنبول. سيارات نظيفة ومؤمّنة وبصيانة ممتازة مع توصيل سريع.',
    ];
    $st = $pdo->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?)");
    foreach ($settings as $k => $v) { $st->execute([$k, $v]); }

    // Categories
    $cats = [
        ['economy', 'Economy', 'اقتصادية', 1],
        ['suv', 'SUV', 'دفع رباعي', 2],
        ['luxury', 'Luxury', 'فاخرة', 3],
        ['family', 'Family', 'عائلية', 4],
        ['sports', 'Sports', 'رياضية', 5],
    ];
    $st = $pdo->prepare("INSERT INTO categories (ckey, name_en, name_ar, sort) VALUES (?, ?, ?, ?)");
    foreach ($cats as $c) { $st->execute($c); }

    // Cars
    $cars = [
        [
            'brand' => 'Kia', 'model' => 'Sportage', 'year' => 2024,
            'color_en' => 'Red', 'color_ar' => 'أحمر',
            'transmission' => 'automatic', 'fuel' => 'petrol', 'category_id' => 2,
            'price_daily' => 75, 'price_weekly' => 450,
            'desc_en' => "The Kia Sportage combines bold design with everyday comfort. Panoramic sunroof, advanced safety systems and a spacious interior make it the perfect SUV for city trips and weekend getaways alike.",
            'desc_ar' => "تجمع كيا سبورتاج بين التصميم الجريء والراحة اليومية. فتحة سقف بانورامية وأنظمة أمان متقدمة ومقصورة واسعة تجعلها سيارة الدفع الرباعي المثالية للتنقل في المدينة والرحلات.",
            'terms_en' => "Minimum age: 21\nDriving license: at least 1 year\nDeposit required\nValid ID or passport required\nFuel policy: full to full",
            'terms_ar' => "الحد الأدنى للعمر: 21 سنة\nرخصة قيادة: سنة واحدة على الأقل\nمطلوب تأمين (وديعة)\nمطلوب هوية سارية أو جواز سفر\nسياسة الوقود: استلام وتسليم بخزان ممتلئ",
            'features_en' => "Panoramic sunroof\nApple CarPlay / Android Auto\nRear view camera\nCruise control\nLED headlights\nKeyless entry",
            'features_ar' => "فتحة سقف بانورامية\nApple CarPlay / Android Auto\nكاميرا خلفية\nمثبت سرعة\nمصابيح LED\nدخول بدون مفتاح",
            'images' => '["uploads/cars/kia-sportage-1.jpg"]',
            'status' => 'available', 'sort' => 1,
        ],
        [
            'brand' => 'Volkswagen', 'model' => 'Passat', 'year' => 2023,
            'color_en' => 'Black', 'color_ar' => 'أسود',
            'transmission' => 'automatic', 'fuel' => 'diesel', 'category_id' => 3,
            'price_daily' => 90, 'price_weekly' => 540,
            'desc_en' => "Elegant and powerful, the black Volkswagen Passat is the business class of sedans. Premium interior, quiet diesel engine and exceptional ride comfort for both business and leisure.",
            'desc_ar' => "أنيقة وقوية، فولكس فاجن باسات السوداء هي درجة رجال الأعمال بين سيارات السيدان. مقصورة فاخرة ومحرك ديزل هادئ وراحة قيادة استثنائية للعمل والترفيه.",
            'terms_en' => "Minimum age: 23\nDriving license: at least 2 years\nDeposit required\nValid ID or passport required\nFuel policy: full to full",
            'terms_ar' => "الحد الأدنى للعمر: 23 سنة\nرخصة قيادة: سنتان على الأقل\nمطلوب تأمين (وديعة)\nمطلوب هوية سارية أو جواز سفر\nسياسة الوقود: استلام وتسليم بخزان ممتلئ",
            'features_en' => "Leather seats\nDigital cockpit\nAdaptive cruise control\nSunroof\nHeated seats\nParking sensors",
            'features_ar' => "مقاعد جلدية\nشاشة قيادة رقمية\nمثبت سرعة تكيفي\nفتحة سقف\nمقاعد مدفأة\nحساسات ركن",
            'images' => '["uploads/cars/vw-passat-black-1.jpg"]',
            'status' => 'available', 'sort' => 2,
        ],
        [
            'brand' => 'Volkswagen', 'model' => 'Passat', 'year' => 2023,
            'color_en' => 'Silver', 'color_ar' => 'فضي',
            'transmission' => 'automatic', 'fuel' => 'diesel', 'category_id' => 4,
            'price_daily' => 85, 'price_weekly' => 510,
            'desc_en' => "The silver Volkswagen Passat offers generous space, a smooth automatic gearbox and excellent fuel economy — a smart choice for families and long journeys.",
            'desc_ar' => "توفر فولكس فاجن باسات الفضية مساحة واسعة وناقل حركة أوتوماتيكي سلس واقتصاداً ممتازاً في استهلاك الوقود — خيار ذكي للعائلات والرحلات الطويلة.",
            'terms_en' => "Minimum age: 23\nDriving license: at least 2 years\nDeposit required\nValid ID or passport required\nFuel policy: full to full",
            'terms_ar' => "الحد الأدنى للعمر: 23 سنة\nرخصة قيادة: سنتان على الأقل\nمطلوب تأمين (وديعة)\nمطلوب هوية سارية أو جواز سفر\nسياسة الوقود: استلام وتسليم بخزان ممتلئ",
            'features_en' => "Spacious interior\nLarge trunk\nLED headlights\nLane assist\nBluetooth\nDual-zone climate",
            'features_ar' => "مقصورة واسعة\nصندوق أمتعة كبير\nمصابيح LED\nمساعد البقاء في المسار\nبلوتوث\nتكييف بمنطقتين",
            'images' => '["uploads/cars/vw-passat-silver-1.jpg"]',
            'status' => 'available', 'sort' => 3,
        ],
        [
            'brand' => 'Honda', 'model' => 'Civic', 'year' => 2022,
            'color_en' => 'Grey', 'color_ar' => 'رمادي',
            'transmission' => 'manual', 'fuel' => 'petrol', 'category_id' => 1,
            'price_daily' => 55, 'price_weekly' => 330,
            'desc_en' => "Sporty, agile and economical — the Honda Civic is ideal for exploring the city. Low fuel consumption and a fun driving experience at an affordable daily rate.",
            'desc_ar' => "رياضية ورشيقة واقتصادية — هوندا سيفيك مثالية لاستكشاف المدينة. استهلاك وقود منخفض وتجربة قيادة ممتعة بسعر يومي مناسب.",
            'terms_en' => "Minimum age: 21\nDriving license: at least 1 year\nDeposit required\nValid ID or passport required\nFuel policy: full to full",
            'terms_ar' => "الحد الأدنى للعمر: 21 سنة\nرخصة قيادة: سنة واحدة على الأقل\nمطلوب تأمين (وديعة)\nمطلوب هوية سارية أو جواز سفر\nسياسة الوقود: استلام وتسليم بخزان ممتلئ",
            'features_en' => "Sport body kit\nTouchscreen display\nRear view camera\nUSB charging\nABS + ESP\nEconomical engine",
            'features_ar' => "حزمة هيكل رياضية\nشاشة لمس\nكاميرا خلفية\nشحن USB\nABS + ESP\nمحرك اقتصادي",
            'images' => '["uploads/cars/honda-civic-1.jpg"]',
            'status' => 'available', 'sort' => 4,
        ],
    ];
    $cols = "brand, model, year, color_en, color_ar, transmission, fuel, category_id, price_daily, price_weekly, desc_en, desc_ar, terms_en, terms_ar, features_en, features_ar, images, status, sort";
    $st = $pdo->prepare("INSERT INTO cars ($cols) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($cars as $c) {
        $st->execute([
            $c['brand'], $c['model'], $c['year'], $c['color_en'], $c['color_ar'],
            $c['transmission'], $c['fuel'], $c['category_id'], $c['price_daily'], $c['price_weekly'],
            $c['desc_en'], $c['desc_ar'], $c['terms_en'], $c['terms_ar'],
            $c['features_en'], $c['features_ar'], $c['images'], $c['status'], $c['sort'],
        ]);
    }

    // Banners
    $banners = [
        ['', 'Special Prices on Weekly Rentals', 'أسعار خاصة على التأجير الأسبوعي',
         'Rent for 7 days and save up to 20%. Message us on WhatsApp for your custom offer.',
         'استأجر لمدة 7 أيام ووفّر حتى 20٪. راسلنا عبر واتساب للحصول على عرضك الخاص.', 1, 1],
        ['', 'Free Airport Delivery', 'توصيل مجاني إلى المطار',
         'We deliver your car to Istanbul Airport and Sabiha Gökçen — free of charge.',
         'نوصّل سيارتك إلى مطار إسطنبول ومطار صبيحة كوكشن مجاناً.', 1, 2],
    ];
    $st = $pdo->prepare("INSERT INTO banners (image, title_en, title_ar, subtitle_en, subtitle_ar, active, sort) VALUES (?,?,?,?,?,?,?)");
    foreach ($banners as $b) { $st->execute($b); }

    // Trust items
    $trust = [
        ['delivery', 'Fast Delivery', 'توصيل سريع', 'Your car is ready wherever you are.', 'سيارتك جاهزة أينما كنت.', 1, 1],
        ['support', '24/7 Support', 'دعم 24/7', 'We are one message away, day and night.', 'نحن على بُعد رسالة واحدة، ليلاً ونهاراً.', 1, 2],
        ['clean', 'Clean & Maintained', 'نظيفة وبصيانة كاملة', 'Every car is detailed and serviced regularly.', 'كل سيارة تُنظّف وتُصان بانتظام.', 1, 3],
        ['easy', 'Easy Booking', 'حجز سهل', 'Pick a car, send a WhatsApp message — done.', 'اختر سيارة وأرسل رسالة واتساب — وانتهى الأمر.', 1, 4],
        ['airport', 'Airport Delivery', 'توصيل إلى المطار', 'Pickup & drop-off at both Istanbul airports.', 'استلام وتسليم في مطارَي إسطنبول.', 1, 5],
        ['trusted', 'Trusted Rental', 'تأجير موثوق', 'Fully insured vehicles and transparent terms.', 'سيارات مؤمّنة بالكامل وشروط واضحة.', 1, 6],
    ];
    $st = $pdo->prepare("INSERT INTO trust_items (icon, title_en, title_ar, text_en, text_ar, active, sort) VALUES (?,?,?,?,?,?,?)");
    foreach ($trust as $t) { $st->execute($t); }

    // SEO pages
    $seo = [
        ['istanbul-car-rental', 'Istanbul Car Rental', 'تأجير سيارات في إسطنبول',
         'Rent a car in Istanbul with ZOOM Rent A Car. Premium, clean and insured vehicles with airport delivery and WhatsApp booking.',
         'استأجر سيارة في إسطنبول مع زوم لتأجير السيارات. سيارات فاخرة ونظيفة ومؤمّنة مع توصيل للمطار وحجز عبر واتساب.',
         "Looking for a reliable car rental in Istanbul? ZOOM Rent A Car offers a premium fleet of well-maintained vehicles in the heart of the city.\n\nWhether you need an economical car for daily errands, a spacious SUV for a family trip, or a luxury sedan for business, we have the right car for you. All our vehicles are fully insured, regularly serviced and delivered spotlessly clean.\n\nBooking is simple: browse our fleet, choose your car and send us a WhatsApp message. We confirm availability and price instantly, and we can deliver the car to your hotel, home or office anywhere in Istanbul.",
         "هل تبحث عن تأجير سيارات موثوق في إسطنبول؟ تقدم زوم لتأجير السيارات أسطولاً فاخراً من السيارات المُعتنى بها جيداً في قلب المدينة.\n\nسواء كنت بحاجة إلى سيارة اقتصادية للمشاوير اليومية، أو سيارة دفع رباعي واسعة لرحلة عائلية، أو سيدان فاخرة للأعمال، لدينا السيارة المناسبة لك. جميع سياراتنا مؤمّنة بالكامل وتخضع لصيانة منتظمة وتُسلَّم نظيفة تماماً.\n\nالحجز بسيط: تصفح أسطولنا، اختر سيارتك وأرسل لنا رسالة واتساب. نؤكد التوفر والسعر فوراً، ويمكننا توصيل السيارة إلى فندقك أو منزلك أو مكتبك في أي مكان في إسطنبول.", 1, 1],
        ['luxury-car-rental', 'Luxury Car Rental', 'تأجير سيارات فاخرة',
         'Luxury car rental in Istanbul. Premium sedans and SUVs with chauffeur-grade cleanliness and WhatsApp booking.',
         'تأجير سيارات فاخرة في إسطنبول. سيارات سيدان ودفع رباعي فاخرة بنظافة مثالية وحجز عبر واتساب.',
         "Make a statement with our luxury fleet. From executive sedans to premium SUVs, every vehicle in our luxury class is selected for comfort, prestige and performance.\n\nOur luxury rentals include full insurance and meticulous detailing before every delivery. Perfect for business meetings, weddings, special occasions or simply enjoying Istanbul in style.\n\nContact us on WhatsApp for personalized offers on long-term luxury rentals.",
         "اترك انطباعاً مميزاً مع أسطولنا الفاخر. من سيارات السيدان التنفيذية إلى سيارات الدفع الرباعي الفاخرة، كل سيارة في فئتنا الفاخرة مختارة بعناية للراحة والهيبة والأداء.\n\nتشمل تأجيراتنا الفاخرة تأميناً كاملاً وتنظيفاً دقيقاً قبل كل تسليم. مثالية لاجتماعات العمل وحفلات الزفاف والمناسبات الخاصة أو ببساطة للاستمتاع بإسطنبول بأناقة.\n\nتواصل معنا عبر واتساب للحصول على عروض مخصصة للتأجير الفاخر طويل المدى.", 1, 2],
        ['daily-car-rental', 'Daily Car Rental', 'تأجير سيارات يومي',
         'Daily car rental with transparent prices. Rent a clean, insured car for a day in Istanbul — book via WhatsApp.',
         'تأجير سيارات يومي بأسعار واضحة. استأجر سيارة نظيفة ومؤمّنة ليوم واحد في إسطنبول — احجز عبر واتساب.',
         "Need a car just for the day? Our daily rental option gives you maximum flexibility with no long-term commitment.\n\nAll daily rentals include insurance and unlimited city mileage. Prices are transparent — what you see on the car page is what you pay.\n\nSend us a WhatsApp message with your preferred car and date, and we will have it ready within hours.",
         "هل تحتاج سيارة ليوم واحد فقط؟ يمنحك خيار التأجير اليومي أقصى قدر من المرونة دون التزام طويل المدى.\n\nتشمل جميع التأجيرات اليومية التأمين وكيلومترات غير محدودة داخل المدينة. الأسعار واضحة — ما تراه على صفحة السيارة هو ما تدفعه.\n\nأرسل لنا رسالة واتساب بالسيارة والتاريخ المفضلين لديك، وستكون جاهزة خلال ساعات.", 1, 3],
        ['weekly-car-rental', 'Weekly Car Rental', 'تأجير سيارات أسبوعي',
         'Weekly car rental deals in Istanbul. Save up to 20% on 7+ day rentals. Book via WhatsApp.',
         'عروض تأجير سيارات أسبوعية في إسطنبول. وفّر حتى 20٪ على تأجير 7 أيام أو أكثر. احجز عبر واتساب.',
         "Staying longer? Our weekly rates offer significant savings compared to daily prices — up to 20% on most vehicles.\n\nWeekly rentals are ideal for visitors, business travelers and anyone who needs a car for an extended stay. Every weekly price is listed on the car page, and custom offers are available for rentals longer than two weeks.\n\nMessage us on WhatsApp to lock in your weekly rate today.",
         "هل ستبقى لفترة أطول؟ توفر أسعارنا الأسبوعية وفورات كبيرة مقارنة بالأسعار اليومية — حتى 20٪ على معظم السيارات.\n\nالتأجير الأسبوعي مثالي للزوار ورجال الأعمال وكل من يحتاج سيارة لإقامة طويلة. كل سعر أسبوعي معروض على صفحة السيارة، وتتوفر عروض خاصة للتأجير لأكثر من أسبوعين.\n\nراسلنا عبر واتساب لتثبيت سعرك الأسبوعي اليوم.", 1, 4],
        ['airport-car-rental', 'Airport Car Rental', 'تأجير سيارات من المطار',
         'Car rental with free delivery to Istanbul Airport (IST) and Sabiha Gökçen (SAW). Land and drive.',
         'تأجير سيارات مع توصيل مجاني إلى مطار إسطنبول وصبيحة كوكشن. اهبط وانطلق.',
         "Land and drive. We deliver your rental car directly to Istanbul Airport (IST) or Sabiha Gökçen Airport (SAW) — free of charge.\n\nSend us your flight details on WhatsApp and our team will be waiting at arrivals with your car, cleaned and fueled. Drop-off at the airport at the end of your trip is just as easy.\n\nSkip the rental counters and queues — your car is ready when you are.",
         "اهبط وانطلق. نوصّل سيارتك المستأجرة مباشرة إلى مطار إسطنبول أو مطار صبيحة كوكشن — مجاناً.\n\nأرسل لنا تفاصيل رحلتك عبر واتساب وسيكون فريقنا في انتظارك في صالة الوصول مع سيارتك نظيفة وممتلئة بالوقود. تسليم السيارة في المطار في نهاية رحلتك سهل بنفس القدر.\n\nتخطَّ طوابير مكاتب التأجير — سيارتك جاهزة عندما تكون جاهزاً.", 1, 5],
        ['suv-car-rental', 'SUV Rental', 'تأجير سيارات دفع رباعي',
         'SUV rental in Istanbul. Spacious, safe and comfortable SUVs for families and road trips.',
         'تأجير سيارات دفع رباعي في إسطنبول. سيارات واسعة وآمنة ومريحة للعائلات والرحلات.',
         "Explore Türkiye with confidence in one of our SUVs. High driving position, generous luggage space and advanced safety features make SUVs the perfect companion for families and road trips.\n\nAll our SUVs come with full insurance and 24/7 roadside support. Whether it is a city weekend or a Cappadocia adventure, we have the right SUV for you.\n\nCheck availability instantly via WhatsApp.",
         "استكشف تركيا بثقة في إحدى سياراتنا ذات الدفع الرباعي. وضعية قيادة مرتفعة ومساحة أمتعة كبيرة وميزات أمان متقدمة تجعلها الرفيق المثالي للعائلات والرحلات.\n\nجميع سياراتنا تأتي مع تأمين كامل ومساعدة على الطريق 24/7. سواء كانت عطلة نهاية أسبوع في المدينة أو مغامرة في كابادوكيا، لدينا السيارة المناسبة لك.\n\nتحقق من التوفر فوراً عبر واتساب.", 1, 6],
        ['economy-car-rental', 'Economy Car Rental', 'تأجير سيارات اقتصادية',
         'Cheap economy car rental in Istanbul. Low daily prices, full insurance, WhatsApp booking.',
         'تأجير سيارات اقتصادية رخيصة في إسطنبول. أسعار يومية منخفضة وتأمين كامل وحجز عبر واتساب.',
         "Smart travel starts with smart spending. Our economy class offers reliable, fuel-efficient cars at the lowest daily rates — without compromising cleanliness or safety.\n\nEvery economy car is fully insured, regularly serviced and delivered clean. Perfect for city driving, daily errands and budget-conscious travelers.\n\nMessage us on WhatsApp and get on the road within hours.",
         "السفر الذكي يبدأ بالإنفاق الذكي. تقدم فئتنا الاقتصادية سيارات موثوقة وموفرة للوقود بأقل الأسعار اليومية — دون التنازل عن النظافة أو الأمان.\n\nكل سيارة اقتصادية مؤمّنة بالكامل وتخضع لصيانة منتظمة وتُسلَّم نظيفة. مثالية للقيادة في المدينة والمشاوير اليومية والمسافرين المهتمين بالميزانية.\n\nراسلنا عبر واتساب وانطلق على الطريق خلال ساعات.", 1, 7],
    ];
    $st = $pdo->prepare("INSERT INTO seo_pages (slug, title_en, title_ar, meta_en, meta_ar, content_en, content_ar, active, sort) VALUES (?,?,?,?,?,?,?,?,?)");
    foreach ($seo as $s) { $st->execute($s); }
}

function seed_faqs($pdo) {
    $faqs = [
        ['What is the minimum rental period?',
         'ما هي أقل مدة للتأجير؟',
         'The minimum rental period is 3 days.',
         'أقل مدة للإيجار المشترطة لدينا هي 3 أيام.'],
        ['What insurance is included with the car?',
         'ما هي التأمينات الموجودة على السيارة؟',
         'All our cars are covered by comprehensive insurance with a deductible. Additional insurance options can be added upon request.',
         'جميع سياراتنا مشمولة بتأمين شامل مع قيمة تحمّل، وفي حال رغبتم يمكنكم إضافة أنواع إضافية من التأمينات.'],
        ['What additional services do you offer?',
         'ما هي الخدمات الإضافية؟',
         'For a premium experience we offer many additional services you can request when renting: extra driver, child seat, mobile internet, additional kilometers and more.',
         'للحصول على خدمة مميزة نقدم لكم العديد من الخدمات الإضافية التي يمكنكم طلبها عند الإيجار، ومنها: السائق الإضافي، كرسي الأطفال، الإنترنت المتنقل، الكيلومترات الإضافية والمزيد.'],
        ['How can I find out the prices?',
         'كيف يمكنني معرفة الأسعار؟',
         'Daily and weekly prices are listed on each car\'s page. You can also message us on WhatsApp at any time for an up-to-date quote.',
         'الأسعار اليومية والأسبوعية معروضة على صفحة كل سيارة، كما يمكنكم مراسلتنا عبر واتساب في أي وقت لمعرفة الأسعار المحدّثة.'],
        ['What do the prices include?',
         'ماذا تشمل الأسعار الموجودة؟',
         'Our prices include the rental fee, all applicable taxes and comprehensive insurance with a deductible.',
         'الأسعار الموجودة لدينا تشمل بالإضافة إلى بدل الإيجار الضرائب المفروضة والتأمين الشامل مع قيمة التحمّل.'],
        ['What are the terms and conditions for renting a car?',
         'ما هي الشروط والأحكام الخاصة بتأجير السيارات؟',
         'According to the applicable regulations, you need a driving license that permits you to drive in the Republic of Türkiye, a valid ID or passport, and completion of the required payments.',
         'الشروط الواجب توافرها في العميل لاستئجار السيارة وفق القوانين النافذة هي: شهادة قيادة تخوّل صاحبها القيادة في الجمهورية التركية، وهوية سارية أو جواز سفر، مع إتمام جميع المتطلبات المادية.'],
        ['What should I do in case of a breakdown or traffic accident?',
         'عند حدوث عطل فني أو حادث مروري ماذا يجب أن أفعل؟',
         'In case of any mechanical failure or traffic accident, simply contact our customer service on WhatsApp and we will guide you through everything you need to do.',
         'عند حدوث أي عطل فني أو حادث مروري ما عليكم سوى التواصل معنا عبر واتساب وسيقوم ممثل خدمة العملاء بإرشادكم إلى ما يجب فعله.'],
        ['When is the deposit refunded?',
         'متى يتم استرداد مبلغ التأمين (الديبوزيت)؟',
         'If you paid in cash, the deposit is refunded immediately when the booking ends and the car is returned. For credit card or bank transfer payments, the refund may take up to one week.',
         'إذا كانت طريقة الدفع نقداً يتم استرجاع مبلغ التأمين فوراً عند انتهاء الحجز وتسليم السيارة. أما في حالة البطاقة الائتمانية أو الحوالات المصرفية فقد يستغرق الأمر حتى أسبوع لإتمام عملية الاسترجاع.'],
        ['How can I modify or cancel my booking?',
         'كيف يمكنني تعديل أو إلغاء الحجز؟',
         'To modify or cancel your booking, just send us a message on WhatsApp and our customer service team will take care of it right away.',
         'لتعديل أو إلغاء الحجز يكفي أن ترسلوا لنا رسالة عبر واتساب وسيقوم فريق خدمة العملاء بتنفيذ ذلك فوراً.'],
    ];
    $st = $pdo->prepare("INSERT INTO faqs (question_en, question_ar, answer_en, answer_ar, active, sort) VALUES (?,?,?,?,1,?)");
    foreach ($faqs as $i => $f) { $st->execute([$f[0], $f[1], $f[2], $f[3], $i + 1]); }
}
