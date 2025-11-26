<?php
include('connect.php');
session_start();

// ✅ Require login
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
  exit;
}

$user_id = $_SESSION['user_id'];
$mission_id = $_POST['mission_id'] ?? null;
$proof_image = $_POST['proof_image'] ?? null;

// ✅ Validate input
if (!$mission_id || !$proof_image) {
  echo "<script>alert('Missing mission or proof image. Please try again.'); window.location.href='mission.php';</script>";
  exit;
}

// ✅ Fetch mission info
$stmt = $conn->prepare("SELECT qr_code, title, points FROM missions WHERE mission_id = ?");
$stmt->bind_param("i", $mission_id);
$stmt->execute();
$mission = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mission) {
  die("❌ Mission not found!");
}

$mission_qr = $mission['qr_code'];
$mission_title = $mission['title'];
$points = $mission['points'];

// ✅ Convert base64 image to file
if (strpos($proof_image, 'data:image') === 0) {
  preg_match('/^data:image\/(\w+);basze64,/', $proof_image, $type);
  $image_type = strtolower($type[1] ?? 'png');
  $image_name = 'proof_' . uniqid() . '.' . $image_type;
  $upload_dir = 'uploads/';
  $image_path = $upload_dir . $image_name;

  if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
  }

  $image_data = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $proof_image));
  if ($image_data === false || file_put_contents($image_path, $image_data) === false) {
    die("❌ Failed to save image.");
  }

  $proof_image = $image_path;
}

// ✅ Insert or update user mission
$stmt_check = $conn->prepare("SELECT user_mission_id FROM user_missions WHERE user_id = ? AND mission_id = ?");
$stmt_check->bind_param("si", $user_id, $mission_id);
$stmt_check->execute();
$exists = $stmt_check->get_result()->num_rows > 0;
$stmt_check->close();

if ($exists) {
  $update = $conn->prepare("
    UPDATE user_missions
    SET proof_image = ?, status = 'pending', completed_at = NOW()
    WHERE user_id = ? AND mission_id = ?
  ");
  $update->bind_param("ssi", $proof_image, $user_id, $mission_id);
  $update->execute();
  $update->close();
} else {
$insert = $conn->prepare("
    INSERT INTO user_missions (user_id, mission_id, proof_image, status, points_earned, completed_at)
    VALUES (?, ?, ?, 'pending', 0, NOW())
");
$insert->bind_param("sis", $user_id, $mission_id, $proof_image, );

  $insert->execute();
  $insert->close();
}

$conn->close();

// ✅ Redirect back
echo "<script>alert('✅ Proof submitted successfully!'); window.location.href='mission.php';</script>";
exit;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($mission_title); ?> Proof Submitted</title>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Pacifico&display=swap" rel="stylesheet">
<style>
body {
    margin: 0;
    font-family: 'Press Start 2P', cursive;
    background: linear-gradient(135deg, #b8f1a0, #76d36b, #54b948, #d9f99d);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.container {
    width: 360px;
    height: 640px;
    position: relative;
    background: linear-gradient(135deg, #00c853, #76ff03);
    border: 3px solid #3a3a3a;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 6px 15px rgba(0,0,0,0.4);
    padding: 20px;
    box-sizing: border-box;
    text-align: center;
}
h2 {
    color: #fff;
    font-size: 12px;
    text-shadow: 1px 1px 2px #000;
    margin: 10px 0;
}
.proof-image {
    display: block;
    width: 200px;
    height: 200px;
    margin: 10px auto;
    border: 3px solid #fff;
    border-radius: 12px;
    background: #fff;
    object-fit: cover;
}
.success {
    color: #000;
    font-size: 10px;
    margin: 10px 0;
}
.back-btn {
    display: block;
    width: 200px;
    margin: auto;
    padding: 10px 0;
    font-size: 10px;
    font-weight: bold;
    color: #fff;
    background: #388e3c;
    border-radius: 12px;
    border: 2px solid #2e7d32;
    text-decoration: none;
    box-shadow: 0 3px 0 #2e2e2e;
    transition: all 0.25s ease;
}
.back-btn:hover {
    background: #43b23e;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(100,255,100,0.6);
}
</style>
</head>
<body>
<div class="container">
    <h2><?php echo htmlspecialchars($mission_title); ?></h2>
    <div class="success">✅ Proof submitted successfully!</div>

    <?php if (!empty($proof_image)): ?>
        <img src="<?php echo htmlspecialchars($proof_image); ?>" alt="Proof Image" class="proof-image">
    <?php endif; ?>

    <a href="mission.php" class="back-btn">⬅ Back to Missions</a>
</div>
</body>
</html>
