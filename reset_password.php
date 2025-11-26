<?php
session_start();
include('connect.php');

// Include PHPMailer classes (manual download)
require __DIR__ . '/src/PHPMailer.php';
require __DIR__ . '/src/SMTP.php';
require __DIR__ . '/src/Exception.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Get token from URL
$token = $_GET['token'] ?? '';

if (!$token) {
    die("Invalid reset link.");
}

// Check if token exists and is not expired
$stmt = $conn->prepare("SELECT pr.user_id, u.email FROM password_resets pr 
                        INNER JOIN users u ON pr.user_id = u.user_id
                        WHERE pr.token = ? AND pr.expires_at > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    die("This reset link is invalid or has expired.");
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$newPassword || !$confirmPassword) {
        $message = "Please fill out all fields.";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "Passwords do not match.";
    } else {
        // Hash the new password
        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password in the database
        $update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $update->bind_param("ss", $newPasswordHash, $result['user_id']);
        $update->execute();

        // Delete the token after use
        $delete = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $delete->bind_param("s", $token);
        $delete->execute();

        $message = "Password updated successfully. <a href='login.html'>Login here</a>.";
    }
}

?>