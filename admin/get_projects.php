<?php
session_start();
include('connect.php');
header('Content-Type: application/json');

if(!isset($_SESSION['admin_id'])){
    echo json_encode([]);
    exit;
}

$projects = [];

// --- Trivia ---
$triviaResult = $conn->query("
    SELECT 
        trivia_id AS id, 
        'Trivia' AS type, 
        title, 
        description, 
        launch_date AS start_date, 
        end_date, 
        qr_code AS code,
        NULL AS waste_type,
        NULL AS weight
    FROM trivia
");
while($row = $triviaResult->fetch_assoc()){
    $projects[] = [
        'id' => (int)$row['id'],
        'type' => $row['type'],
        'title' => $row['title'],
        'desc' => $row['description'],
        'start' => $row['start_date'],
        'end' => $row['end_date'],
        'code' => $row['code'],
        'waste_type' => $row['waste_type'] ?? '',
        'weight' => $row['weight'] ?? 0
    ];
}

// --- Missions ---
$missionResult = $conn->query("
    SELECT 
        mission_id AS id, 
        'Mission' AS type, 
        title, 
        description, 
        launch_date AS start_date, 
        end_date, 
        qr_code AS code,
        waste_type,
        weight
    FROM missions
");
while($row = $missionResult->fetch_assoc()){
    $projects[] = [
        'id' => (int)$row['id'],
        'type' => $row['type'],
        'title' => $row['title'],
        'desc' => $row['description'],
        'start' => $row['start_date'],
        'end' => $row['end_date'],
        'code' => $row['code'],
        'waste_type' => $row['waste_type'] ?? '',
        'weight' => $row['weight'] ?? 0
    ];
}

// --- Quizzes ---
$quizResult = $conn->query("
    SELECT 
        quiz_id AS id, 
        'Quiz' AS type, 
        title, 
        description, 
        launch_date AS start_date, 
        end_date, 
        qr_code AS code,
        NULL AS waste_type,
        NULL AS weight
    FROM quizzes
");
while($row = $quizResult->fetch_assoc()){
    $projects[] = [
        'id' => (int)$row['id'],
        'type' => $row['type'],
        'title' => $row['title'],
        'desc' => $row['description'],
        'start' => $row['start_date'],
        'end' => $row['end_date'],
        'code' => $row['code'],
        'waste_type' => $row['waste_type'] ?? '',
        'weight' => $row['weight'] ?? 0
    ];
}

// Optional: Sort by start date descending
usort($projects, fn($a,$b) => strtotime($b['start']) - strtotime($a['start']));

echo json_encode($projects);
?>
