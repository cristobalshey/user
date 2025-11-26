<?php
include("connect.php");
session_start();

if (!isset($_SESSION['user_id'])) {
    echo "ERROR";
    exit;
}

$user_id = $_SESSION['user_id'];
$message = $_POST['message'] ?? '';

if ($message == '') {
    echo "EMPTY";
    exit;
}

$stmt = $conn->prepare("INSERT INTO messages (user_id, message, sender) VALUES (?, ?, 'user')");
$stmt->bind_param("ss", $user_id, $message);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERROR";
}
