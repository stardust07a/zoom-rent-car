<?php
require_once __DIR__ . '/config.php';

$faqs = get_faqs();

$pageTitle = t('faq_title');
$pageDesc = t('faq_sub');
$canonicalPath = 'faq';

require __DIR__ . '/templates/header.php';
?>

<?php if (count($faqs)): ?>
<script type="application/ld+json">
<?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(function ($f) {
        return [
            '@type' => 'Question',
            'name' => tr_field($f, 'question'),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => tr_field($f, 'answer')],
        ];
    }, $faqs),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
</script>
<?php endif; ?>

<main class="seo-page">
  <section class="seo-hero">
    <div class="container">
      <nav class="breadcrumb reveal">
        <a href="<?php echo e(url_with_lang('index.php')); ?>"><?php echo e(t('home')); ?></a>
        <span>/</span>
        <span class="bc-current"><?php echo e(t('faq')); ?></span>
      </nav>
      <h1 class="seo-title reveal"><?php echo e(t('faq_title')); ?></h1>
    </div>
  </section>

  <section class="faq-page-section">
    <div class="container">
      <div class="faq-list">
        <?php foreach ($faqs as $i => $f): ?>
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
        <?php if (!count($faqs)): ?>
        <p class="no-results"><?php echo e(t('no_results')); ?></p>
        <?php endif; ?>
      </div>
      <div class="seo-cta reveal">
        <a class="btn btn-wa btn-wa-big" href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/></svg>
          <?php echo e(t('whatsapp_cta')); ?>
        </a>
        <a class="btn btn-outline" href="<?php echo e(url_with_lang('index.php')); ?>#fleet"><?php echo e(t('hero_cta')); ?></a>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/templates/footer.php'; ?>
