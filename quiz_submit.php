<?php
session_start();
include('connect.php');

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? null;
$quiz_id = $_POST['quiz_id'] ?? null;
$answers = $_POST['answer'] ?? [];

if (!$quiz_id || !$user_id) {
    echo json_encode(['status'=>'error','message'=>'Invalid submission']);
    exit;
}

/* ---------------------------------------------------------
   FETCH QUIZ QUESTIONS
--------------------------------------------------------- */
$question_sql = "SELECT question_id, correct_answer, point_per_correct 
                 FROM quiz_questions WHERE quiz_id = ?";
$stmt = $conn->prepare($question_sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$result = $stmt->get_result();

$total_score = 0;
$all_answers = [];
$total_points_possible = 0;

while ($q = $result->fetch_assoc()) {
    $qid = $q['question_id'];
    $correct = $q['correct_answer'];
    $points = $q['point_per_correct'];

    $total_points_possible += $points;

    $user_ans = $answers[$qid] ?? null;
    $all_answers[$qid] = $user_ans;

    if ($user_ans === $correct) {
        $total_score += $points;
    }
}
$stmt->close();

$answers_json = json_encode($all_answers);

/* ---------------------------------------------------------
   INSERT USER QUIZ ANSWERS
--------------------------------------------------------- */
$insert_sql = "INSERT INTO user_quiz_answers (user_id, quiz_id, user_answer, quiz_points)
               VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($insert_sql);
$stmt->bind_param("sisi", $user_id, $quiz_id, $answers_json, $total_score);
$stmt->execute();
$stmt->close();

/* ---------------------------------------------------------
   UPDATE engagement_report → increment quizzes_done
--------------------------------------------------------- */
$eng_sql = "INSERT INTO engagement_report (user_id, quizzes_done)
            VALUES (?, 1)
            ON DUPLICATE KEY UPDATE quizzes_done = quizzes_done + 1";
$stmt = $conn->prepare($eng_sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->close();

echo json_encode([
    'status' => 'success',
    'collected_points' => $total_score
]);

$conn->close();
?>
