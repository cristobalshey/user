<?php
include('connect.php');
session_start();

// ✅ Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='/user/login.html';</script>";
  exit;
}

$user_id = $_SESSION['user_id'];

// ✅ Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $currentPassword = $_POST['current_password'] ?? '';
  $newPassword = $_POST['new_password'] ?? '';
  $confirmPassword = $_POST['confirm_password'] ?? '';

  // ✅ Check if new passwords match
  if ($newPassword !== $confirmPassword) {
    echo "<script>alert('New passwords do not match.');</script>";
  } else {
    // ✅ Fetch existing password from DB
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
      $row = $result->fetch_assoc();
      $hashedPassword = $row['password'];

      // ✅ Verify current password
      if (password_verify($currentPassword, $hashedPassword)) {
        // ✅ Hash new password
        $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        // ✅ Update in DB
        $update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $update->bind_param("ss", $newHashedPassword, $user_id);

        if ($update->execute()) {
          echo "<script>alert('Password updated successfully!'); window.location.href='facil_profileDash.php';</script>";
        } else {
          echo "<script>alert('Error updating password. Try again later.');</script>";
        }

      } else {
        echo "<script>alert('Current password is incorrect.');</script>";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Security Settings</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

    body {
      background: #f4f6f9;
      padding: 5px;                  /* 👈 bottom margin included */
      display: flex;
      justify-content: center;
    }

    /* FULL SCREEN WHITE CONTAINER */
    .container {
      width: 100%;
      min-height: calc(100vh - 10px); /* 👈 Full height minus the 5px padding top & bottom */
      background: #fff;
      border-radius: 12px;
      padding: 25px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      position: relative;
    }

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

    h2 {
      font-size: 20px;
      font-weight: 600;
      margin-bottom: 20px;
      text-align: center;
      margin-top: 35px;
      color: #00a651;
    }

    .info-field {
      margin-bottom: 15px;
      position: relative;
    }

    label {
      display: block;
      font-size: 14px;
      margin-bottom: 5px;
      color: #333;
    }

    input {
      width: 100%;
      padding: 12px 40px 12px 12px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 14px;
      background: #f9f9f9;
      transition: 0.2s;
    }

    input:focus {
      border-color: #00a651;
      background: #fff;
      outline: none;
    }

    .eye-icon {
      position: absolute;
      right: 12px;
      top: 38px;
      cursor: pointer;
      color: #777;
      font-size: 16px;
      transition: color 0.2s;
    }

    .eye-icon:hover { color: #00a651; }

    .btn-primary {
      background: #00a651;
      color: #fff;
      border: none;
      padding: 12px;
      width: 100%;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      font-size: 15px;
      margin-top: 5px;
      transition: 0.2s;
    }

    .btn-primary:hover { background: #008f44; }

    .btn-secondary {
      background: #eee;
      color: #333;
      border: none;
      padding: 12px;
      width: 100%;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      font-size: 15px;
      margin-top: 8px;
      transition: 0.2s;
    }

    .btn-secondary:hover { background: #ddd; }

    /* Mobile adjustments */
    @media (max-width: 480px) {
      .container {
        border-radius: 10px;
        padding: 20px 15px;
      }
      .back-btn { top: 10px; left: 10px; }
    }
  </style>
</head>

<body>
  <div class="container">
    <button class="back-btn" onclick="window.location.href='facil_profileDash.php'">
      <i class="fas fa-arrow-left"></i>
    </button>

    <h2>Security Settings</h2>

    <form method="POST" action="">
      <div class="info-field">
        <label>Current Password</label>
        <input type="password" name="current_password" id="current_password" placeholder="Enter current password" required>
        <i class="fa-solid fa-eye-slash eye-icon" data-target="current_password"></i>
      </div>

      <div class="info-field">
        <label>New Password</label>
        <input type="password" name="new_password" id="new_password" placeholder="Enter new password" required>
        <i class="fa-solid fa-eye-slash eye-icon" data-target="new_password"></i>
      </div>

      <div class="info-field">
        <label>Confirm New Password</label>
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm new password" required>
        <i class="fa-solid fa-eye-slash eye-icon" data-target="confirm_password"></i>
      </div>

      <button type="submit" class="btn-primary">Update Password</button>
      <button type="button" class="btn-secondary" onclick="cancelEdit()">Cancel</button>
    </form>
  </div>

  <script>
    function cancelEdit(){
      window.location.href = "facil_profileDash.php";
    }

    document.querySelectorAll('.eye-icon').forEach(icon => {
      icon.addEventListener('click', () => {
        const input = document.getElementById(icon.dataset.target);
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
      });
    });

    document.querySelector('form').addEventListener('submit', function (e) {
      const newPassword = document.getElementById('new_password').value;
      const confirmPassword = document.getElementById('confirm_password').value;

      const passwordPattern =
        /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s]).{8,}$/;

      if (!passwordPattern.test(newPassword)) {
        e.preventDefault();
        alert("Password must be at least 8 characters and include uppercase, lowercase, number, and special character.");
        return;
      }

      if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert("New passwords do not match!");
        return;
      }
    });
  </script>
</body>
</html>
