<?php
include('connect.php');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit("Invalid request method!");

// Check facilitator login
if (!isset($_SESSION['user_id'])) exit("Facilitator not logged in!");
$facil_id = $_SESSION['user_id'];

// Check required fields
$user_mission_id = $_POST['user_mission_id'] ?? null;
$scanned_qr = $_POST['scanned_qr'] ?? null;

// Step 1: Get mission info
$stmt = $conn->prepare("SELECT mission_id, user_id, status FROM user_missions WHERE user_mission_id=?");
$stmt->bind_param("i", $user_mission_id);
$stmt->execute();
$missionData = $stmt->get_result()->fetch_assoc();
if (!$missionData) exit("Mission not found!");
$mission_id = $missionData['mission_id'];
$user_id = $missionData['user_id'];
if ($missionData['status'] === 'done') exit("Mission already completed!");

// Step 2: Validate QR
$qrStmt = $conn->prepare("SELECT mission_id FROM missions WHERE mission_id=? AND qr_code=?");
$qrStmt->bind_param("is", $mission_id, $scanned_qr);
$qrStmt->execute();
if ($qrStmt->get_result()->num_rows === 0) exit("QR code does not match!");

// Step 3: Get mission points
$pointsStmt = $conn->prepare("SELECT points FROM missions WHERE mission_id=?");
$pointsStmt->bind_param("i", $mission_id);
$pointsStmt->execute();
$points = $pointsStmt->get_result()->fetch_assoc()['points'] ?? 0;

// Step 4: Save proof image
if (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] !== 0) {
    exit("Failed to upload proof image!");
}

$upload_dir = "uploads/proof/";
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$filename = "proof_" . time() . "_" . rand(1000,9999) . ".jpg";
$target_path = $upload_dir . $filename;

move_uploaded_file($_FILES['proof_image']['tmp_name'], $target_path);

// Step 5: Update user_missions
$update = $conn->prepare("UPDATE user_missions 
    SET facil_proof_image=?, status='done', facil_id=?, points_earned=?, completed_at=NOW()
    WHERE user_mission_id=?");
$update->bind_param("ssii", $target_path, $facil_id, $points, $user_mission_id);
$update->execute();

// Step 6: Update/Add user points
$upsert = $conn->prepare("INSERT INTO user_points(user_id, mission_points) VALUES(?, ?) 
    ON DUPLICATE KEY UPDATE mission_points = mission_points + VALUES(mission_points)");
$upsert->bind_param("si", $user_id, $points);
$upsert->execute();
$upsert->close();

// Step 7: Recalculate totals
$stmt = $conn->prepare("SELECT COALESCE(waste_points,0) AS waste_points, COALESCE(quiz_points,0) AS quiz_points, COALESCE(mission_points,0) AS mission_points FROM user_points WHERE user_id=?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$total_earned = $data['waste_points'] + $data['quiz_points'] + $data['mission_points'];

// Include redeemed points
$stmt2 = $conn->prepare("SELECT COALESCE(SUM(redeemed_points),0) AS total_redeemed FROM reward_redemptions WHERE user_id=? AND status='done'");
$stmt2->bind_param("s", $user_id);
$stmt2->execute();
$total_redeemed = $stmt2->get_result()->fetch_assoc()['total_redeemed'];
$stmt2->close();

$total_points = max(0, $total_earned - $total_redeemed);

$stmt3 = $conn->prepare("UPDATE user_points SET total_earned=?, total_points=?, last_updated=CURRENT_TIMESTAMP WHERE user_id=?");
$stmt3->bind_param("dds", $total_earned, $total_points, $user_id);
$stmt3->execute();
$stmt3->close();

// Step 8: Engagement report
$stmt_eng = $conn->prepare("INSERT INTO engagement_report(user_id, missions_done) VALUES(?,1) 
    ON DUPLICATE KEY UPDATE missions_done = missions_done + 1, last_active=CURRENT_TIMESTAMP");
$stmt_eng->bind_param("s", $user_id);
$stmt_eng->execute();
$stmt_eng->close();

echo "✅ Mission completed and points updated successfully!";
?>
