<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $password   = trim($_POST['password']);
    $admin_key  = trim($_POST['admin_key']); // ✅ Admin Security Key

    // Basic validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($admin_key)) {
        echo "<script>alert('All fields including Admin Key are required!'); window.history.back();</script>";
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid email format.'); window.history.back();</script>";
        exit;
    }

    if (strlen($password) < 8) {
        echo "<script>alert('Password must be at least 8 characters long.'); window.history.back();</script>";
        exit;
    }

    // ==========================================
    // ✅ CHECK ADMIN KEY AGAINST admin_keys TABLE
    // ==========================================
    $key_stmt = $conn->prepare("SELECT key_name, key_hash, is_active FROM admin_keys WHERE is_active = 1");
    $key_stmt->execute();
    $keys_result = $key_stmt->get_result();

    $isValidKey = false;

    while ($row = $keys_result->fetch_assoc()) {
        if (password_verify($admin_key, $row['key_hash'])) {
            $isValidKey = true;
            break;
        }
    }

    if (!$isValidKey) {
        echo "<script>alert('Invalid Admin Security Key!'); window.history.back();</script>";
        exit;
    }

    // ==========================================
    // Check for duplicate email
    // ==========================================
    $check = $conn->prepare("SELECT * FROM admins WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('Email already exists!'); window.history.back();</script>";
        exit;
    }

    // ==========================================
    // Generate new admin_id
    // ==========================================
    $query = "SELECT admin_id FROM admins ORDER BY admin_id DESC LIMIT 1";
    $res = $conn->query($query);

    if ($res && $res->num_rows > 0) {
        $lastAdmin = $res->fetch_assoc();
        $lastIdNum = (int)substr($lastAdmin['admin_id'], 1);
        $newIdNum = $lastIdNum + 1;
        $admin_id = 'A' . str_pad($newIdNum, 4, '0', STR_PAD_LEFT);
    } else {
        $admin_id = 'A0001';
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert admin data
    $stmt = $conn->prepare("INSERT INTO admins (admin_id, first_name, last_name, email, password) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $admin_id, $first_name, $last_name, $email, $hashed_password);

    if ($stmt->execute()) {
        echo "<script>
            alert('Admin registration successful!');
            window.location.href='index.html';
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
