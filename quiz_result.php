<?php
include('connect.php');
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$quiz_id = $_GET['quiz_id'] ?? null;

if (!$quiz_id) {
    echo "<p style='color:red;text-align:center;'>No quiz selected.</p>";
    exit;
}

// Fetch quiz info
$quiz_sql = "SELECT * FROM quizzes WHERE quiz_id = ?";
$stmt = $conn->prepare($quiz_sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$quiz_result = $stmt->get_result();
if ($quiz_result->num_rows === 0) {
    echo "<p style='color:red;text-align:center;'>Quiz not found.</p>";
    exit;
}
$quiz = $quiz_result->fetch_assoc();

// Fetch quiz questions
$question_sql = "SELECT * FROM quiz_questions WHERE quiz_id = ?";
$stmt2 = $conn->prepare($question_sql);
$stmt2->bind_param("i", $quiz_id);
$stmt2->execute();
$question_result = $stmt2->get_result();
$questions = [];
while ($q = $question_result->fetch_assoc()) {
    $questions[] = $q;
}

// Fetch user's answers
$answer_sql = "SELECT * FROM user_quiz_answers WHERE user_id=? AND quiz_id=?";
$stmt3 = $conn->prepare($answer_sql);
$stmt3->bind_param("si", $user_id, $quiz_id);
$stmt3->execute();
$result_user = $stmt3->get_result();
$user_answers = $result_user->fetch_assoc();

$user_answers_array = json_decode($user_answers['user_answer'] ?? "{}", true);
$quiz_points = $user_answers['quiz_points'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($quiz['title']); ?> - Review</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
     background: #ffffff;
    display: flex;
    justify-content: center;
    align-items: flex-start; /* top-align for desktop view */
    min-height: 100vh;
}

/* Ensure container fills screen vertically */
.container {
  width: 100%;
  max-width: 500px;
  height: 100vh;  /* full viewport height */
  display: flex;
  flex-direction: column;
  margin: 0 auto;
  padding-bottom: 4vw;
}

.back-btn {
    position: absolute;
    top: 20px;
    left: 20px;
    background: none;
    border: none;
    font-size: 1.5rem;
    font-weight: 700;
    color: #2D6A4F;
    cursor: pointer;
}
.back-btn:hover { color: #1B4332; }

h2 { 
    text-align: center; 
    color: #2D6A4F; 
    margin-top: 40px; 
    margin-bottom: 4px; 
}

p.quiz-desc { 
    text-align: center; 
    color: #1B4332; 
    margin-bottom: 16px; 
}

.coin-display {
    text-align: right;
    font-size: 1rem;
    font-weight: 600;
    color: #FFD93D;
    margin-bottom: 12px;
    flex-shrink: 0;
    margin-right: 10px;
}
.coin-icon {
    width: 22px;
    height: 22px;
    vertical-align: middle;
    margin-right: 4px;
}c:\xampp\htdocs\toPass\camera.php
/* Questions scrollable like leaderboard */
.quiz-content {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.question-card {
    background: #fff; 
    border-radius: 14px; 
    padding: 16px; 
    box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
}

.option { 
    display: block; 
    margin-bottom: 8px; 
    font-size: 0.9rem; 
    padding: 6px 10px; 
    border-radius: 8px; 
    color: #000;
}

/* ✅ Correct answer - green */
.correct {
    background: #C8E6C9;
    color: #1B5E20;
    font-weight: 600;
}

/* ❌ Wrong user-selected answer - red */
.user-wrong {
    background: #FFCDD2;
    color: #B71C1C;
    font-weight: 600;
}
</style>

</head>
<body>

<div class="container">
    <button class="back-btn" onclick="window.location.href='quiz.php'">&larr;</button>
    <h2><?= htmlspecialchars($quiz['title']); ?></h2>
    <p class="quiz-desc"><?= htmlspecialchars($quiz['description']); ?></p>
    <div class="coin-display">
        <img src="images/icon-gamecoin.png" class="coin-icon"> +<?= $quiz_points ?> Points
    </div>

    <div class="quiz-content">
        <?php foreach($questions as $index => $q): 
            $qid = $q['question_id'];
            $user_choice = strtolower($user_answers_array[$qid] ?? '');
            $correct_choice = strtolower($q['correct_answer']);
        ?>
        <div class="question-card">
            <p><strong>Q<?= $index+1 ?>:</strong> <?= htmlspecialchars($q['question_text']); ?></p>

            <?php foreach(['a','b','c','d'] as $opt):
                $text = $q["choice_$opt"];
                if(!$text) continue;
                $class = '';
                if ($user_choice === $opt && $user_choice === $correct_choice) $class = 'correct';
                elseif ($user_choice === $opt && $user_choice !== $correct_choice) $class = 'user-wrong';
                elseif ($opt === $correct_choice) $class = 'correct';
            ?>
            <div class="option <?= $class ?>">
                <?= strtoupper($opt) ?>. <?= htmlspecialchars($text); ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>
