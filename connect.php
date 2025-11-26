<?php
$host = "localhost"; 
$user = "root";        // Replace with your MySQL username
$pass = "";            // Replace with your MySQL password
$db   = "toPass"; 

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
