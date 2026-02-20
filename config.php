<?php
// config.php - Konfigurasi Sistem Ujian
session_start();

define('DATA_DIR', __DIR__ . '/data/');
define('UPLOAD_DIR', __DIR__ . '/uploads/submissions/');
define('EXAM_DURATION', 3600); // 1 jam dalam detik
define('QUESTION_SELECT_TIME', 60); // 1 menit untuk pilih soal

// Helper Functions
function loadJSON($filename) {
    $file = DATA_DIR . $filename;
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true) ?: [];
}

function saveJSON($filename, $data) {
    $file = DATA_DIR . $filename;
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function generateToken($length = 8) {
    return strtoupper(substr(md5(uniqid(rand(), true)), 0, $length));
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function isLoggedIn() {
    return isset($_SESSION['nis']) && isset($_SESSION['nama']);
}

function isTeacherLoggedIn() {
    return isset($_SESSION['teacher_id']);
}

function createDirectory($path) {
    if (!file_exists($path)) {
        mkdir($path, 0777, true);
    }
}

// Initialize directories
createDirectory(DATA_DIR);
createDirectory(UPLOAD_DIR);
?>
