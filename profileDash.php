<?php
include('connect.php');
session_start();

// ✅ Check if facilitator is logged in
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
  exit;
}

$user_id = $_SESSION['user_id'];

// ✅ Get facilitator info
$stmt = $conn->prepare("
  SELECT 
    u.first_name, 
    u.last_name, 
    u.email,
    ui.profile, 
    ui.verification_status
  FROM users u
  LEFT JOIN user_info ui ON u.user_id = ui.user_id
  WHERE u.user_id = ?
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

// ✅ Assign default values if missing
$fullName = htmlspecialchars($result['first_name'] . ' ' . $result['last_name']);
$email = htmlspecialchars($result['email']);
$profilePic = !empty($result['profile']) ? htmlspecialchars($result['profile']) : 'https://i.ibb.co/vLCSfvV/user-default.png';
$verifyStatus = htmlspecialchars($result['verification_status'] ?? 'pending');

// ✅ Set badge color & text
$badgeText = ucfirst($verifyStatus);
$badgeColor = match($verifyStatus) {
  'verified' => '#28a745',
  'rejected' => '#dc3545',
  default => '#ffb800'
};
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>User Profile</title>
 <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    /* FULLSCREEN CLEAN LAYOUT */
    body {
      width: 100%;
      min-height: 100vh;
      background: #ffffff;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      padding: 0;
    }

    .container {
      width: 100%;
      max-width: 480px;
      min-height: 100vh;
      background: #fff;
      padding: 30px 25px;
      position: relative;
    }

    /* BACK BUTTON */
 .back-btn {
      position: absolute;
      top: 15px;
      left: 15px;
      background: transparent;
      border: none;
      font-size: 22px;
      color: #00a651;
      cursor: pointer;
      transition: 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-top: 15px;
      margin-left: 15px;
    }

    .back-btn:hover { color: #008f44; }

    /* PROFILE HEADER */
    .profile-header {
      text-align: center;
      margin-top: 45px;
      margin-bottom: 30px;
    }

    .profile-header img {
      width: 110px;
      height: 110px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #28a745;
    }

    .profile-header h2 {
      font-size: 20px;
      font-weight: 600;
      margin-top: 10px;
      color: #222;
    }

    .profile-header p {
      font-size: 14px;
      color: #666;
    }

    .verify-badge {
      display: inline-block;
      margin-top: 8px;
      padding: 6px 14px;
      background: <?= $badgeColor ?>;
      color: #fff;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
    }

    /* BUTTONS */
    .accordion-btn {
      width: 100%;
      background: #f9fafc;
      border: 1px solid #e5e7eb;
      border-radius: 10px;
      padding: 14px 16px;
      text-align: left;
      font-size: 15px;
      font-weight: 600;
      color: #333;
      margin-bottom: 12px;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: 0.25s;
    }

    .accordion-btn:hover {
      background: #eef2ff;
    }

    .btn-logout {
      background: #e60000;
      color: white;
      border: none;
    }

    .btn-logout:hover {
      background: #b80000;
    }

    .arrow {
      transition: transform 0.3s ease;
    }
  </style>

</head>

<body>

  <div class="container">
    <!-- 🔙 Back Button -->
    <button class="back-btn" onclick="window.location.href='trivia.php'"><i class="fas fa-arrow-left"></i></button>

    <!-- Profile Header -->
    <div class="profile-header">
      <img src="<?= $profilePic ?>" alt="Profile Photo">
      <h2><?= $fullName ?></h2>
      <p>User</p>
      <span class="verify-badge"><?= $badgeText ?></span>
    </div>

    <!-- My Profile -->
    <button class="accordion-btn" onclick="window.location.href='profile.php'">
      My Profile
      <span class="arrow">▶</span>
    </button>

    <!-- Verification -->
    <button class="accordion-btn" onclick="window.location.href='verification.php'">
      Verification
      <span class="arrow">▶</span>
    </button>

    <!-- Security -->
    <button class="accordion-btn" onclick="window.location.href='security.php'">
      Security
      <span class="arrow">▶</span>
    </button>

 <button class="accordion-btn" onclick="window.location.href='toMes.php'">
      Eco Chat
      <span class="arrow">▶</span>
    </button>
    <!-- Logout -->
    <button class="accordion-btn btn-logout" onclick="logout()">
      Logout
      <span class="arrow">▶</span>
    </button>
  </div>

  <script>
    function logout() {
      window.location.href = "login.html";
    }
  </script>

</body>
</html>
