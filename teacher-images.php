<?php
require_once 'config.php';
if (!isTeacherLoggedIn()) { header('Location: teacher-login.php'); exit; }

$imgDir = __DIR__ . '/assets/images/';
if (!is_dir($imgDir)) mkdir($imgDir, 0755, true);

$msg = ''; $err = '';

// ── DELETE ────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $name    = basename($_GET['delete']);
    $target  = $imgDir . $name;
    if ($name && file_exists($target) && preg_match('/\.(jpg|jpeg|png|gif|svg|webp)$/i', $name)) {
        unlink($target);
        header('Location: teacher-images.php?ok=deleted&name=' . urlencode($name)); exit;
    }
    $err = 'File tidak ditemukan atau tidak dapat dihapus.';
}

// ── UPLOAD ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['gambar'])) {
    $file      = $_FILES['gambar'];
    $allowed   = ['image/jpeg','image/jpg','image/png','image/gif','image/webp','image/svg+xml'];
    $maxBytes  = 5 * 1024 * 1024; // 5 MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errCodes = [
            UPLOAD_ERR_INI_SIZE   => 'File melebihi batas upload di php.ini.',
            UPLOAD_ERR_FORM_SIZE  => 'File melebihi MAX_FILE_SIZE di form.',
            UPLOAD_ERR_PARTIAL    => 'File hanya ter-upload sebagian.',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara tidak ditemukan.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis ke disk.',
        ];
        $err = $errCodes[$file['error']] ?? 'Upload error: ' . $file['error'];
    } elseif (!in_array($file['type'], $allowed)) {
        $err = 'Tipe file tidak diizinkan. Gunakan: JPG, PNG, GIF, WEBP, SVG.';
    } elseif ($file['size'] > $maxBytes) {
        $err = 'File terlalu besar. Maksimal 5 MB.';
    } else {
        // Sanitasi nama file
        $origName  = pathinfo($file['name'], PATHINFO_FILENAME);
        $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $safeName  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $origName) . '.' . $ext;
        $dest      = $imgDir . $safeName;

        if (file_exists($dest)) {
            $err = "File '$safeName' sudah ada. Hapus dulu atau ganti nama file.";
        } elseif (move_uploaded_file($file['tmp_name'], $dest)) {
            header('Location: teacher-images.php?ok=uploaded&name=' . urlencode($safeName)); exit;
        } else {
            $err = 'Gagal memindahkan file. Cek permission folder assets/images/ (harus writable).';
        }
    }
}

// Pesan dari redirect
if (isset($_GET['ok'])) {
    $name = htmlspecialchars($_GET['name'] ?? '');
    if ($_GET['ok'] === 'uploaded') $msg = "✅ Gambar '$name' berhasil diupload.";
    if ($_GET['ok'] === 'deleted')  $msg = "✅ Gambar '$name' berhasil dihapus.";
}

// Baca semua gambar
$images = [];
if (is_dir($imgDir)) {
    foreach (scandir($imgDir) as $f) {
        if (preg_match('/\.(jpg|jpeg|png|gif|svg|webp)$/i', $f)) {
            $fp = $imgDir . $f;
            $images[] = [
                'name'     => $f,
                'url'      => 'assets/images/' . $f,
                'size'     => filesize($fp),
                'modified' => filemtime($fp),
            ];
        }
    }
}
usort($images, fn($a,$b) => $b['modified'] - $a['modified']); // terbaru dulu

$totalSize = array_sum(array_column($images, 'size'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Gambar</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#f0f2f5;color:#333}
.topbar{background:#1a73e8;color:#fff;padding:0 24px;height:52px;display:flex;align-items:center;gap:16px}
.topbar h1{font-size:20px;flex:1}
.topbar a{color:#fff;text-decoration:none;font-size:13px;padding:6px 12px;border-radius:4px}
.topbar a:hover,.topbar a.on{background:rgba(255,255,255,.2)}
.topbar a.logout{background:#d93025}
.wrap{max-width:1200px;margin:24px auto;padding:0 20px}
.card{background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.12);padding:24px;margin-bottom:20px}
h2{font-size:18px;margin-bottom:16px;color:#1a73e8}
.alert{padding:12px 16px;border-radius:5px;margin-bottom:16px;font-size:13px}
.alert-ok{background:#e6f4ea;color:#137333;border:1px solid #b7dfc1}
.alert-err{background:#fce8e6;color:#c5221f;border:1px solid #f5c6c4}
.btn{display:inline-block;padding:7px 14px;border-radius:5px;font-size:13px;cursor:pointer;border:none;text-decoration:none;font-weight:500}
.btn:hover{opacity:.88}
.blue{background:#1a73e8;color:#fff}
.green{background:#188038;color:#fff}
.red{background:#d93025;color:#fff}
.gray{background:#5f6368;color:#fff}
.sm{padding:4px 10px;font-size:12px}
/* Upload box */
.upload-zone{border:2px dashed #dadce0;border-radius:8px;padding:32px;text-align:center;transition:border-color .2s,background .2s;cursor:pointer}
.upload-zone:hover,.upload-zone.drag{border-color:#1a73e8;background:#e8f0fe}
.upload-zone input[type=file]{display:none}
.upload-icon{font-size:48px;margin-bottom:12px}
.upload-zone p{color:#5f6368;font-size:14px;margin-bottom:8px}
.upload-zone small{color:#9aa0a6;font-size:12px}
.upload-btn{background:#1a73e8;color:#fff;border:none;padding:10px 24px;border-radius:5px;font-size:14px;cursor:pointer;font-weight:500;margin-top:12px}
.upload-btn:hover{background:#1557b0}
.filename-preview{font-size:13px;color:#1a73e8;margin-top:8px;font-weight:500}
/* Stats */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:20px}
.stat{background:#f8f9fa;border-radius:8px;padding:16px;text-align:center;border:1px solid #e0e0e0}
.stat-n{font-size:28px;font-weight:700;color:#1a73e8}
.stat-l{font-size:12px;color:#5f6368;margin-top:4px}
/* Image grid */
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}
.img-card{background:#fff;border-radius:8px;border:1px solid #e0e0e0;overflow:hidden;transition:box-shadow .2s}
.img-card:hover{box-shadow:0 4px 12px rgba(0,0,0,.12)}
.img-thumb{width:100%;height:160px;object-fit:cover;background:#f8f9fa;border-bottom:1px solid #eee;display:block}
.img-thumb-svg{width:100%;height:160px;display:flex;align-items:center;justify-content:center;background:#f8f9fa;border-bottom:1px solid #eee;font-size:48px}
.img-body{padding:12px}
.img-name{font-weight:700;font-size:13px;color:#333;margin-bottom:4px;word-break:break-all}
.img-meta{font-size:11px;color:#9aa0a6;margin-bottom:8px}
.img-url{background:#f1f3f4;border:1px solid #e0e0e0;border-radius:4px;padding:6px 8px;font-family:monospace;font-size:11px;color:#333;cursor:pointer;word-break:break-all;transition:background .15s}
.img-url:hover{background:#e8f0fe;color:#1a73e8}
.copy-hint{font-size:10px;color:#9aa0a6;margin-top:3px}
.img-actions{margin-top:10px;display:flex;gap:6px}
.copied{background:#e6f4ea !important;color:#137333 !important}
</style>
</head>
<body>

<div class="topbar">
  <h1>Kelola Gambar</h1>
  <a href="teacher-dashboard.php">Dashboard</a>
  <a href="teacher-questions.php">Soal</a>
  <a href="teacher-sessions.php">Sesi</a>
  <a href="teacher-images.php" class="on">Gambar</a>
  <a href="teacher-login.php?logout=1" class="logout">Logout</a>
</div>

<div class="wrap">

<?php if ($msg): ?><div class="alert alert-ok"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-err">❌ <?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Upload -->
<div class="card">
  <h2>Upload Gambar Baru</h2>
  <form method="POST" enctype="multipart/form-data" id="uploadForm">
    <div class="upload-zone" id="dropZone" onclick="document.getElementById('fileInput').click()">
      <div class="upload-icon">🖼️</div>
      <p><strong>Klik untuk memilih gambar</strong> atau drag &amp; drop ke sini</p>
      <small>Format: JPG, PNG, GIF, WEBP, SVG &nbsp;|&nbsp; Maksimal 5 MB</small>
      <input type="file" name="gambar" id="fileInput" accept="image/*" onchange="previewFile(this)">
      <div class="filename-preview" id="fnPreview"></div>
      <br>
      <button type="submit" class="upload-btn" id="submitBtn">⬆️ Upload Sekarang</button>
    </div>
  </form>
</div>

<!-- Statistik -->
<div class="card" style="padding:20px">
  <div class="stats">
    <div class="stat">
      <div class="stat-n"><?= count($images) ?></div>
      <div class="stat-l">Total Gambar</div>
    </div>
    <div class="stat">
      <div class="stat-n"><?= $totalSize > 0 ? round($totalSize/1024/1024,2) : 0 ?></div>
      <div class="stat-l">Total Ukuran (MB)</div>
    </div>
    <div class="stat">
      <div class="stat-n"><?= is_writable($imgDir) ? '✅' : '❌' ?></div>
      <div class="stat-l">Folder Writable</div>
    </div>
  </div>
</div>

<!-- Daftar Gambar -->
<div class="card">
  <h2>Daftar Gambar (<?= count($images) ?>)</h2>

  <?php if (empty($images)): ?>
    <div style="text-align:center;padding:48px;color:#9aa0a6">
      <div style="font-size:64px;margin-bottom:16px">📭</div>
      <p>Belum ada gambar. Upload gambar baru di atas.</p>
    </div>
  <?php else: ?>
  <div class="grid">
    <?php foreach ($images as $img): ?>
    <div class="img-card">
      <?php if (preg_match('/\.svg$/i', $img['name'])): ?>
        <div class="img-thumb-svg">🖼️</div>
      <?php else: ?>
        <img src="<?= htmlspecialchars($img['url']) ?>" alt="<?= htmlspecialchars($img['name']) ?>"
             class="img-thumb"
             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1 1%22%3E%3C/svg%3E'; this.style.objectFit='contain'">
      <?php endif; ?>
      <div class="img-body">
        <div class="img-name">📷 <?= htmlspecialchars($img['name']) ?></div>
        <div class="img-meta">
          <?= round($img['size']/1024, 1) ?> KB &nbsp;·&nbsp;
          <?= date('d/m/Y H:i', $img['modified']) ?>
        </div>
        <div class="img-url" onclick="copyUrl(this)"><?= htmlspecialchars($img['url']) ?></div>
        <div class="copy-hint">💡 Klik URL di atas untuk copy</div>
        <div class="img-actions">
          <a href="<?= htmlspecialchars($img['url']) ?>" target="_blank" class="btn blue sm">👁 Lihat</a>
          <a href="teacher-images.php?delete=<?= urlencode($img['name']) ?>"
             class="btn red sm"
             onclick="return confirm('Hapus gambar: <?= addslashes($img['name']) ?>?')">🗑 Hapus</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

</div><!-- /wrap -->

<script>
// Copy URL ke clipboard
function copyUrl(el) {
    const url = el.textContent.trim();
    navigator.clipboard.writeText(url).then(() => {
        el.classList.add('copied');
        el.textContent = '✅ ' + url;
        setTimeout(() => {
            el.classList.remove('copied');
            el.textContent = url;
        }, 1500);
    }).catch(() => {
        // Fallback
        const ta = document.createElement('textarea');
        ta.value = url; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select(); document.execCommand('copy');
        document.body.removeChild(ta);
        el.classList.add('copied');
        setTimeout(() => el.classList.remove('copied'), 1000);
    });
}

// Preview nama file saat dipilih
function previewFile(input) {
    const name = input.files[0] ? input.files[0].name : '';
    document.getElementById('fnPreview').textContent = name ? '📎 ' + name : '';
}

// Drag & drop
const zone = document.getElementById('dropZone');
const fi   = document.getElementById('fileInput');

zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag'); });
zone.addEventListener('dragleave', () => zone.classList.remove('drag'));
zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('drag');
    if (e.dataTransfer.files.length) {
        fi.files = e.dataTransfer.files;
        previewFile(fi);
    }
});
</script>
</body>
</html>