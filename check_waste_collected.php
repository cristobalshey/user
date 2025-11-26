<?php
session_start();
include('connect.php');

$user_id = $_POST['user_id'] ?? '';

if (!$user_id) {
    echo json_encode(['status'=>'error','message'=>'No user id']);
    exit;
}

// Get last_waste_collected for this user
$stmt = $conn->prepare("SELECT last_waste_collected FROM user_points WHERE user_id=?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

$lastCollected = $row['last_waste_collected'] ?? null;

$today = date('Y-m-d');

if ($lastCollected === $today) {
    echo json_encode(['status'=>'already_collected']);
} else {
    echo json_encode(['status'=>'not_collected']);
}

$conn->close();
