<?php
/** Admin shared library: auth, CSRF, uploads, layout. Admin UI is Arabic (RTL). */
require_once __DIR__ . '/../config.php';

/* ----------------------------------------------------- Auth */

function is_logged_in() {
    return !empty($_SESSION['admin_logged_in']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

function try_login($user, $pass) {
    $u = setting('admin_user', 'admin');
    $hash = setting('admin_pass', '');
    if (hash_equals($u, $user) && $hash !== '' && password_verify($pass, $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        return true;
    }
    return false;
}

/* --------------------------------------- Login rate limit (per IP, in DB) */

function client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Seconds the caller still has to wait, 0 if allowed. 5 fails => 60s lock. */
function login_wait_seconds() {
    $st = db()->prepare("SELECT fails, last_at FROM login_attempts WHERE ip = ?");
    $st->execute([client_ip()]);
    $row = $st->fetch();
    if (!$row || (int)$row['fails'] < 5) { return 0; }
    $wait = 60 - (time() - (int)$row['last_at']);
    if ($wait <= 0) {
        db()->prepare("UPDATE login_attempts SET fails = 0 WHERE ip = ?")->execute([client_ip()]);
        return 0;
    }
    return $wait;
}

function login_record_fail() {
    db()->prepare("INSERT INTO login_attempts (ip, fails, last_at) VALUES (?, 1, ?)
        ON CONFLICT(ip) DO UPDATE SET fails = fails + 1, last_at = excluded.last_at")
        ->execute([client_ip(), time()]);
}

function login_clear_fails() {
    db()->prepare("DELETE FROM login_attempts WHERE ip = ?")->execute([client_ip()]);
}

/* ----------------------------------------------------- CSRF */

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST['csrf']) || !hash_equals(csrf_token(), $_POST['csrf'])) {
            http_response_code(403);
            die('طلب غير صالح. يرجى تحديث الصفحة والمحاولة مرة أخرى.');
        }
    }
}

/* ----------------------------------------------------- Reorder (drag & drop) */

/** Handles action=reorder posts from the drag-sort tables. Call inside the POST block. */
function handle_reorder_action($table) {
    if (($_POST['action'] ?? '') !== 'reorder') { return; }
    $allowed = ['categories', 'banners', 'trust_items', 'faqs', 'cars', 'seo_pages'];
    if (!in_array($table, $allowed, true)) { http_response_code(400); exit; }
    $ids = array_values(array_filter(array_map('intval', explode(',', $_POST['order'] ?? ''))));
    $st = db()->prepare("UPDATE $table SET sort = ? WHERE id = ?");
    foreach ($ids as $i => $rid) { $st->execute([$i + 1, $rid]); }
    header('Content-Type: application/json');
    echo '{"ok":true}';
    exit;
}

/* ----------------------------------------------------- Flash */

function flash_set($msg, $type = 'ok') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function flash_show() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash flash-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

/* ----------------------------------------------------- Upload */

/**
 * Handle uploaded images from a file input (single or multiple).
 * Every image is automatically re-encoded (WebP if available, else JPEG)
 * and downscaled to max 1600px — a 6MB phone photo becomes ~100-200KB.
 * Returns array of stored relative paths like "uploads/cars/abc123.webp".
 */
function handle_image_uploads($field, $subdir = 'cars', $maxDim = 1600) {
    $stored = [];
    if (empty($_FILES[$field])) { return $stored; }

    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }

    $files = $_FILES[$field];
    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
    $errs  = is_array($files['error']) ? $files['error'] : [$files['error']];

    foreach ($names as $i => $origName) {
        if (!isset($tmps[$i]) || $errs[$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmps[$i])) { continue; }
        $tmp = $tmps[$i];

        $info = @getimagesize($tmp);
        if ($info === false) { continue; }
        $mime = $info['mime'];
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($extMap[$mime])) { continue; }

        $base = date('Ymd') . '-' . bin2hex(random_bytes(6));
        $saved = false;
        $fname = '';

        // Animated GIFs are kept as-is; everything else is re-encoded + compressed
        if ($mime !== 'image/gif' && function_exists('imagecreatetruecolor')) {
            $useWebp = function_exists('imagewebp');
            $fname = $base . '.' . ($useWebp ? 'webp' : 'jpg');
            $saved = convert_image($tmp, $dir . '/' . $fname, $mime, $maxDim, $useWebp);
        }
        if (!$saved) { // fallback: store original untouched
            $fname = $base . '.' . $extMap[$mime];
            $saved = move_uploaded_file($tmp, $dir . '/' . $fname);
        }
        if ($saved) {
            @chmod($dir . '/' . $fname, 0664);
            $stored[] = 'uploads/' . $subdir . '/' . $fname;
        }
    }
    return $stored;
}

/** Re-encode any image to compressed WebP/JPEG, downscaled to $maxDim. */
function convert_image($src, $dest, $mime, $maxDim, $useWebp) {
    try {
        switch ($mime) {
            case 'image/jpeg': $im = @imagecreatefromjpeg($src); break;
            case 'image/png':  $im = @imagecreatefrompng($src); break;
            case 'image/webp': $im = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false; break;
            default: return false;
        }
        if (!$im) { return false; }
        $w = imagesx($im); $h = imagesy($im);
        $scale = min(1, $maxDim / max($w, $h));
        $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        if ($useWebp) {
            imagealphablending($out, false);
            imagesavealpha($out, true);
        } else {
            // JPEG has no alpha: flatten onto white
            $white = imagecolorallocate($out, 255, 255, 255);
            imagefilledrectangle($out, 0, 0, $nw, $nh, $white);
        }
        imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $ok = $useWebp ? imagewebp($out, $dest, 82) : imagejpeg($out, $dest, 84);
        imagedestroy($im); imagedestroy($out);
        return $ok;
    } catch (Throwable $e) {
        return false;
    }
}

function delete_image_file($relPath) {
    $relPath = str_replace(['..', '\\'], '', (string)$relPath);
    if (strpos($relPath, 'uploads/') !== 0) { return; }
    $full = ROOT_DIR . '/' . $relPath;
    if (is_file($full)) { @unlink($full); }
}

/* ----------------------------------------------------- Layout */

function admin_header($title, $active = '') {
    $items = [
        'cars'       => ['cars.php', 'السيارات'],
        'banners'    => ['banners.php', 'العروض'],
        'faq'        => ['faq.php', 'الأسئلة الشائعة'],
        'trust'      => ['trust.php', 'لماذا نحن'],
        'seo'        => ['seo.php', 'صفحات SEO'],
        'categories' => ['categories.php', 'الفئات'],
        'settings'   => ['settings.php', 'الإعدادات'],
    ];
    ?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?php echo e($title); ?> — لوحة التحكم</title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=3">
</head>
<body>
<header class="adm-header">
  <div class="adm-header-inner">
    <a class="adm-logo" href="cars.php">Z<span>OO</span>M <small>لوحة التحكم</small></a>
    <button class="adm-nav-toggle" id="admNavToggle" aria-label="القائمة">☰</button>
    <nav class="adm-nav" id="admNav">
      <?php foreach ($items as $key => $it): ?>
      <a href="<?php echo $it[0]; ?>" class="<?php echo $active === $key ? 'active' : ''; ?>"><?php echo $it[1]; ?></a>
      <?php endforeach; ?>
      <a href="../index.php" target="_blank" class="adm-view-site">عرض الموقع ↗</a>
      <a href="logout.php" class="adm-logout">تسجيل الخروج</a>
    </nav>
  </div>
</header>
<main class="adm-main">
<?php flash_show();
}

function admin_footer() {
    ?>
</main>
<!-- Crop modal (used by any image file input) -->
<div class="crop-overlay" id="cropOverlay">
  <div class="crop-modal">
    <div class="crop-head">
      <strong>قصّ الصورة</strong>
      <span class="hint">اسحب لتحديد الجزء المطلوب — عجلة الفأرة للتكبير</span>
    </div>
    <div class="crop-body"><div class="crop-stage"><img id="cropImage" alt=""></div></div>
    <div class="crop-actions">
      <button type="button" class="btn btn-gold" id="cropApply">✓ قصّ واستخدام</button>
      <button type="button" class="btn btn-ghost" id="cropSkip">استخدام بدون قصّ</button>
      <button type="button" class="btn btn-danger" id="cropCancel">إلغاء</button>
      <span class="crop-progress" id="cropProgress"></span>
    </div>
  </div>
</div>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
(function () {
  var t = document.getElementById('admNavToggle');
  var n = document.getElementById('admNav');
  t && t.addEventListener('click', function () { n.classList.toggle('open'); });
  // Confirm deletes
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (!confirm(el.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });

  /* ---------- Image crop editor ----------
     Any <input type=file> accepting images opens a crop dialog per selected
     image. data-crop-ratio="1" forces square (trust badges), "0.75" portrait
     (cars) etc.; without the attribute cropping is free-form.
     data-crop-out="256" limits output size. The cropped result replaces the
     file in the input, so the form submits the edited image. */
  if (!window.Cropper) return;
  var overlay = document.getElementById('cropOverlay');
  var imgEl = document.getElementById('cropImage');
  var progressEl = document.getElementById('cropProgress');
  var btnApply = document.getElementById('cropApply');
  var btnSkip = document.getElementById('cropSkip');
  var btnCancel = document.getElementById('cropCancel');
  var cropper = null, queue = [], results = [], curInput = null, curIdx = 0, internal = false, curUrl = null;

  function cleanup() {
    if (cropper) { cropper.destroy(); cropper = null; }
    if (curUrl) { URL.revokeObjectURL(curUrl); curUrl = null; }
  }
  function closeModal() { cleanup(); overlay.classList.remove('open'); }

  function finish() {
    closeModal();
    var dt = new DataTransfer();
    results.forEach(function (f) { dt.items.add(f); });
    internal = true;
    curInput.files = dt.files;
    curInput.dispatchEvent(new Event('change', { bubbles: true }));
    internal = false;
    queue = []; results = []; curInput = null;
  }

  function showNext() {
    cleanup();
    if (curIdx >= queue.length) { finish(); return; }
    var file = queue[curIdx];
    if (!/^image\//.test(file.type) || file.type === 'image/gif') { // gif: keep as-is
      results.push(file); curIdx++; showNext(); return;
    }
    progressEl.textContent = queue.length > 1 ? ('صورة ' + (curIdx + 1) + ' من ' + queue.length) : '';
    curUrl = URL.createObjectURL(file);
    imgEl.src = curUrl;
    overlay.classList.add('open');
    var ratioAttr = curInput.getAttribute('data-crop-ratio');
    cropper = new Cropper(imgEl, {
      viewMode: 1,
      aspectRatio: ratioAttr ? parseFloat(ratioAttr) : NaN,
      autoCropArea: 1,
      background: false,
      responsive: true
    });
  }

  btnApply.addEventListener('click', function () {
    if (!cropper) return;
    var out = parseInt(curInput.getAttribute('data-crop-out') || '1600', 10);
    var canvas = cropper.getCroppedCanvas({ maxWidth: out, maxHeight: out * 2, imageSmoothingQuality: 'high' });
    var name = queue[curIdx].name.replace(/\.[^.]+$/, '') + '.jpg';
    canvas.toBlob(function (blob) {
      results.push(new File([blob], name, { type: 'image/jpeg' }));
      curIdx++; showNext();
    }, 'image/jpeg', 0.92);
  });
  btnSkip.addEventListener('click', function () {
    results.push(queue[curIdx]);
    curIdx++; showNext();
  });
  btnCancel.addEventListener('click', function () {
    closeModal();
    internal = true; curInput.value = '';
    curInput.dispatchEvent(new Event('change', { bubbles: true }));
    internal = false;
    queue = []; results = []; curInput = null;
  });

  document.querySelectorAll('input[type="file"]').forEach(function (input) {
    if (!/image/.test(input.getAttribute('accept') || '')) return;
    input.addEventListener('change', function () {
      if (internal || !input.files || !input.files.length) return;
      curInput = input;
      queue = Array.prototype.slice.call(input.files);
      results = []; curIdx = 0;
      showNext();
    });
  });
})();

/* ---------- Drag & drop reordering (tables with data-sortable) ----------
   Hold the ⠿ handle, drag the row up/down, release — the new order is
   saved automatically. Works with mouse and touch (pointer events). */
(function () {
  document.querySelectorAll('table[data-sortable]').forEach(function (table) {
    var tbody = table.tBodies[0];
    if (!tbody) return;

    function renumber() {
      Array.prototype.forEach.call(tbody.rows, function (r, i) {
        var s = r.querySelector('.sort-num');
        if (s) s.textContent = i + 1;
      });
    }
    function save() {
      var ids = Array.prototype.map.call(tbody.rows, function (r) {
        return r.getAttribute('data-id');
      }).filter(Boolean);
      var csrfEl = document.querySelector('input[name="csrf"]');
      if (!ids.length || !csrfEl) return;
      var fd = new FormData();
      fd.append('action', 'reorder');
      fd.append('order', ids.join(','));
      fd.append('csrf', csrfEl.value);
      fetch(location.pathname, { method: 'POST', body: fd });
      renumber();
    }

    tbody.querySelectorAll('.drag-handle').forEach(function (h) {
      h.addEventListener('pointerdown', function (e) {
        e.preventDefault();
        var row = h.closest('tr');
        if (!row) return;
        row.classList.add('dragging');
        document.body.classList.add('drag-active');

        function move(ev) {
          ev.preventDefault();
          var rows = Array.prototype.filter.call(tbody.rows, function (r) { return r !== row; });
          for (var i = 0; i < rows.length; i++) {
            var rect = rows[i].getBoundingClientRect();
            if (ev.clientY > rect.top && ev.clientY < rect.bottom) {
              if (ev.clientY < rect.top + rect.height / 2) {
                if (rows[i].previousElementSibling !== row) tbody.insertBefore(row, rows[i]);
              } else {
                if (rows[i].nextElementSibling !== row) tbody.insertBefore(row, rows[i].nextSibling);
              }
              break;
            }
          }
        }
        function up() {
          document.removeEventListener('pointermove', move);
          document.removeEventListener('pointerup', up);
          document.removeEventListener('pointercancel', up);
          document.body.classList.remove('drag-active');
          row.classList.remove('dragging');
          save();
        }
        document.addEventListener('pointermove', move, { passive: false });
        document.addEventListener('pointerup', up);
        document.addEventListener('pointercancel', up);
      });
    });
  });
})();
</script>
</body>
</html><?php
}
