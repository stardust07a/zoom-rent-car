<?php
require_once __DIR__ . '/lib.php';
require_login();
csrf_check();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$car = null;
if ($id) {
    $st = db()->prepare("SELECT * FROM cars WHERE id = ?");
    $st->execute([$id]);
    $car = $st->fetch();
    if (!$car) { header('Location: cars.php'); exit; }
}

$categories = get_categories(false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'brand'        => trim($_POST['brand'] ?? ''),
        'model'        => trim($_POST['model'] ?? ''),
        'year'         => (int)($_POST['year'] ?? date('Y')),
        'color_en'     => trim($_POST['color_en'] ?? ''),
        'color_ar'     => trim($_POST['color_ar'] ?? ''),
        'transmission' => in_array($_POST['transmission'] ?? '', ['automatic', 'manual'], true) ? $_POST['transmission'] : 'automatic',
        'fuel'         => in_array($_POST['fuel'] ?? '', ['petrol', 'diesel', 'hybrid', 'electric', 'lpg'], true) ? $_POST['fuel'] : 'petrol',
        'price_daily'  => (float)str_replace(',', '.', $_POST['price_daily'] ?? '0'),
        'price_weekly' => (float)str_replace(',', '.', $_POST['price_weekly'] ?? '0'),
        'discount'     => max(0, min(99, (int)($_POST['discount'] ?? 0))),
        'desc_en'      => trim($_POST['desc_en'] ?? ''),
        'desc_ar'      => trim($_POST['desc_ar'] ?? ''),
        'terms_en'     => trim($_POST['terms_en'] ?? ''),
        'terms_ar'     => trim($_POST['terms_ar'] ?? ''),
        'features_en'  => trim($_POST['features_en'] ?? ''),
        'features_ar'  => trim($_POST['features_ar'] ?? ''),
        'status'       => in_array($_POST['status'] ?? '', ['available', 'rented', 'hidden'], true) ? $_POST['status'] : 'available',
        'sort'         => (int)($_POST['sort'] ?? 0),
    ];

    // Categories: a car can belong to several
    $catIds = [];
    if (!empty($_POST['category_ids']) && is_array($_POST['category_ids'])) {
        foreach ($_POST['category_ids'] as $ci) {
            $ci = (int)$ci;
            if ($ci > 0) { $catIds[] = $ci; }
        }
    }
    $catIds = array_values(array_unique($catIds));
    $data['category_id'] = count($catIds) ? $catIds[0] : 0; // backward compat
    $data['category_ids'] = implode(',', $catIds);

    // Existing images kept (not removed)
    $keptExisting = [];
    if (!empty($_POST['existing_images']) && is_array($_POST['existing_images'])) {
        foreach ($_POST['existing_images'] as $im) {
            $im = str_replace(['..', '\\'], '', (string)$im);
            if (strpos($im, 'uploads/') === 0) { $keptExisting[] = $im; }
        }
    }
    // Removed images -> delete files
    if (!empty($_POST['removed_images'])) {
        foreach (explode('|', $_POST['removed_images']) as $rm) {
            if ($rm !== '') { delete_image_file($rm); }
        }
    }
    // New uploads
    $new = handle_image_uploads('new_images', 'cars');

    // Final order chosen in the panel: images_order = tokens "e:<path>" / "n:<index>".
    // The first token is the cover photo. Falls back to existing-then-new.
    $images = [];
    $orderRaw = trim((string)($_POST['images_order'] ?? ''));
    if ($orderRaw !== '') {
        foreach (explode('|', $orderRaw) as $tok) {
            if (strpos($tok, 'n:') === 0) {
                $i = (int)substr($tok, 2);
                if (isset($new[$i]) && $new[$i] !== null) { $images[] = $new[$i]; $new[$i] = null; }
            } elseif (strpos($tok, 'e:') === 0) {
                $path = substr($tok, 2);
                $k = array_search($path, $keptExisting, true);
                if ($k !== false) { $images[] = $path; unset($keptExisting[$k]); }
            }
        }
    }
    // Safety net: anything not listed in the order gets appended
    foreach ($keptExisting as $im) { $images[] = $im; }
    foreach ($new as $nf) { if ($nf !== null) { $images[] = $nf; } }
    $data['images'] = json_encode(array_values($images), JSON_UNESCAPED_SLASHES);

    if ($data['brand'] === '' || $data['model'] === '') {
        flash_set('حقلا الماركة والموديل إلزاميان.', 'err');
    } else {
        if ($car) {
            $sql = "UPDATE cars SET brand=?, model=?, year=?, color_en=?, color_ar=?, transmission=?, fuel=?, category_id=?, category_ids=?,
                    price_daily=?, price_weekly=?, discount=?, desc_en=?, desc_ar=?, terms_en=?, terms_ar=?, features_en=?, features_ar=?,
                    images=?, status=?, sort=? WHERE id=?";
            db()->prepare($sql)->execute([
                $data['brand'], $data['model'], $data['year'], $data['color_en'], $data['color_ar'],
                $data['transmission'], $data['fuel'], $data['category_id'], $data['category_ids'],
                $data['price_daily'], $data['price_weekly'], $data['discount'],
                $data['desc_en'], $data['desc_ar'], $data['terms_en'], $data['terms_ar'],
                $data['features_en'], $data['features_ar'],
                $data['images'], $data['status'], $data['sort'], $id,
            ]);
            flash_set('تم تحديث السيارة.');
        } else {
            $sql = "INSERT INTO cars (brand, model, year, color_en, color_ar, transmission, fuel, category_id, category_ids,
                    price_daily, price_weekly, discount, desc_en, desc_ar, terms_en, terms_ar, features_en, features_ar,
                    images, status, sort) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            db()->prepare($sql)->execute([
                $data['brand'], $data['model'], $data['year'], $data['color_en'], $data['color_ar'],
                $data['transmission'], $data['fuel'], $data['category_id'], $data['category_ids'],
                $data['price_daily'], $data['price_weekly'], $data['discount'],
                $data['desc_en'], $data['desc_ar'], $data['terms_en'], $data['terms_ar'],
                $data['features_en'], $data['features_ar'],
                $data['images'], $data['status'], $data['sort'],
            ]);
            flash_set('تمت إضافة السيارة.');
        }
        header('Location: cars.php');
        exit;
    }
    // fall through on error: refill form
    $car = array_merge($car ?: ['id' => 0], $data);
}

$v = function ($key, $default = '') use ($car) {
    return e($car[$key] ?? $default);
};
$images = $car ? car_images($car) : [];

admin_header($id ? 'تعديل سيارة' : 'سيارة جديدة', 'cars');
?>
<div class="adm-top">
  <div>
    <h1 class="adm-title"><?php echo $id ? 'تعديل سيارة' : 'إضافة سيارة جديدة'; ?></h1>
    <p class="adm-sub"><?php echo $id ? e(car_name($car)) : 'املأ جميع البيانات ثم احفظ.'; ?></p>
  </div>
  <a class="btn btn-ghost" href="cars.php">← قائمة السيارات</a>
</div>

<form method="post" enctype="multipart/form-data">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
  <input type="hidden" name="removed_images" id="removedImages" value="">
  <input type="hidden" name="images_order" id="imagesOrder" value="">

  <div class="adm-card">
    <h2>المعلومات الأساسية</h2>
    <div class="form-grid form-grid-3">
      <div class="field"><label>الماركة *</label><input type="text" name="brand" value="<?php echo $v('brand'); ?>" required></div>
      <div class="field"><label>الموديل *</label><input type="text" name="model" value="<?php echo $v('model'); ?>" required></div>
      <div class="field"><label>السنة</label><input type="number" name="year" value="<?php echo $v('year', date('Y')); ?>" min="1990" max="2100"></div>
      <div class="field"><label>ناقل الحركة</label>
        <select name="transmission">
          <option value="automatic" <?php echo ($car['transmission'] ?? '') === 'automatic' ? 'selected' : ''; ?>>أوتوماتيك</option>
          <option value="manual" <?php echo ($car['transmission'] ?? '') === 'manual' ? 'selected' : ''; ?>>يدوي</option>
        </select>
      </div>
      <div class="field"><label>الوقود</label>
        <select name="fuel">
          <?php foreach (['petrol' => 'بنزين', 'diesel' => 'ديزل', 'hybrid' => 'هايبرد', 'electric' => 'كهربائي', 'lpg' => 'بنزين + غاز (LPG)'] as $fk => $fl): ?>
          <option value="<?php echo $fk; ?>" <?php echo ($car['fuel'] ?? '') === $fk ? 'selected' : ''; ?>><?php echo $fl; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>الفئات <span class="hint">(يمكن اختيار أكثر من فئة)</span></label>
        <div class="check-group">
          <?php $selCats = $car ? car_category_ids($car) : []; ?>
          <?php foreach ($categories as $cat): ?>
          <label class="check-item">
            <input type="checkbox" name="category_ids[]" value="<?php echo (int)$cat['id']; ?>" <?php echo in_array((int)$cat['id'], $selCats, true) ? 'checked' : ''; ?>>
            <span><?php echo e($cat['name_en']); ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="field"><label>السعر اليومي</label><input type="number" name="price_daily" value="<?php echo $v('price_daily'); ?>" min="0" step="0.01"></div>
      <div class="field"><label>السعر الأسبوعي</label><input type="number" name="price_weekly" value="<?php echo $v('price_weekly'); ?>" min="0" step="0.01"></div>
      <div class="field"><label>خصم % <span class="hint">(0 = بدون خصم — يُطبق على السعر الأسبوعي فقط ويظهر في الموقع كتخفيض)</span></label><input type="number" name="discount" value="<?php echo $v('discount', '0'); ?>" min="0" max="99"></div>
      <div class="field"><label>الحالة</label>
        <select name="status">
          <option value="available" <?php echo ($car['status'] ?? 'available') === 'available' ? 'selected' : ''; ?>>متاحة</option>
          <option value="rented" <?php echo ($car['status'] ?? '') === 'rented' ? 'selected' : ''; ?>>مؤجّرة (تظهر في الموقع كغير متاحة)</option>
          <option value="hidden" <?php echo ($car['status'] ?? '') === 'hidden' ? 'selected' : ''; ?>>مخفية (لا تظهر في الموقع)</option>
        </select>
      </div>
      <div class="field"><label>الترتيب <span class="hint">(الرقم الأصغر يظهر أولاً)</span></label><input type="number" name="sort" value="<?php echo $v('sort', '0'); ?>"></div>
    </div>
  </div>

  <div class="adm-card">
    <h2>صور السيارة <small>— ارفع أي مقاس: يُفتح محرّر القصّ لكل صورة، ثم يضغطها الموقع تلقائياً</small></h2>
    <label class="upload-box">
      <input type="file" name="new_images[]" accept="image/jpeg,image/png,image/webp" multiple id="imgInput" data-crop-ratio="0.75" data-crop-out="1600">
      <strong>+ اختر الصور أو انقر هنا</strong><br>
      <span class="hint">الصيغ المقبولة: <bdi dir="ltr">JPG / PNG / WebP</bdi> — يمكنك اختيار أكثر من صورة، والصورة الأولى هي صورة الغلاف.</span>
      <div class="hint" id="imgCount" style="margin-top:6px;"></div>
    </label>
    <div class="img-list" id="imgList">
      <?php foreach ($images as $i => $im): ?>
      <div class="img-item" data-token="e:<?php echo e($im); ?>">
        <input type="hidden" name="existing_images[]" value="<?php echo e($im); ?>">
        <img src="../<?php echo e($im); ?>" alt="">
        <?php if ($i === 0): ?><span class="img-main-tag">الغلاف</span><?php endif; ?>
        <button type="button" class="img-del" title="إزالة">×</button>
        <button type="button" class="img-cover-btn">اجعلها الغلاف</button>
      </div>
      <?php endforeach; ?>
    </div>
    <p class="sort-hint">💡 الصورة الأولى (الموسومة بـ"الغلاف") هي التي تظهر في بطاقة السيارة. اضغط "اجعلها الغلاف" على أي صورة لتصبح الأولى.</p>
  </div>

  <div class="adm-card">
    <h2>المحتوى (الإنجليزية والعربية)</h2>
    <div class="lang-cols">
      <div class="lang-col">
        <h3>English</h3>
        <div class="field"><label>اللون <b>EN</b></label><input type="text" name="color_en" value="<?php echo $v('color_en'); ?>" placeholder="Black"></div>
        <div class="field"><label>الوصف <b>EN</b></label><textarea name="desc_en"><?php echo $v('desc_en'); ?></textarea></div>
        <div class="field"><label>المميزات <b>EN</b> <span class="hint">(ميزة واحدة في كل سطر)</span></label><textarea name="features_en"><?php echo $v('features_en'); ?></textarea></div>
        <div class="field"><label>شروط التأجير <b>EN</b> <span class="hint">(شرط واحد في كل سطر)</span></label><textarea name="terms_en"><?php echo $v('terms_en'); ?></textarea></div>
      </div>
      <div class="lang-col field-ar">
        <h3>العربية</h3>
        <div class="field"><label>اللون <b>AR</b></label><input type="text" name="color_ar" value="<?php echo $v('color_ar'); ?>" placeholder="أسود"></div>
        <div class="field"><label>الوصف <b>AR</b></label><textarea name="desc_ar"><?php echo $v('desc_ar'); ?></textarea></div>
        <div class="field"><label>المميزات <b>AR</b></label><textarea name="features_ar"><?php echo $v('features_ar'); ?></textarea></div>
        <div class="field"><label>شروط التأجير <b>AR</b></label><textarea name="terms_ar"><?php echo $v('terms_ar'); ?></textarea></div>
      </div>
    </div>
  </div>

  <div class="form-actions">
    <button class="btn btn-gold" type="submit"><?php echo $id ? 'حفظ التغييرات' : 'إضافة السيارة'; ?></button>
    <a class="btn btn-ghost" href="cars.php">إلغاء</a>
  </div>
</form>

<script>
(function () {
  var removed = [];
  var removedInput = document.getElementById('removedImages');
  var orderInput = document.getElementById('imagesOrder');
  var imgList = document.getElementById('imgList');
  var input = document.getElementById('imgInput');
  var countEl = document.getElementById('imgCount');

  /* Single source of truth: the .img-item elements in the list, in DOM order.
     - Existing photos carry data-token="e:<path>" (from the server).
     - New photos hold their File object on el._file; tokens are recomputed.
     The first item in the list is always the cover photo. */
  function syncAll() {
    // Rebuild the file input from every new-photo preview (in DOM order)
    var newEls = imgList.querySelectorAll('.img-item.img-new');
    var dt = new DataTransfer();
    Array.prototype.forEach.call(newEls, function (el, i) {
      dt.items.add(el._file);
      el.dataset.token = 'n:' + i;
    });
    input.files = dt.files; // programmatic set: no change event, no loops

    // Save the display order (first = cover) for the server
    var toks = [];
    imgList.querySelectorAll('.img-item').forEach(function (el) {
      if (el.dataset.token) { toks.push(el.dataset.token); }
    });
    orderInput.value = toks.join('|');

    // Cover tag on the first photo
    imgList.querySelectorAll('.img-main-tag').forEach(function (t) { t.remove(); });
    var first = imgList.querySelector('.img-item');
    if (first) {
      var tag = document.createElement('span');
      tag.className = 'img-main-tag';
      tag.textContent = 'الغلاف';
      first.appendChild(tag);
    }

    if (countEl) {
      countEl.textContent = dt.files.length ? dt.files.length + ' صورة جديدة ستُرفع عند الحفظ ✓' : '';
    }
  }

  // Each selection ADDS photos (doesn't replace the ones picked before)
  input && input.addEventListener('change', function (e) {
    // When the crop editor is active it re-dispatches a synthetic change with
    // the cropped files — wait for that one and ignore the raw selection.
    if (window.Cropper && e.isTrusted) return;
    var batch = Array.prototype.slice.call(input.files || []);
    batch.forEach(function (f) {
      if (!/^image\//.test(f.type)) return;
      var url = URL.createObjectURL(f);
      var div = document.createElement('div');
      div.className = 'img-item img-new';
      div._file = f;
      div.innerHTML = '<img alt=""><span class="img-new-tag">جديدة</span>' +
        '<button type="button" class="img-del" title="إزالة">×</button>' +
        '<button type="button" class="img-cover-btn">اجعلها الغلاف</button>';
      div.querySelector('img').src = url;
      imgList.appendChild(div);
    });
    syncAll();
  });

  imgList.addEventListener('click', function (e) {
    var item = e.target.closest('.img-item');
    if (!item) return;
    // Make this photo the cover (move it to the front)
    if (e.target.classList.contains('img-cover-btn')) {
      imgList.insertBefore(item, imgList.firstElementChild);
      syncAll();
      return;
    }
    // Remove a photo
    if (e.target.classList.contains('img-del')) {
      if (!item.classList.contains('img-new')) {
        var hidden = item.querySelector('input[name="existing_images[]"]');
        if (hidden) { removed.push(hidden.value); removedInput.value = removed.join('|'); }
      }
      item.remove();
      syncAll();
    }
  });

  syncAll();
})();
</script>
<?php admin_footer(); ?>
