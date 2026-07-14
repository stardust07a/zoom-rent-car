<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'backup') {
        // Download the whole database (single-file backup)
        $db = DATA_DIR . '/site.db';
        if (is_file($db)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="zoom-backup-' . date('Y-m-d-Hi') . '.db"');
            header('Content-Length: ' . filesize($db));
            readfile($db);
            exit;
        }
        flash_set('ملف قاعدة البيانات غير موجود.', 'err');
    } elseif ($action === 'general') {
        $fields = ['site_name', 'whatsapp', 'phone', 'email', 'address_en', 'address_ar', 'currency', 'tiktok', 'instagram', 'footer_text_en', 'footer_text_ar', 'ga4_id', 'maps_url'];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) { save_setting($f, trim($_POST[$f])); }
        }
        flash_set('تم حفظ الإعدادات.');
    } elseif ($action === 'regen_key') {
        save_setting('admin_key', bin2hex(random_bytes(8)));
        flash_set('تم إنشاء رابط دخول خاص جديد. احفظ الرابط الجديد في مكان آمن.');
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_pass'] ?? '');
        $new = (string)($_POST['new_pass'] ?? '');
        $new2 = (string)($_POST['new_pass2'] ?? '');
        $newUser = trim($_POST['new_user'] ?? '');

        if (!password_verify($cur, setting('admin_pass', ''))) {
            flash_set('كلمة المرور الحالية غير صحيحة.', 'err');
        } elseif ($new !== '' && strlen($new) < 6) {
            flash_set('يجب أن تكون كلمة المرور الجديدة 6 أحرف على الأقل.', 'err');
        } elseif ($new !== $new2) {
            flash_set('كلمتا المرور الجديدتان غير متطابقتين.', 'err');
        } else {
            if ($newUser !== '') { save_setting('admin_user', $newUser); }
            if ($new !== '') { save_setting('admin_pass', password_hash($new, PASSWORD_DEFAULT)); }
            flash_set('تم تحديث بيانات الدخول.');
        }
    }
    header('Location: settings.php');
    exit;
}

admin_header('الإعدادات', 'settings');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">إعدادات الموقع</h1>
    <p class="adm-sub">إدارة رقم واتساب وبيانات التواصل وروابط التواصل الاجتماعي وبيانات الدخول.</p>
  </div>
</div>

<div class="adm-card">
  <h2>الإعدادات العامة</h2>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="general">
    <div class="form-grid form-grid-2">
      <div class="field"><label>اسم الموقع</label><input type="text" name="site_name" value="<?php echo e(setting('site_name')); ?>"></div>
      <div class="field">
        <label>رقم واتساب <span class="hint">(مع رمز الدولة، مثال: 905321234567)</span></label>
        <input type="text" name="whatsapp" value="<?php echo e(setting('whatsapp')); ?>" placeholder="905321234567">
      </div>
      <div class="field"><label>الهاتف (المعروض)</label><input type="text" name="phone" value="<?php echo e(setting('phone')); ?>" placeholder="+90 532 123 45 67"></div>
      <div class="field"><label>البريد الإلكتروني</label><input type="email" name="email" value="<?php echo e(setting('email')); ?>"></div>
      <div class="field"><label>العنوان <b>EN</b></label><input type="text" name="address_en" value="<?php echo e(setting('address_en')); ?>"></div>
      <div class="field field-ar"><label>العنوان <b>AR</b></label><input type="text" name="address_ar" value="<?php echo e(setting('address_ar')); ?>"></div>
      <div class="field">
        <label>رمز العملة <span class="hint">($, €, ₺ ...)</span></label>
        <input type="text" name="currency" value="<?php echo e(setting('currency', '$')); ?>" maxlength="4" style="max-width:120px;">
      </div>
      <div class="field">
        <label>رابط تيك توك <span class="hint">(يظهر زره في الصفحة الرئيسية وأسفل الموقع)</span></label>
        <input type="text" name="tiktok" value="<?php echo e(setting('tiktok')); ?>" placeholder="https://www.tiktok.com/@zoomrentacar">
      </div>
      <div class="field">
        <label>رابط إنستغرام <span class="hint">(يظهر زره في الصفحة الرئيسية وأسفل الموقع)</span></label>
        <input type="text" name="instagram" value="<?php echo e(setting('instagram')); ?>" placeholder="https://www.instagram.com/zoomrentacar">
      </div>
      <div class="field">
        <label>Google Analytics (GA4) <span class="hint">(اختياري — معرّف القياس مثل G-XXXXXXXXXX)</span></label>
        <input type="text" name="ga4_id" value="<?php echo e(setting('ga4_id')); ?>" placeholder="G-XXXXXXXXXX">
      </div>
      <div class="field">
        <label>رابط خرائط Google <span class="hint">(اختياري — يُربط بالعنوان في أسفل الموقع)</span></label>
        <input type="text" name="maps_url" value="<?php echo e(setting('maps_url')); ?>" placeholder="https://maps.app.goo.gl/...">
      </div>
    </div>
    <hr class="divider">
    <div class="lang-cols">
      <div class="lang-col">
        <h3>نص أسفل الموقع — English</h3>
        <div class="field"><textarea name="footer_text_en"><?php echo e(setting('footer_text_en')); ?></textarea></div>
      </div>
      <div class="lang-col field-ar">
        <h3>نص أسفل الموقع — العربية</h3>
        <div class="field"><textarea name="footer_text_ar"><?php echo e(setting('footer_text_ar')); ?></textarea></div>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit">حفظ الإعدادات</button>
    </div>
  </form>
</div>

<div class="adm-card">
  <h2>بيانات الدخول</h2>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="password">
    <div class="form-grid form-grid-2">
      <div class="field"><label>كلمة المرور الحالية *</label><input type="password" name="current_pass" required></div>
      <div class="field"><label>اسم مستخدم جديد <span class="hint">(اتركه فارغاً إذا لم ترد تغييره)</span></label><input type="text" name="new_user" placeholder="<?php echo e(setting('admin_user')); ?>"></div>
      <div class="field"><label>كلمة مرور جديدة <span class="hint">(اتركها فارغة إذا لم ترد تغييرها)</span></label><input type="password" name="new_pass"></div>
      <div class="field"><label>كلمة المرور الجديدة (تأكيد)</label><input type="password" name="new_pass2"></div>
    </div>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit">تحديث بيانات الدخول</button>
    </div>
  </form>
</div>

<div class="adm-card">
  <h2>رابط الدخول الخاص</h2>
  <p class="adm-sub" style="margin-bottom:14px;">صفحة تسجيل الدخول لا تفتح إلا من هذا الرابط — أي شخص يجرّب <code dir="ltr">/admin</code> مباشرة يرى صفحة 404. <strong>احفظ الرابط في المفضلة ولا تشاركه.</strong></p>
  <div class="key-box">
    <code id="adminKeyLink"><?php echo e(site_base() . 'admin/?key=' . setting('admin_key')); ?></code>
    <button class="btn btn-ghost btn-sm" type="button" onclick="navigator.clipboard.writeText(document.getElementById('adminKeyLink').textContent).then(function(){alert('تم نسخ الرابط ✓');});">نسخ</button>
  </div>
  <form method="post" style="margin-top:12px;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="regen_key">
    <button class="btn btn-ghost" type="submit" data-confirm="سيتوقف الرابط القديم عن العمل فوراً. هل أنت متأكد؟">🔄 إنشاء رابط جديد</button>
  </form>
</div>

<div class="adm-card">
  <h2>نسخة احتياطية</h2>
  <p class="adm-sub" style="margin-bottom:14px;">قاعدة البيانات ملف واحد يحتوي كل شيء (السيارات، الإعدادات، الصفحات...). حمّل نسخة بشكل دوري واحتفظ بها في مكان آمن. الصور في مجلد uploads تُنسخ يدوياً.</p>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="backup">
    <button class="btn btn-ghost" type="submit">⬇ تحميل نسخة احتياطية من قاعدة البيانات</button>
  </form>
</div>
<?php admin_footer(); ?>
