<?php
session_start();
include("connect.php");
header("Content-Type: application/json");

if(!isset($_SESSION['admin_id'])){
    echo json_encode(["status"=>"error","message"=>"Not logged in"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$reward_id = $data['reward_id'] ?? 0;

if(!$reward_id){
    echo json_encode(["status"=>"error","message"=>"No reward ID provided"]);
    exit();
}

$stmt = $conn->prepare("DELETE FROM rewards WHERE reward_id=?");
$stmt->bind_param("i", $reward_id);

if($stmt->execute()){
    echo json_encode(["status"=>"success"]);
} else {
    echo json_encode(["status"=>"error","message"=>$stmt->error]);
}
?>
