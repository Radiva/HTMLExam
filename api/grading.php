<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// If action not in GET/POST, check JSON body
if (empty($action)) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

if ($action === 'grade') {
    // Re-read JSON body if needed
    if (!isset($input)) {
        $input = json_decode(file_get_contents('php://input'), true);
    }
    $data = $input;
    $submissionId = $data['submission_id'];
    
    // Load submission
    $submissions = loadJSON('submissions.json');
    $submission = null;
    $index = 0;
    
    foreach ($submissions as $i => $sub) {
        if ($sub['id'] === $submissionId) {
            $submission = $sub;
            $index = $i;
            break;
        }
    }
    
    if (!$submission) {
        echo json_encode(['success' => false, 'message' => 'Submission not found']);
        exit;
    }
    
    // Load questions
    $questions = loadJSON('questions.json');
    $questionMap = [];
    foreach ($questions as $q) {
        $questionMap[$q['id']] = $q;
    }
    
    // Get the question
    $question = $questionMap[$submission['question_id']];
    $criteria = $question['grading_criteria'];
    $questionScore = 0;
    $questionMax = 0;
    
    // Calculate max score
    foreach ($criteria as $key => $config) {
        if (is_array($config) && isset($config['points'])) {
            $questionMax += $config['points'];
        } else {
            // Old format backward compatibility
            $questionMax += (int)$config;
        }
    }
    
    // Read all HTML files and combine
    $htmlFiles = [];
    foreach ($submission['files'] as $filename) {
        $filepath = $submission['upload_path'] . $filename;
        if (file_exists($filepath)) {
            $htmlFiles[$filename] = file_get_contents($filepath);
        }
    }
    
    // Combine all content for checking
    $allContent = implode("\n", $htmlFiles);
    $htmlLower = strtolower($allContent);
    
    $criteriaResults = [];
    
    // Check each criteria
    foreach ($criteria as $key => $config) {
        $passed = false;
        $message = '';
        
        // Handle both old and new format
        if (is_array($config)) {
            $type = $config['type'] ?? 'exists';
            $points = $config['points'] ?? 0;
            $min = $config['min'] ?? 1;
            $max = $config['max'] ?? PHP_INT_MAX;
        } else {
            // Old format - backward compatibility
            $type = 'exists';
            $points = (int)$config;
            $min = 1;
            $max = PHP_INT_MAX;
        }
        
        $count = 0;
        
        switch ($key) {
            case 'has_title':
                $count = substr_count($htmlLower, '<title>');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_h1':
                $count = substr_count($htmlLower, '<h1');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_h2':
                $count = substr_count($htmlLower, '<h2');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_img':
                $count = substr_count($htmlLower, '<img');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_p':
                $count = substr_count($htmlLower, '<p');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_form':
                $count = substr_count($htmlLower, '<form');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_input_text':
                $count = substr_count($htmlLower, 'type="text"') + substr_count($htmlLower, "type='text'");
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_input_email':
                $count = substr_count($htmlLower, 'type="email"') + substr_count($htmlLower, "type='email'");
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_input_password':
                $count = substr_count($htmlLower, 'type="password"') + substr_count($htmlLower, "type='password'");
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_radio':
                $count = substr_count($htmlLower, 'type="radio"') + substr_count($htmlLower, "type='radio'");
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_checkbox':
                $count = substr_count($htmlLower, 'type="checkbox"') + substr_count($htmlLower, "type='checkbox'");
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_submit':
                $count = substr_count($htmlLower, 'type="submit"') + substr_count($htmlLower, "type='submit'") + substr_count($htmlLower, '<button');
                $passed = $count > 0;
                break;
                
            case 'has_table':
                $count = substr_count($htmlLower, '<table');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_thead':
                $count = substr_count($htmlLower, '<thead');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_tbody':
                $count = substr_count($htmlLower, '<tbody');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_th':
                $count = substr_count($htmlLower, '<th');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_tr':
            case 'has_tr_min3':
                $count = substr_count($htmlLower, '<tr');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_td':
                $count = substr_count($htmlLower, '<td');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_style_tag':
                $count = substr_count($htmlLower, '<style');
                $passed = $count > 0;
                break;
                
            case 'has_css_rules':
                $count = preg_match_all('/[^{]+\{[^}]+\}/', $allContent);
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count rules, Required: >= $min";
                }
                break;
                
            case 'has_ul_or_ol':
                $count = substr_count($htmlLower, '<ul') + substr_count($htmlLower, '<ol');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_li':
            case 'has_li_min3':
                $count = substr_count($htmlLower, '<li');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'has_a_tags':
                $count = substr_count($htmlLower, '<a ') + substr_count($htmlLower, '<a>');
                if ($type === 'exists') {
                    $passed = $count > 0;
                } else {
                    $passed = $count >= $min && $count <= $max;
                    $message = "Found: $count, Required: >= $min";
                }
                break;
                
            case 'links_valid':
                $passed = strpos($htmlLower, 'href=') !== false;
                break;
                
            case 'valid_html':
                $passed = strpos($htmlLower, '<!doctype') !== false && 
                         strpos($htmlLower, '<html') !== false && 
                         strpos($htmlLower, '</html>') !== false;
                break;
                
            case 'css_applied':
                $passed = preg_match('/[^{]+\{[^}]+\}/', $allContent);
                break;
        }
        
        if ($passed) {
            $questionScore += $points;
        }
        
        $criteriaResults[$key] = [
            'passed' => $passed,
            'points' => $passed ? $points : 0,
            'max_points' => $points,
            'count' => $count,
            'message' => $message
        ];
    }
    
    $details = [[
        'question_id' => $question['id'],
        'question_title' => $question['judul'],
        'score' => $questionScore,
        'max_score' => $questionMax,
        'criteria' => $criteriaResults
    ]];
    
    $totalScore = $questionScore;
    $maxScore = $questionMax;
    
    $finalScore = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0;
    
    // Update submission with score
    $submissions[$index]['score'] = $finalScore;
    $submissions[$index]['grading_details'] = $details;
    $submissions[$index]['graded_at'] = date('Y-m-d H:i:s');
    saveJSON('submissions.json', $submissions);
    
    echo json_encode([
        'success' => true,
        'score' => $finalScore,
        'details' => $details,
        'total_score' => $totalScore,
        'max_score' => $maxScore
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>