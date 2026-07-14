<?php
/** Dynamic XML sitemap — served as /sitemap.xml via .htaccess rewrite */
require_once __DIR__ . '/config.php';
header('Content-Type: application/xml; charset=UTF-8');

$base = site_base();
$urls = [];

// Home + FAQ in both languages
foreach (['en', 'ar'] as $l) {
    $urls[] = ['loc' => $base . '?lang=' . $l, 'priority' => '1.0'];
    $urls[] = ['loc' => $base . 'faq?lang=' . $l, 'priority' => '0.7'];
}

// Cars (pretty URLs)
$cars = db()->query("SELECT id, brand, model, year FROM cars WHERE status != 'hidden' ORDER BY id")->fetchAll();
foreach ($cars as $c) {
    $slug = slugify(trim($c['brand'] . ' ' . $c['model']) . ' ' . $c['year']);
    $path = 'car/' . (int)$c['id'] . ($slug !== '' ? '-' . $slug : '');
    foreach (['en', 'ar'] as $l) {
        $urls[] = ['loc' => $base . $path . '?lang=' . $l, 'priority' => '0.8'];
    }
}

// SEO pages (pretty URLs)
foreach (get_seo_pages() as $sp) {
    foreach (['en', 'ar'] as $l) {
        $urls[] = ['loc' => $base . 'p/' . rawurlencode($sp['slug']) . '?lang=' . $l, 'priority' => '0.6'];
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url><loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc><priority>{$u['priority']}</priority></url>\n";
}
echo '</urlset>';
