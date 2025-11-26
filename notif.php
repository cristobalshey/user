<?php
// Uploaded DB dump (for reference): /mnt/data/topass (4).sql
session_start();
include('connect.php'); // Your DB connection

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$notifications = [];

$_SESSION['seen_notifications'] = true;

/* ---------------------------
   Helper: push notification (dedupe by key)
   --------------------------- */
$seen_keys = [];
function push_note(&$arr, &$seen_keys, $key, $note) {
    if (isset($seen_keys[$key])) return;
    $seen_keys[$key] = true;
    $arr[] = $note;
}

/* ============================================================
   A. GENERAL: NEW MISSIONS (launch_date = today)
   ============================================================ */
$missionQuery = $conn->prepare("
    SELECT mission_id, title, description, launch_date
    FROM missions
    WHERE launch_date = ?
");
$missionQuery->bind_param("s", $today);
$missionQuery->execute();
$missions = $missionQuery->get_result();
while ($row = $missions->fetch_assoc()) {
    $key = "mission_".$row['mission_id'];
    push_note($notifications, $seen_keys, $key, [
        "icon" => "fa-recycle",
        "title" => "New Mission Available!",
        "message" => $row['title'] . " — " . $row['description'],
        "time" => "Today"
    ]);
}
$missionQuery->close();

/* ============================================================
   B. GENERAL: NEW QUIZZES (launch_date = today)
   ============================================================ */
$quizQuery = $conn->prepare("
    SELECT quiz_id, title, description, launch_date
    FROM quizzes
    WHERE launch_date = ?
");
$quizQuery->bind_param("s", $today);
$quizQuery->execute();
$quizzes = $quizQuery->get_result();
while ($row = $quizzes->fetch_assoc()) {
    $key = "quiz_".$row['quiz_id'];
    push_note($notifications, $seen_keys, $key, [
        "icon" => "fa-question-circle",
        "title" => "New Quiz Released!",
        "message" => $row['title'] . " — " . $row['description'],
        "time" => "Today"
    ]);
}
$quizQuery->close();

/* ============================================================
   C. GENERAL: SYSTEM UPDATES (push_notifications table, active today)
   ============================================================ */
$updateQuery = $conn->prepare("
    SELECT id, title, description
    FROM push_notifications
    WHERE status = 'Active' AND active_from <= ? AND active_to >= ?
");
$updateQuery->bind_param("ss", $today, $today);
$updateQuery->execute();
$updates = $updateQuery->get_result();
while ($row = $updates->fetch_assoc()) {
    $key = "update_".$row['id'];
    push_note($notifications, $seen_keys, $key, [
        "icon" => "fa-bell",
        "title" => $row['title'],
        "message" => $row['description'],
        "time" => "Today"
    ]);
}
$updateQuery->close();

/* ============================================================
   D. GENERAL: REWARDS AVAILABLE (status active & date range includes today)
   ============================================================ */
$rewardQuery = $conn->prepare("
    SELECT reward_id, name, description, points, start_date, end_date
    FROM rewards
    WHERE status = 'active' AND start_date <= ? AND end_date >= ?
");
$rewardQuery->bind_param("ss", $today, $today);
$rewardQuery->execute();
$rewards = $rewardQuery->get_result();
while ($row = $rewards->fetch_assoc()) {
    $key = "reward_".$row['reward_id'];
    push_note($notifications, $seen_keys, $key, [
        "icon" => "fa-gift",
        "title" => "New Reward Available!",
        "message" => $row['name'] . " — " . ($row['description'] ?? "Redeem for " . $row['points'] . " points"),
        "time" => "Today"
    ]);
}
$rewardQuery->close();

/* ============================================================
   E. USER-SPECIFIC: ACCOUNT VERIFICATION
   ============================================================ */
$verQuery = $conn->prepare("
    SELECT verification_status
    FROM user_info
    WHERE user_id = ?
");
$verQuery->bind_param("s", $user_id);
$verQuery->execute();
$userInfo = $verQuery->get_result()->fetch_assoc();

if ($userInfo) {
    if ($userInfo['verification_status'] === 'verified') {
        $key = "user_verified_".$user_id;
        push_note($notifications, $seen_keys, $key, [
            "icon" => "fa-user-check",
            "title" => "Account Verified!",
            "message" => "Your EcoTrack account has been verified successfully.",
            "time" => "Just now"
        ]);
    } 
    elseif ($userInfo['verification_status'] === 'rejected') {
        $key = "user_rejected_".$user_id;
        push_note($notifications, $seen_keys, $key, [
            "icon" => "fa-user-xmark",
            "title" => "Verification Rejected",
            "message" => "Your verification request was rejected. Please review your ID details and resubmit.",
            "time" => "Recently"
        ]);
    }
    elseif ($userInfo['verification_status'] === 'banned') {
        $key = "user_banned_".$user_id;
        push_note($notifications, $seen_keys, $key, [
            "icon" => "fa-ban",
            "title" => "Account Banned",
            "message" => "Your account has been banned. Please contact support.",
            "time" => "Recently"
        ]);
    }
}
$verQuery->close();


/* ============================================================
   F. USER-SPECIFIC: LATEST MISSION STATUS for this user (approved/rejected/pending)
      We'll fetch the last mission entry for this user (if any).
   ============================================================ */
$missionStatusQuery = $conn->prepare("
    SELECT um.user_mission_id, m.title, um.status, um.completed_at
    FROM user_missions um
    JOIN missions m ON um.mission_id = m.mission_id
    WHERE um.user_id = ?
    ORDER BY um.completed_at DESC, um.user_mission_id DESC
    LIMIT 1
");
$missionStatusQuery->bind_param("s", $user_id);
$missionStatusQuery->execute();
$missionStatus = $missionStatusQuery->get_result()->fetch_assoc();
if ($missionStatus) {
    $ms_key = "user_mission_".$missionStatus['user_mission_id'];
    if ($missionStatus['status'] === 'done') {
        push_note($notifications, $seen_keys, $ms_key, [
            "icon" => "fa-check-circle",
            "title" => "Mission Approved!",
            "message" => "Your mission '{$missionStatus['title']}' has been approved.",
            "time" => "Recently"
        ]);
    } elseif ($missionStatus['status'] === 'rejected') {
        push_note($notifications, $seen_keys, $ms_key, [
            "icon" => "fa-times-circle",
            "title" => "Mission Rejected",
            "message" => "Your mission '{$missionStatus['title']}' was rejected. Check proof and try again.",
            "time" => "Recently"
        ]);
    } elseif ($missionStatus['status'] === 'pending') {
        // optional: show pending status if you want
        // push_note(...);
    }
}
$missionStatusQuery->close();

/* ============================================================
   G. USER-SPECIFIC: LATEST ADMIN MESSAGE
   ============================================================ */
$msgQuery = $conn->prepare("
    SELECT id, message, sent_at
    FROM messages
    WHERE user_id = ? AND sender = 'admin'
    ORDER BY sent_at DESC
    LIMIT 1
");
$msgQuery->bind_param("s", $user_id);
$msgQuery->execute();
$reply = $msgQuery->get_result()->fetch_assoc();

if ($reply) {
    $key = "msg_admin_".$reply['id'];
    push_note($notifications, $seen_keys, $key, [
        "icon" => "fa-envelope",
        "title" => "Admin Message",
        "message" => $reply['message'],
        "time" => isset($reply['sent_at']) ? date('M d, H:i', strtotime($reply['sent_at'])) : "Just now"
    ]);
}
$msgQuery->close();


/* ============================================================
   H. USER-SPECIFIC: RECENT REWARD REDEMPTIONS (when user redeems a reward)
   ============================================================ */
$redeemQuery = $conn->prepare("
    SELECT rr.redemption_id, r.name, rr.money, rr.redeemed_at
    FROM reward_redemptions rr
    LEFT JOIN rewards r ON rr.reward_id = r.reward_id
    WHERE rr.user_id = ?
    ORDER BY rr.redeemed_at DESC
    LIMIT 1
");
$redeemQuery->bind_param("s", $user_id);
$redeemQuery->execute();
$redeem = $redeemQuery->get_result()->fetch_assoc();
if ($redeem) {
    $key = "redeem_".$redeem['redemption_id'];
    $msg = $redeem['name'] ?? "Reward redeemed";
    if (!empty($redeem['money'])) {
        $msg .= " — Php " . number_format($redeem['money'], 2);
    }
    push_note($notifications, $seen_keys, $key, [
        "icon" => "fa-hand-holding-dollar",
        "title" => "Reward Redeemed",
        "message" => $msg,
        "time" => (isset($redeem['redeemed_at']) ? date('M d, H:i', strtotime($redeem['redeemed_at'])) : "Just now")
    ]);
}
$redeemQuery->close();

/* ============================================================
   I. USER-SPECIFIC: BAN / UNBAN (latest ban record)
   ============================================================ */
$banQuery = $conn->prepare("
    SELECT ban_id, reason, duration, banned_at, expires_at, is_active
    FROM user_bans
    WHERE user_id = ?
    ORDER BY banned_at DESC, ban_id DESC
    LIMIT 1
");
$banQuery->bind_param("s", $user_id);
$banQuery->execute();
$ban = $banQuery->get_result()->fetch_assoc();
if ($ban) {
    $ban_key = "ban_".$ban['ban_id'];
    if ($ban['is_active'] == 1) {
        $expires_text = $ban['expires_at'] ? date('M d, H:i', strtotime($ban['expires_at'])) : $ban['duration'];
        push_note($notifications, $seen_keys, $ban_key, [
            "icon" => "fa-ban",
            "title" => "Account Banned",
            "message" => "Reason: " . ($ban['reason'] ?? "unspecified") . " — Expires: " . $expires_text,
            "time" => (isset($ban['banned_at']) ? date('M d, H:i', strtotime($ban['banned_at'])) : "Just now")
        ]);
    } else {
        // If latest ban record is not active then user was unbanned (or ban expired)
        $unban_key = "unban_".$ban['ban_id'];
        $unban_time = $ban['expires_at'] ?? $ban['banned_at'];
        push_note($notifications, $seen_keys, $unban_key, [
            "icon" => "fa-unlock",
            "title" => "Account Unbanned",
            "message" => "Your ban has been lifted. You may now access your account.",
            "time" => (isset($unban_time) ? date('M d, H:i', strtotime($unban_time)) : "Recently")
        ]);
    }
}
$banQuery->close();

/* ============================================================
   Final: If no notifications, show placeholder
   ============================================================ */
if (empty($notifications)) {
    $notifications[] = [
        "icon" => "fa-bell",
        "title" => "No new notifications",
        "message" => "You are fully updated!",
        "time" => "Now"
    ];
}

/* Optional: sort notifications by priority/time if you want.
   For now they appear in this order: general (missions/quizzes/updates/rewards),
   then user-specific (verification, mission status, reply, redemption, ban).
*/

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications</title>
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

.container {
  width: 100%;
  max-width: 500px;
  height: 100vh;
  display: flex;
  flex-direction: column;
  margin: 0 auto;
  padding-bottom: 4vw;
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
  margin-top: 40px;
}
.top-header p {
  font-size: 2.7vw;
  background: rgba(255,255,255,0.7);
  padding: 1vw 2vw;
  border-radius: 10px;
  border: 2px solid #024611;
}

.content {
  flex: 1;
  overflow: hidden;
  display: flex;
  justify-content: center;
}

.scroll-box {
  width: 90%;
    margin-top:10px;
  margin-left:5px;
  max-height: calc(100vh - 230px);
  overflow-y: auto;
  padding-right: 10px;
  display: flex;
  flex-direction: column;
  gap: 3vw;
}

.notification-card {
  border-radius: 12px;
  border: 2px solid #000;
  padding: 3vw;
  background: linear-gradient(135deg, #00c853, #b2ff59);
  box-shadow: 0 3px 6px rgba(0,0,0,0.25);
  transition: transform 0.3s;
  
}
.notification-card:hover {
  transform: scale(1.03);
}
.notification-card h3 {
  font-size: 2.8vw;
  margin: 0 0 1vw;
  color: #062b02;
}
.notification-card p {
  font-size: 2.4vw;
  margin: 0 0 1vw;
  color: #062b02;
}
.notification-card .notification-time {
  font-size: 2vw;
  color: #333;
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
    <p>Notifications - Stay updated!</p>
  </div>

  <div class="content">
    <div class="scroll-box">
      <?php if (empty($notifications)) : ?>
        <div class="notification-card">
          <h3>No new notifications</h3>
          <p>You are fully updated!</p>
          <span class="notification-time">Now</span>
        </div>
      <?php else: ?>
        <?php foreach ($notifications as $note): ?>
          <div class="notification-card">
            <h3><?= htmlspecialchars($note['title']); ?></h3>
            <p><?= htmlspecialchars($note['message']); ?></p>
            <span class="notification-time"><?= htmlspecialchars($note['time']); ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="bottom-nav">
    <a href="mission.php" class="nav-item"><img src="images/3.png" /></a>
    <a href="home_game.php" class="nav-item"><img src="images/home.png" /></a>
    <a href="leaderboard.php" class="nav-item"><img src="images/leaderboard.png" /></a>
  </div>

</div>
<script>
document.querySelectorAll('.notification-card').forEach(card => {
  const content = card.querySelector('.notification-content');

  card.addEventListener('click', () => {
    // Toggle active state
    card.classList.toggle('active');

    if (card.classList.contains('active')) {
      // Expand to full scroll height
      content.style.maxHeight = content.scrollHeight + 'px';
      content.style.opacity = 1;
    } else {
      // Collapse
      content.style.maxHeight = 0;
      content.style.opacity = 0;
    }
  });
});
</script>

</body>
</html>