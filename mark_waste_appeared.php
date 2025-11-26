<?php
session_start();
include('connect.php');

$user_id = $_POST['user_id'] ?? '';

if (!$user_id) {
    echo json_encode(['status'=>'error','message'=>'No user id']);
    exit;
}

// Update last_waste_collected to today
$today = date('Y-m-d');

$stmt = $conn->prepare("UPDATE user_points SET last_waste_collected=? WHERE user_id=?");
$stmt->bind_param("ss", $today, $user_id);
$stmt->execute();
$stmt->close();

echo json_encode(['status'=>'success','message'=>'Marked today as collected']);
$conn->close();
