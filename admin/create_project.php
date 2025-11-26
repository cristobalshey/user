<?php
session_start();
include('connect.php'); 
header('Content-Type: application/json');

// Make sure admin is logged in
if(!isset($_SESSION['admin_id'])){
    echo json_encode(['error'=>'Not logged in']);
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['error'=>'No data received']); 
    exit;
}

$type = $data['type'] ?? '';

try {
    // ---------------- TRIVIA ----------------
    if ($type === 'Trivia') {
        $stmt = $conn->prepare("
            INSERT INTO trivia ( title, description, launch_date, end_date, qr_code) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "sssss",
            $data['title'],
            $data['desc'],
            $data['start'],
            $data['end'],
            $data['code']
        );
        $stmt->execute();
        echo json_encode(['success'=>true, 'id'=>$stmt->insert_id]);
        exit;
    }

    // ---------------- MISSION ----------------
    elseif ($type === 'Mission') {
        $weight = isset($data['weight']) ? floatval($data['weight']) : 0.0;
        $points = isset($data['points']) ? intval($data['points']) : 0;
        $waste_type = $data['waste_type'] ?? '';

        $stmt = $conn->prepare("
            INSERT INTO missions 
            ( title, description, waste_type, weight, points, launch_date, end_date, qr_code)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "sssdisss",
            $data['title'],
            $data['desc'],
            $waste_type,
            $weight,
            $points,
            $data['start'],
            $data['end'],
            $data['code']
        );
        $stmt->execute();
        echo json_encode(['success'=>true, 'id'=>$stmt->insert_id]);
        exit;
    }

    // ---------------- QUIZ ----------------
    elseif ($type === 'Quiz') {
        $total_points = isset($data['total_points']) ? intval($data['total_points']) : 0;
        $stmt = $conn->prepare("
            INSERT INTO quizzes (title, description, total_points, launch_date, end_date, qr_code)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "ssisss",
            $data['title'],
            $data['desc'],
            $total_points,
            $data['start'],
            $data['end'],
            $data['code']
        );
        $stmt->execute();
        $quiz_id = $stmt->insert_id;

        // Fix: Define $questions from $data
        $questions = $data['questions'] ?? [];

        // Insert quiz questions
        if (!empty($questions) && is_array($questions)) {
            foreach ($questions as $q) {
                $qpoints = isset($q['points_per_correct']) ? floatval($q['points_per_correct']) : 0;
                $qstmt = $conn->prepare("
                    INSERT INTO quiz_questions 
                    (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct_answer, point_per_correct)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $qstmt->bind_param(
                    "issssssd",
                    $quiz_id,
                    $q['question_text'],
                    $q['A'],
                    $q['B'],
                    $q['C'],
                    $q['D'],
                    $q['correct'],
                    $qpoints
                );
                $qstmt->execute();
            }
        }

        echo json_encode(['success'=>true, 'id'=>$quiz_id]);
        exit;
    }

    else {
        echo json_encode(['error' => 'Unsupported project type']);
        exit;
    }

} catch(Exception $e) {
    echo json_encode(['error'=>$e->getMessage()]);
}
?>
