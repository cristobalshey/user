<?php
session_start();
include('connect.php');
header('Content-Type: application/json');

if (!isset($_POST['user_id'], $_POST['points'], $_POST['type'])) {
    echo json_encode(['status'=>'error','message'=>'Invalid request']);
    exit;
}

$user_id = $_POST['user_id'];
$points = (int)$_POST['points'];
$type = $_POST['type']; // 'quiz' or 'mission'
$today = date('Y-m-d');

if (!in_array($type, ['quiz','mission'])) {
    echo json_encode(['status'=>'error','message'=>'Invalid points type']);
    exit;
}

// --- Insert or update points ---
if ($type === 'quiz') {
    $stmt = $conn->prepare("
        INSERT INTO user_points (user_id, quiz_points, mission_points)
        VALUES (?, ?, 0)
        ON DUPLICATE KEY UPDATE
            quiz_points = quiz_points + VALUES(quiz_points)
    ");
    $stmt->bind_param("si", $user_id, $points);
} else { // mission
    $stmt = $conn->prepare("
        INSERT INTO user_points (user_id, quiz_points, mission_points)
        VALUES (?, 0, ?)
        ON DUPLICATE KEY UPDATE
            mission_points = mission_points + VALUES(mission_points)
    ");
    $stmt->bind_param("si", $user_id, $points);
}
$stmt->execute();
$stmt->close();

// --- Fetch current points ---
$stmt = $conn->prepare("
    SELECT 
        COALESCE(quiz_points,0) AS quiz_points,
        COALESCE(mission_points,0) AS mission_points
    FROM user_points
    WHERE user_id=?
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$quiz_points = $data['quiz_points'];
$mission_points = $data['mission_points'];

// --- Calculate total earned and total_points after redeemed rewards ---
$total_earned = $quiz_points + $mission_points;

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(redeemed_points),0) AS total_redeemed
    FROM reward_redemptions
    WHERE user_id=? AND status='pending'
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$total_redeemed = $stmt->get_result()->fetch_assoc()['total_redeemed'];
$stmt->close();

$total_points = max(0, $total_earned - $total_redeemed);

// --- Update totals in user_points ---
$stmt = $conn->prepare("
    UPDATE user_points
    SET total_earned=?, total_points=?, last_updated=CURRENT_TIMESTAMP()
    WHERE user_id=?
");
$stmt->bind_param("dds", $total_earned, $total_points, $user_id);
$stmt->execute();
$stmt->close();

// --- Update engagement_report if mission points were added ---
if ($type === 'mission' && $points > 0) {

    // Function to calculate level
    function getLevelFromScore($score) {
        if ($score >= 1500) return 15;
        if ($score >= 1400) return 14;
        if ($score >= 1200) return 13;
        if ($score >= 1100) return 12;
        if ($score >= 1000) return 11;
        if ($score >= 900) return 10;
        if ($score >= 800) return 9;
        if ($score >= 700) return 8;
        if ($score >= 600) return 7;
        if ($score >= 500) return 6;
        if ($score >= 400) return 5;
        if ($score >= 300) return 4;
        if ($score >= 200) return 3;
        if ($score >= 100) return 2;
        return 1;
    }

    // Increment missions_done and total_score
    $stmt = $conn->prepare("
        INSERT INTO engagement_report (user_id, missions_done, total_score)
        VALUES (?, 1, ?)
        ON DUPLICATE KEY UPDATE
            missions_done = missions_done + 1,
            total_score = total_score + VALUES(total_score)
    ");
    $stmt->bind_param("si", $user_id, $points);
    $stmt->execute();
    $stmt->close();

    // Update level
    $newLevel = getLevelFromScore($total_points);
    $stmt = $conn->prepare("UPDATE engagement_report SET level=? WHERE user_id=?");
    $stmt->bind_param("is", $newLevel, $user_id);
    $stmt->execute();
    $stmt->close();
}

// --- Return response ---
$response = [
    'status' => 'success',
    'message' => ucfirst($type) . ' points updated',
    'quiz_points' => $quiz_points,
    'mission_points' => $mission_points,
    'total_earned' => $total_earned,
    'redeemed_points' => $total_redeemed,
    'total_points' => $total_points
];

echo json_encode($response);
$conn->close();
?>
