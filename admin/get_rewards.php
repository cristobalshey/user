<?php
session_start();
include('connect.php');
header('Content-Type: application/json');

// Only admin
if(!isset($_SESSION['admin_id'])){
    echo json_encode(['status'=>'error','message'=>'Not logged in']);
    exit();
}

$rewardsQuery = $conn->query("
    SELECT r.*, m.title AS mission_title
    FROM rewards r
    LEFT JOIN missions m ON r.mission_id = m.mission_id
    ORDER BY r.reward_id DESC
");

$rewards = [];
$total = 0;
$active = 0;
$redeemed_count = 0;
$upcoming = 0;
$today = date('Y-m-d');

if($rewardsQuery->num_rows > 0){
    while($row = $rewardsQuery->fetch_assoc()){
        $reward_id = $row['reward_id'];

        // --- Calculate total spend (approved redemptions)
        $spentResult = $conn->query("
            SELECT COALESCE(SUM(money),0) AS spend 
            FROM reward_redemptions 
            WHERE reward_id={$reward_id} AND status='done'
        ");
        $spentRow = $spentResult->fetch_assoc();
        $spend = $spentRow['spend'] ?? 0;

        // --- Calculate total left (never negative)
        $total_left = max($row['goal'] - $spend, 0);

        // --- Determine raised
        $raised = $row['raised'] ?? 0;

        // --- Auto-update status
        $new_status = $row['status'];
        if($total_left <= 0 && $row['status'] != 'completed'){
            $new_status = 'completed';
            $stmt = $conn->prepare("UPDATE rewards SET status='completed', end_date=CURDATE() WHERE reward_id=?");
            $stmt->bind_param("i", $reward_id);
            $stmt->execute();
            $stmt->close();
        } elseif($raised >= $row['goal'] && $row['status'] === 'inactive') {
            $new_status = 'active';
            $stmt = $conn->prepare("UPDATE rewards SET status='active', start_date=CURDATE() WHERE reward_id=?");
            $stmt->bind_param("i", $reward_id);
            $stmt->execute();
            $stmt->close();
        }

        $row['status'] = $new_status;
        $row['spend'] = $spend;
        $row['total_left'] = $total_left;
        $row['raised'] = $raised;

        // Default start/end dates
        if(!$row['start_date']) $row['start_date'] = $today;
        if(!$row['end_date']) $row['end_date'] = $row['end_date'] ?? '';

        $rewards[] = $row;
        $total++;

        // Card counts
        if($row['status'] === 'active') $active++;
        if($row['status'] === 'completed') $redeemed_count++;
        if($row['status'] === 'inactive') $upcoming++;
    }
}

$response = [
    'status' => 'success',
    'rewards' => $rewards,
    'counts' => [
        'total' => $total,
        'active' => $active,
        'redeemed' => $redeemed_count,
        'upcoming' => $upcoming
    ]
];

echo json_encode($response);
?>
