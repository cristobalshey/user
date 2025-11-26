<?php
include('connect.php');
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$quiz_id = $_GET['quiz_id'] ?? null;

if (!$quiz_id) {
    echo "<p style='color:red;text-align:center;'>No quiz selected.</p>";
    exit;
}

// Fetch quiz info securely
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
$quiz_points = isset($quiz['total_points']) ? $quiz['total_points'] : 0;

// Fetch quiz questions securely
$question_sql = "SELECT * FROM quiz_questions WHERE quiz_id = ?";
$stmt2 = $conn->prepare($question_sql);
$stmt2->bind_param("i", $quiz_id);
$stmt2->execute();
$question_result = $stmt2->get_result();

$questions = [];
while ($q = $question_result->fetch_assoc()) {
    $questions[] = $q;
}
$total_questions = count($questions);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($quiz['title']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>

/* ===================== GLOBAL ===================== */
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

/* ===================== BACK BUTTON ===================== */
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

/* ===================== HEADER ===================== */
h2 {
    text-align: center;
    color: #2D6A4F;
    margin-top: 40px;
    margin-bottom: 4px;
    flex-shrink: 0;
}
p.quiz-desc {
    text-align: center;
    color: #1B4332;
    margin-bottom: 16px;
    flex-shrink: 0;
}

/* ===================== COIN DISPLAY ===================== */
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
}

/* ===================== PROGRESS BAR ===================== */
.progress-bar {
    width: 100%;
    background: #d1e7dd;
    border-radius: 12px;
    overflow: hidden;
    height: 14px;
    margin-bottom: 16px;
    flex-shrink: 0;
}
.progress {
    width: 0%;
    height: 100%;
    background: #2D6A4F;
    transition: 0.3s;
}

/* ===================== QUIZ CONTENT ===================== */
.quiz-content {
    flex: 1; /* fill remaining space */
    display: flex;
    flex-direction: column;
    overflow-y: auto; /* scrollable if many questions */
    padding-right: 10px;
    gap: 16px;
}

/* Scrollbar styling */
.quiz-content::-webkit-scrollbar {
    width: 6px;
}
.quiz-content::-webkit-scrollbar-thumb {
    background: #52B788;
    border-radius: 10px;
}

/* ===================== QUESTION CARD ===================== */
.question-card {
    display: none;
    background: #fff;
    border-radius: 14px;
    padding: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}
.question-card.active {
    display: block;
    border-left: 6px solid #52B788;
}

/* ===================== OPTIONS ===================== */
.options {
    margin-top: 10px;
}
.option {
    display: block;
    margin-bottom: 8px;
    font-size: 0.9rem;
}
input[type="radio"] {
    margin-right: 8px;
}

/* ===================== BUTTONS ===================== */
.button-container {
    flex-shrink: 0;
    padding-top: 10px;
}
.next-btn, .submit-btn {
    width: 90%;
    padding: 12px 0;
    background: #52B788;
    color: white;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: 0.3s;
    margin-bottom: 20px;

    /* Add these to center */
    display: block;
    margin-left: auto;
    margin-right: auto;
}
.next-btn:hover, .submit-btn:hover {
    background: #2D6A4F;
}

.submit-btn {
    display: none;
}

</style>
</head>
<body>

<div class="container">
    <button class="back-btn" onclick="window.location.href='mission.php'">&larr;</button>

    <h2><?= htmlspecialchars($quiz['title']); ?></h2>
    <p class="quiz-desc"><?= htmlspecialchars($quiz['description']); ?></p>
    <div class="coin-display">
        <img src="images/icon-gamecoin.png" class="coin-icon"> +<?= $quiz_points ?> Points
    </div>
    <div class="progress-bar"><div class="progress" id="progress"></div></div>

    <form action="quiz_submit.php" method="POST" id="quizForm" style="display:flex; flex-direction:column; height:100%;">
        <input type="hidden" name="quiz_id" value="<?= $quiz_id; ?>">

        <div class="quiz-content">
            <?php foreach ($questions as $index => $q): ?>
            <div class="question-card <?php if($index===0) echo 'active'; ?>" data-index="<?= $index ?>">
                <p><strong>Q<?= $index + 1 ?>.</strong> <?= htmlspecialchars($q['question_text']); ?></p>
                <div class="options">
                    <?php foreach(['a','b','c','d'] as $opt): 
                        $opt_text = $q["choice_$opt"];
                    ?>
                    <label class="option">
                        <input type="radio" name="answer[<?= $q['question_id']; ?>]" value="<?= strtoupper($opt); ?>" required>
                        <?= strtoupper($opt) ?>. <?= htmlspecialchars($opt_text); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="button-container">
            <button type="button" class="next-btn" id="nextBtn">Next</button>
            <button type="submit" class="submit-btn" id="submitBtn">Submit Quiz</button>
        </div>
    </form>
</div>

<script>
const questions = document.querySelectorAll('.question-card');
let current = 0;
const total = questions.length;
const progress = document.getElementById('progress');
const nextBtn = document.getElementById('nextBtn');
const submitBtn = document.getElementById('submitBtn');

function showQuestion(index){
    questions.forEach((q,i)=>q.classList.remove('active'));
    questions[index].classList.add('active');
    progress.style.width = `${(index/total)*100}%`;

    if(index === total-1){
        nextBtn.style.display='none';
        submitBtn.style.display='block';
    } else {
        nextBtn.style.display='block';
        submitBtn.style.display='none';
    }
}

nextBtn.addEventListener('click', ()=>{
    const radios = questions[current].querySelectorAll('input[type="radio"]');
    if(!Array.from(radios).some(r=>r.checked)){
        alert('Please select an answer.');
        return;
    }
    if(current<total-1){ current++; showQuestion(current); }
});
const quizForm = document.getElementById('quizForm');

quizForm.addEventListener('submit', function(e){
    e.preventDefault(); // prevent normal form submit

    const formData = new FormData(quizForm);

    // 1️⃣ Submit quiz answers
    fetch('quiz_submit.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success'){
            // 2️⃣ Update points via AJAX
            const pointsData = new FormData();
            pointsData.append('user_id', '<?= $user_id ?>');
            pointsData.append('points', data.collected_points);
            pointsData.append('type', 'quiz');

            return fetch('update_points.php', {
                method: 'POST',
                body: pointsData
            })
            .then(res2 => res2.json())
            .then(upd => {
                if(upd.status === 'success'){
                    // 3️⃣ Update coin display
                    document.querySelector('.coin-display').innerHTML =
                        '<img src="images/icon-gamecoin.png" class="coin-icon"> ' + upd.total_points + ' Points';
                }
                // 4️⃣ Redirect to quiz_result
                window.location.href = 'quiz_result.php?quiz_id=<?= $quiz_id ?>';
            });
        } else {
            alert(data.message || 'Error submitting quiz.');
        }
    })
    .catch(err => console.error(err));
});
showQuestion(0);
</script>
</body>
</html>
