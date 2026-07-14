<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_reorder_action('faqs');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $question_en = trim($_POST['question_en'] ?? '');
        $question_ar = trim($_POST['question_ar'] ?? '');
        $answer_en = trim($_POST['answer_en'] ?? '');
        $answer_ar = trim($_POST['answer_ar'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        $sort = (int)($_POST['sort'] ?? 0);

        if ($question_en === '' && $question_ar === '') {
            flash_set('يجب إدخال سؤال واحد على الأقل.', 'err');
        } elseif ($id) {
            db()->prepare("UPDATE faqs SET question_en=?, question_ar=?, answer_en=?, answer_ar=?, active=?, sort=? WHERE id=?")
                ->execute([$question_en, $question_ar, $answer_en, $answer_ar, $active, $sort, $id]);
            flash_set('تم تحديث السؤال.');
        } else {
            db()->prepare("INSERT INTO faqs (question_en, question_ar, answer_en, answer_ar, active, sort) VALUES (?,?,?,?,?,?)")
                ->execute([$question_en, $question_ar, $answer_en, $answer_ar, $active, $sort]);
            flash_set('تمت إضافة السؤال.');
        }
    } elseif ($action === 'delete' && $id) {
        db()->prepare("DELETE FROM faqs WHERE id=?")->execute([$id]);
        flash_set('تم حذف السؤال.');
    } elseif ($action === 'toggle' && $id) {
        db()->prepare("UPDATE faqs SET active = 1 - active WHERE id=?")->execute([$id]);
        flash_set('تم تغيير الحالة.');
    }
    header('Location: faq.php');
    exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $st = db()->prepare("SELECT * FROM faqs WHERE id=?");
    $st->execute([$editId]);
    $edit = $st->fetch();
}
$faqs = db()->query("SELECT * FROM faqs ORDER BY sort, id")->fetchAll();

admin_header('الأسئلة الشائعة', 'faq');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title">الأسئلة الشائعة</h1>
    <p class="adm-sub">تظهر في الصفحة الرئيسية (أول 6 أسئلة) وفي صفحة الأسئلة الشائعة الكاملة.</p>
  </div>
</div>

<div class="adm-card">
  <h2><?php echo $edit ? 'تعديل السؤال' : 'إضافة سؤال جديد'; ?></h2>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">
    <div class="lang-cols">
      <div class="lang-col">
        <h3>English</h3>
        <div class="field"><label>السؤال <b>EN</b></label><input type="text" name="question_en" value="<?php echo e($edit['question_en'] ?? ''); ?>"></div>
        <div class="field"><label>الإجابة <b>EN</b></label><textarea name="answer_en"><?php echo e($edit['answer_en'] ?? ''); ?></textarea></div>
      </div>
      <div class="lang-col field-ar">
        <h3>العربية</h3>
        <div class="field"><label>السؤال <b>AR</b></label><input type="text" name="question_ar" value="<?php echo e($edit['question_ar'] ?? ''); ?>"></div>
        <div class="field"><label>الإجابة <b>AR</b></label><textarea name="answer_ar"><?php echo e($edit['answer_ar'] ?? ''); ?></textarea></div>
      </div>
    </div>
    <hr class="divider">
    <div class="form-grid form-grid-3">
      <div class="field"><label>الترتيب</label><input type="number" name="sort" value="<?php echo (int)($edit['sort'] ?? 0); ?>"></div>
      <div class="field"><label>الحالة</label>
        <label style="display:flex;align-items:center;gap:8px;padding:11px 0;cursor:pointer;">
          <input type="checkbox" name="active" <?php echo !isset($edit['active']) || $edit['active'] ? 'checked' : ''; ?>> <span>نشط</span>
        </label>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit">حفظ</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="faq.php">العودة إلى وضع الإضافة</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="adm-card adm-table-wrap">
  <h2>الأسئلة الحالية</h2>
  <table class="adm-table" data-sortable>
    <thead><tr><th class="drag-cell"></th><th>السؤال</th><th>الترتيب</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
    <tbody>
      <?php foreach ($faqs as $f): ?>
      <tr data-id="<?php echo (int)$f['id']; ?>">
        <td class="drag-cell"><span class="drag-handle" title="اسحب لتغيير الترتيب">⠿</span></td>
        <td><strong dir="rtl"><?php echo e($f['question_ar']); ?></strong><br><span class="muted" dir="ltr"><?php echo e($f['question_en']); ?></span></td>
        <td><span class="sort-num"><?php echo (int)$f['sort']; ?></span></td>
        <td><span class="pill <?php echo $f['active'] ? 'pill-avail' : 'pill-hidden'; ?>"><?php echo $f['active'] ? 'نشط' : 'غير نشط'; ?></span></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="faq.php?edit=<?php echo (int)$f['id']; ?>">تعديل</a>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$f['id']; ?>">
              <button class="btn btn-ghost btn-sm" type="submit"><?php echo $f['active'] ? 'إخفاء' : 'نشر'; ?></button>
            </form>
            <form method="post" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$f['id']; ?>">
              <button class="btn btn-danger btn-sm" type="submit" data-confirm="هل أنت متأكد من حذف هذا السؤال؟">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!count($faqs)): ?>
      <tr><td colspan="5" class="muted">لا توجد أسئلة بعد.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <p class="sort-hint">💡 امسك رمز ⠿ واسحب الصف لتغيير ترتيب الأسئلة — أول 6 أسئلة تظهر في الصفحة الرئيسية.</p>
</div>
<?php admin_footer(); ?>
