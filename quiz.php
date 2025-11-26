<?php
include('connect.php');
session_start();

$user_id = $_SESSION['user_id'] ?? null;

// Fetch user verification status
$verify_sql = "SELECT verification_status FROM user_info WHERE user_id=?";
$stmt_verify = $conn->prepare($verify_sql);
$stmt_verify->bind_param("s", $user_id);
$stmt_verify->execute();
$verify = $stmt_verify->get_result()->fetch_assoc()['verification_status'] ?? 'unverified';
$is_verified = $verify === 'verified';

// Fetch all quizzes
$quizzes = $conn->query("SELECT * FROM quizzes ORDER BY launch_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quiz World</title>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Pacifico&display=swap" rel="stylesheet">
<style>
body {
  margin: 0;
  font-family: 'Press Start 2P', cursive;
  font-size: 2.5vw;
  background: #ffffff;
  display: flex;
  justify-content: center;
  align-items: center;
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

/* Content area grows to fill available space */
.content {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: flex-start; /* keep items at top */
}

/* Scroll box fills content and has min-height */
.scroll-box {
  width: 94%;
  flex: 1;
  min-height: 200px;  /* ensures visible area even if few items */
  overflow-y: auto;
  padding-right: 10px;
  display: flex;
  flex-direction: column;
  gap: 3vw;  /* spacing between cards */
}


.top-header {
  width: 85%;
  background: rgba(246,168,33,0.8);
  border: 3px solid #3a3a3a;
  border-radius: 12px;
  margin: 3vw auto 2vw;
  padding: 2vw;
  text-align: center;
  color: #024611;
  margin-top: 20px;
}
.top-header p {
  font-size: 2.7vw;
  background: rgba(255,255,255,0.7);
  padding: 1vw 2vw;
  border-radius: 10px;
  border: 2px solid #024611;
}

.header-tabs {
  display: flex;
  justify-content: center;
  gap: 2vw;
  margin: 2vw auto;
  width: 85%;
}

.tab {
  flex: 1;
  text-align: center;
  background: #ffffff;
  color: #062b02;
  border: 3px solid #3a3a3a;
  border-radius: 12px;
  padding: 2vw 0;
  font-size: 2.6vw;
  text-decoration: none;
  transition: 0.25s;
}
.tab.active {
  background: #0ccee3;
  box-shadow: 0 0 15px #0ccee3;
}

.content {
  flex: 1;
  overflow: hidden;
  display: flex;
  justify-content: center;
}

.scroll-box {
  width: 94%;
  max-height: calc(100vh - 230px);
  overflow-y: auto;
  padding-right: 10px;
}

.quiz-card {
  border-radius: 12px;
  border: 2px solid #000;
  margin-bottom: 3vw;
  padding: 3vw;
  background: linear-gradient(135deg, #00c853, #b2ff59);
  box-shadow: 0 3px 6px rgba(0,0,0,0.25);
  transition: 0.3s;
  margin-left:3vw;
}
.quiz-title { font-size: 3.1vw; color: #fff; margin: 0 0 2vw; }
.quiz-desc { font-size: 2.4vw; color: #fff; margin-bottom: 2vw; }
.quiz-info { font-size: 2.4vw; color: #fff; margin-bottom: 1.5vw; }

.start-btn,
.status-btn {
  font-size: 2.4vw;
  padding: 1.5vw 3vw;
  border-radius: 8px;
  border: 2px solid #000;
  text-decoration: none;
  display: inline-block;
}
.start-btn { background: linear-gradient(180deg, #00c853, #76ff03); color: #062b02; }
.pending { background: #ffeb3b; color: #333; }
.done { background: #4caf50; color: white; }

.bottom-nav {
  width: 95%;
  display: flex;
  justify-content: space-around;
  padding: 2vw;
  background: rgba(255,255,255,0.2);
  backdrop-filter: blur(10px);
  border-radius: 5vw;
  margin: 2vw auto 4vw;
}
.nav-item img {
  width: 9vw;
  height: 9vw;
}
</style>
</head>
<body>
<div class="container">

  <div class="top-header">
    <?php if (!$is_verified): ?>
      <p style="background:#f44336;">Ang iyong account ay hindi pa verified. Ipaverify upang makapaglaro.</p>
    <?php else: ?>
      <p>Sagutin ang mga quiz upang mag-earn ng points!</p>
    <?php endif; ?>
  </div>

  <div class="header-tabs">
    <a href="mission.php" class="tab">MISSION</a>
    <a href="quiz.php" class="tab active">QUIZ</a>
  </div>

  <div class="content">
    <div class="scroll-box">
      <?php
      if ($quizzes && $quizzes->num_rows > 0) {
    while ($row = $quizzes->fetch_assoc()) {

        // ❗ Skip expired quizzes
        if (strtotime($row['end_date']) < time()) {
            continue;
        }

            $quiz_id = $row['quiz_id'];

            $check_stmt = $conn->prepare("SELECT quiz_points FROM user_quiz_answers WHERE user_id=? AND quiz_id=?");
            $check_stmt->bind_param("si", $user_id, $quiz_id);
            $check_stmt->execute();
            $result_check = $check_stmt->get_result();
            $user_score = $result_check->fetch_assoc();

            if ($result_check->num_rows > 0) {
                $link = "quiz_result.php?quiz_id=".$quiz_id;
            } else {
                $link = $is_verified ? "quiz_take.php?quiz_id=".$quiz_id : "#";
            }

            echo '<a href="'.$link.'" style="text-decoration:none;color:inherit;">';
            echo '<div class="quiz-card">';
            echo '<h2 class="quiz-title">'.htmlspecialchars($row['title']).'</h2>';
            echo '<p class="quiz-desc">'.htmlspecialchars($row['description']).'</p>';
            echo '<p class="quiz-info">🎯 Points: '.$row['total_points'].'</p>';
            echo '<p class="quiz-info">🚀 Launch: '.$row['launch_date'].'</p>';
            echo '<p class="quiz-info">⏰ Ends: '.$row['end_date'].'</p>';

            if ($result_check->num_rows > 0) {
                echo '<span class="status-btn done">✅ Done ('.$user_score['quiz_points'].' pts)</span>';
            } else {
                if ($is_verified) echo '<span class="start-btn">START QUIZ</span>';
                else echo '<span class="status-btn pending">🔒 Verify Account to Take</span>';
            }

            echo '</div></a>';
        }
      } else {
        echo '<p style="text-align:center;color:white;font-size:3vw;">No quizzes available.</p>';
      }
      ?>
    </div>
  </div>

  <div class="bottom-nav">
    <a href="mission.php" class="nav-item"><img src="images/3.png" /></a>
    
    <a href="home_game.php" class="nav-item"><img src="images/home.png" /></a>
    <a href="leaderboard.php" class="nav-item"><img src="images/leaderboard.png" /></a>
  </div>

</div>
</body>
</html>
