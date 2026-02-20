<?php
require_once '../config.php';

if (!isTeacherLoggedIn()) {
    die('Unauthorized');
}

$action = $_GET['action'] ?? '';

// Download single student submission
if ($action === 'download_student') {
    $submissionId = $_GET['submission_id'] ?? '';
    $submissions = loadJSON('submissions.json');
    
    $submission = null;
    foreach ($submissions as $sub) {
        if ($sub['id'] === $submissionId) {
            $submission = $sub;
            break;
        }
    }
    
    if (!$submission) {
        die('Submission not found');
    }
    
    $zipName = $submission['nis'] . '_' . $submission['nama'] . '.zip';
    $zipPath = sys_get_temp_dir() . '/' . $zipName;
    
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        $files = glob($submission['upload_path'] . '*');
        foreach ($files as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();
        
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        unlink($zipPath);
        exit;
    }
}

// Download all submissions in a session
if ($action === 'download_session') {
    $sessionId = $_GET['session_id'] ?? '';
    $submissions = loadJSON('submissions.json');
    $sessions = loadJSON('sessions.json');
    
    $sessionName = '';
    foreach ($sessions as $s) {
        if ($s['id'] === $sessionId) {
            $sessionName = $s['nama'];
            break;
        }
    }
    
    $zipName = 'Session_' . $sessionId . '.zip';
    $zipPath = sys_get_temp_dir() . '/' . $zipName;
    
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        foreach ($submissions as $sub) {
            if ($sub['session_id'] === $sessionId) {
                $studentFolder = $sub['nis'] . '_' . $sub['nama'] . '/';
                $files = glob($sub['upload_path'] . '*');
                foreach ($files as $file) {
                    $zip->addFile($file, $studentFolder . basename($file));
                }
            }
        }
        $zip->close();
        
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        unlink($zipPath);
        exit;
    }
}

// Download all submissions in a class
if ($action === 'download_class') {
    $kelas = $_GET['kelas'] ?? '';
    $submissions = loadJSON('submissions.json');
    
    $zipName = 'Kelas_' . str_replace(' ', '_', $kelas) . '.zip';
    $zipPath = sys_get_temp_dir() . '/' . $zipName;
    
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        foreach ($submissions as $sub) {
            if ($sub['kelas'] === $kelas) {
                $studentFolder = $sub['session_name'] . '/' . $sub['nis'] . '_' . $sub['nama'] . '/';
                $files = glob($sub['upload_path'] . '*');
                foreach ($files as $file) {
                    $zip->addFile($file, $studentFolder . basename($file));
                }
            }
        }
        $zip->close();
        
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        unlink($zipPath);
        exit;
    }
}

die('Invalid action');
?>