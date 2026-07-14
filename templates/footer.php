<?php
/** Shared public footer */
$seoPages = get_seo_pages();
$siteName = setting('site_name', 'ZOOM RENT A CAR');
?>
<footer class="site-footer" id="contact">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col footer-brand reveal">
        <div class="logo footer-logo">
          <img class="logo-img" src="assets/img/logo-large.png" alt="<?php echo e($siteName); ?>" width="571" height="240">
        </div>
        <p><?php echo e(tr_field([
            'footer_text_en' => setting('footer_text_en'),
            'footer_text_ar' => setting('footer_text_ar'),
        ], 'footer_text')); ?></p>
        <?php $socials = social_links(); if (count($socials)): ?>
        <div class="footer-social">
          <?php foreach ($socials as $s): ?>
          <a class="social-btn" href="<?php echo e($s[1]); ?>"<?php echo $s[0] !== 'email' ? ' target="_blank" rel="noopener"' : ''; ?> aria-label="<?php echo e($s[2]); ?>">
            <?php echo social_icon($s[0]); ?>
          </a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="footer-col reveal">
        <h4><?php echo e(t('quick_links')); ?></h4>
        <ul class="footer-links">
          <li><a href="<?php echo e(url_with_lang('faq')); ?>"><?php echo e(t('faq')); ?></a></li>
          <?php foreach ($seoPages as $sp): ?>
          <li><a href="<?php echo e(page_url($sp)); ?>"><?php echo e(tr_field($sp, 'title')); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="footer-col reveal">
        <h4><?php echo e(t('contact')); ?></h4>
        <ul class="footer-contact">
          <li>
            <a href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/></svg>
              <span dir="ltr" style="unicode-bidi:isolate;"><?php echo e(setting('phone', '+90 500 000 00 00')); ?></span>
            </a>
          </li>
          <?php if (setting('email')): ?>
          <li><a href="mailto:<?php echo e(setting('email')); ?>"><?php echo e(setting('email')); ?></a></li>
          <?php endif; ?>
          <li>
            <?php $addr = lang() === 'ar' ? setting('address_ar', setting('address_en')) : setting('address_en'); ?>
            <?php if (setting('maps_url')): ?>
            <a href="<?php echo e(setting('maps_url')); ?>" target="_blank" rel="noopener">📍 <?php echo e($addr); ?></a>
            <?php else: ?>
            <?php echo e($addr); ?>
            <?php endif; ?>
          </li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?php echo date('Y'); ?> <?php echo e($siteName); ?>. <?php echo e(t('rights')); ?></span>
      <span class="dev-credit">Developed by <a href="mailto:thechampdigital@gmail.com">Aziz</a></span>
    </div>
  </div>
</footer>

<?php if (empty($hideWaFloat)): ?>
<a class="wa-float" href="<?php echo e(wa_link()); ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.1 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z"/><path d="M12.05 2C6.55 2 2.1 6.45 2.1 11.95c0 1.75.46 3.46 1.33 4.96L2 22l5.2-1.36a9.9 9.9 0 0 0 4.84 1.23h.01c5.5 0 9.95-4.45 9.95-9.95S17.55 2 12.05 2zm0 18.18h-.01a8.26 8.26 0 0 1-4.21-1.15l-.3-.18-3.09.81.83-3.01-.2-.31a8.24 8.24 0 0 1-1.27-4.39c0-4.56 3.7-8.26 8.26-8.26 2.2 0 4.28.86 5.84 2.42a8.21 8.21 0 0 1 2.42 5.84c0 4.56-3.71 8.23-8.27 8.23z"/></svg>
  <span class="wa-float-label"><?php echo e(t('wa_float')); ?></span>
</a>
<?php endif; ?>

<script src="assets/js/main.js?v=5"></script>
</body>
</html>
