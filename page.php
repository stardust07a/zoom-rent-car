<?php
require_once __DIR__ . '/config.php';

$slug = isset($_GET['slug']) ? preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['slug'])) : '';
$st = db()->prepare("SELECT * FROM seo_pages WHERE slug = ? AND active = 1");
$st->execute([$slug]);
$page = $st->fetch();

if (!$page) {
    http_response_code(404);
    $pageTitle = '404';
    $pageDesc = '';
    require __DIR__ . '/templates/header.php';
    echo '<main class="seo-page"><div class="container" style="padding:120px 20px;text-align:center;">';
    echo '<h1 class="seo-title">404</h1>';
    echo '<p class="section-sub" style="margin:14px 0 26px;">' . (lang() === 'ar' ? 'الصفحة غير موجودة.' : 'Page not found.') . '</p>';
    echo '<a class="btn btn-chrome" href="' . e(url_with_lang('index.php')) . '">' . e(t('home')) . '</a>';
    echo '</div></main>';
    require __DIR__ . '/templates/footer.php';
    exit;
}

$pageTitle = tr_field($page, 'title');
$pageDesc = tr_field($page, 'meta');
$content = tr_field($page, 'content');
$canonicalPath = 'p/' . rawurlencode($page['slug']);

// A few featured cars for the bottom of the page
$cars = db()->query("SELECT * FROM cars WHERE status = 'available' ORDER BY sort, id LIMIT 3")->fetchAll();
$categories = get_categories(false);

require __DIR__ . '/templates/header.php';
?>

<main class="seo-page">
  <section class="seo-hero">
    <div class="container">
      <nav class="breadcrumb reveal">
        <a href="<?php echo e(url_with_lang('index.php')); ?>"><?php echo e(t('home')); ?></a>
        <span>/</span>
        <span class="bc-current"><?php echo e($pageTitle); ?></span>
      </nav>
      <h1 class="seo-title reveal"><?php echo e($pageTitle); ?></h1>
    </div>
  </section>

  <section class="seo-content-section">
    <div class="container">
      <div class="seo-content reveal">
        <?php
        foreach (preg_split('/\n\s*\n/', (string)$content) as $para) {
            $para = trim($para);
            if ($para !== '') { echo '<p>' . nl2br(e($para)) . '</p>'; }
        }
        ?>
      </div>
      <div class="seo-cta reveal">
        <a class="btn btn-wa btn-wa-big" href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/></svg>
          <?php echo e(t('whatsapp_cta')); ?>
        </a>
        <a class="btn btn-outline" href="<?php echo e(url_with_lang('index.php')); ?>#fleet"><?php echo e(t('hero_cta')); ?></a>
      </div>

      <?php if (count($cars)): ?>
      <div class="cars-grid cars-grid-similar seo-cars">
        <?php foreach ($cars as $car):
          $name = car_name($car);
        ?>
        <article class="car-card reveal">
          <a class="car-media" href="<?php echo e(car_url($car)); ?>">
            <img src="<?php echo e(car_main_image($car)); ?>" alt="<?php echo e($name); ?>" loading="lazy">
            <span class="badge badge-avail"><?php echo e(t('available')); ?></span>
          </a>
          <div class="car-body">
            <h3 class="car-name"><a href="<?php echo e(car_url($car)); ?>"><?php echo e($name); ?></a></h3>
            <div class="car-price-row">
              <?php if ((float)$car['price_daily'] > 0): ?>
              <div class="car-price"><strong><?php echo e(price_fmt($car['price_daily'])); ?></strong><span><?php echo e(t('per_day')); ?></span></div>
              <?php endif; ?>
            </div>
            <div class="car-actions">
              <a class="btn btn-dark" href="<?php echo e(car_url($car)); ?>"><?php echo e(t('details')); ?></a>
              <a class="btn btn-wa" href="<?php echo e(wa_link($name)); ?>" target="_blank" rel="noopener"><?php echo e(t('whatsapp_btn')); ?></a>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/templates/footer.php'; ?>
