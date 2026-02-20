<?php
require_once 'config.php';
if (!isTeacherLoggedIn()) { header('Location: teacher-login.php'); exit; }

$questions = loadJSON('questions.json');
$stats     = loadJSON('question_stats.json');

// Gambar yang tersedia di server
$availableImages = [];
$imgDir = __DIR__ . '/assets/images/';
if (is_dir($imgDir)) {
    foreach (scandir($imgDir) as $f) {
        if (preg_match('/\.(jpg|jpeg|png|gif|svg|webp)$/i', $f)) {
            $availableImages[] = $f;
        }
    }
}

$msg = ''; $err = '';

// ── DELETE ──────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $delId     = $_GET['delete'];
    $questions = array_values(array_filter($questions, fn($q) => $q['id'] !== $delId));
    unset($stats[$delId]);
    saveJSON('questions.json', $questions);
    saveJSON('question_stats.json', $stats);
    header('Location: teacher-questions.php?ok=deleted'); exit;
}

// ── SAVE (CREATE / EDIT) ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isEdit      = ($_POST['is_edit'] ?? '0') === '1';
    $id          = trim($_POST['id'] ?? '');
    $filesArr    = json_decode(trim($_POST['files_json']   ?? '[]'), true);
    $imagesArr   = json_decode(trim($_POST['images_json']  ?? '[]'), true);
    $gradingArr  = json_decode(trim($_POST['grading_json'] ?? '{}'), true);

    if (!$id)                   $err = 'ID soal wajib diisi.';
    elseif ($filesArr  === null) $err = 'JSON Files tidak valid.';
    elseif ($gradingArr === null) $err = 'JSON Grading tidak valid.';
    else {
        $data = [
            'id'               => $id,
            'judul'            => trim($_POST['judul']    ?? ''),
            'deskripsi'        => trim($_POST['deskripsi'] ?? ''),
            'tipe'             => $_POST['tipe'] ?? 'basic_html',
            'files'            => $filesArr  ?: [],
            'images'           => $imagesArr ?: [],
            'grading_criteria' => $gradingArr ?: [],
        ];
        if ($isEdit) {
            $found = false;
            foreach ($questions as $i => $q) {
                if ($q['id'] === $id) { $questions[$i] = $data; $found = true; break; }
            }
            if ($found) { saveJSON('questions.json', $questions); header('Location: teacher-questions.php?ok=edited'); exit; }
            else $err = 'Soal tidak ditemukan.';
        } else {
            foreach ($questions as $q) { if ($q['id'] === $id) { $err = "ID '$id' sudah digunakan."; break; } }
            if (!$err) {
                $questions[] = $data; $stats[$id] = 0;
                saveJSON('questions.json', $questions); saveJSON('question_stats.json', $stats);
                header('Location: teacher-questions.php?ok=created'); exit;
            }
        }
    }
}

// Pesan dari redirect
$okMap = ['created'=>'Soal berhasil ditambahkan!','edited'=>'Soal berhasil diperbarui!','deleted'=>'Soal berhasil dihapus!'];
if (isset($_GET['ok'])) $msg = $okMap[$_GET['ok']] ?? '';

// Mode tampilan
$mode = 'list';
$activeQ = null;
if (isset($_GET['edit'])) {
    foreach ($questions as $q) { if ($q['id'] === $_GET['edit']) { $activeQ = $q; $mode = 'form'; break; } }
} elseif (isset($_GET['new'])) {
    $mode = 'form';
} elseif (isset($_GET['detail'])) {
    foreach ($questions as $q) { if ($q['id'] === $_GET['detail']) { $activeQ = $q; $mode = 'detail'; break; } }
}
$isEdit = ($mode === 'form' && $activeQ !== null);

// Template JSON default untuk form baru
$defaultFiles   = json_encode([['name'=>'index.html','template'=>"<!DOCTYPE html>\n<html>\n<head>\n  <title>Judul</title>\n</head>\n<body>\n  <!-- tulis kode di sini -->\n</body>\n</html>"]], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
$defaultGrading = json_encode(['has_h1'=>['type'=>'exists','points'=>20],'has_img'=>['type'=>'count','points'=>20,'min'=>1],'valid_html'=>['type'=>'exists','points'=>60]], JSON_PRETTY_PRINT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Soal</title>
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
h3{font-size:15px;margin-bottom:10px;color:#444}
table{width:100%;border-collapse:collapse}
th{background:#f1f3f4;font-size:12px;text-transform:uppercase;color:#5f6368;padding:10px 12px;text-align:left;border-bottom:2px solid #e0e0e0}
td{padding:11px 12px;border-bottom:1px solid #f0f0f0;font-size:13px;vertical-align:middle}
tr:hover td{background:#fafafa}
.btn{display:inline-block;padding:7px 14px;border-radius:5px;font-size:13px;cursor:pointer;border:none;text-decoration:none;font-weight:500}
.btn:hover{opacity:.88}
.blue{background:#1a73e8;color:#fff}
.green{background:#188038;color:#fff}
.orange{background:#e37400;color:#fff}
.red{background:#d93025;color:#fff}
.gray{background:#5f6368;color:#fff}
.sm{padding:4px 10px;font-size:12px}
.badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700}
.b-blue{background:#e8f0fe;color:#1a73e8}
.b-gray{background:#f1f3f4;color:#5f6368}
.b-green{background:#e6f4ea;color:#188038}
.alert{padding:12px 16px;border-radius:5px;margin-bottom:16px;font-size:13px}
.alert-ok{background:#e6f4ea;color:#137333;border:1px solid #b7dfc1}
.alert-err{background:#fce8e6;color:#c5221f;border:1px solid #f5c6c4}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.fg{margin-bottom:14px}
label{display:block;font-size:12px;font-weight:700;color:#5f6368;margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px}
input[type=text],select,textarea{width:100%;padding:9px 11px;border:1px solid #dadce0;border-radius:5px;font-size:13px;font-family:inherit}
input[readonly]{background:#f8f9fa;color:#888}
textarea{font-family:'Courier New',monospace;font-size:12px;resize:vertical}
.hint{font-size:11px;color:#80868b;margin-top:4px}
.chip{display:inline-block;background:#e8f0fe;color:#1a73e8;padding:2px 8px;border-radius:12px;font-size:11px;font-family:monospace;margin:2px}
.detail-box{background:#f8f9fa;border:1px solid #e0e0e0;border-radius:6px;padding:16px;margin-bottom:12px}
.detail-box h4{font-size:13px;color:#1a73e8;margin-bottom:8px;border-bottom:1px solid #e0e0e0;padding-bottom:6px}
pre{white-space:pre-wrap;word-break:break-all;font-size:11px;color:#333;max-height:180px;overflow-y:auto;background:#fff;padding:8px;border-radius:4px;border:1px solid #e0e0e0;margin-top:6px}
.meta-table{width:100%;font-size:13px;border-collapse:collapse}
.meta-table td{padding:6px 10px;border-bottom:1px solid #f0f0f0}
.meta-table td:first-child{font-weight:700;color:#5f6368;width:130px}
.toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
</style>
</head>
<body>

<div class="topbar">
  <h1>Kelola Soal</h1>
  <a href="teacher-dashboard.php">Dashboard</a>
  <a href="teacher-questions.php" class="on">Soal</a>
  <a href="teacher-sessions.php">Sesi</a>
  <a href="teacher-images.php">Gambar</a>
  <a href="teacher-login.php?logout=1" class="logout">Logout</a>
</div>

<div class="wrap">

<?php if ($msg): ?><div class="alert alert-ok">✅ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-err">❌ <?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if ($mode === 'detail' && $activeQ): ?>
<!-- ═══ DETAIL ═══════════════════════════════════════════════ -->
<div class="card">
  <div class="toolbar">
    <h2>Detail Soal</h2>
    <div style="display:flex;gap:8px">
      <a href="teacher-questions.php?edit=<?= urlencode($activeQ['id']) ?>" class="btn orange sm">Edit</a>
      <a href="teacher-questions.php" class="btn gray sm">← Kembali</a>
    </div>
  </div>

  <div class="detail-box">
    <h4>ℹ️ Informasi Umum</h4>
    <table class="meta-table">
      <tr><td>ID</td><td><span class="badge b-blue"><?= htmlspecialchars($activeQ['id']) ?></span></td></tr>
      <tr><td>Judul</td><td><?= htmlspecialchars($activeQ['judul']) ?></td></tr>
      <tr><td>Tipe</td><td><span class="badge b-gray"><?= htmlspecialchars($activeQ['tipe']) ?></span></td></tr>
      <tr><td>Dipilih</td><td><?= $stats[$activeQ['id']] ?? 0 ?>×</td></tr>
      <tr><td>Deskripsi</td><td style="white-space:pre-wrap"><?= htmlspecialchars($activeQ['deskripsi']) ?></td></tr>
    </table>
  </div>

  <div class="detail-box">
    <h4>📄 Files (<?= count($activeQ['files']) ?>)</h4>
    <?php foreach ($activeQ['files'] as $f): ?>
      <div style="margin-bottom:10px">
        <strong style="font-size:13px">📄 <?= htmlspecialchars($f['name']) ?></strong>
        <pre><?= htmlspecialchars($f['template']) ?></pre>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="detail-box">
    <h4>🖼️ Gambar Tersedia (<?= count($activeQ['images'] ?? []) ?>)</h4>
    <?php if (empty($activeQ['images'])): ?>
      <em style="color:#888;font-size:13px">Tidak ada gambar untuk soal ini.</em>
    <?php else: ?>
      <?php foreach ($activeQ['images'] as $img): ?>
        <span class="chip">🖼 <?= htmlspecialchars($img['name']) ?> — <?= htmlspecialchars($img['url']) ?></span>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="detail-box">
    <h4>🎯 Grading Criteria (<?= count($activeQ['grading_criteria']) ?> kriteria)</h4>
    <table style="width:100%;border-collapse:collapse;font-size:12px">
      <thead>
        <tr style="background:#f1f3f4">
          <th style="padding:8px;text-align:left;border-bottom:2px solid #e0e0e0">Key</th>
          <th style="padding:8px;text-align:left;border-bottom:2px solid #e0e0e0">Mode</th>
          <th style="padding:8px;text-align:center;border-bottom:2px solid #e0e0e0">Poin</th>
          <th style="padding:8px;text-align:center;border-bottom:2px solid #e0e0e0">Min</th>
          <th style="padding:8px;text-align:center;border-bottom:2px solid #e0e0e0">Max</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($activeQ['grading_criteria'] as $key => $cfg): ?>
        <?php
        if (is_array($cfg)) {
            $cType = $cfg['type'] ?? 'exists'; $cPts = $cfg['points'] ?? 0;
            $cMin  = $cfg['min'] ?? '—';       $cMax = $cfg['max']    ?? '—';
        } else { $cType='exists'; $cPts=$cfg; $cMin=$cMax='—'; }
        ?>
        <tr>
          <td style="padding:7px 8px;border-bottom:1px solid #f0f0f0"><code><?= htmlspecialchars($key) ?></code></td>
          <td style="padding:7px 8px;border-bottom:1px solid #f0f0f0"><span class="badge <?= $cType==='count'?'b-green':'b-gray' ?>"><?= $cType ?></span></td>
          <td style="padding:7px 8px;border-bottom:1px solid #f0f0f0;text-align:center"><strong><?= $cPts ?></strong></td>
          <td style="padding:7px 8px;border-bottom:1px solid #f0f0f0;text-align:center"><?= $cMin ?></td>
          <td style="padding:7px 8px;border-bottom:1px solid #f0f0f0;text-align:center"><?= $cMax ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($mode === 'form'): ?>
<!-- ═══ FORM TAMBAH / EDIT ════════════════════════════════════ -->
<div class="card">
  <div class="toolbar">
    <h2><?= $isEdit ? 'Edit Soal' : 'Tambah Soal Baru' ?></h2>
    <a href="teacher-questions.php" class="btn gray sm">✕ Batal</a>
  </div>

  <form method="POST">
    <input type="hidden" name="is_edit" value="<?= $isEdit ? '1' : '0' ?>">

    <div class="form-row">
      <div class="fg">
        <label>ID Soal *</label>
        <input type="text" name="id" required
               value="<?= htmlspecialchars($activeQ['id'] ?? '') ?>"
               <?= $isEdit ? 'readonly' : 'placeholder="contoh: q6"' ?>>
        <?php if (!$isEdit): ?><div class="hint">Unik, tanpa spasi. Contoh: q6, q_form_lanjut</div><?php endif; ?>
      </div>
      <div class="fg">
        <label>Tipe Soal *</label>
        <select name="tipe">
          <?php foreach (['basic_html'=>'Basic HTML','form'=>'Form','table'=>'Table','css_internal'=>'CSS Internal','multi_page'=>'Multi Page','list_link'=>'List & Link'] as $val=>$lbl): ?>
            <option value="<?= $val ?>" <?= ($activeQ['tipe'] ?? '') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="fg">
      <label>Judul Soal *</label>
      <input type="text" name="judul" required
             value="<?= htmlspecialchars($activeQ['judul'] ?? '') ?>"
             placeholder="Membuat Halaman Profil Sederhana">
    </div>

    <div class="fg">
      <label>Deskripsi *</label>
      <textarea name="deskripsi" required rows="4"
                placeholder="Jelaskan apa yang harus dibuat siswa..."><?= htmlspecialchars($activeQ['deskripsi'] ?? '') ?></textarea>
    </div>

    <div class="fg">
      <label>Files (JSON Array) *</label>
      <textarea name="files_json" required rows="8"><?= htmlspecialchars(
          json_encode($activeQ['files'] ?? json_decode($defaultFiles, true), JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)
      ) ?></textarea>
      <div class="hint">Array of {name, template}. Contoh: [{"name":"index.html","template":"&lt;!DOCTYPE html&gt;..."}]</div>
    </div>

    <div class="fg">
      <label>Gambar Tersedia (JSON Array)</label>
      <textarea name="images_json" rows="4"><?= htmlspecialchars(
          json_encode($activeQ['images'] ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)
      ) ?></textarea>
      <div class="hint">
        Gambar di server (klik untuk insert):
        <?php if (empty($availableImages)): ?>
          <em>Belum ada — upload di menu Gambar.</em>
        <?php else: ?>
          <?php foreach ($availableImages as $f): ?>
            <span class="chip" style="cursor:pointer"
              onclick="insertImage('assets/images/<?= $f ?>', '<?= $f ?>')">
              <?= htmlspecialchars($f) ?>
            </span>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="fg">
      <label>Grading Criteria (JSON Object) *</label>
      <textarea name="grading_json" required rows="10"><?= htmlspecialchars(
          json_encode($activeQ['grading_criteria'] ?? json_decode($defaultGrading, true), JSON_PRETTY_PRINT)
      ) ?></textarea>
      <div class="hint">
        Format: {"has_img":{"type":"count","points":20,"min":2}} atau format lama {"has_h1":15} (otomatis diperlakukan sebagai exists).
        <br>Mode: <strong>exists</strong> = cek ada/tidak | <strong>count</strong> = cek jumlah (butuh min, opsional max)
      </div>
    </div>

    <div style="text-align:right;margin-top:8px;display:flex;gap:8px;justify-content:flex-end">
      <a href="teacher-questions.php" class="btn gray">Batal</a>
      <button type="submit" class="btn green">
        <?= $isEdit ? '💾 Simpan Perubahan' : '➕ Tambah Soal' ?>
      </button>
    </div>
  </form>
</div>

<?php else: ?>
<!-- ═══ LIST ═════════════════════════════════════════════════ -->
<div class="card">
  <div class="toolbar">
    <h2>Daftar Soal (<?= count($questions) ?>)</h2>
    <a href="teacher-questions.php?new=1" class="btn green">+ Tambah Soal</a>
  </div>

  <?php if (empty($questions)): ?>
    <p style="text-align:center;color:#888;padding:40px">Belum ada soal. Klik <strong>+ Tambah Soal</strong> untuk mulai.</p>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Judul</th><th>Tipe</th>
        <th style="text-align:center">Files</th>
        <th style="text-align:center">Gambar</th>
        <th style="text-align:center">Kriteria</th>
        <th style="text-align:center">Dipilih</th>
        <th style="text-align:center">Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($questions as $q): ?>
      <tr>
        <td><span class="badge b-blue"><?= htmlspecialchars($q['id']) ?></span></td>
        <td><strong><?= htmlspecialchars($q['judul']) ?></strong></td>
        <td><span class="badge b-gray"><?= strtoupper(str_replace('_',' ',$q['tipe'])) ?></span></td>
        <td style="text-align:center"><?= count($q['files']) ?></td>
        <td style="text-align:center"><?= count($q['images'] ?? []) ?></td>
        <td style="text-align:center"><?= count($q['grading_criteria']) ?></td>
        <td style="text-align:center"><?= $stats[$q['id']] ?? 0 ?>×</td>
        <td style="text-align:center;white-space:nowrap">
          <a href="teacher-questions.php?detail=<?= urlencode($q['id']) ?>" class="btn blue sm">Detail</a>
          <a href="teacher-questions.php?edit=<?= urlencode($q['id']) ?>" class="btn orange sm">Edit</a>
          <a href="teacher-questions.php?delete=<?= urlencode($q['id']) ?>"
             class="btn red sm"
             onclick="return confirm('Hapus soal: <?= addslashes($q['judul']) ?>?')">Hapus</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>

</div>
<script>
function insertImage(url, name) {
    const ta = document.querySelector('textarea[name="images_json"]');
    if (!ta) return;
    try {
        const arr = JSON.parse(ta.value) || [];
        if (arr.some(i => i.url === url)) { alert('Gambar sudah ditambahkan.'); return; }
        arr.push({name: name, url: url});
        ta.value = JSON.stringify(arr, null, 2);
    } catch(e) {
        ta.value = JSON.stringify([{name: name, url: url}], null, 2);
    }
}
</script>
</body>
</html>