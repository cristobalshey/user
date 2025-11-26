<?php
session_start();
include('connect.php');
header('Content-Type: application/json');

if(!isset($_SESSION['admin_id'])){
    echo json_encode(['error'=>'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$type = $data['type'] ?? '';

if(!$id || !$type){
    echo json_encode(['error'=>'Invalid parameters']);
    exit;
}

try {
    switch($type){
        case 'Trivia':
            $stmt = $conn->prepare("UPDATE trivia SET is_deleted=1 WHERE trivia_id=?");
            break;

        case 'Mission':
            $stmt = $conn->prepare("UPDATE missions SET is_deleted=1 WHERE mission_id=?");
            break;

        case 'Quiz':
            // Also soft-delete questions if you want
            $stmtQ = $conn->prepare("UPDATE quiz_questions SET is_deleted=1 WHERE quiz_id=?");
            $stmtQ->bind_param("i", $id);
            $stmtQ->execute();

            $stmt = $conn->prepare("UPDATE quizzes SET is_deleted=1 WHERE quiz_id=?");
            break;

        default:
            echo json_encode(['error'=>'Unknown project type']);
            exit;
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(['success'=>true]);
    exit;

} catch(Exception $e){
    echo json_encode(['error'=>$e->getMessage()]);
}
?>
