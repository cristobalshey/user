<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $first_name = trim($_POST['first_name']);
  $last_name = trim($_POST['last_name']);
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);
  $role = trim($_POST['role']);
  $referred_by_code = isset($_POST['referral_code']) ? trim($_POST['referral_code']) : null;

  if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($role)) {
    echo "<script>alert('All fields are required!'); window.history.back();</script>";
    exit;
  }

  if (strlen($password) < 8) {
    echo "<script>alert('Password must be at least 8 characters long.'); window.history.back();</script>";
    exit;
  }

  $check = $conn->prepare("SELECT * FROM users WHERE email = ?");
  $check->bind_param("s", $email);
  $check->execute();
  $result = $check->get_result();

  if ($result->num_rows > 0) {
    echo "<script>alert('Email already exists!'); window.history.back();</script>";
    exit;
  }

  // ✅ Fix here
  $query = "SELECT user_id FROM users ORDER BY user_id DESC LIMIT 1";
  $res = $conn->query($query);

  if ($res && $res->num_rows > 0) {
    $lastUser = $res->fetch_assoc();
    $lastIdNum = (int)substr($lastUser['user_id'], 1);
    $newIdNum = $lastIdNum + 1;
    $user_id = 'U' . str_pad($newIdNum, 4, '0', STR_PAD_LEFT);
  } else {
    $user_id = 'U0001';
  }

  $hashed_password = password_hash($password, PASSWORD_DEFAULT);

  $stmt = $conn->prepare("INSERT INTO users (user_id, first_name, last_name, email, password, role)
                          VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("ssssss", $user_id, $first_name, $last_name, $email, $hashed_password, $role);

  if ($stmt->execute()) {
    $referral_code = strtoupper(substr($first_name, 0, 3)) . rand(100, 999);

    $referred_by_id = null;
    if (!empty($referred_by_code)) {
      $check_ref = $conn->prepare("SELECT user_id FROM user_details WHERE referral_code = ?");
      $check_ref->bind_param("s", $referred_by_code);
      $check_ref->execute();
      $ref_res = $check_ref->get_result();

      if ($ref_res->num_rows > 0) {
        $referred_by_data = $ref_res->fetch_assoc();
        $referred_by_id = $referred_by_data['user_id'];

        $update_points = $conn->prepare("UPDATE user_details SET reward_points = reward_points + 50 WHERE user_id = ?");
        $update_points->bind_param("s", $referred_by_id);
        $update_points->execute();
      }
    }

    $ins_detail = $conn->prepare("INSERT INTO user_details (user_id, referral_code, referred_by, reward_points)
                                  VALUES (?, ?, ?, 0)");
    $ins_detail->bind_param("sss", $user_id, $referral_code, $referred_by_id);
    $ins_detail->execute();

    echo "<script>
      alert('Registration successful!');
      window.location.href='login.html';
    </script>";
  } else {
    echo "<script>alert('Error saving data.'); window.history.back();</script>";
  }

  $stmt->close();
  $conn->close();
} else {
  echo "<script>alert('Invalid request.'); window.history.back();</script>";
}
?>
