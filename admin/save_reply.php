<?php
include("connect.php");
session_start();

if (!isset($_SESSION['admin_id'])) exit;

$user_id = $_POST['user_id'] ?? '';
$message = $_POST['message'] ?? '';

if (!$user_id || !$message) exit("Missing parameters");

$stmt = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
$stmt->bind_param("ss", $user_id, $message);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "Error: " . $stmt->error;
}
?>
