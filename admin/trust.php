<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

$iconOptions = [
    'delivery' => 'توصيل سريع (شاحنة)',
    'support'  => 'دعم 24/7 (سماعة)',
    'clean'    => 'سيارة نظيفة (لمعان)',
    'easy'     => 'حجز سهل (علامة صح)',
    'airport'  => 'مطار (طائرة)',
    'trusted'  => 'موثوق (درع)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_reorder_action('trust_items');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $icon = isset($iconOptions[$_POST['icon'] ?? '']) ? $_POST['icon'] : 'trusted';
        $title_en = trim($_POST['title_en'] ?? '');
        $title_ar = trim($_POST['title_ar'] ?? '');
        $text_en = trim($_POST['text_en'] ?? '');
        $text_ar = trim($_POST['text_ar'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        $sort = (int)($_POST['sort'] ?? 0);

        // Küçük rozet görseli (isteğe bağlı)
        $image = trim($_POST['existing_image'] ?? '');
        $new = handle_image_uploads('image', 'trust');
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
            db()->prepare("UPDATE trust_items SET icon=?, image=?, title_en=?, title_ar=?, text_en=?, text_ar=?, active=?, sort=? WHERE id=?")
                ->execute([$icon, $image, $title_en, $title_ar, $text_en, $text_ar, $active, $sort, $id]);
            flash_set('تم تحديث العنصر.');
        } else {
            db()->prepare("INSERT INTO trust_items (icon, image, title_en, title_ar, text_en, text_ar, active, sort) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$icon, $image, $title_en, $title_ar, $text_en, $text_ar, $active, $sort]);
            flash_set('تمت إضافة العنصر.');
        }
    } elseif ($action === 'delete' && $id) {
        $st = db()->prepare("SELECT image FROM trust_items WHERE id=?");
        $st->execute([$id]);
        $row = $st->fetch();
        if ($row && !empty($row['image'])) { delete_image_file($row['image']); }
        db()->prepare("DELETE FROM trust_items WHERE id=?")->execute([$id]);
        flash_set('تم حذف العنصر.');
    } elseif ($action === 'toggle' && $id) {
        db()->prepare("UPDATE trust_items SET active = 1 - active WHERE id=?")->execute([$id]);
        flash_set('تم تغيير الحالة.');
    }
    header('Location: trust.php');
    exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $st = db()->prepare("SELECT * FROM trust_items WHERE id=?");
    $st->execute([$editId]);
    $edit = $st->fetch();
}
$items = db()->query("SELECT * FROM trust_items ORDER BY sort, id")->fetchAll();

admin_header('لماذا نحن', 'trust');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">عناصر "لماذا نحن"</h1>
    <p class="adm-sub">بطاقات قسم "لماذا نحن" في الصفحة الرئيسية. يمكنك رفع صورة صغيرة (شارة) بدلاً من الأيقونة.</p>
  </div>
</div>

<div class="adm-card">
  <h2><?php echo $edit ? 'تعديل العنصر' : 'إضافة عنصر جديد'; ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">
    <input type="hidden" name="existing_image" value="<?php echo e($edit['image'] ?? ''); ?>">
    <div class="lang-cols">
      <div class="lang-col">
        <h3>English</h3>
        <div class="field"><label>العنوان <b>EN</b></label><input type="text" name="title_en" value="<?php echo e($edit['title_en'] ?? ''); ?>"></div>
        <div class="field"><label>وصف قصير <b>EN</b></label><input type="text" name="text_en" value="<?php echo e($edit['text_en'] ?? ''); ?>"></div>
      </div>
      <div class="lang-col field-ar">
        <h3>العربية</h3>
        <div class="field"><label>العنوان <b>AR</b></label><input type="text" name="title_ar" value="<?php echo e($edit['title_ar'] ?? ''); ?>"></div>
        <div class="field"><label>وصف قصير <b>AR</b></label><input type="text" name="text_ar" value="<?php echo e($edit['text_ar'] ?? ''); ?>"></div>
      </div>
    </div>
    <hr class="divider">
    <div class="form-grid form-grid-3">
      <div class="field"><label>الأيقونة</label>
        <select name="icon">
          <?php foreach ($iconOptions as $ik => $il): ?>
          <option value="<?php echo $ik; ?>" <?php echo ($edit['icon'] ?? '') === $ik ? 'selected' : ''; ?>><?php echo $il; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>صورة صغيرة (شارة) <span class="hint">(اختيارية — تظهر بدلاً من الأيقونة. أي مقاس مقبول: سيُفتح محرّر القصّ المربّع تلقائياً)</span></label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-crop-ratio="1" data-crop-out="256">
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
    <img src="../<?php echo e($edit['image']); ?>" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:12px;border:1px solid var(--border);margin-top:8px;">
    <?php endif; ?>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit">حفظ</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="trust.php">العودة إلى وضع الإضافة</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="adm-card adm-table-wrap">
  <h2>العناصر الحالية</h2>
  <table class="adm-table" data-sortable>
    <thead><tr><th class="drag-cell"></th><th>العنوان</th><th>الأيقونة / الصورة</th><th>الترتيب</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
      <tr data-id="<?php echo (int)$it['id']; ?>">
        <td class="drag-cell"><span class="drag-handle" title="اسحب لتغيير الترتيب">⠿</span></td>
        <td><strong><?php echo e($it['title_en']); ?></strong><br><span class="muted" dir="rtl"><?php echo e($it['title_ar']); ?></span></td>
        <td>
          <?php if (!empty($it['image'])): ?>
          <img class="adm-thumb" src="../<?php echo e($it['image']); ?>" alt="" style="width:44px;height:44px;">
          <?php else: ?>
          <span class="muted"><?php echo e($iconOptions[$it['icon']] ?? $it['icon']); ?></span>
          <?php endif; ?>
        </td>
        <td><span class="sort-num"><?php echo (int)$it['sort']; ?></span></td>
        <td><span class="pill <?php echo $it['active'] ? 'pill-avail' : 'pill-hidden'; ?>"><?php echo $it['active'] ? 'نشط' : 'غير نشط'; ?></span></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="trust.php?edit=<?php echo (int)$it['id']; ?>">تعديل</a>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$it['id']; ?>">
              <button class="btn btn-ghost btn-sm" type="submit"><?php echo $it['active'] ? 'إخفاء' : 'نشر'; ?></button>
            </form>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$it['id']; ?>">
              <button class="btn btn-danger btn-sm" type="submit" data-confirm="هل أنت متأكد من حذف هذا العنصر؟">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="sort-hint">💡 امسك رمز ⠿ واسحب الصف لتغيير ترتيب البطاقات — يُحفظ تلقائياً.</p>
</div>
<?php admin_footer(); ?>
