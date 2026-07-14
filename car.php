<?php
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$st = db()->prepare("SELECT * FROM cars WHERE id = ? AND status != 'hidden'");
$st->execute([$id]);
$car = $st->fetch();

if (!$car) {
    http_response_code(404);
    $pageTitle = '404';
    $pageDesc = '';
    require __DIR__ . '/templates/header.php';
    echo '<main class="detail-page"><div class="container" style="padding:120px 20px;text-align:center;">';
    echo '<h1 class="detail-title">404</h1>';
    echo '<p class="section-sub" style="margin:14px 0 26px;">' . (lang() === 'ar' ? 'السيارة غير موجودة أو تمت إزالتها.' : 'This car does not exist or has been removed.') . '</p>';
    echo '<a class="btn btn-chrome" href="' . e(url_with_lang('index.php')) . '#fleet">' . e(t('back_fleet')) . '</a>';
    echo '</div></main>';
    require __DIR__ . '/templates/footer.php';
    exit;
}

$categories = get_categories(false);
$name = car_name($car);
$images = car_images($car);
if (!count($images)) { $images = ['assets/img/placeholder.svg']; }
$isAvail = $car['status'] === 'available';
$catName = car_category_names($categories, $car);

$pageTitle = $name . ' (' . $car['year'] . ')';
$descSrc = tr_field($car, 'desc');
$pageDesc = $descSrc ? mb_substr($descSrc, 0, 160) : $name;
$pageImage = $images[0] !== 'assets/img/placeholder.svg' ? $images[0] : '';
$canonicalPath = strtok(car_url($car), '?'); // pretty URL for canonical/hreflang

// Similar cars: share at least one category with this car (exclude self)
$myCats = car_category_ids($car);
$stS = db()->prepare("SELECT * FROM cars WHERE status != 'hidden' AND id != ? ORDER BY sort, id");
$stS->execute([$id]);
$similar = [];
foreach ($stS->fetchAll() as $s) {
    if (count(array_intersect($myCats, car_category_ids($s)))) {
        $similar[] = $s;
        if (count($similar) >= 3) { break; }
    }
}

require __DIR__ . '/templates/header.php';

function lines_list($text) {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$text) as $line) {
        $line = trim($line);
        if ($line !== '') { $out[] = $line; }
    }
    return $out;
}
$features = lines_list(tr_field($car, 'features'));
$terms = lines_list(tr_field($car, 'terms'));
// Detay sayfasında tek WhatsApp CTA yeterli: yüzen buton gizlenir
// (mobilde alttaki sabit bar, masaüstünde sayfadaki büyük buton kalır)
$hideWaFloat = true;
?>

<script type="application/ld+json">
<?php
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $name . ' (' . (int)$car['year'] . ')',
    'description' => $pageDesc,
    'image' => array_map(function ($im) { return site_base() . ltrim($im, '/'); }, $images),
    'brand' => ['@type' => 'Brand', 'name' => $car['brand']],
    'category' => $catName,
];
if ((float)$car['price_daily'] > 0) {
    $ld['offers'] = [
        '@type' => 'Offer',
        'price' => (float)$car['price_daily'],
        'priceCurrency' => currency_code(),
        'availability' => $isAvail ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => site_base() . car_url($car),
    ];
}
echo json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
</script>

<main class="detail-page">
  <div class="container">
    <nav class="breadcrumb reveal">
      <a href="<?php echo e(url_with_lang('index.php')); ?>"><?php echo e(t('home')); ?></a>
      <span>/</span>
      <a href="<?php echo e(url_with_lang('index.php')); ?>#fleet"><?php echo e(t('fleet')); ?></a>
      <span>/</span>
      <span class="bc-current"><?php echo e($name); ?></span>
    </nav>

    <div class="detail-grid">
      <!-- Gallery (swipe to change photos) -->
      <div class="detail-gallery reveal">
        <div class="gallery-main">
          <div class="gallery-swiper" id="gallerySwiper" aria-label="<?php echo e(t('gallery')); ?>">
            <?php foreach ($images as $i => $im): ?>
            <div class="gallery-slide">
              <img src="<?php echo e($im); ?>" alt="<?php echo e($name . ' ' . ($i + 1)); ?>"<?php echo $i > 0 ? ' loading="lazy"' : ''; ?>>
            </div>
            <?php endforeach; ?>
          </div>
          <span class="badge badge-<?php echo $isAvail ? 'avail' : 'rented'; ?>">
            <?php echo e($isAvail ? t('available') : t('rented')); ?>
          </span>
          <?php if (count($images) > 1): ?>
          <div class="gallery-dots" id="galleryDots">
            <?php foreach ($images as $i => $im): ?>
            <button class="gallery-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-slide="<?php echo $i; ?>" aria-label="<?php echo e(t('gallery') . ' ' . ($i + 1)); ?>"></button>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs" id="galleryThumbs">
          <?php foreach ($images as $i => $im): ?>
          <button class="gallery-thumb<?php echo $i === 0 ? ' active' : ''; ?>" data-slide="<?php echo $i; ?>" aria-label="<?php echo e($name . ' ' . ($i + 1)); ?>">
            <img src="<?php echo e($im); ?>" alt="" loading="lazy">
          </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Info -->
      <div class="detail-info">
        <p class="detail-cat reveal"><?php echo e($catName); ?></p>
        <h1 class="detail-title reveal"><?php echo e($name); ?></h1>

        <div class="detail-prices reveal">
          <?php $disc = car_discount($car); ?>
          <?php if ((float)$car['price_daily'] > 0): ?>
          <div class="price-box">
            <span class="price-label"><?php echo e(t('daily_price')); ?></span>
            <span class="price-value"><?php echo e(price_fmt($car['price_daily'])); ?></span>
            <span class="price-unit"><?php echo e(t('per_day')); ?></span>
          </div>
          <?php endif; ?>
          <?php if ((float)$car['price_weekly'] > 0): ?>
          <div class="price-box price-box-weekly">
            <span class="price-label"><?php echo e(t('weekly_price')); ?><?php if ($disc): ?> <span class="discount-tag discount-tag-inline">-<?php echo $disc; ?>%</span><?php endif; ?></span>
            <?php if ($disc): ?><s class="price-old"><?php echo e(price_fmt($car['price_weekly'])); ?></s><?php endif; ?>
            <span class="price-value"><?php echo e(car_price_fmt($car, 'price_weekly')); ?></span>
            <span class="price-unit"><?php echo e(t('per_week')); ?></span>
          </div>
          <?php endif; ?>
          <?php if ((float)$car['price_daily'] <= 0 && (float)$car['price_weekly'] <= 0): ?>
          <div class="price-box"><span class="price-value price-request"><?php echo e(t('price_on_request')); ?></span></div>
          <?php endif; ?>
        </div>

        <a class="btn btn-wa btn-wa-big reveal" href="<?php echo e(wa_link($name)); ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/><path d="M12.05 2C6.55 2 2.1 6.45 2.1 11.95c0 1.75.46 3.46 1.33 4.96L2 22l5.2-1.36a9.9 9.9 0 0 0 4.84 1.23h.01c5.5 0 9.95-4.45 9.95-9.95S17.55 2 12.05 2zm0 18.18h-.01a8.26 8.26 0 0 1-4.21-1.15l-.3-.18-3.09.81.83-3.01-.2-.31a8.24 8.24 0 0 1-1.27-4.39c0-4.56 3.7-8.26 8.26-8.26 2.2 0 4.28.86 5.84 2.42a8.21 8.21 0 0 1 2.42 5.84c0 4.56-3.71 8.23-8.27 8.23z"/></svg>
          <?php echo e(t('whatsapp_cta')); ?>
        </a>

        <div class="spec-grid reveal">
          <div class="spec-item"><span class="spec-label"><?php echo e(t('year')); ?></span><span class="spec-value"><?php echo (int)$car['year']; ?></span></div>
          <div class="spec-item"><span class="spec-label"><?php echo e(t('color')); ?></span><span class="spec-value"><?php echo e(tr_field($car, 'color')); ?></span></div>
          <div class="spec-item"><span class="spec-label"><?php echo e(t('transmission')); ?></span><span class="spec-value"><?php echo e(t($car['transmission'])); ?></span></div>
          <div class="spec-item"><span class="spec-label"><?php echo e(t('fuel')); ?></span><span class="spec-value"><?php echo e(t($car['fuel'])); ?></span></div>
          <div class="spec-item"><span class="spec-label"><?php echo e(t('category')); ?></span><span class="spec-value"><?php echo e($catName); ?></span></div>
          <div class="spec-item"><span class="spec-label"><?php echo e(t('status')); ?></span>
            <span class="spec-value <?php echo $isAvail ? 'text-avail' : 'text-rented'; ?>"><?php echo e($isAvail ? t('available') : t('rented')); ?></span>
          </div>
        </div>

        <?php if ($descSrc): ?>
        <div class="detail-block reveal">
          <h2><?php echo e(t('description')); ?></h2>
          <p class="detail-desc"><?php echo nl2br(e($descSrc)); ?></p>
        </div>
        <?php endif; ?>

        <?php if (count($features)): ?>
        <div class="detail-block reveal">
          <h2><?php echo e(t('features')); ?></h2>
          <ul class="feature-list">
            <?php foreach ($features as $f): ?>
            <li><?php echo e($f); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <?php if (count($terms)): ?>
        <div class="detail-block reveal">
          <h2><?php echo e(t('terms')); ?></h2>
          <ul class="terms-list">
            <?php foreach ($terms as $tm): ?>
            <li><?php echo e($tm); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <a class="back-link reveal" href="<?php echo e(url_with_lang('index.php')); ?>#fleet">← <?php echo e(t('back_fleet')); ?></a>
      </div>
    </div>

    <?php if (count($similar)): ?>
    <section class="similar-section">
      <h2 class="section-title reveal"><?php echo e(t('similar')); ?></h2>
      <div class="cars-grid cars-grid-similar">
        <?php foreach ($similar as $s):
          $sName = car_name($s);
          $sAvail = $s['status'] === 'available';
        ?>
        <article class="car-card reveal">
          <a class="car-media" href="<?php echo e(car_url($s)); ?>">
            <img src="<?php echo e(car_main_image($s)); ?>" alt="<?php echo e($sName); ?>" loading="lazy">
            <span class="badge badge-<?php echo $sAvail ? 'avail' : 'rented'; ?>"><?php echo e($sAvail ? t('available') : t('rented')); ?></span>
          </a>
          <div class="car-body">
            <h3 class="car-name"><a href="<?php echo e(car_url($s)); ?>"><?php echo e($sName); ?></a></h3>
            <div class="car-price-row">
              <?php if ((float)$s['price_daily'] > 0): ?>
              <div class="car-price"><strong><?php echo e(price_fmt($s['price_daily'])); ?></strong><span><?php echo e(t('per_day')); ?></span></div>
              <?php endif; ?>
            </div>
            <div class="car-actions">
              <a class="btn btn-dark" href="<?php echo e(car_url($s)); ?>"><?php echo e(t('details')); ?></a>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </div>

  <!-- Mobile sticky WhatsApp bar -->
  <div class="mobile-wa-bar">
    <div class="mwa-price">
      <?php if ((float)$car['price_daily'] > 0): ?>
      <strong><?php echo e(price_fmt($car['price_daily'])); ?></strong><span><?php echo e(t('per_day')); ?></span>
      <?php else: ?>
      <strong><?php echo e(t('price_on_request')); ?></strong>
      <?php endif; ?>
    </div>
    <a class="btn btn-wa" href="<?php echo e(wa_link($name)); ?>" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/></svg>
      <?php echo e(t('whatsapp_cta')); ?>
    </a>
  </div>
</main>

<?php require __DIR__ . '/templates/footer.php'; ?>
