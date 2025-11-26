<?php
include('connect.php');
session_start();

// ✅ Require login
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$mission_id = $_GET['mission_id'] ?? null;

if (!$mission_id) {
    echo "<script>alert('Mission not found.'); window.location.href='mission.php';</script>";
    exit;
}

// ✅ Fetch mission and user proof
$sql = "
  SELECT 
    m.title, 
    m.qr_code, 
    m.points, 
    um.proof_image,
    um.status, 
    um.completed_at
  FROM missions m
  JOIN user_missions um ON m.mission_id = um.mission_id
  WHERE um.user_id = ? AND m.mission_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $user_id, $mission_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) {
    echo "<script>alert('No proof found for this mission.'); window.location.href='mission.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($data['title']); ?> Proof</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">

<style>
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    color: #333;
}

.container {
  
    width: 100%;
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 20px 5vw;
    box-sizing: border-box;
    margin-top: 20px;
}

h2 {
  margin-top:50px;
  margin-left:250px;
    font-size: 7vw;
    font-weight: 700;
    color: #000;
    text-align: left;
    width: 100%;
    margin-bottom: 25px;
}

.proof-info {
    width: 100%;
    background: #fefefe;
    border-radius: 20px;
    padding: 15px 20px;
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 25px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}
.proof-img {
    width: 35%;
    aspect-ratio: 1/1;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid #bf0000;
}
.details {
    flex: 1;
    font-size: 4vw;
}
.details p {
    margin: 6px 0;
    line-height: 1.4;
}

.qr-box {
  margin-top: 100px;
    width: 100%;
    max-width: 100%;
    padding: 5vw;
    background: #fff;
    border-radius: 25px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    margin-bottom: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}
#missionQR {
    width: 100%;
    height: auto;
    border-radius: 15px;
}
.qr-code-text {
    font-size: 5vw;
    color: #bf0000;
    background: #fff3f3;
    border-radius: 15px;
    display: inline-block;
    padding: 10px 14px;
    text-align: center;
    margin-bottom: 25px;
    font-weight: 700;
}

/* Back button fixed top-left */
.back-btn {
  position: fixed;
  top: 80px; /* distance from top */
  left: 40px; /* distance from left */
  z-index: 10;
margin-bottom: 20px;
  color: black;
  border-radius: 50%;
  width: 70px;
  height: 70px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3.5rem;
  text-decoration: none;
  transition: all 0.2s ease;
}
.back-btn:hover {
    transform: scale(1.1);
}

/* Add spacing under back button for title */
.container h2 {
    margin-top: 90px; /* leave space under back button */
}

/* Responsive */
@media (max-width: 400px) {
    h2 { font-size: 8vw; }
    .details { font-size: 5vw; text-align: center; }
    .qr-code-text { font-size: 5vw; }
    .back-btn { width: 60px; height: 60px; font-size: 2rem; }
    .proof-info { flex-direction: column; align-items: center; }
}
</style>
</head>
<body>
<a href="mission.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>

<div class="container">
  <h2><?php echo htmlspecialchars($data['title']); ?></h2>

  <div class="proof-info">
    <img src="<?php echo htmlspecialchars($data['proof_image']); ?>" alt="Proof Image" class="proof-img">
    <div class="details">
      <p>📅 Completed: <?php echo htmlspecialchars($data['completed_at']); ?></p>
      <p>🏆 Points: <?php echo htmlspecialchars($data['points']); ?></p>
      <p>📋 Status: <?php echo strtoupper(htmlspecialchars($data['status'])); ?></p>
    </div>
  </div>

  <div class="qr-box">
    <canvas id="missionQR"></canvas>
    <div class="qr-code-text">Code: <?php echo htmlspecialchars($data['qr_code']); ?></div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  const missionQR = <?php echo json_encode($data['qr_code']); ?>;
  if (missionQR) {
    const canvas = document.getElementById('missionQR');
    QRCode.toCanvas(canvas, missionQR, { width: canvas.offsetWidth }, function (error) {
      if (error) console.error(error);
    });
  }
});
</script>
</body>
</html>
