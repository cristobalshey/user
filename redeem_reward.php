<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status'=>'error','message'=>'Please log in first.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Ensure POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['reward_id'], $_POST['gcash_name'], $_POST['gcash_number'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

$reward_id = $_POST['reward_id'];
$gcash_name = $_POST['gcash_name'];
$gcash_number = $_POST['gcash_number'];

// Fetch reward details
$stmt = $conn->prepare("SELECT points, money FROM rewards WHERE reward_id=? AND status='active' LIMIT 1");
$stmt->bind_param("i", $reward_id);
$stmt->execute();
$reward = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$reward) {
    echo json_encode(['status' => 'error', 'message' => 'Reward not found.']);
    exit;
}

// Function to recalc total_points
function recalc_total_points($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(quiz_points,0) AS quiz_points,
            COALESCE(mission_points,0) AS mission_points,
            COALESCE(waste_points,0) AS waste_points
        FROM user_points
        WHERE user_id=?
    ");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_earned = $data['quiz_points'] + $data['mission_points'] + $data['waste_points'];

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(points),0) AS total_redeemed
        FROM reward_redemptions
        WHERE user_id=? AND status='pending'
    ");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $total_redeemed = $stmt->get_result()->fetch_assoc()['total_redeemed'];
    $stmt->close();

    $total_points = max(0, $total_earned - $total_redeemed);

    $stmt = $conn->prepare("
        UPDATE user_points
        SET total_points = ?, total_earned = ?
        WHERE user_id = ?
    ");
    $stmt->bind_param("iis", $total_points, $total_earned, $user_id);
    $stmt->execute();
    $stmt->close();

    return $total_points;
}

// Check if user has enough total_points
$total_points = recalc_total_points($conn, $user_id);

if ($total_points < $reward['points']) {
    echo json_encode(['status' => 'error', 'message' => 'Insufficient points.']);
    exit;
}

// Insert pending redemption
$stmt = $conn->prepare("
    INSERT INTO reward_redemptions
    (user_id, reward_id, money, gcash_name, gcash_number, status, redeemed_at, points)
    VALUES (?, ?, ?, ?, ?, 'pending', NOW(), ?)
");
$stmt->bind_param("sidssi", $user_id, $reward_id, $reward['money'], $gcash_name, $gcash_number, $reward['points']);
$stmt->execute();
$stmt->close();

// Recalculate total_points again (optional, in case other redemptions exist)
$total_points = recalc_total_points($conn, $user_id);

echo json_encode(['status' => 'success', 'message' => 'Reward redemption request submitted!', 'total_points' => $total_points]);
?>
