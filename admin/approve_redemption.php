<?php
session_start();
include('connect.php');

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status'=>'error','message'=>'Not logged in']);
    exit();
}

if(!isset($_POST['redemption_id'])){
    echo json_encode(['status'=>'error','message'=>'Redemption ID missing']);
    exit();
}

$redemption_id = intval($_POST['redemption_id']);
$approved_by = $_POST['approved_by'] ?? '';
$proof_file_name = '';

// Handle file upload
if(isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] == 0){
    $ext = pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION);
    $proof_file_name = 'proof_' . time() . '.' . $ext;
    if(!move_uploaded_file($_FILES['proof_file']['tmp_name'], 'uploads/proofs/'.$proof_file_name)){
        echo json_encode(['status'=>'error','message'=>'Failed to upload file']);
        exit();
    }
} else {
    echo json_encode(['status'=>'error','message'=>'Proof file missing']);
    exit();
}

// Update redemption status
$stmt = $conn->prepare("UPDATE reward_redemptions SET status='done', approved_by=?, proof_file=? WHERE redemption_id=?");
$stmt->bind_param("ssi", $approved_by, $proof_file_name, $redemption_id);

if($stmt->execute()){
    echo json_encode(['status'=>'success']);
}else{
    echo json_encode(['status'=>'error','message'=>'Database update failed']);
}
$stmt->close();
?>
