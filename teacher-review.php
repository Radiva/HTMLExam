<?php
require_once 'config.php';

if (!isTeacherLoggedIn()) {
    header('Location: teacher-login.php');
    exit;
}

$submissions = loadJSON('submissions.json');
$questions = loadJSON('questions.json');

// Create question map
$questionMap = [];
foreach ($questions as $q) {
    $questionMap[$q['id']] = $q;
}

// Get filter
$viewMode = 'single'; // single or session
$currentSubmission = null;
$sessionSubmissions = [];

if (isset($_GET['id'])) {
    // Single submission view
    foreach ($submissions as $sub) {
        if ($sub['id'] === $_GET['id']) {
            $currentSubmission = $sub;
            break;
        }
    }
} elseif (isset($_GET['session'])) {
    // Session view
    $viewMode = 'session';
    $sessionId = $_GET['session'];
    foreach ($submissions as $sub) {
        if ($sub['session_id'] === $sessionId) {
            $sessionSubmissions[] = $sub;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Pekerjaan Siswa</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f0f0; }
        .header { background: #007bff; color: white; padding: 15px 20px; }
        .header h1 { font-size: 24px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px; }
        .info-item { padding: 10px; background: #f8f9fa; border-radius: 5px; }
        .info-label { font-weight: bold; color: #666; font-size: 12px; }
        .info-value { color: #333; margin-top: 5px; }
        .score-big { font-size: 48px; font-weight: bold; color: #007bff; text-align: center; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
        .btn { padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; display: inline-block; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .code-viewer { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .code-viewer pre { background: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .preview-frame { width: 100%; height: 500px; border: 1px solid #ddd; border-radius: 5px; background: white; }
        .criteria-list { list-style: none; }
        .criteria-list li { padding: 8px; margin: 5px 0; border-radius: 3px; }
        .criteria-pass { background: #d4edda; color: #155724; }
        .criteria-fail { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Review Pekerjaan Siswa</h1>
        <a href="teacher-dashboard.php" class="btn" style="margin-top: 10px;">← Kembali ke Dashboard</a>
    </div>

    <div class="container">
        <?php if ($viewMode === 'single' && $currentSubmission): ?>
            <div class="card">
                <h2>Informasi Siswa</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">NIS</div>
                        <div class="info-value"><?= htmlspecialchars($currentSubmission['nis']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Nama</div>
                        <div class="info-value"><?= htmlspecialchars($currentSubmission['nama']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kelas</div>
                        <div class="info-value"><?= htmlspecialchars($currentSubmission['kelas']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Sesi</div>
                        <div class="info-value"><?= htmlspecialchars($currentSubmission['session_name']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Waktu Submit</div>
                        <div class="info-value"><?= htmlspecialchars($currentSubmission['submitted_at']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Waktu Pengerjaan</div>
                        <div class="info-value"><?= floor($currentSubmission['time_taken'] / 60) ?> menit <?= $currentSubmission['time_taken'] % 60 ?> detik</div>
                    </div>
                </div>
                <div class="score-big"><?= $currentSubmission['score'] ?? 'Belum dinilai' ?></div>
                <div style="text-align: center;">
                    <a href="api/teacher.php?action=download_student&submission_id=<?= urlencode($currentSubmission['id']) ?>" class="btn btn-success">Download File</a>
                </div>
            </div>

            <?php if (isset($currentSubmission['grading_details'])): ?>
                <div class="card">
                    <h2>Detail Penilaian</h2>
                    <?php foreach ($currentSubmission['grading_details'] as $detail): ?>
                        <h3><?= htmlspecialchars($detail['question_title']) ?></h3>
                        <p>Nilai: <strong><?= $detail['score'] ?></strong> / <?= $detail['max_score'] ?></p>
                        <ul class="criteria-list">
                            <?php foreach ($detail['criteria'] as $key => $crit): ?>
                                <li class="<?= $crit['passed'] ? 'criteria-pass' : 'criteria-fail' ?>">
                                    <?= $crit['passed'] ? '✓' : '✗' ?> 
                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $key))) ?>: 
                                    <?= $crit['points'] ?> / <?= $crit['max_points'] ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2>File yang Dikerjakan</h2>
                <?php
                foreach ($currentSubmission['files'] as $filename):
                    $filepath = $currentSubmission['upload_path'] . $filename;
                    if (file_exists($filepath)):
                ?>
                    <h3><?= htmlspecialchars($filename) ?></h3>
                    <div class="code-viewer">
                        <pre><code><?= htmlspecialchars(file_get_contents($filepath)) ?></code></pre>
                    </div>
                <?php 
                    endif;
                endforeach;
                ?>
                
                <h3>Preview Hasil</h3>
                <?php
                // Get main HTML file for preview
                $mainHtml = '';
                foreach ($currentSubmission['files'] as $filename) {
                    if ($filename === 'index.html' || strpos($filename, '.html') !== false) {
                        $filepath = $currentSubmission['upload_path'] . $filename;
                        if (file_exists($filepath)) {
                            $mainHtml = file_get_contents($filepath);
                            break;
                        }
                    }
                }
                
                if ($mainHtml):
                ?>
                    <iframe class="preview-frame" srcdoc="<?= htmlspecialchars($mainHtml) ?>"></iframe>
                <?php else: ?>
                    <p>Tidak ada file HTML untuk preview</p>
                <?php endif; ?>
            </div>

        <?php elseif ($viewMode === 'session'): ?>
            <div class="card">
                <h2>Submission Sesi: <?= htmlspecialchars($sessionSubmissions[0]['session_name'] ?? '') ?></h2>
                <p>Total: <?= count($sessionSubmissions) ?> submission</p>
                <a href="api/teacher.php?action=download_session&session_id=<?= urlencode($_GET['session']) ?>" class="btn btn-success" style="margin: 10px 0;">Download Semua (ZIP)</a>
                
                <table>
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Waktu Submit</th>
                            <th>Nilai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessionSubmissions as $sub): ?>
                            <tr>
                                <td><?= htmlspecialchars($sub['nis']) ?></td>
                                <td><?= htmlspecialchars($sub['nama']) ?></td>
                                <td><?= htmlspecialchars($sub['kelas']) ?></td>
                                <td><?= htmlspecialchars($sub['submitted_at']) ?></td>
                                <td><strong><?= $sub['score'] ?? '-' ?></strong></td>
                                <td>
                                    <a href="teacher-review.php?id=<?= urlencode($sub['id']) ?>" class="btn">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="card">
                <p>Data tidak ditemukan</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>