<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_reorder_action('seo_pages');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $slug = slugify($_POST['slug'] ?? '');
        $title_en = trim($_POST['title_en'] ?? '');
        $title_ar = trim($_POST['title_ar'] ?? '');
        $meta_en = trim($_POST['meta_en'] ?? '');
        $meta_ar = trim($_POST['meta_ar'] ?? '');
        $content_en = trim($_POST['content_en'] ?? '');
        $content_ar = trim($_POST['content_ar'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        $sort = (int)($_POST['sort'] ?? 0);

        if ($slug === '' || ($title_en === '' && $title_ar === '')) {
            flash_set('الرابط (slug) وعنوان واحد على الأقل إلزاميان.', 'err');
        } else {
            // Slug çakışması kontrolü
            $st = db()->prepare("SELECT id FROM seo_pages WHERE slug = ? AND id != ?");
            $st->execute([$slug, $id]);
            if ($st->fetch()) {
                flash_set('هذا الرابط مستخدم بالفعل: ' . $slug, 'err');
            } elseif ($id) {
                db()->prepare("UPDATE seo_pages SET slug=?, title_en=?, title_ar=?, meta_en=?, meta_ar=?, content_en=?, content_ar=?, active=?, sort=? WHERE id=?")
                    ->execute([$slug, $title_en, $title_ar, $meta_en, $meta_ar, $content_en, $content_ar, $active, $sort, $id]);
                flash_set('تم تحديث صفحة SEO.');
            } else {
                db()->prepare("INSERT INTO seo_pages (slug, title_en, title_ar, meta_en, meta_ar, content_en, content_ar, active, sort) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$slug, $title_en, $title_ar, $meta_en, $meta_ar, $content_en, $content_ar, $active, $sort]);
                flash_set('تمت إضافة صفحة SEO.');
            }
        }
    } elseif ($action === 'delete' && $id) {
        db()->prepare("DELETE FROM seo_pages WHERE id=?")->execute([$id]);
        flash_set('تم حذف صفحة SEO.');
    } elseif ($action === 'toggle' && $id) {
        db()->prepare("UPDATE seo_pages SET active = 1 - active WHERE id=?")->execute([$id]);
        flash_set('تم تغيير الحالة.');
    }
    header('Location: seo.php');
    exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $st = db()->prepare("SELECT * FROM seo_pages WHERE id=?");
    $st->execute([$editId]);
    $edit = $st->fetch();
}
$pages = db()->query("SELECT * FROM seo_pages ORDER BY sort, id")->fetchAll();

admin_header('صفحات SEO', 'seo');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">صفحات SEO</h1>
    <p class="adm-sub">صفحات محتوى مخصصة للظهور في جوجل. تُعرض ضمن "روابط سريعة" في أسفل الموقع.</p>
  </div>
</div>

<div class="adm-card">
  <h2><?php echo $edit ? 'تعديل الصفحة' : 'صفحة SEO جديدة'; ?></h2>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">
    <div class="form-grid form-grid-3">
      <div class="field">
        <label>الرابط (slug) <span class="hint">مثال: istanbul-car-rental</span></label>
        <input type="text" name="slug" value="<?php echo e($edit['slug'] ?? ''); ?>" required>
      </div>
      <div class="field"><label>الترتيب</label><input type="number" name="sort" value="<?php echo (int)($edit['sort'] ?? 0); ?>"></div>
      <div class="field"><label>الحالة</label>
        <label style="display:flex;align-items:center;gap:8px;padding:11px 0;cursor:pointer;">
          <input type="checkbox" name="active" <?php echo !isset($edit['active']) || $edit['active'] ? 'checked' : ''; ?>> <span>نشطة</span>
        </label>
      </div>
    </div>
    <hr class="divider">
    <div class="lang-cols">
      <div class="lang-col">
        <h3>English</h3>
        <div class="field"><label>عنوان الصفحة <b>EN</b></label><input type="text" name="title_en" value="<?php echo e($edit['title_en'] ?? ''); ?>"></div>
        <div class="field"><label>وصف الميتا <b>EN</b> <span class="hint">(الوصف الظاهر في جوجل، ~155 حرفاً)</span></label><textarea name="meta_en" style="min-height:70px;"><?php echo e($edit['meta_en'] ?? ''); ?></textarea></div>
        <div class="field"><label>محتوى الصفحة <b>EN</b> <span class="hint">(اترك سطراً فارغاً بين الفقرات)</span></label><textarea name="content_en" style="min-height:200px;"><?php echo e($edit['content_en'] ?? ''); ?></textarea></div>
      </div>
      <div class="lang-col field-ar">
        <h3>العربية</h3>
        <div class="field"><label>عنوان الصفحة <b>AR</b></label><input type="text" name="title_ar" value="<?php echo e($edit['title_ar'] ?? ''); ?>"></div>
        <div class="field"><label>وصف الميتا <b>AR</b></label><textarea name="meta_ar" style="min-height:70px;"><?php echo e($edit['meta_ar'] ?? ''); ?></textarea></div>
        <div class="field"><label>محتوى الصفحة <b>AR</b></label><textarea name="content_ar" style="min-height:200px;"><?php echo e($edit['content_ar'] ?? ''); ?></textarea></div>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit">حفظ</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="seo.php">العودة إلى وضع الإضافة</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="adm-card adm-table-wrap">
  <h2>الصفحات الحالية</h2>
  <table class="adm-table" data-sortable>
    <thead><tr><th class="drag-cell"></th><th>العنوان</th><th>الرابط</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
    <tbody>
      <?php foreach ($pages as $p): ?>
      <tr data-id="<?php echo (int)$p['id']; ?>">
        <td class="drag-cell"><span class="drag-handle" title="اسحب لتغيير الترتيب">⠿</span></td>
        <td><strong><?php echo e($p['title_en']); ?></strong><br><span class="muted" dir="rtl"><?php echo e($p['title_ar']); ?></span></td>
        <td><span class="muted">page.php?slug=<?php echo e($p['slug']); ?></span></td>
        <td><span class="pill <?php echo $p['active'] ? 'pill-avail' : 'pill-hidden'; ?>"><?php echo $p['active'] ? 'نشطة' : 'غير نشطة'; ?></span></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="seo.php?edit=<?php echo (int)$p['id']; ?>">تعديل</a>
            <a class="btn btn-ghost btn-sm" href="../page.php?slug=<?php echo e($p['slug']); ?>" target="_blank">عرض</a>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
              <button class="btn btn-ghost btn-sm" type="submit"><?php echo $p['active'] ? 'إخفاء' : 'نشر'; ?></button>
            </form>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
              <button class="btn btn-danger btn-sm" type="submit" data-confirm="هل أنت متأكد من حذف هذه الصفحة؟">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="sort-hint">💡 امسك رمز ⠿ واسحب الصف لتغيير ترتيب الروابط في أسفل الموقع — يُحفظ تلقائياً.</p>
</div>
<?php admin_footer(); ?>
