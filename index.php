<?php
require_once 'config.php';

if (isLoggedIn() && isset($_SESSION['session_id'])) {
    header('Location: student-exam.php');
    exit;
}

if (isTeacherLoggedIn()) {
    header('Location: teacher-dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Ujian Praktik HTML</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; max-width: 400px; }
        h1 { color: #333; margin-bottom: 30px; font-size: 24px; }
        .btn { display: block; width: 100%; padding: 15px; margin: 10px 0; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-size: 16px; transition: background 0.3s; }
        .btn:hover { background: #0056b3; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sistem Ujian Praktik HTML X PPLG 2</h1>
        <a href="login.php" class="btn">Login Siswa</a>
        <a href="teacher-login.php" class="btn btn-secondary">Login Guru</a>
    </div>
</body>
</html>
