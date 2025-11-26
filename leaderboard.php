<?php
include('connect.php');
session_start();

// Only show leaderboard if logged in
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first!'); window.location.href='login.html';</script>";
  exit;
}

$current_user = $_SESSION['user_id'];

// Get leaderboard data
$sql = "
  SELECT 
    u.user_id,
    u.first_name,
    p.total_points
  FROM user_points p
  INNER JOIN users u ON u.user_id = p.user_id
  ORDER BY p.total_points DESC
";
$result = $conn->query($sql);

$rank = 1;
$leaderboard = [];
while ($row = $result->fetch_assoc()) {
  $leaderboard[] = [
    'rank' => $rank++,
    'user_id' => $row['user_id'],
    'first_name' => $row['first_name'],
    'total_points' => $row['total_points']
  ];
}

// Find current user info
$currentUserData = null;
foreach ($leaderboard as $item) {
  if ($item['user_id'] === $current_user) {
    $currentUserData = $item;
    break;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Leaderboard</title>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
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
  width: 90%;
  margin-top:10px;
  margin-left:5px;
  margin-right:5px;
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

.user-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-radius: 12px;
  border: 2px solid #000;
  margin-bottom: 3vw;
  padding: 3vw;
  background: linear-gradient(135deg, #00c853, #b2ff59);
  box-shadow: 0 3px 6px rgba(0,0,0,0.25);
  transition: transform 0.3s;
  margin-left:3vw;
}
.user-card.current-user {
  background: linear-gradient(135deg, #ffd54f, #f6a821);
  border: 3px solid #3a3a3a;
  
}
.user-card:hover {
  transform: scale(1.03);c
}
.rank {
  width: 12vw;
  height: 12vw;
  min-width: 35px;
  min-height: 35px;
  border-radius: 50%;
  display: flex;
  justify-content: center;
  align-items: center;
  background: #f6a821;
  border: 2px  solid #000;
  font-size: 3vw;
  color: #000;
  margin-left:2vw;
}
.username {
  flex: 1;
  text-align: left;
  padding-left: 3vw;
  font-size: 2.4vw;
}
.points {
  font-size: 2.4vw;
  display: flex;
  align-items: center;
  gap: 1vw;
}
.points img {
  width: 6vw;
  height: 6vw;
  max-width: 25px;
  max-height: 25px;
}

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
    <p>Leaderboard - Tingnan ang iyong Rank</p>
  </div>

  <div class="content">
    <div class="scroll-box">
      <?php if ($currentUserData): ?>
      <div class="user-card current-user">
        <div class="rank"><?= $currentUserData['rank'] ?></div>
        <div class="username"><?= htmlspecialchars($currentUserData['first_name']) ?> (You)</div>
        <div class="points"><?= $currentUserData['total_points'] ?> <img src="images/icon-gamecoin.png" alt="coin"></div>
      </div>
      <?php endif; ?>

      <?php foreach ($leaderboard as $item): ?>
        <?php if ($item['user_id'] !== $current_user): ?>
          <div class="user-card">
            <div class="rank"><?= $item['rank'] ?></div>
            <div class="username"><?= htmlspecialchars($item['first_name']) ?></div>
            <div class="points"><?= $item['total_points'] ?> <img src="images/icon-gamecoin.png" alt="coin"></div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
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
