<?php
include('connect.php');
session_start();
$user_id = $_SESSION['user_id'] ?? null;

$verify_sql = "SELECT verification_status FROM user_info WHERE user_id=?";
$stmt_verify = $conn->prepare($verify_sql);
$stmt_verify->bind_param("s", $user_id);
$stmt_verify->execute();
$verify = $stmt_verify->get_result()->fetch_assoc()['verification_status'] ?? 'unverified';
$is_verified = $verify === 'verified';

$missions = $conn->query("SELECT * FROM missions ORDER BY launch_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Challenge World</title>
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

.mission-card {
  border-radius: 12px;
  border: 2px solid #000;
  margin-bottom: 3vw;
  padding: 3vw;
  background: linear-gradient(135deg, #00c853, #b2ff59);
  box-shadow: 0 3px 6px rgba(0,0,0,0.25);
  transition: 0.3s;
  margin-left:3vw;
}

.mission-title { font-size: 3.1vw; color: #fff; margin: 0 0 2vw; }
.mission-desc { font-size: 2.4vw; color: #fff; margin-bottom: 2vw; }
.mission-info { font-size: 2.4vw; color: #fff; margin-bottom: 1.5vw; }

.do-btn,
.status-btn {
  font-size: 2.4vw;
  padding: 1.5vw 3vw;
  border-radius: 8px;
  border: 2px solid #000;
  text-decoration: none;
  display: inline-block;
}
.do-btn { background: linear-gradient(180deg, #00c853, #76ff03); color: #062b02; }
.pending { background: #ffeb3b; color: #333; }
.done { background: #4caf50; color: white; }
.rejected { background: #f44336; color: white; }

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
      <p style="background:#f44336;">Ang iyong account ay hindi pa verified.</p>
    <?php else: ?>
      <p>Gawin ito upang mag-earn ng points</p>
    <?php endif; ?>
  </div>

  <div class="header-tabs">
    <a href="mission.php" class="tab active">MISSION</a>
    <a href="quiz.php" class="tab">QUIZ</a>
  </div>

  <div class="content">
    <div class="scroll-box">
      <?php
      if ($missions && $missions->num_rows > 0) {
        while ($row = $missions->fetch_assoc()) {
          

    // ❗ Skip expired missions
    if (strtotime($row['end_date']) < time()) {
        continue;
    }

          $check_sql = "SELECT status FROM user_missions WHERE user_id='$user_id' AND mission_id='".$row['mission_id']."'";
          $check_result = mysqli_query($conn, $check_sql);

          $link_start = '<div class="mission-card">';
          $link_end = '</div>';

          if ($check_result->num_rows > 0) {
            $status = $check_result->fetch_assoc()['status'];

            if ($status === 'pending') {
              $link_start = '<a href="view_mission_proof.php?mission_id='.$row['mission_id'].'" style="text-decoration:none;color:inherit;"><div class="mission-card">';
              $link_end = '</div></a>';
            }
          }

          echo $link_start;
          echo '<h2 class="mission-title">'.$row['title'].'</h2>';
          echo '<p class="mission-desc">'.$row['description'].'</p>';
          echo '<p class="mission-info">🎯 Points: '.$row['points'].'</p>';
          echo '<p class="mission-info">🚀 Launch: '.$row['launch_date'].'</p>';
          echo '<p class="mission-info">⏰ Expires: '.$row['end_date'].'</p>';

          if ($check_result->num_rows > 0) {
            $status = mysqli_fetch_assoc(mysqli_query($conn, $check_sql))['status'];

            if ($status === 'pending') echo '<span class="status-btn pending">⏳ Pending</span>';
            elseif ($status === 'done') echo '<span class="status-btn done">✅ Done</span>';
            elseif ($status === 'rejected') echo '<span class="status-btn rejected">❌ Rejected</span>';

          } else {
            if ($is_verified)
              echo '<a class="do-btn" href="camera.php?mission_id='.$row['mission_id'].'">DO IT</a>';
            else
              echo '<span class="status-btn pending">🔒 Verify Account</span>';
          }

          echo $link_end;
        }
      } else {
        echo '<p style="text-align:center;color:white;font-size:3vw;">No missions available.</p>';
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