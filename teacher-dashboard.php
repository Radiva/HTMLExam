<?php
require_once 'config.php';

if (!isTeacherLoggedIn()) {
    header('Location: teacher-login.php');
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$submissions = loadJSON('submissions.json');
$sessions = loadJSON('sessions.json');

// Group by session
$groupedBySession = [];
foreach ($submissions as $sub) {
    $groupedBySession[$sub['session_id']][] = $sub;
}

// Group by class
$groupedByClass = [];
foreach ($submissions as $sub) {
    $groupedByClass[$sub['kelas']][] = $sub;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f0f0; }
        .header { background: #007bff; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 24px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .card h2 { margin-bottom: 15px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
        tr:hover { background: #f8f9fa; }
        .btn { padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; display: inline-block; border: none; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-box { background: #e7f3ff; padding: 20px; border-radius: 5px; text-align: center; }
        .stat-number { font-size: 32px; font-weight: bold; color: #007bff; }
        .stat-label { color: #666; margin-top: 5px; }
        .session-group { margin-bottom: 30px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Dashboard Guru</h1>
        <div>
            <a href="teacher-dashboard.php" class="btn btn-sm">Dashboard</a>
            <a href="teacher-questions.php" class="btn btn-sm">Soal</a>
            <a href="teacher-sessions.php" class="btn btn-sm">Sesi</a>
            <a href="teacher-images.php" class="btn btn-sm">Gambar</a>
            <span style="margin: 0 10px; color: white;">|</span>
            <span style="margin-right: 20px; color: white;">Halo, <?= htmlspecialchars($_SESSION['teacher_name']) ?></span>
            <a href="?logout=1" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>

    <div style="background: #fff; padding: 10px 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
        <a href="teacher-dashboard.php" style="margin-right: 20px; text-decoration: none; color: #0056b3; font-weight: bold;">Dashboard</a>
        <a href="teacher-questions.php" style="margin-right: 20px; text-decoration: none; color: #007bff;">Kelola Soal</a>
        <a href="teacher-sessions.php" style="margin-right: 20px; text-decoration: none; color: #007bff;">Kelola Sesi</a>
        <a href="teacher-images.php" style="margin-right: 20px; text-decoration: none; color: #007bff;">Kelola Gambar</a>
    </div>

    <div class="container">
        <div class="card">
            <h2>Statistik</h2>
            <div class="stats">
                <div class="stat-box">
                    <div class="stat-number"><?= count($submissions) ?></div>
                    <div class="stat-label">Total Submission</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= count($sessions) ?></div>
                    <div class="stat-label">Total Sesi</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= count($groupedByClass) ?></div>
                    <div class="stat-label">Kelas Aktif</div>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Daftar Submission Per Sesi</h2>
            <?php foreach ($groupedBySession as $sessionId => $subs): ?>
                <?php
                $sessionName = '';
                foreach ($sessions as $s) {
                    if ($s['id'] === $sessionId) {
                        $sessionName = $s['nama'];
                        break;
                    }
                }
                ?>
                <div class="session-group">
                    <h3><?= htmlspecialchars($sessionName) ?> (<?= count($subs) ?> submission)</h3>
                    <div style="margin: 10px 0;">
                        <a href="teacher-review.php?session=<?= urlencode($sessionId) ?>" class="btn btn-sm">Review Sesi</a>
                        <a href="api/teacher.php?action=download_session&session_id=<?= urlencode($sessionId) ?>" class="btn btn-success btn-sm">Download ZIP</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h2>Semua Submission</h2>
            <table>
                <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Sesi</th>
                        <th>Waktu Submit</th>
                        <th>Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td><?= htmlspecialchars($sub['nis']) ?></td>
                            <td><?= htmlspecialchars($sub['nama']) ?></td>
                            <td><?= htmlspecialchars($sub['kelas']) ?></td>
                            <td><?= htmlspecialchars($sub['session_name']) ?></td>
                            <td><?= htmlspecialchars($sub['submitted_at']) ?></td>
                            <td><strong><?= $sub['score'] ?? '-' ?></strong></td>
                            <td>
                                <a href="teacher-review.php?id=<?= urlencode($sub['id']) ?>" class="btn btn-sm">Detail</a>
                                <a href="api/teacher.php?action=download_student&submission_id=<?= urlencode($sub['id']) ?>" class="btn btn-success btn-sm">Download</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Download Per Kelas</h2>
            <?php foreach ($groupedByClass as $kelas => $subs): ?>
                <div style="margin: 10px 0;">
                    <strong><?= htmlspecialchars($kelas) ?></strong> (<?= count($subs) ?> submission)
                    <a href="api/teacher.php?action=download_class&kelas=<?= urlencode($kelas) ?>" class="btn btn-success btn-sm" style="margin-left: 10px;">Download ZIP</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>