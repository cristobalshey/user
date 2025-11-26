
<?php
session_start();
include('connect.php');

// --- Check if user is logged in ---
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Check if user exists in user_info ---
$stmt = $conn->prepare("SELECT 1 FROM user_info WHERE user_id=? LIMIT 1");
$stmt->bind_param("s", $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    $stmt->close();
    session_destroy();
    exit("<script>alert('User does not exist.'); window.location.href='login.html';</script>");
}
$stmt->close();

// --- Function to update total points ---
function update_user_points($conn, $user_id) {
    // Total quiz points
    $quiz_sql = "SELECT COALESCE(SUM(quiz_points),0) AS total_quiz FROM user_quiz_answers WHERE user_id=?";
    $stmt = $conn->prepare($quiz_sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $total_quiz = $stmt->get_result()->fetch_assoc()['total_quiz'];
    $stmt->close();

    // Total mission points
    $mission_sql = "SELECT COALESCE(SUM(points_earned),0) AS total_mission FROM user_missions WHERE user_id=?";
    $stmt = $conn->prepare($mission_sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $total_mission = $stmt->get_result()->fetch_assoc()['total_mission'];
    $stmt->close();

    // Total waste points
    $waste_sql = "SELECT COALESCE(waste_points,0) AS total_waste FROM user_points WHERE user_id=?";
    $stmt = $conn->prepare($waste_sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $total_waste = $stmt->get_result()->fetch_assoc()['total_waste'];
    $stmt->close();

    // Total redeemed points (status='pending')
    $redeemed_sql = "SELECT COALESCE(SUM(redeemed_points),0) AS total_redeemed FROM reward_redemptions WHERE user_id=? AND status='done'";
    $stmt = $conn->prepare($redeemed_sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $total_redeemed = $stmt->get_result()->fetch_assoc()['total_redeemed'];
    $stmt->close();

  $total_pending = 0;
$stmt = $conn->prepare("SELECT COALESCE(SUM(redeemed_points),0) FROM reward_redemptions 
                        WHERE user_id=? AND status='pending'");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$total_pending = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$total_points = $total_quiz + $total_mission + $total_waste - $total_redeemed - $total_pending;

    if ($total_points < 0) $total_points = 0;

    // Update user_points table
    $update_sql = "INSERT INTO user_points
                   (user_id, mission_points, quiz_points, waste_points, total_points)
                   VALUES (?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE
                   mission_points=VALUES(mission_points),
                   quiz_points=VALUES(quiz_points),
                   waste_points=VALUES(waste_points),
                   total_points=VALUES(total_points)";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("siiii", $user_id, $total_mission, $total_quiz, $total_waste, $total_points);
    $stmt->execute();
    $stmt->close();

    return $total_points;
}
$total_points = update_user_points($conn, $user_id);

// --- Handle redemption submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reward_id'])) {
    $reward_id = $_POST['reward_id'];
    $gcash_name = trim($_POST['gcash_name']);
    $gcash_number = trim($_POST['gcash_number']);

    // Fetch reward info
    $stmt = $conn->prepare("SELECT points, money FROM rewards WHERE reward_id=? LIMIT 1");
    $stmt->bind_param("i", $reward_id);
    $stmt->execute();
    $reward = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$reward) {
        exit("<script>alert('Reward not found'); history.back();</script>");
    }

    // Check if user already redeemed this reward (pending or done)
    $stmt = $conn->prepare("SELECT 1 FROM reward_redemptions WHERE user_id=? AND reward_id=? LIMIT 1");
    $stmt->bind_param("si", $user_id, $reward_id);
    $stmt->execute();
    $already = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($already) {
        exit("<script>alert('You have already redeemed this reward.'); history.back();</script>");
    }

    if ($total_points < $reward['points']) {
        exit("<script>alert('Not enough coins'); history.back();</script>");
    }

    // Insert pending redemption and immediately deduct points
    $stmt = $conn->prepare("INSERT INTO reward_redemptions
        (user_id, reward_id, redeemed_points, money, gcash_name, gcash_number, status, redeemed_at)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->bind_param("siidss", $user_id, $reward_id, $reward['points'], $reward['money'], $gcash_name, $gcash_number);
    $stmt->execute();
    $stmt->close();

       // Subtract points from user
    $reward_points = $reward['points']; // <-- FIX

$stmt = $conn->prepare("UPDATE user_points SET total_points = total_points - ? WHERE user_id=?");
$stmt->bind_param("is", $reward_points, $user_id);
$stmt->execute();
$stmt->close();


    echo "<script>alert('Redemption request submitted successfully!'); window.location.href='redeem.php';</script>";
    exit;
}

// --- Fetch rewards ---
$sql = "SELECT r.*, (r.raised - r.spent) AS available_funds FROM rewards r WHERE r.status='active' ORDER BY r.start_date ASC";
$result = $conn->query($sql);

$rewards = [];
while ($row = $result->fetch_assoc()) {
    if ($row['available_funds'] >= $row['money']) {
        $rewards[] = $row;
    }
}

// --- Fetch user redemptions (both pending and done) ---
$redemptions_sql = "SELECT reward_id FROM reward_redemptions WHERE user_id=?";
$stmt = $conn->prepare($redemptions_sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$redeemed_rewards = [];
while ($row = $res->fetch_assoc()) {
    $redeemed_rewards[$row['reward_id']] = true;
}
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Redeem Rewards</title>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<style>
body {
  margin: 0;
  font-family: 'Press Start 2P', cursive;
  font-size: 2.5vw;
  background: #fff;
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

.coin-balance {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 2vw;
  background: rgba(255,255,255,0.3);
  width: 70%;
  margin: 0 auto 3vw;
  padding: 1.5vw;
  border-radius: 10px;
  border: 2px solid #3a3a3a;
}
.coin-balance img { width: 8vw; height: 8vw; }
.coin-balance span { font-size: 2.5vw; color: #062b02; }

.reward-list {
  flex: 1;
  overflow-y: auto;
  width: 94%;
  margin: 0 auto;
  padding-right: 1vw;
}

.reward-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 3vw;
  padding: 3vw;
  border-radius: 12px;
  border: 2px solid #000;
  background: linear-gradient(135deg, #00c853, #b2ff59);
  box-shadow: 0 3px 6px rgba(0,0,0,0.25);
  transition: transform 0.3s;
   margin-left:3vw;
}
.reward-card:hover { transform: scale(1.03); }

.reward-info h3 { font-size: 3vw; margin:0 0 1vw; color:#fff; }
.reward-info p { font-size: 2.4vw; margin:0; color:#fff; }

.redeem-btn {
  background: linear-gradient(135deg,#76D36B,#54B948);
  color: #fff;
  font-size: 2.4vw;
  font-family: 'Press Start 2P', cursive;
  padding: 1.5vw 3vw;
  border-radius: 8px;
  border: 2px solid #000;
  cursor: pointer;
  transition: 0.25s;
}
.redeem-btn:hover { background: linear-gradient(135deg,#54B948,#76D36B); transform: scale(1.05); }

    .back-btn {
      position: absolute;
      bottom: 5vh;
      left: 2vw;
      z-index: 7;
      background: #1e7a2a;
      color: white;
      border-radius: 50%;
      width: 45px;
      height: 45px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      text-decoration: none;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.4);
      transition: all 0.2s ease;
    }

    .back-btn:hover {
      background: #32a852;
      transform: scale(1.1);
    }


#redeem-popup {
  display: none;
  position: fixed; top:0; left:0; width:100%; height:100%;
  background: rgba(0,0,0,0.6); justify-content:center; align-items:center; z-index:999;
}
#redeem-popup .popup-content {
  background:#fff; border-radius:12px; padding:4vw; text-align:center;
  font-family:'Press Start 2P', cursive;
}
#redeem-popup input {
  width: 90%; padding:2vw; margin:2vw 0; border-radius:8px; border:1px solid #333;
  font-size:2.4vw;
}
#redeem-popup button {
  margin-top:2vw; padding:2vw 4vw; background:#2e7d32; color:#fff; border:none; border-radius:8px;
  font-size:2.4vw; cursor:pointer;
}
#redeem-popup .close-popup { position:absolute; top:1vw; right:2vw; cursor:pointer; font-size:3vw; }
</style>
</head>
<body>
<div class="container">
  <div class="top-header"><p>Ipalit ang EcoCoins para sa rewards!</p></div>

  <div class="coin-balance">
    <img src="images/icon-gamecoin.png" alt="coin">
    <span><?php echo number_format($total_points); ?> Coins</span>
  </div>
<div class="reward-list">
<?php foreach($rewards as $reward): 
    // Skip rewards already redeemed
    if(isset($redeemed_rewards[$reward['reward_id']])) continue; 
?>
    <div class="reward-card">
        <div class="reward-info">
            <h3><?php echo htmlspecialchars($reward['name']); ?></h3>
            <?php if(!empty($reward['description'])): ?>
                <p><?php echo htmlspecialchars($reward['description']); ?></p>
            <?php endif; ?>
            <p>Cost: <?php echo htmlspecialchars($reward['points']); ?> Coins</p>
        </div>
        <button class="redeem-btn" 
                data-reward-id="<?php echo $reward['reward_id']; ?>"
                data-reward-name="<?php echo htmlspecialchars($reward['name']); ?>">REDEEM</button>
    </div>
<?php endforeach; ?>
</div>
  <a href="home_game.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
</div>

<div id="redeem-popup">
  <div class="popup-content">
    <span class="close-popup">&times;</span>
    <h3 id="popup-reward-name">Redeem Reward</h3>
    <form method="POST" id="redeem-form">
      <input type="hidden" name="reward_id" id="reward_id">
      <input type="text" name="gcash_name" placeholder="GCash Name" required>
      <input type="text" name="gcash_number" placeholder="GCash Number" required>
      <button type="submit">Confirm Redeem</button>
    </form>
  </div>
</div>

<script>
const popup = document.getElementById('redeem-popup');
const popupForm = document.getElementById('redeem-form');
const popupRewardName = document.getElementById('popup-reward-name');
const rewardIdInput = document.getElementById('reward_id');

document.querySelectorAll('.redeem-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    rewardIdInput.value = btn.dataset.rewardId;
    popupRewardName.textContent = 'Redeem ' + btn.dataset.rewardName;
    popup.style.display = 'flex';
  });
});

document.querySelector('.close-popup').addEventListener('click', () => {
  popup.style.display = 'none';
});

window.addEventListener('click', e => {
  if(e.target === popup) popup.style.display = 'none';
});
</script>
</body>
</html>
