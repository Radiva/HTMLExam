<?php
require_once 'config.php';
if (!isTeacherLoggedIn()) { header('Location: teacher-login.php'); exit; }

$sessions    = loadJSON('sessions.json');
$submissions = loadJSON('submissions.json');

// Hitung submission per sesi
$subCount = [];
foreach ($submissions as $s) {
    $sid = $s['session_id'] ?? '';
    $subCount[$sid] = ($subCount[$sid] ?? 0) + 1;
}

$msg = ''; $err = '';

// ── DELETE ────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $delId    = $_GET['delete'];
    $sessions = array_values(array_filter($sessions, fn($s) => $s['id'] !== $delId));
    saveJSON('sessions.json', $sessions);
    header('Location: teacher-sessions.php?ok=deleted'); exit;
}

// ── SAVE ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isEdit  = ($_POST['is_edit'] ?? '0') === '1';
    $id      = trim($_POST['id'] ?? '');
    $token   = strtoupper(preg_replace('/\s+/', '', $_POST['token'] ?? ''));
    $kelasRaw = trim($_POST['kelas'] ?? '');
    $kelas   = array_values(array_filter(array_map('trim', explode(',', $kelasRaw))));
    $durasi  = (int)($_POST['durasi'] ?? 60) * 60; // menit → detik

    if (!$id)     $err = 'ID sesi wajib diisi.';
    elseif (!$token) $err = 'Token wajib diisi.';
    elseif (empty($kelas)) $err = 'Kelas wajib diisi.';
    else {
        $data = [
            'id'            => $id,
            'nama'          => trim($_POST['nama'] ?? ''),
            'token'         => $token,
            'is_practice'   => isset($_POST['is_practice']),
            'durasi'        => $durasi,
            'kelas'         => $kelas,
            'waktu_mulai'   => $_POST['waktu_mulai']   ?: null,
            'waktu_selesai' => $_POST['waktu_selesai'] ?: null,
        ];

        // Cek token duplikat (pada sesi lain)
        foreach ($sessions as $i => $s) {
            if ($isEdit && $s['id'] === $id) continue; // skip diri sendiri
            if ($s['token'] === $token) { $err = "Token '$token' sudah digunakan sesi lain."; break; }
        }

        if (!$err) {
            if ($isEdit) {
                $found = false;
                foreach ($sessions as $i => $s) {
                    if ($s['id'] === $id) { $sessions[$i] = $data; $found = true; break; }
                }
                if ($found) { saveJSON('sessions.json', $sessions); header('Location: teacher-sessions.php?ok=edited'); exit; }
                else $err = 'Sesi tidak ditemukan.';
            } else {
                foreach ($sessions as $s) { if ($s['id'] === $id) { $err = "ID '$id' sudah digunakan."; break; } }
                if (!$err) {
                    $sessions[] = $data;
                    saveJSON('sessions.json', $sessions);
                    header('Location: teacher-sessions.php?ok=created'); exit;
                }
            }
        }
    }
}

$okMap = ['created'=>'Sesi berhasil ditambahkan!','edited'=>'Sesi berhasil diperbarui!','deleted'=>'Sesi berhasil dihapus!'];
if (isset($_GET['ok'])) $msg = $okMap[$_GET['ok']] ?? '';

// Mode tampilan
$mode = 'list'; $activeS = null;
if (isset($_GET['edit'])) {
    foreach ($sessions as $s) { if ($s['id'] === $_GET['edit']) { $activeS = $s; $mode = 'form'; break; } }
} elseif (isset($_GET['new'])) {
    $mode = 'form';
} elseif (isset($_GET['detail'])) {
    foreach ($sessions as $s) { if ($s['id'] === $_GET['detail']) { $activeS = $s; $mode = 'detail'; break; } }
}
$isEdit = ($mode === 'form' && $activeS !== null);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Sesi</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#f0f2f5;color:#333}
.topbar{background:#1a73e8;color:#fff;padding:0 24px;height:52px;display:flex;align-items:center;gap:16px}
.topbar h1{font-size:20px;flex:1}
.topbar a{color:#fff;text-decoration:none;font-size:13px;padding:6px 12px;border-radius:4px}
.topbar a:hover,.topbar a.on{background:rgba(255,255,255,.2)}
.topbar a.logout{background:#d93025}
.wrap{max-width:1100px;margin:24px auto;padding:0 20px}
.card{background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.12);padding:24px;margin-bottom:20px}
h2{font-size:18px;margin-bottom:16px;color:#1a73e8}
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
.badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700}
.b-blue{background:#e8f0fe;color:#1a73e8}
.b-green{background:#e6f4ea;color:#188038}
.b-orange{background:#fef3e2;color:#b05e00}
.alert{padding:12px 16px;border-radius:5px;margin-bottom:16px;font-size:13px}
.alert-ok{background:#e6f4ea;color:#137333;border:1px solid #b7dfc1}
.alert-err{background:#fce8e6;color:#c5221f;border:1px solid #f5c6c4}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.fg{margin-bottom:14px}
label{display:block;font-size:12px;font-weight:700;color:#5f6368;margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px}
input[type=text],input[type=number],input[type=datetime-local],select{width:100%;padding:9px 11px;border:1px solid #dadce0;border-radius:5px;font-size:13px}
input[readonly]{background:#f8f9fa;color:#888}
.hint{font-size:11px;color:#80868b;margin-top:4px}
.check-label{display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;margin-top:6px}
.check-label input{width:16px;height:16px;cursor:pointer}
.token-pill{background:#f1f3f4;border:1px solid #dadce0;border-radius:6px;padding:6px 14px;font-family:monospace;font-size:15px;font-weight:700;letter-spacing:3px;display:inline-block}
.toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
.meta-table{width:100%;font-size:13px;border-collapse:collapse}
.meta-table td{padding:7px 10px;border-bottom:1px solid #f0f0f0}
.meta-table td:first-child{font-weight:700;color:#5f6368;width:150px}
.sub-list{max-height:300px;overflow-y:auto}
.sub-item{padding:8px 12px;border-bottom:1px solid #f0f0f0;font-size:12px;display:flex;gap:12px}
.sub-item:hover{background:#fafafa}
</style>
</head>
<body>

<div class="topbar">
  <h1>Kelola Sesi</h1>
  <a href="teacher-dashboard.php">Dashboard</a>
  <a href="teacher-questions.php">Soal</a>
  <a href="teacher-sessions.php" class="on">Sesi</a>
  <a href="teacher-images.php">Gambar</a>
  <a href="teacher-login.php?logout=1" class="logout">Logout</a>
</div>

<div class="wrap">

<?php if ($msg): ?><div class="alert alert-ok">✅ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-err">❌ <?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if ($mode === 'detail' && $activeS): ?>
<!-- ═══ DETAIL ═══════════════════════════════════════════════ -->
<?php
$sessionSubs = array_filter($submissions, fn($s) => ($s['session_id'] ?? '') === $activeS['id']);
?>
<div class="card">
  <div class="toolbar">
    <h2>Detail Sesi</h2>
    <div style="display:flex;gap:8px">
      <a href="teacher-sessions.php?edit=<?= urlencode($activeS['id']) ?>" class="btn orange sm">Edit</a>
      <a href="teacher-sessions.php" class="btn gray sm">← Kembali</a>
    </div>
  </div>

  <table class="meta-table" style="margin-bottom:20px">
    <tr><td>ID</td><td><span class="badge b-blue"><?= htmlspecialchars($activeS['id']) ?></span></td></tr>
    <tr><td>Nama</td><td><strong><?= htmlspecialchars($activeS['nama']) ?></strong></td></tr>
    <tr><td>Token</td><td><span class="token-pill"><?= htmlspecialchars($activeS['token']) ?></span></td></tr>
    <tr><td>Tipe</td><td>
      <?php if ($activeS['is_practice']): ?>
        <span class="badge b-green">✏️ Latihan</span>
      <?php else: ?>
        <span class="badge b-orange">📝 Ujian</span>
      <?php endif; ?>
    </td></tr>
    <tr><td>Kelas</td><td><?= htmlspecialchars(implode(', ', $activeS['kelas'])) ?></td></tr>
    <tr><td>Durasi</td><td><?= $activeS['durasi'] / 60 ?> menit</td></tr>
    <tr><td>Waktu Mulai</td><td><?= $activeS['waktu_mulai'] ?? '<em>Tidak dibatasi</em>' ?></td></tr>
    <tr><td>Waktu Selesai</td><td><?= $activeS['waktu_selesai'] ?? '<em>Tidak dibatasi</em>' ?></td></tr>
    <tr><td>Submissions</td><td><?= count($sessionSubs) ?></td></tr>
  </table>

  <h3 style="margin-bottom:10px">📋 Daftar Submission</h3>
  <?php if (empty($sessionSubs)): ?>
    <p style="color:#888;font-size:13px">Belum ada submission untuk sesi ini.</p>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Nama Siswa</th><th>NIS</th><th>Kelas</th>
        <th>Soal</th><th>Nilai</th><th>Waktu Submit</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($sessionSubs as $sub): ?>
      <tr>
        <td><?= htmlspecialchars($sub['student_name'] ?? '-') ?></td>
        <td><?= htmlspecialchars($sub['student_nis']  ?? '-') ?></td>
        <td><?= htmlspecialchars($sub['student_kelas'] ?? '-') ?></td>
        <td><span class="badge b-blue"><?= htmlspecialchars($sub['question_id'] ?? '-') ?></span></td>
        <td>
          <?php if (isset($sub['score'])): ?>
            <strong style="color:<?= $sub['score']>=70?'#188038':'#d93025' ?>">
              <?= $sub['score'] ?>
            </strong>
          <?php else: ?><em style="color:#888">Belum dinilai</em><?php endif; ?>
        </td>
        <td><?= $sub['submitted_at'] ?? '-' ?></td>
        <td>
          <a href="teacher-review.php?id=<?= urlencode($sub['id'] ?? '') ?>" class="btn blue sm">Review</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php elseif ($mode === 'form'): ?>
<!-- ═══ FORM TAMBAH / EDIT ════════════════════════════════════ -->
<div class="card">
  <div class="toolbar">
    <h2><?= $isEdit ? 'Edit Sesi' : 'Tambah Sesi Baru' ?></h2>
    <a href="teacher-sessions.php" class="btn gray sm">✕ Batal</a>
  </div>

  <form method="POST">
    <input type="hidden" name="is_edit" value="<?= $isEdit ? '1' : '0' ?>">

    <div class="form-row">
      <div class="fg">
        <label>ID Sesi *</label>
        <input type="text" name="id" required
               value="<?= htmlspecialchars($activeS['id'] ?? '') ?>"
               <?= $isEdit ? 'readonly' : 'placeholder="contoh: uts_2024"' ?>>
        <?php if (!$isEdit): ?><div class="hint">Unik, tanpa spasi. Contoh: uts_2024, latihan1</div><?php endif; ?>
      </div>
      <div class="fg">
        <label>Token Akses *</label>
        <input type="text" name="token" required
               value="<?= htmlspecialchars($activeS['token'] ?? '') ?>"
               placeholder="contoh: ABC123"
               style="text-transform:uppercase;font-family:monospace;font-size:15px;letter-spacing:2px">
        <div class="hint">Token unik yang digunakan siswa untuk masuk. Otomatis kapital.</div>
      </div>
    </div>

    <div class="fg">
      <label>Nama Sesi *</label>
      <input type="text" name="nama" required
             value="<?= htmlspecialchars($activeS['nama'] ?? '') ?>"
             placeholder="Ujian Tengah Semester — Kelas XI">
    </div>

    <div class="form-row">
      <div class="fg">
        <label>Kelas *</label>
        <input type="text" name="kelas" required
               value="<?= htmlspecialchars(implode(', ', $activeS['kelas'] ?? [])) ?>"
               placeholder="XI RPL 1, XI RPL 2">
        <div class="hint">Pisahkan dengan koma untuk beberapa kelas.</div>
      </div>
      <div class="fg">
        <label>Durasi (menit) *</label>
        <input type="number" name="durasi" required min="1" max="480"
               value="<?= ($activeS['durasi'] ?? 3600) / 60 ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="fg">
        <label>Waktu Mulai</label>
        <input type="datetime-local" name="waktu_mulai"
               value="<?= $activeS['waktu_mulai'] ? str_replace(' ','T',$activeS['waktu_mulai']) : '' ?>">
        <div class="hint">Opsional. Kosongkan jika tidak dibatasi.</div>
      </div>
      <div class="fg">
        <label>Waktu Selesai</label>
        <input type="datetime-local" name="waktu_selesai"
               value="<?= $activeS['waktu_selesai'] ? str_replace(' ','T',$activeS['waktu_selesai']) : '' ?>">
        <div class="hint">Opsional. Kosongkan jika tidak dibatasi.</div>
      </div>
    </div>

    <div class="fg">
      <label class="check-label">
        <input type="checkbox" name="is_practice" <?= !empty($activeS['is_practice']) ? 'checked' : '' ?>>
        Sesi Latihan (siswa bisa masuk berkali-kali, tidak terkunci setelah submit)
      </label>
    </div>

    <div style="text-align:right;margin-top:8px;display:flex;gap:8px;justify-content:flex-end">
      <a href="teacher-sessions.php" class="btn gray">Batal</a>
      <button type="submit" class="btn green">
        <?= $isEdit ? '💾 Simpan Perubahan' : '➕ Tambah Sesi' ?>
      </button>
    </div>
  </form>
</div>

<?php else: ?>
<!-- ═══ LIST ═════════════════════════════════════════════════ -->
<div class="card">
  <div class="toolbar">
    <h2>Daftar Sesi (<?= count($sessions) ?>)</h2>
    <a href="teacher-sessions.php?new=1" class="btn green">+ Tambah Sesi</a>
  </div>

  <?php if (empty($sessions)): ?>
    <p style="text-align:center;color:#888;padding:40px">Belum ada sesi. Klik <strong>+ Tambah Sesi</strong> untuk mulai.</p>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Nama Sesi</th><th>Token</th><th>Tipe</th>
        <th>Kelas</th><th>Durasi</th>
        <th style="text-align:center">Submissions</th>
        <th style="text-align:center">Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($sessions as $s): ?>
      <tr>
        <td><span class="badge b-blue"><?= htmlspecialchars($s['id']) ?></span></td>
        <td><strong><?= htmlspecialchars($s['nama']) ?></strong></td>
        <td><span class="token-pill"><?= htmlspecialchars($s['token']) ?></span></td>
        <td>
          <?php if ($s['is_practice']): ?>
            <span class="badge b-green">✏️ Latihan</span>
          <?php else: ?>
            <span class="badge b-orange">📝 Ujian</span>
          <?php endif; ?>
        </td>
        <td><?= htmlspecialchars(implode(', ', $s['kelas'])) ?></td>
        <td><?= $s['durasi'] / 60 ?> mnt</td>
        <td style="text-align:center"><?= $subCount[$s['id']] ?? 0 ?></td>
        <td style="text-align:center;white-space:nowrap">
          <a href="teacher-sessions.php?detail=<?= urlencode($s['id']) ?>" class="btn blue sm">Detail</a>
          <a href="teacher-sessions.php?edit=<?= urlencode($s['id']) ?>" class="btn orange sm">Edit</a>
          <a href="teacher-sessions.php?delete=<?= urlencode($s['id']) ?>"
             class="btn red sm"
             onclick="return confirm('Hapus sesi: <?= addslashes($s['nama']) ?>?')">Hapus</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>

</div>
</body>
</html>