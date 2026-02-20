<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// GET 3 QUESTION CHOICES
if ($action === 'get_question_choices') {
    $questions = loadJSON('questions.json');
    $stats = loadJSON('question_stats.json');
    
    // Urutkan berdasarkan jumlah dipilih (ascending)
    $questionIds = array_keys($stats);
    usort($questionIds, function($a, $b) use ($stats) {
        return $stats[$a] - $stats[$b];
    });
    
    // Ambil 3 soal pertama (yang paling sedikit dipilih)
    $selectedIds = array_slice($questionIds, 0, 3);
    
    // Get question details
    $selectedQuestions = [];
    foreach ($questions as $q) {
        if (in_array($q['id'], $selectedIds)) {
            $selectedQuestions[] = $q;
        }
    }
    
    // Save to session temporarily
    $_SESSION['available_questions'] = $selectedIds;
    
    echo json_encode([
        'success' => true,
        'questions' => $selectedQuestions
    ]);
    exit;
}

// CONFIRM SELECTED QUESTION
if ($action === 'confirm_question') {
    $data = json_decode(file_get_contents('php://input'), true);
    $questionId = $data['question_id'] ?? '';
    
    if (!isset($_SESSION['available_questions']) || !in_array($questionId, $_SESSION['available_questions'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid question selection']);
        exit;
    }
    
    // Update stats
    $stats = loadJSON('question_stats.json');
    $stats[$questionId]++;
    saveJSON('question_stats.json', $stats);
    
    // Save to session
    $_SESSION['selected_question'] = $questionId;
    $_SESSION['exam_start_time'] = time();
    
    echo json_encode(['success' => true]);
    exit;
}

// SUBMIT EXAM
if ($action === 'submit') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($_SESSION['selected_question'])) {
        echo json_encode(['success' => false, 'message' => 'No active exam']);
        exit;
    }
    
    $nis = $_SESSION['nis'];
    $sessionId = $_SESSION['session_id'];
    $submissionId = $nis . '_' . $sessionId . '_' . time();
    
    // Create upload directory
    $uploadPath = UPLOAD_DIR . $nis . '/' . $sessionId . '/';
    createDirectory($uploadPath);
    
    // Save files
    $savedFiles = [];
    foreach ($data['files'] as $file) {
        $filename = basename($file['name']);
        $filepath = $uploadPath . $filename;
        file_put_contents($filepath, $file['content']);
        $savedFiles[] = $filename;
    }
    
    // Calculate time taken
    $timeTaken = time() - $_SESSION['exam_start_time'];
    
    // Prepare submission record
    $submission = [
        'id' => $submissionId,
        'nis' => $nis,
        'nama' => $_SESSION['nama'],
        'kelas' => $_SESSION['kelas'],
        'session_id' => $sessionId,
        'session_name' => $_SESSION['session_name'],
        'question_id' => $_SESSION['selected_question'],
        'files' => $savedFiles,
        'upload_path' => $uploadPath,
        'submitted_at' => date('Y-m-d H:i:s'),
        'time_taken' => $timeTaken,
        'score' => null
    ];
    
    // Save submission
    $submissions = loadJSON('submissions.json');
    $submissions[] = $submission;
    saveJSON('submissions.json', $submissions);
    
    echo json_encode([
        'success' => true,
        'submission_id' => $submissionId,
        'message' => 'Submission saved'
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>