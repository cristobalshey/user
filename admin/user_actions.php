<?php
session_start();
include('connect.php');

if(!isset($_SESSION['admin_id'])){
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$action = $_POST['action'] ?? '';
$user_id = $_POST['user_id'] ?? '';

if(!$user_id || !$action){
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit();
}

// Approve user
if($action === 'approve'){

    // STEP 1: Check if user details are complete
    $checkSql = "
        SELECT phone, date_of_birth, gender, province, city, barangay, street, id_type, id_front, id_back, selfie_with_id
        FROM user_info WHERE user_id = ?
    ";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $user_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if($result->num_rows === 0){
        echo json_encode(['status' => 'error', 'message' => 'User info not found.']);
        exit();
    }

    $data = $result->fetch_assoc();


    foreach($data as $key => $value){
        if(empty($value)){
            echo json_encode(['status' => 'error', 'message' => "User detail '$key' is incomplete."]);
            exit();
        }
    }
    // STEP 2: Approve if all checks pass
    $sql = "UPDATE user_info SET verification_status='verified' WHERE user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    echo json_encode(['status' => 'success', 'message' => 'User approved successfully']);
    exit();
}


// Ban user
if($action === 'ban'){
    $reason = $_POST['reason'] ?? '';
    $duration = $_POST['duration'] ?? '';
    
    if(!$reason || !$duration){
        echo json_encode(['status'=>'error','message'=>'Reason and duration required']);
        exit();
    }

    $expires_at = date('Y-m-d H:i:s', strtotime("+$duration"));

    $stmt = $conn->prepare("INSERT INTO user_bans (user_id, reason, duration, banned_at, expires_at) VALUES (?, ?, ?, NOW(), ?)");
    $stmt->bind_param("ssss", $user_id, $reason, $duration, $expires_at);
    $stmt->execute();
    $stmt->close();

    // Update verification_status
    $conn->query("UPDATE user_info SET verification_status='banned' WHERE user_id='$user_id'");
    
    echo json_encode(['status'=>'success','message'=>'User successfully banned']);
    exit();
}


// Unban user
if($action === 'unban') {
    // Delete all ban records for this user
    $stmt = $conn->prepare("DELETE FROM user_bans WHERE user_id=?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $stmt->close();

    // Set verification_status back to pending
    $stmt = $conn->prepare("UPDATE user_info SET verification_status='pending' WHERE user_id=?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['status'=>'success','message'=>'User has been unbanned and all ban records deleted.']);
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
