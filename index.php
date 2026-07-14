<?php
require_once __DIR__ . '/config.php';

$categories = get_categories();
$banners = db()->query("SELECT * FROM banners WHERE active = 1 ORDER BY sort, id")->fetchAll();
$trust = db()->query("SELECT * FROM trust_items WHERE active = 1 ORDER BY sort, id")->fetchAll();
$cars = db()->query("SELECT * FROM cars WHERE status != 'hidden' ORDER BY sort, id")->fetchAll();

$maxPrice = 0;
foreach ($cars as $c) { $maxPrice = max($maxPrice, (float)$c['price_daily']); }
$maxPrice = (int)ceil($maxPrice ?: 100);

$pageTitle = '';
$pageDesc = '';
require __DIR__ . '/templates/header.php';

/** Inline SVG icons for trust items */
function trust_icon($key) {
    $icons = [
        'delivery' => '<path d="M3 7h11v8H3zM14 10h4l3 3v2h-7zM5.5 18a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM17.5 18a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
        'support'  => '<path d="M4 13a8 8 0 1 1 16 0M4 13v3a2 2 0 0 0 2 2h2v-6H6a2 2 0 0 0-2 1zm16 0v3a2 2 0 0 1-2 2h-2v-6h2a2 2 0 0 1 2 1zM12 21h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'clean'    => '<path d="M12 3l1.8 4.6L18 9l-4.2 1.4L12 15l-1.8-4.6L6 9l4.2-1.4zM19 14l.9 2.3L22 17l-2.1.7L19 20l-.9-2.3L16 17l2.1-.7zM5 15l.7 1.8L7.5 17l-1.8.7L5 19.5l-.7-1.8L2.5 17l1.8-.5z" fill="currentColor"/>',
        'easy'     => '<path d="M4 12l5 5L20 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
        'airport'  => '<path d="M10.5 13.5L3 11l1.5-1.5 6.5 1L16.5 5a1.4 1.4 0 0 1 2 2l-5.5 5.5 1 6.5L12.5 21l-2.5-7.5z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
        'trusted'  => '<path d="M12 3l7 3v5c0 4.5-3 8.2-7 9.5-4-1.3-7-5-7-9.5V6zM9 12l2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
    ];
    $p = isset($icons[$key]) ? $icons[$key] : $icons['trusted'];
    return '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true">' . $p . '</svg>';
}

// Intro video: assets/intro.mp4 (önerilen) veya assets/intro.mov varsa otomatik devreye girer
$introFile = '';
foreach (['assets/intro.mp4', 'assets/intro.webm', 'assets/intro.mov'] as $f) {
    if (file_exists(ROOT_DIR . '/' . $f)) { $introFile = $f; break; }
}
?>

<?php if ($introFile): ?>
<!-- FULLSCREEN INTRO VIDEO (sadece mobil) -->
<div class="intro-overlay" id="introOverlay">
  <video id="introVideo" muted playsinline preload="none" data-src="<?php echo e($introFile); ?>"></video>
  <div class="intro-vignette"></div>
  <button class="intro-cta" id="introCta" type="button" dir="rtl">انطلق الآن</button>
  <button class="intro-skip" id="introSkip" type="button">تخطي · Skip ›</button>
</div>
<script>
(function () {
  /* ===== AYARLAR ===== */
  var PAUSE_TIME = 6.51;       // videonun durup butonun çıkacağı saniye
  var REPLAY_AFTER_MIN = 30;   // intro en erken bu kadar dakika sonra tekrar gösterilir
  /* =================== */

  var overlay = document.getElementById('introOverlay');
  var video = document.getElementById('introVideo');
  var cta = document.getElementById('introCta');
  var skip = document.getElementById('introSkip');
  var phase = 1; // 1: ilk oynatma, 2: durdu/buton, 3: devam
  var rafId = null;
  var closed = false;

  // Intro sadece mobilde: masaüstünde videoyu hiç indirmeden kaldır
  if (window.matchMedia('(min-width: 880px)').matches) {
    if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
    return;
  }

  // Son 30 dakika içinde gösterildiyse tekrar gösterme
  try {
    var last = parseInt(localStorage.getItem('introSeenAt') || '0', 10);
    if (last && (Date.now() - last) < REPLAY_AFTER_MIN * 60 * 1000) {
      if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
      return;
    }
  } catch (e) { /* localStorage kapalıysa introyu normal göster */ }

  video.src = video.getAttribute('data-src');

  document.documentElement.classList.add('intro-lock');

  function close() {
    if (closed) return;
    closed = true;
    try { localStorage.setItem('introSeenAt', String(Date.now())); } catch (e) {}
    if (rafId) cancelAnimationFrame(rafId);
    overlay.classList.add('intro-hide');
    document.documentElement.classList.remove('intro-lock');
    setTimeout(function () {
      if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
    }, 750);
  }

  function showCta() {
    phase = 2;
    overlay.classList.add('show-cta');
  }

  function watch() {
    if (closed) return;
    if (phase === 1 && video.currentTime >= PAUSE_TIME) {
      video.pause();
      showCta();
      return; // izlemeyi durdur; buton tıklanınca devam
    }
    rafId = requestAnimationFrame(watch);
  }

  cta.addEventListener('click', function () {
    overlay.classList.remove('show-cta');
    phase = 3;
    var p = video.play();
    if (p && p.catch) p.catch(close);
  });
  skip.addEventListener('click', close);
  video.addEventListener('ended', close);
  video.addEventListener('error', close);
  if (video.error) close();

  // Autoplay (muted) dene; tarayıcı engellerse butonu hemen göster
  var p = video.play();
  if (p && p.catch) {
    p.catch(function () { showCta(); });
  }

  // Güvenlik ağı: video 6 sn içinde hiç yüklenmediyse siteyi açmak için intro'yu kapat
  setTimeout(function () {
    if (!closed && video.readyState < 2 && video.currentTime === 0) close();
  }, 6000);

  rafId = requestAnimationFrame(watch);
})();
</script>
<?php endif; ?>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg">
    <div class="hero-glow hero-glow-1"></div>
    <div class="hero-glow hero-glow-2"></div>
    <div class="hero-lines"></div>
  </div>
  <div class="container hero-inner">
    <p class="hero-kicker reveal"><?php echo e(t('tagline')); ?></p>
    <h1 class="hero-title reveal"><?php echo e(t('hero_title')); ?></h1>
    <p class="hero-sub reveal"><?php echo e(t('hero_sub')); ?></p>
    <div class="hero-cta reveal">
      <a href="#fleet" class="btn btn-chrome"><?php echo e(t('hero_cta')); ?></a>
      <a href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener" class="btn btn-outline"><?php echo e(t('hero_cta2')); ?></a>
    </div>
    <?php $socials = social_links(); if (count($socials)): ?>
    <div class="hero-social reveal">
      <?php foreach ($socials as $s): ?>
      <a class="social-btn" href="<?php echo e($s[1]); ?>"<?php echo $s[0] !== 'email' ? ' target="_blank" rel="noopener"' : ''; ?> aria-label="<?php echo e($s[2]); ?>" title="<?php echo e($s[2]); ?>">
        <?php echo social_icon($s[0]); ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="hero-fade"></div>
</section>

<?php if (count($banners)): ?>
<!-- CAMPAIGN BANNERS -->
<section class="banners-section">
  <div class="container">
    <div class="banner-slider" id="bannerSlider">
      <div class="banner-track" id="bannerTrack">
        <?php foreach ($banners as $i => $b): ?>
        <div class="banner-slide<?php echo $b['image'] ? ' has-image' : ''; ?>"
          <?php if ($b['image']): ?>style="background-image:url('<?php echo e($b['image']); ?>')"<?php endif; ?>>
          <div class="banner-content">
            <h3><?php echo e(tr_field($b, 'title')); ?></h3>
            <?php if (tr_field($b, 'subtitle')): ?><p><?php echo e(tr_field($b, 'subtitle')); ?></p><?php endif; ?>
            <a class="banner-cta" href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener"><?php echo e(t('whatsapp_cta')); ?> →</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if (count($banners) > 1): ?>
      <div class="banner-dots" id="bannerDots">
        <?php foreach ($banners as $i => $b): ?>
        <button class="banner-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-slide="<?php echo $i; ?>" aria-label="Slide <?php echo $i + 1; ?>"></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FLEET -->
<section class="fleet-section" id="fleet">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title"><?php echo e(t('our_fleet')); ?></h2>
      <p class="section-sub"><?php echo e(t('fleet_sub')); ?></p>
    </div>

    <!-- Filters -->
    <div class="filters reveal" id="filters">
      <div class="filter-chips" id="categoryChips">
        <button class="chip active" data-filter-cat="all"><?php echo e(t('all')); ?></button>
        <?php foreach ($categories as $cat): ?>
        <button class="chip" data-filter-cat="<?php echo (int)$cat['id']; ?>"><?php echo e(tr_field($cat, 'name')); ?></button>
        <?php endforeach; ?>
      </div>
      <div class="filter-row">
        <div class="filter-group">
          <label for="fTrans"><?php echo e(t('transmission')); ?></label>
          <select id="fTrans">
            <option value=""><?php echo e(t('all')); ?></option>
            <option value="automatic"><?php echo e(t('automatic')); ?></option>
            <option value="manual"><?php echo e(t('manual')); ?></option>
          </select>
        </div>
        <div class="filter-group">
          <label for="fFuel"><?php echo e(t('fuel')); ?></label>
          <select id="fFuel">
            <option value=""><?php echo e(t('all')); ?></option>
            <option value="petrol"><?php echo e(t('petrol')); ?></option>
            <option value="diesel"><?php echo e(t('diesel')); ?></option>
            <option value="hybrid"><?php echo e(t('hybrid')); ?></option>
            <option value="electric"><?php echo e(t('electric')); ?></option>
            <option value="lpg"><?php echo e(t('lpg')); ?></option>
          </select>
        </div>
        <div class="filter-group filter-price">
          <label for="fMin"><?php echo e(t('price_range')); ?> (<?php echo e(currency()); ?>)</label>
          <div class="price-inputs">
            <input type="number" id="fMin" min="0" placeholder="<?php echo e(t('min')); ?>" inputmode="numeric">
            <span>–</span>
            <input type="number" id="fMax" min="0" placeholder="<?php echo e(t('max')); ?>" inputmode="numeric">
          </div>
        </div>
        <div class="filter-group filter-toggle">
          <label class="switch">
            <input type="checkbox" id="fAvail">
            <span class="slider"></span>
            <span class="switch-label"><?php echo e(t('only_available')); ?></span>
          </label>
        </div>
        <button class="filter-clear" id="fClear"><?php echo e(t('clear_filters')); ?></button>
      </div>
    </div>

    <!-- Cars grid -->
    <div class="cars-grid" id="carsGrid">
      <?php foreach ($cars as $car):
        $name = car_name($car);
        $img = car_main_image($car);
        $isAvail = $car['status'] === 'available';
        $disc = car_discount($car);
      ?>
      <article class="car-card reveal"
        data-cat="<?php echo e(implode(',', car_category_ids($car))); ?>"
        data-trans="<?php echo e($car['transmission']); ?>"
        data-fuel="<?php echo e($car['fuel']); ?>"
        data-price="<?php echo (float)$car['price_daily']; ?>"
        data-status="<?php echo e($car['status']); ?>">
        <a class="car-media" href="<?php echo e(car_url($car)); ?>">
          <img src="<?php echo e($img); ?>" alt="<?php echo e($name); ?>" loading="lazy">
          <span class="badge badge-<?php echo $isAvail ? 'avail' : 'rented'; ?>">
            <?php echo e($isAvail ? t('available') : t('rented')); ?>
          </span>
          <span class="car-cat-tag"><?php echo e(car_category_names($categories, $car)); ?></span>
        </a>
        <?php if ($disc && (float)$car['price_weekly'] > 0): ?>
        <span class="discount-tag discount-tag-corner">-<?php echo $disc; ?>%</span>
        <?php endif; ?>
        <div class="car-body">
          <h3 class="car-name"><a href="<?php echo e(car_url($car)); ?>"><?php echo e($name); ?></a></h3>
          <div class="car-specs">
            <span><?php echo (int)$car['year']; ?></span>
            <span><?php echo e(t($car['transmission'])); ?></span>
            <span><?php echo e(t($car['fuel'])); ?></span>
          </div>
          <div class="car-price-row">
            <?php if ((float)$car['price_daily'] > 0): ?>
            <div class="car-price">
              <strong><?php echo e(price_fmt($car['price_daily'])); ?></strong>
              <span><?php echo e(t('per_day')); ?></span>
            </div>
            <?php else: ?>
            <div class="car-price"><span><?php echo e(t('price_on_request')); ?></span></div>
            <?php endif; ?>
            <?php if ((float)$car['price_weekly'] > 0): ?>
            <div class="car-price car-price-weekly">
              <?php if ($disc): ?><s class="price-old"><?php echo e(price_fmt($car['price_weekly'])); ?></s><?php endif; ?>
              <strong><?php echo e(car_price_fmt($car, 'price_weekly')); ?></strong>
              <span><?php echo e(t('per_week')); ?></span>
            </div>
            <?php endif; ?>
          </div>
          <div class="car-actions">
            <a class="btn btn-dark" href="<?php echo e(car_url($car)); ?>"><?php echo e(t('details')); ?></a>
            <a class="btn btn-wa" href="<?php echo e(wa_link($name)); ?>" target="_blank" rel="noopener">
              <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/><path d="M12.05 2C6.55 2 2.1 6.45 2.1 11.95c0 1.75.46 3.46 1.33 4.96L2 22l5.2-1.36a9.9 9.9 0 0 0 4.84 1.23h.01c5.5 0 9.95-4.45 9.95-9.95S17.55 2 12.05 2zm0 18.18h-.01a8.26 8.26 0 0 1-4.21-1.15l-.3-.18-3.09.81.83-3.01-.2-.31a8.24 8.24 0 0 1-1.27-4.39c0-4.56 3.7-8.26 8.26-8.26 2.2 0 4.28.86 5.84 2.42a8.21 8.21 0 0 1 2.42 5.84c0 4.56-3.71 8.23-8.27 8.23z"/></svg>
              <?php echo e(t('whatsapp_btn')); ?>
            </a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <p class="no-results" id="noResults" hidden><?php echo e(t('no_results')); ?></p>
  </div>
</section>

<!-- FAQ -->
<?php $faqs = get_faqs(); if (count($faqs)): ?>
<section class="faq-section" id="faq">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title"><?php echo e(t('faq_title')); ?></h2>
      <p class="section-sub"><?php echo e(t('faq_sub')); ?></p>
    </div>
    <div class="faq-list">
      <?php foreach (array_slice($faqs, 0, 6) as $i => $f): ?>
      <details class="faq-item reveal"<?php echo $i === 0 ? ' open' : ''; ?>>
        <summary>
          <span><?php echo e(tr_field($f, 'question')); ?></span>
          <span class="faq-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="14" height="14"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          </span>
        </summary>
        <div class="faq-answer"><?php echo nl2br(e(tr_field($f, 'answer'))); ?></div>
      </details>
      <?php endforeach; ?>
    </div>
    <?php if (count($faqs) > 6): ?>
    <div class="faq-cta reveal">
      <a class="btn btn-outline" href="<?php echo e(url_with_lang('faq')); ?>"><?php echo e(t('faq_all')); ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- TRUST -->
<?php if (count($trust)): ?>
<section class="trust-section" id="why-us">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title"><?php echo e(t('why_us')); ?></h2>
    </div>
    <div class="trust-grid">
      <?php foreach ($trust as $tItem): ?>
      <div class="trust-card reveal">
        <?php if (!empty($tItem['image'])): ?>
        <img class="trust-img" src="<?php echo e($tItem['image']); ?>" alt="" loading="lazy">
        <?php else: ?>
        <div class="trust-icon"><?php echo trust_icon($tItem['icon']); ?></div>
        <?php endif; ?>
        <h3><?php echo e(tr_field($tItem, 'title')); ?></h3>
        <?php if (tr_field($tItem, 'text')): ?><p><?php echo e(tr_field($tItem, 'text')); ?></p><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/templates/footer.php'; ?>
