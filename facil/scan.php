<?php
include('connect.php');
session_start();

// ✅ Ensure facilitator is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first.'); window.location.href='/user/login.html';</script>";
    exit;
}

$facil_id = $_SESSION['user_id'];

// ✅ Fetch facilitator name, profile image, and verification status
$nameQuery = $conn->prepare("
    SELECT u.first_name, ui.profile, ui.verification_status
    FROM users u
    LEFT JOIN user_info ui ON u.user_id = ui.user_id
    WHERE u.user_id = ?
");
$nameQuery->bind_param("s", $facil_id);
$nameQuery->execute();
$nameResult = $nameQuery->get_result()->fetch_assoc();

$facilName = $nameResult['first_name'] ?? 'Facilitator';
$facilProfile = !empty($nameResult['profile']) ? $nameResult['profile'] : 'uploads/default.png';
$verification_status = $nameResult['verification_status'] ?? 'not verified';

// ✅ Fetch pending user missions
$query = $conn->prepare("
    SELECT um.user_mission_id, u.first_name, u.last_name,
           m.title AS mission_title, m.description, m.points
    FROM user_missions um
    JOIN users u ON um.user_id = u.user_id
    JOIN missions m ON um.mission_id = m.mission_id
    WHERE um.status = 'pending'
    ORDER BY um.completed_at DESC
");
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Facilitator Scan</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
body {
  background-color: #ffffff;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 20px;
  min-height: 100vh;
  padding-bottom: 80px;
}

/* Header */
.header {
  width: 100%;
  display: flex;
  justify-content: flex-end; /* ✅ Move content to the right */
  align-items: center;
  padding: 10px;
  gap: 10px; /* small spacing between name and profile */
}

.header .greeting {
  font-size: 15px;
  font-weight: 600;
  color: #000000; /* ✅ Black font */
}

.header .greeting span {
  color: #e60000; /* keep name red if you like contrast */
}

.profile-icon {
  width: 35px;
  height: 35px;
  border-radius: 50%;
  overflow: hidden;
  display: flex;
  justify-content: center;
  align-items: center;
  border: 2px solid #8ee07c;
  transition: 0.2s;
  cursor: pointer;
}

.profile-icon:hover {
  transform: scale(1.05);
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.profile-icon img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* Title */
h3 {
  align-self: flex-start;
  margin: 20px 0 15px 10px;
  font-size: 18px;
  font-weight: 600;
  color: #e60000;
}

/* Pending Scans Section */
.pending-container {
  width: 95%;
  max-width: 500px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pending-card {
  background-color: #f9f9f9;
  border: 1px solid #e0e0e0;
  border-radius: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 20px;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
  transition: transform 0.2s ease;
}

.pending-card:hover {
  transform: scale(1.02);
}

.user-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 13px;
  color: #333;
}

.user-info strong {
  font-size: 14px;
  font-weight: 600;
  color: #111;
}

.scan-btn {
  background-color: #8ee07c;
  border: none;
  outline: none;
  padding: 8px 18px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  color: black;
  cursor: pointer;
  transition: all 0.25s ease;
}

.scan-btn:hover {
  background-color: #6cc85c;
  transform: scale(1.05);
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
}

/* Bottom Navigation */
.bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  background: #8ee07c;
  display: flex;
  justify-content: space-around;
  align-items: center;
  padding: 10px 0;
  border-top: 1px solid #ccc;
}

.bottom-nav a {
  text-decoration: none;
  color: #555;
  font-size: 14px;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 8px 16px;
  border-radius: 12px;
  border: 2px solid transparent;
  opacity: 0.9;
  transition: all 0.25s ease;
}

.bottom-nav a i {
  font-size: 20px;
  margin-bottom: 5px;
}

.bottom-nav a:hover {
  transform: translateY(-6px);
  border: 2px solid #feffff;
  box-shadow: 0 6px 14px rgba(0, 0, 0, 0.15);
  opacity: 1;
  background-color: rgba(93, 239, 15, 0.08);
}

/* Popup */
.popup {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%) scale(0);
  width: 300px;
  background: #fff;
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.3);
  text-align: center;
  transition: all 0.3s ease;
  z-index: 999;
}

.popup.active {
  transform: translate(-50%, -50%) scale(1);
}

.popup h2 {
  font-size: 1rem;
  color: #e60000;
  margin-bottom: 10px;
}

.popup p {
  font-size: 0.85rem;
  color: #333;
  margin-bottom: 15px;
}

.popup button {
  background: #8ee07c;
  border: none;
  color: black;
  font-weight: bold;
  border-radius: 8px;
  padding: 8px 18px;
  cursor: pointer;
  transition: background 0.3s ease;
}

.popup button:hover {
  background: #6cc85c;
}
</style>
</head>
<body>


<!-- Header -->
<div class="header">
  <div class="greeting">
     Hello, <span><?php echo htmlspecialchars($facilName); ?>!</span>
  </div>
  <div class="profile-icon" onclick="window.location.href='facil_profileDash.php'">
    <img src="<?php echo htmlspecialchars($facilProfile); ?>" alt="Profile">
  </div>
</div>


<!-- Title -->
<h3>Pending Scan</h3>

<!-- Pending Cards -->
<div class="pending-container">
<?php if($result->num_rows > 0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
        <div class="pending-card">
            <div class="user-info">
                <strong><?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></strong>
                <span>Mission: <?php echo htmlspecialchars($row['mission_title']); ?></span>
                <span>Description: <?php echo htmlspecialchars($row['description']); ?></span>
                <span>Points: <?php echo htmlspecialchars($row['points']); ?></span>
            </div>
            <button class="scan-btn" 
                onclick="handleScanClick('<?php echo $verification_status; ?>', '<?php echo $row['user_mission_id']; ?>')">
                <i class="fas fa-qrcode"></i> Scan
            </button>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>No pending scans.</p>
<?php endif; ?>
</div>

<!-- Popup -->
<div class="popup" id="verifyPopup">
  <h2>Verify your account first!</h2>
  <p>Complete verification first before you can scan.</p>
  <button onclick="redirectToVerification()">OK</button>
</div>

<!-- Bottom Navigation -->
<div class="bottom-nav">
  <a href="facil_dashboard.php"><i class="fas fa-home"></i><span>Home</span></a>
  <a href="scan.php"><i class="fas fa-qrcode"></i><span>Scan</span></a>
  <a href="history.php"><i class="fas fa-history"></i><span>History</span></a>
</div>

<script>
function handleScanClick(status, missionId) {
  const normalizedStatus = status.trim().toLowerCase();

  if (normalizedStatus !== 'verified') {
    document.getElementById('verifyPopup').classList.add('active');
    return;
  }
  window.location.href = 'realPic.php?user_mission_id=' + missionId;
}

function redirectToVerification() {
  window.location.href = 'facil_verification.php';
}
</script>


</body>
</html>
