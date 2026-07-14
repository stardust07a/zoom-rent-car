<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_reorder_action('banners');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $title_en = trim($_POST['title_en'] ?? '');
        $title_ar = trim($_POST['title_ar'] ?? '');
        $sub_en = trim($_POST['subtitle_en'] ?? '');
        $sub_ar = trim($_POST['subtitle_ar'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        $sort = (int)($_POST['sort'] ?? 0);

        $image = trim($_POST['existing_image'] ?? '');
        $new = handle_image_uploads('image', 'banners');
        if (count($new)) {
            if ($image) { delete_image_file($image); }
            $image = $new[0];
        }
        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1' && $image) {
            delete_image_file($image);
            $image = '';
        }

        if ($title_en === '' && $title_ar === '') {
            flash_set('يجب إدخال عنوان واحد على الأقل.', 'err');
        } elseif ($id) {
            db()->prepare("UPDATE banners SET image=?, title_en=?, title_ar=?, subtitle_en=?, subtitle_ar=?, active=?, sort=? WHERE id=?")
                ->execute([$image, $title_en, $title_ar, $sub_en, $sub_ar, $active, $sort, $id]);
            flash_set('تم تحديث العرض.');
        } else {
            db()->prepare("INSERT INTO banners (image, title_en, title_ar, subtitle_en, subtitle_ar, active, sort) VALUES (?,?,?,?,?,?,?)")
                ->execute([$image, $title_en, $title_ar, $sub_en, $sub_ar, $active, $sort]);
            flash_set('تمت إضافة العرض.');
        }
    } elseif ($action === 'delete' && $id) {
        $st = db()->prepare("SELECT image FROM banners WHERE id=?");
        $st->execute([$id]);
        $b = $st->fetch();
        if ($b && $b['image']) { delete_image_file($b['image']); }
        db()->prepare("DELETE FROM banners WHERE id=?")->execute([$id]);
        flash_set('تم حذف العرض.');
    } elseif ($action === 'toggle' && $id) {
        db()->prepare("UPDATE banners SET active = 1 - active WHERE id=?")->execute([$id]);
        flash_set('تم تغيير الحالة.');
    }
    header('Location: banners.php');
    exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $st = db()->prepare("SELECT * FROM banners WHERE id=?");
    $st->execute([$editId]);
    $edit = $st->fetch();
}
$banners = db()->query("SELECT * FROM banners ORDER BY sort, id")->fetchAll();

admin_header('العروض', 'banners');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">العروض / البنرات</h1>
    <p class="adm-sub">إدارة بنرات العروض في الصفحة الرئيسية. إذا رفعت صورة تصبح خلفية البنر؛ وإلا يُستخدم تدرج كروم أنيق.</p>
  </div>
</div>

<div class="adm-card">
  <h2><?php echo $edit ? 'تعديل العرض' : 'إضافة عرض جديد'; ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">
    <input type="hidden" name="existing_image" value="<?php echo e($edit['image'] ?? ''); ?>">

    <div class="lang-cols">
      <div class="lang-col">
        <h3>English</h3>
        <div class="field"><label>العنوان <b>EN</b></label><input type="text" name="title_en" value="<?php echo e($edit['title_en'] ?? ''); ?>"></div>
        <div class="field"><label>الوصف <b>EN</b></label><textarea name="subtitle_en"><?php echo e($edit['subtitle_en'] ?? ''); ?></textarea></div>
      </div>
      <div class="lang-col field-ar">
        <h3>العربية</h3>
        <div class="field"><label>العنوان <b>AR</b></label><input type="text" name="title_ar" value="<?php echo e($edit['title_ar'] ?? ''); ?>"></div>
        <div class="field"><label>الوصف <b>AR</b></label><textarea name="subtitle_ar"><?php echo e($edit['subtitle_ar'] ?? ''); ?></textarea></div>
      </div>
    </div>

    <hr class="divider">
    <div class="form-grid form-grid-3">
      <div class="field">
        <label>صورة البنر <span class="hint">(اختيارية — سيُفتح محرّر القصّ تلقائياً بمقاس أفقي مناسب)</span></label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-crop-ratio="2.8" data-crop-out="1600">
        <?php if (!empty($edit['image'])): ?>
        <label style="display:flex;align-items:center;gap:8px;margin-top:6px;cursor:pointer;">
          <input type="checkbox" name="remove_image" value="1"> <span class="hint">إزالة الصورة الحالية</span>
        </label>
        <?php endif; ?>
      </div>
      <div class="field"><label>الترتيب</label><input type="number" name="sort" value="<?php echo (int)($edit['sort'] ?? 0); ?>"></div>
      <div class="field"><label>الحالة</label>
        <label style="display:flex;align-items:center;gap:8px;padding:11px 0;cursor:pointer;">
          <input type="checkbox" name="active" <?php echo !isset($edit['active']) || $edit['active'] ? 'checked' : ''; ?>> <span>نشط</span>
        </label>
      </div>
    </div>
    <?php if (!empty($edit['image'])): ?>
    <img src="../<?php echo e($edit['image']); ?>" alt="" style="max-width:320px;border-radius:10px;border:1px solid var(--border);margin-top:8px;">
    <?php endif; ?>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit">حفظ</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="banners.php">العودة إلى وضع الإضافة</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="adm-card adm-table-wrap">
  <h2>العروض الحالية</h2>
  <table class="adm-table" data-sortable>
    <thead><tr><th class="drag-cell"></th><th>الصورة</th><th>العنوان</th><th>الترتيب</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
    <tbody>
      <?php foreach ($banners as $b): ?>
      <tr data-id="<?php echo (int)$b['id']; ?>">
        <td class="drag-cell"><span class="drag-handle" title="اسحب لتغيير الترتيب">⠿</span></td>
        <td><?php if ($b['image']): ?><img class="adm-thumb" src="../<?php echo e($b['image']); ?>" alt=""><?php else: ?><span class="muted">تدرّج لوني</span><?php endif; ?></td>
        <td><strong><?php echo e($b['title_en']); ?></strong><br><span class="muted" dir="rtl"><?php echo e($b['title_ar']); ?></span></td>
        <td><span class="sort-num"><?php echo (int)$b['sort']; ?></span></td>
        <td><span class="pill <?php echo $b['active'] ? 'pill-avail' : 'pill-hidden'; ?>"><?php echo $b['active'] ? 'نشط' : 'غير نشط'; ?></span></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="banners.php?edit=<?php echo (int)$b['id']; ?>">تعديل</a>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
              <button class="btn btn-ghost btn-sm" type="submit"><?php echo $b['active'] ? 'إخفاء' : 'نشر'; ?></button>
            </form>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
              <button class="btn btn-danger btn-sm" type="submit" data-confirm="هل أنت متأكد من حذف هذا العرض؟">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="sort-hint">💡 امسك رمز ⠿ واسحب الصف لتغيير ترتيب ظهور العروض — يُحفظ تلقائياً.</p>
</div>
<?php admin_footer();
