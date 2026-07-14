<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

// Quick status change / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_reorder_action('cars');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'status' && $id) {
        $status = in_array($_POST['status'] ?? '', ['available', 'rented', 'hidden'], true) ? $_POST['status'] : 'available';
        $st = db()->prepare("UPDATE cars SET status = ? WHERE id = ?");
        $st->execute([$status, $id]);
        flash_set('تم تحديث حالة السيارة.');
    } elseif ($action === 'delete' && $id) {
        $st = db()->prepare("SELECT images FROM cars WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch();
        if ($row) {
            foreach (car_images($row) as $im) { delete_image_file($im); }
        }
        db()->prepare("DELETE FROM cars WHERE id = ?")->execute([$id]);
        flash_set('تم حذف السيارة.');
    }
    header('Location: cars.php');
    exit;
}

$cars = db()->query("SELECT * FROM cars ORDER BY sort, id")->fetchAll();
$categories = get_categories(false);

$nAvail = $nRented = $nHidden = 0;
foreach ($cars as $c) {
    if ($c['status'] === 'available') { $nAvail++; }
    elseif ($c['status'] === 'rented') { $nRented++; }
    else { $nHidden++; }
}

admin_header('السيارات', 'cars');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">السيارات</h1>
    <p class="adm-sub">يمكنك تغيير الحالة بنقرة واحدة، وسحب الصفوف لتغيير ترتيب الظهور.</p>
  </div>
  <a class="btn btn-gold" href="car-edit.php">+ إضافة سيارة جديدة</a>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-num"><?php echo count($cars); ?></div><div class="stat-label">إجمالي السيارات</div></div>
  <div class="stat-card stat-green"><div class="stat-num"><?php echo $nAvail; ?></div><div class="stat-label">متاحة</div></div>
  <div class="stat-card stat-red"><div class="stat-num"><?php echo $nRented; ?></div><div class="stat-label">مؤجّرة</div></div>
  <div class="stat-card stat-grey"><div class="stat-num"><?php echo $nHidden; ?></div><div class="stat-label">مخفية</div></div>
</div>

<div class="adm-card adm-table-wrap">
  <table class="adm-table" data-sortable>
    <thead>
      <tr>
        <th class="drag-cell"></th>
        <th>الصورة</th>
        <th>السيارة</th>
        <th>الفئة</th>
        <th>السعر اليومي</th>
        <th>الحالة</th>
        <th>الإجراءات</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($cars as $car): ?>
      <tr data-id="<?php echo (int)$car['id']; ?>">
        <td class="drag-cell"><span class="drag-handle" title="اسحب لتغيير الترتيب">⠿</span></td>
        <td><img class="adm-thumb" src="../<?php echo e(car_main_image($car)); ?>" alt=""></td>
        <td>
          <strong><?php echo e(car_name($car)); ?></strong><br>
          <span class="muted"><?php echo (int)$car['year']; ?> · <?php echo e($car['transmission'] === 'automatic' ? 'أوتوماتيك' : 'يدوي'); ?></span>
        </td>
        <td><?php echo e(car_category_names($categories, $car, '، ')); ?></td>
        <td><?php echo e(price_fmt($car['price_daily'])); ?></td>
        <td>
          <form method="post" class="inline-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?php echo (int)$car['id']; ?>">
            <select name="status" onchange="this.form.submit()" class="status-select pill pill-<?php
              echo $car['status'] === 'available' ? 'avail' : ($car['status'] === 'rented' ? 'rented' : 'hidden'); ?>"
              style="background:transparent;border:none;cursor:pointer;">
              <option value="available" <?php echo $car['status'] === 'available' ? 'selected' : ''; ?>>متاحة</option>
              <option value="rented" <?php echo $car['status'] === 'rented' ? 'selected' : ''; ?>>مؤجّرة</option>
              <option value="hidden" <?php echo $car['status'] === 'hidden' ? 'selected' : ''; ?>>مخفية</option>
            </select>
          </form>
        </td>
        <td>
          <div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="car-edit.php?id=<?php echo (int)$car['id']; ?>">تعديل</a>
            <a class="btn btn-ghost btn-sm" href="../car.php?id=<?php echo (int)$car['id']; ?>" target="_blank">عرض</a>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int)$car['id']; ?>">
              <button class="btn btn-danger btn-sm" type="submit" data-confirm="هل أنت متأكد من حذف هذه السيارة نهائياً؟">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!count($cars)): ?>
      <tr><td colspan="7" class="muted">لم تتم إضافة أي سيارة بعد.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <p class="sort-hint">💡 امسك رمز ⠿ واسحب الصف لتغيير ترتيب ظهور السيارات في الموقع — يُحفظ تلقائياً.</p>
</div>
<?php admin_footer(); ?>
