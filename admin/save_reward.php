<?php
session_start();
include('connect.php'); 

// Only admin can access
if(!isset($_SESSION['admin_id'])){
    header("Location: index.html");
    exit();
}

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['status'=>'error','message'=>'No data received']);
    exit;
}

// Extract fields
$name = trim($data['name'] ?? '');
$desc = trim($data['desc'] ?? '');
$points = isset($data['points']) ? (int)$data['points'] : 0;
$money = isset($data['money']) ? (float)$data['money'] : 0;
$goal = isset($data['goal']) ? (float)$data['goal'] : 0;
$mission_id = !empty($data['mission']) ? (int)$data['mission'] : NULL;

// Validate required fields
if (!$name || !$desc || $points < 0 || $money < 0 || $goal <= 0) {
    echo json_encode(['status'=>'error','message'=>'All fields are required and must be valid']);
    exit;
}

// Get total raised from donations (if any)
$raised = 0;
if (!empty($data['reward_id'])) {
    $reward_id = (int)$data['reward_id'];
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS total_raised FROM donations WHERE reward_id=?");
    $stmt->bind_param("i", $reward_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if($r = $res->fetch_assoc()){
        $raised = (float)$r['total_raised'];
    }
    $stmt->close();
}

// Initial values
$spent = 0;
$total_left = $goal - $raised;

// Determine status and start date based on raised vs goal
if($raised >= $goal){
    $status = 'active';
    $start_date = date('Y-m-d'); // set start today
} else {
    $status = 'inactive';
    $start_date = NULL;
}
$end_date = NULL;

// Insert into rewards table
$sql = "INSERT INTO rewards 
        (name, description, points, money, start_date, end_date, status, mission_id, goal, spent, total_left, raised)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['status'=>'error','message'=>$conn->error]);
    exit;
}

$stmt->bind_param(
    "ssddsssiiiii",
    $name,
    $desc,
    $points,
    $money,
    $start_date,
    $end_date,
    $status,
    $mission_id,
    $goal,
    $spent,
    $total_left,
    $raised
);

if ($stmt->execute()) {
    echo json_encode(['status'=>'success']);
} else {
    echo json_encode(['status'=>'error','message'=>$stmt->error]);
}

$stmt->close();
$conn->close();
?>
