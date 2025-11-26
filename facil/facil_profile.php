<?php
session_start();
include('connect.php');

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='/user/login.html';</script>";
  exit;
}

$user_id = $_SESSION['user_id'];

// Fetch current user info
$stmt = $conn->prepare("
  SELECT u.first_name, u.last_name, u.email, i.phone, i.profile
  FROM users u
  LEFT JOIN user_info i ON u.user_id = i.user_id
  WHERE u.user_id = ?
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$profile_photo = !empty($user['profile']) ? $user['profile'] : 'https://i.ibb.co/vLCSfvV/user-default.png';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fullName = trim($_POST['fullName']);
  $contact = trim($_POST['phone']);
  $email = trim($_POST['emailAddress']);

  $nameParts = explode(' ', $fullName, 2);
  $first_name = $nameParts[0];
  $last_name = isset($nameParts[1]) ? $nameParts[1] : '';

  // Handle profile photo
  $profile_path = $user['profile'];
  if (!empty($_FILES['profileImg']['name'])) {
    $target_dir = "uploads/profile/";
    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

    $file_ext = pathinfo($_FILES["profileImg"]["name"], PATHINFO_EXTENSION);
    $new_filename = $user_id . "_" . time() . "." . $file_ext;
    $target_file = $target_dir . $new_filename;

    if (move_uploaded_file($_FILES["profileImg"]["tmp_name"], $target_file)) {
      $profile_path = $target_file;
    }
  }

  // Update users table
  $stmt1 = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=? WHERE user_id=?");
  $stmt1->bind_param("ssss", $first_name, $last_name, $email, $user_id);
  $stmt1->execute();

  // Update or insert into user_info
  $stmt2 = $conn->prepare("
    INSERT INTO user_info (user_id, phone, profile)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE 
      phone = VALUES(phone),
      profile = VALUES(profile)
  ");
  $stmt2->bind_param("sss", $user_id, $contact, $profile_path);
  $stmt2->execute();

  echo "<script>alert('✅ Profile updated successfully!'); window.location.href='facil_profileDash.php';</script>";
  exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit My Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}

/* === FULLSCREEN CLEAN LAYOUT === */
body{
  background:#ffffff;
  width:100%;
  min-height:100vh;
  display:flex;
  justify-content:center;
  align-items:flex-start;
  padding:0;
}

/* Main container like mobile app */
.container{
  width:100%;
  max-width:480px;
  min-height:100vh;
  background:#fff;
  padding:25px;
  padding-bottom:10px;
}

/* ==== UI Styling ==== */
h2{text-align:center;font-size:22px;margin-bottom:20px;color:#222;}

.profile-photo{
  display:flex;
  justify-content:center;
  margin-bottom:20px;
  position:relative;
}
.profile-photo img{
  width:120px;
  height:120px;
  border-radius:50%;
  object-fit:cover;
  border:3px solid #28a745;
}
.upload-btn{
  position:absolute;
  bottom:5px;
  right:calc(50% - 60px);
  background:#28a745;
  color:white;
  border:none;
  border-radius:50%;
  width:35px;
  height:35px;
  cursor:pointer;
  font-size:18px;
}

.info-field{margin-bottom:15px;}
.info-field label{
  font-size:14px;
  color:#555;
  display:block;
  margin-bottom:5px;
}
.info-field input{
  width:100%;
  padding:10px;
  border:1px solid #ccc;
  border-radius:8px;
  font-size:14px;
  background:#f2f2f2;
  outline:none;
  transition:.25s;
}
.info-field input:focus{
  border-color:#28a745;
  background:#fff;
}

.btn{
  display:block;
  width:100%;
  padding:12px;
  font-size:15px;
  font-weight:600;
  border:none;
  border-radius:8px;
  cursor:pointer;
  margin-top:10px;
  transition:.25s;
}
.btn-primary{background:#28a745;color:#fff;}
.btn-primary:hover{background:#218838;}
.btn-secondary{background:#eee;color:#333;}
.btn-secondary:hover{background:#ddd;}

</style>
</head>

<body>

<div class="container">
  <h2>My Profile</h2>

  <form method="POST" enctype="multipart/form-data">

    <!-- Profile Photo -->
    <div class="profile-photo">
      <img id="profileImg" src="<?= htmlspecialchars($profile_photo); ?>" alt="Profile Photo">
      <button type="button" class="upload-btn" onclick="document.getElementById('uploadInput').click()">+</button>
      <input type="file" id="uploadInput" name="profileImg" accept="image/*" style="display:none;">
    </div>

    <!-- Editable Fields -->
    <div class="info-field">
      <label>Full Name</label>
      <input type="text" id="fullName" name="fullName"
             value="<?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>" required>
    </div>

    <div class="info-field">
      <label>Contact Number</label>
      <input type="text" id="contactNumber" name="phone"
             value="<?= htmlspecialchars($user['phone']); ?>" required>
    </div>

    <div class="info-field">
      <label>Email</label>
      <input type="email" id="emailAddress" name="emailAddress"
             value="<?= htmlspecialchars($user['email']); ?>" required>
    </div>

    <button class="btn btn-primary" type="submit">💾 Save Changes</button>
    <button class="btn btn-secondary" type="button"
            onclick="window.location.href='facil_profileDash.php'">✖ Cancel</button>

  </form>
</div>

<script>
const uploadInput = document.getElementById('uploadInput');
const profileImg = document.getElementById('profileImg');

uploadInput.addEventListener('change', () => {
  const file = uploadInput.files[0];
  if(file){
    const reader = new FileReader();
    reader.onload = e => { profileImg.src = e.target.result; };
    reader.readAsDataURL(file);
  }
});
</script>

</body>
</html>
