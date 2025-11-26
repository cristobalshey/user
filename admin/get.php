<?php// Debug: Check if there are any 'done' redemptions




New Chat
28 lines

<?php
// Include your database connection
include('connect.php'); // Adjust the path if necessary
// Run the debug query
$debug = $conn->query("SELECT rr.reward_id, rr.money, rr.status FROM reward_redemptions rr WHERE rr.status = 'done'");
// Check if there are results
if ($debug->num_rows > 0) {
    echo "<h2>Debug Results for 'done' Redemptions:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Reward ID</th><th>Money</th><th>Status</th></tr>";
    while ($dbg = $debug->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($dbg['reward_id']) . "</td>";
        echo "<td>" . htmlspecialchars($dbg['money']) . "</td>";
        echo "<td>" . htmlspecialchars($dbg['status']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No records found where status = 'done'.";
}
// Close the connection if needed
$conn->close();
?>

?>