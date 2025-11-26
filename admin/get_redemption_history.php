<?php
include('connect.php');
$period = $_GET['period'] ?? '7d';

// Adjust start date based on period
switch($period){
    case '7d': $start = date('Y-m-d', strtotime('-7 days')); break;
    case '1m': $start = date('Y-m-d', strtotime('-1 month')); break;
    case '6m': $start = date('Y-m-d', strtotime('-6 months')); break;
    case '1y': $start = date('Y-m-d', strtotime('-1 year')); break;
    default: $start = date('Y-m-d', strtotime('-7 days'));
}

$sql = "SELECT DATE(redeemed_at) as day, COUNT(*) as cnt, SUM(money) as money 
        FROM reward_redemptions 
        WHERE redeemed_at >= ? AND status='done'
        GROUP BY DATE(redeemed_at)
        ORDER BY day ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $start);
$stmt->execute();
$res = $stmt->get_result();

$dates=[]; $counts=[]; $money=[];
while($row = $res->fetch_assoc()){
    $dates[] = $row['day'];
    $counts[] = (int)$row['cnt'];
    $money[] = (float)$row['money'];
}

echo json_encode(['dates'=>$dates, 'counts'=>$counts, 'money'=>$money]);
