<?php
/** Dynamic robots.txt — served as /robots.txt via .htaccess rewrite */
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=UTF-8');
echo "User-agent: *\n";
echo "Disallow: /admin/\n";
echo "Disallow: /data/\n";
echo "Allow: /\n\n";
echo "Sitemap: " . site_base() . "sitemap.xml\n";
