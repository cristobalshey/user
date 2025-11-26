<?php
include("connect.php");
session_start();

if (!isset($_SESSION['admin_id'])) exit;

$user_id = $_GET['user_id'] ?? '';
if (!$user_id) exit;

$query = $conn->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY sent_at ASC");
$query->bind_param("s", $user_id);
$query->execute();
$result = $query->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode($messages);
?>
