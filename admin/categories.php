<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_reorder_action('categories');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name_en = trim($_POST['name_en'] ?? '');
        $name_ar = trim($_POST['name_ar'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        $sort = (int)($_POST['sort'] ?? 0);
        if ($name_en === '') {
            flash_set('اسم الفئة بالإنجليزية إلزامي.', 'err');
        } elseif ($id) {
            db()->prepare("UPDATE categories SET ckey=?, name_en=?, name_ar=?, active=?, sort=? WHERE id=?")
                ->execute([slugify($name_en), $name_en, $name_ar, $active, $sort, $id]);
            flash_set('تم تحديث الفئة.');
        } else {
            db()->prepare("INSERT INTO categories (ckey, name_en, name_ar, active, sort) VALUES (?,?,?,?,?)")
                ->execute([slugify($name_en), $name_en, $name_ar, $active, $sort]);
            flash_set('تمت إضافة الفئة.');
        }
    } elseif ($action === 'delete' && $id) {
        $st = db()->prepare("SELECT COUNT(*) FROM cars WHERE category_id = ?");
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            flash_set('توجد سيارات في هذه الفئة. انقل السيارات إلى فئة أخرى أولاً.', 'err');
        } else {
            db()->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
            flash_set('تم حذف الفئة.');
        }
    } elseif ($action === 'toggle' && $id) {
        db()->prepare("UPDATE categories SET active = 1 - active WHERE id=?")->execute([$id]);
        flash_set('تم تغيير الحالة.');
    }
    header('Location: categories.php');
    exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $st = db()->prepare("SELECT * FROM categories WHERE id=?");
    $st->execute([$editId]);
    $edit = $st->fetch();
}
$cats = db()->query("SELECT * FROM categories ORDER BY sort, id")->fetchAll();

admin_header('الفئات', 'categories');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">فئات السيارات</h1>
    <p class="adm-sub">أزرار التصفية في الصفحة الرئيسية تُبنى من هذه القائمة. الفئات غير النشطة لا تظهر في التصفية.</p>
  </div>
</div>

<div class="adm-card">
  <h2><?php echo $edit ? 'تعديل الفئة' : 'فئة جديدة'; ?></h2>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">
    <div class="form-grid form-grid-3">
      <div class="field"><label>الاسم <b>EN</b> *</label><input type="text" name="name_en" value="<?php echo e($edit['name_en'] ?? ''); ?>" required placeholder="SUV"></div>
      <div class="field field-ar"><label>الاسم <b>AR</b></label><input type="text" name="name_ar" value="<?php echo e($edit['name_ar'] ?? ''); ?>" placeholder="دفع رباعي"></div>
      <div class="field"><label>الترتيب</label><input type="number" name="sort" value="<?php echo (int)($edit['sort'] ?? 0); ?>"></div>
    </div>
    <div class="form-actions">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" name="active" <?php echo !isset($edit['active']) || $edit['active'] ? 'checked' : ''; ?>> <span>نشطة</span>
      </label>
      <button class="btn btn-gold" type="submit">حفظ</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="categories.php">إلغاء</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="adm-card adm-table-wrap">
  <h2>الفئات الحالية</h2>
  <table class="adm-table" data-sortable>
    <thead><tr><th class="drag-cell"></th><th>EN</th><th>AR</th><th>الترتيب</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
    <tbody>
      <?php foreach ($cats as $c): ?>
      <tr data-id="<?php echo (int)$c['id']; ?>">
        <td class="drag-cell"><span class="drag-handle" title="اسحب لتغيير الترتيب">⠿</span></td>
        <td><strong><?php echo e($c['name_en']); ?></strong></td>
        <td dir="rtl"><?php echo e($c['name_ar']); ?></td>
        <td><span class="sort-num"><?php echo (int)$c['sort']; ?></span></td>
        <td><span class="pill <?php echo $c['active'] ? 'pill-avail' : 'pill-hidden'; ?>"><?php echo $c['active'] ? 'نشطة' : 'غير نشطة'; ?></span></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="categories.php?edit=<?php echo (int)$c['id']; ?>">تعديل</a>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
              <button class="btn btn-ghost btn-sm" type="submit"><?php echo $c['active'] ? 'إخفاء' : 'نشر'; ?></button>
            </form>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
              <button class="btn btn-danger btn-sm" type="submit" data-confirm="هل أنت متأكد من حذف هذه الفئة؟">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="sort-hint">💡 امسك رمز ⠿ واسحب الصف للأعلى أو الأسفل لتغيير ترتيب الظهور — يُحفظ تلقائياً.</p>
</div>
<?php admin_footer(); ?>
