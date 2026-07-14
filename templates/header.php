<?php
/** Shared public header. Expects: $pageTitle, $pageDesc (optional). */
$siteName = setting('site_name', 'ZOOM RENT A CAR');
$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — ' . $siteName : $siteName . ' — ' . t('tagline');
$pageDesc = isset($pageDesc) && $pageDesc !== '' ? $pageDesc : t('hero_sub');
$rtl = is_rtl();
// Current path; pages can force a canonical path (pretty URL) via $canonicalPath
$basePath = rtrim((string)parse_url(site_base(), PHP_URL_PATH), '/');
$curUrl = isset($canonicalPath) && $canonicalPath !== ''
    ? $basePath . '/' . ltrim($canonicalPath, '/')
    : strtok($_SERVER['REQUEST_URI'], '?');
$qs = $_GET; unset($qs['lang']);
if (isset($canonicalPath)) { unset($qs['id'], $qs['slug']); } // already in the pretty path
$qsEn = http_build_query(array_merge($qs, ['lang' => 'en']));
$qsAr = http_build_query(array_merge($qs, ['lang' => 'ar']));

// Absolute URLs for SEO tags
$origin = site_origin();
$absCanonical = $origin . $curUrl . '?' . http_build_query(array_merge($qs, ['lang' => lang()]));
$absEn = $origin . $curUrl . '?' . $qsEn;
$absAr = $origin . $curUrl . '?' . $qsAr;
// Social preview image: pages can set $pageImage (relative path)
$ogImage = site_base() . (isset($pageImage) && $pageImage !== '' ? ltrim($pageImage, '/') : 'assets/img/logo-large.png');
?><!DOCTYPE html>
<html lang="<?php echo lang(); ?>" dir="<?php echo $rtl ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="UTF-8">
<base href="<?php echo e(site_base()); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?php echo e($pageTitle); ?></title>
<meta name="description" content="<?php echo e($pageDesc); ?>">
<link rel="canonical" href="<?php echo e($absCanonical); ?>">
<link rel="alternate" hreflang="en" href="<?php echo e($absEn); ?>">
<link rel="alternate" hreflang="ar" href="<?php echo e($absAr); ?>">
<link rel="alternate" hreflang="x-default" href="<?php echo e($absEn); ?>">
<meta property="og:title" content="<?php echo e($pageTitle); ?>">
<meta property="og:description" content="<?php echo e($pageDesc); ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?php echo e($absCanonical); ?>">
<meta property="og:image" content="<?php echo e($ogImage); ?>">
<meta property="og:site_name" content="<?php echo e($siteName); ?>">
<meta property="og:locale" content="<?php echo lang() === 'ar' ? 'ar_AR' : 'en_US'; ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo e($pageTitle); ?>">
<meta name="twitter:description" content="<?php echo e($pageDesc); ?>">
<meta name="twitter:image" content="<?php echo e($ogImage); ?>">
<meta name="theme-color" content="#0b0b0d">
<script type="application/ld+json">
<?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type'    => 'AutoRental',
    'name'     => $siteName,
    'url'      => site_base(),
    'image'    => site_base() . 'assets/img/logo-large.png',
    'telephone'=> setting('phone', ''),
    'email'    => setting('email', ''),
    'address'  => [
        '@type' => 'PostalAddress',
        'streetAddress' => setting('address_en', 'Istanbul'),
        'addressCountry' => 'TR',
    ],
    'priceRange' => '$$',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
</script>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=11">
<?php if (setting('ga4_id')): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo e(setting('ga4_id')); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '<?php echo e(setting('ga4_id')); ?>');
// Track WhatsApp clicks (= booking intent, your main conversion)
document.addEventListener('click', function (e) {
  var a = e.target.closest && e.target.closest('a[href*="wa.me"]');
  if (a) { gtag('event', 'whatsapp_click', { page: location.pathname + location.search }); }
});
</script>
<?php endif; ?>
</head>
<body class="<?php echo $rtl ? 'rtl' : 'ltr'; ?>">

<header class="site-header" id="siteHeader">
  <div class="container header-inner">
    <a class="logo" href="<?php echo e(url_with_lang('index.php')); ?>" aria-label="<?php echo e($siteName); ?>">
      <img class="logo-img" src="assets/img/logo-header.png" alt="<?php echo e($siteName); ?>" width="285" height="120">
    </a>
    <nav class="main-nav" id="mainNav">
      <a href="<?php echo e(url_with_lang('index.php')); ?>"><?php echo e(t('home')); ?></a>
      <a href="<?php echo e(url_with_lang('index.php')); ?>#fleet"><?php echo e(t('fleet')); ?></a>
      <a href="<?php echo e(url_with_lang('faq')); ?>"><?php echo e(t('faq')); ?></a>
      <a href="<?php echo e(url_with_lang('index.php')); ?>#why-us"><?php echo e(t('why_us')); ?></a>
      <a href="<?php echo e(url_with_lang('index.php')); ?>#contact"><?php echo e(t('contact')); ?></a>
    </nav>
    <div class="header-actions">
      <div class="lang-switch" role="group" aria-label="Language">
        <a class="<?php echo lang() === 'en' ? 'active' : ''; ?>" href="<?php echo e($curUrl . '?' . $qsEn); ?>">EN</a>
        <a class="<?php echo lang() === 'ar' ? 'active' : ''; ?>" href="<?php echo e($curUrl . '?' . $qsAr); ?>">عربي</a>
      </div>
      <a class="btn-wa header-wa" href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/><path d="M12.05 2C6.55 2 2.1 6.45 2.1 11.95c0 1.75.46 3.46 1.33 4.96L2 22l5.2-1.36a9.9 9.9 0 0 0 4.84 1.23h.01c5.5 0 9.95-4.45 9.95-9.95S17.55 2 12.05 2zm0 18.18h-.01a8.26 8.26 0 0 1-4.21-1.15l-.3-.18-3.09.81.83-3.01-.2-.31a8.24 8.24 0 0 1-1.27-4.39c0-4.56 3.7-8.26 8.26-8.26 2.2 0 4.28.86 5.84 2.42a8.21 8.21 0 0 1 2.42 5.84c0 4.56-3.71 8.23-8.27 8.23z"/></svg>
        <span><?php echo e(t('whatsapp_btn')); ?></span>
      </a>
      <button class="nav-toggle" id="navToggle" aria-label="<?php echo e(t('menu')); ?>" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>
<div class="nav-overlay" id="navOverlay"></div>
