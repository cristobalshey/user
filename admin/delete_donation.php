<?php
session_start();
include('connect.php');

if(!isset($_SESSION['admin_id'])){
    header("Location: index.html");
    exit();
}

$donation_id = $_GET['id'] ?? null;
if($donation_id){
    // Soft delete
    $stmt = $conn->prepare("UPDATE donations SET deleted=1 WHERE donation_id=?");
    $stmt->bind_param("i", $donation_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: donations.php");
exit();
