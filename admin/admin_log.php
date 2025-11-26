<?php
session_start();
include('connect.php'); // Make sure $conn is defined

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // ✅ Check if fields are empty
    if (empty($email) || empty($password)) {
        echo "<script>alert('Please fill in all fields.'); window.history.back();</script>";
        exit;
    }

    // ✅ Fetch admin by email
    $stmt = $conn->prepare("SELECT admin_id, first_name, password FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    // ✅ Check if admin exists
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($admin_id, $first_name, $hashed_password);
        $stmt->fetch();

        // ✅ Verify password
        if (password_verify($password, $hashed_password)) {
            // ✅ Store session data
            $_SESSION['admin_id'] = $admin_id;
            $_SESSION['admin_name'] = $first_name;
            $_SESSION['is_admin'] = true;

            // ✅ Redirect to admin dashboard
            header("Location:admin_dash.php");
            exit();
        } else {
            echo "<script>alert('Incorrect password. Please try again.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('No admin account found with that email.'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "<script>alert('Invalid request.'); window.history.back();</script>";
}
?>
