<?php
require_once 'config.php';

if (isLoggedIn() && isset($_SESSION['session_id'])) {
    header('Location: student-exam.php');
    exit;
}

$error = '';
$step = 'login'; // login or token

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $nis = sanitize($_POST['nis']);
        $tanggal_lahir = sanitize($_POST['tanggal_lahir']);
        
        $students = loadJSON('students.json');
        foreach ($students as $student) {
            if ($student['nis'] === $nis && $student['tanggal_lahir'] === $tanggal_lahir) {
                $_SESSION['nis'] = $student['nis'];
                $_SESSION['nama'] = $student['nama'];
                $_SESSION['kelas'] = $student['kelas'];
                $step = 'token';
                break;
            }
        }
        
        if ($step === 'login') {
            $error = 'NIS atau Tanggal Lahir salah!';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'token') {
        if (!isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
        
        $token = strtoupper(sanitize($_POST['token']));
        $sessions = loadJSON('sessions.json');
        $valid = false;
        
        foreach ($sessions as $session) {
            if ($session['token'] === $token && in_array($_SESSION['kelas'], $session['kelas'])) {
                $_SESSION['session_id'] = $session['id'];
                $_SESSION['session_name'] = $session['nama'];
                $_SESSION['is_practice'] = $session['is_practice'];
                $_SESSION['durasi'] = $session['durasi'];
                
                // Cek apakah sudah pernah mengerjakan (jika bukan latihan)
                if (!$session['is_practice']) {
                    $submissions = loadJSON('submissions.json');
                    foreach ($submissions as $sub) {
                        if ($sub['nis'] === $_SESSION['nis'] && $sub['session_id'] === $session['id']) {
                            $error = 'Anda sudah mengerjakan sesi ini!';
                            $valid = false;
                            break 2;
                        }
                    }
                }
                
                $valid = true;
                break;
            }
        }
        
        if ($valid) {
            header('Location: student-exam.php');
            exit;
        } else {
            if (empty($error)) {
                $error = 'Token tidak valid atau tidak sesuai kelas!';
            }
        }
    }
}

if (isset($_SESSION['nis']) && !isset($_SESSION['session_id'])) {
    $step = 'token';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa - Ujian Praktik HTML</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 400px; width: 100%; }
        h1 { color: #333; margin-bottom: 20px; font-size: 24px; text-align: center; }
        .info { background: #e7f3ff; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .info p { color: #004085; margin: 5px 0; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        input:focus { outline: none; border-color: #007bff; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 5px; margin-bottom: 20px; }
        .btn { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        .back-link { text-align: center; margin-top: 15px; }
        .back-link a { color: #007bff; text-decoration: none; }
        small { color: #666; display: block; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($step === 'login'): ?>
            <h1>Login Siswa</h1>
            <?php if ($error): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="nis">NIS</label>
                    <input type="text" id="nis" name="nis" required autofocus>
                </div>
                <div class="form-group">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="text" id="tanggal_lahir" name="tanggal_lahir" placeholder="dd/mm/yyyy" required>
                    <small>Format: dd/mm/yyyy (contoh: 15/08/2008)</small>
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
        <?php else: ?>
            <h1>Masukkan Token Sesi</h1>
            <div class="info">
                <p><strong>Nama:</strong> <?= htmlspecialchars($_SESSION['nama']) ?></p>
                <p><strong>Kelas:</strong> <?= htmlspecialchars($_SESSION['kelas']) ?></p>
            </div>
            <?php if ($error): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="token">
                <div class="form-group">
                    <label for="token">Token Sesi</label>
                    <input type="text" id="token" name="token" required autofocus style="text-transform: uppercase;">
                    <small>Masukkan token yang diberikan guru</small>
                </div>
                <button type="submit" class="btn">Mulai Ujian</button>
            </form>
        <?php endif; ?>
        <div class="back-link">
            <a href="index.php">← Kembali</a>
        </div>
    </div>
</body>
</html>
