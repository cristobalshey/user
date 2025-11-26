<?php
session_start();
include('connect.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// --- 1. GET FORM DATA ---
$donor_name = trim($_POST['donor_name']);
$amount = floatval($_POST['donation_amount']);
$method = $_POST['method'] ?? 'Unknown';
$reward_id = $_POST['reward_id'] ?? null;

if (empty($donor_name) || $amount <= 0) {
    die("Invalid input");
}

// --- 2. CHECK / INSERT DONOR ---
$parts = explode(" ", $donor_name, 2);
$first = $parts[0];
$last = isset($parts[1]) ? $parts[1] : "";

$stmt = $conn->prepare("SELECT donor_id FROM donors WHERE first_name=? AND last_name=?");
$stmt->bind_param("ss", $first, $last);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $donor_id = $row['donor_id'];
} else {
    $insert = $conn->prepare("INSERT INTO donors (first_name, last_name) VALUES (?, ?)");
    $insert->bind_param("ss", $first, $last);
    $insert->execute();
    $donor_id = $insert->insert_id;
    $insert->close();
}

// --- 3. HANDLE ALLOCATION ---
$allocated_amount = $amount;
$donation_left = 0;

if (!empty($reward_id)) {
    $reward_q = $conn->prepare("SELECT raised, goal, start_date FROM rewards WHERE reward_id=?");
    $reward_q->bind_param("i", $reward_id);
    $reward_q->execute();
    $res = $reward_q->get_result();
    $reward = $res->fetch_assoc();

    $raised = floatval($reward['raised']);
    $goal = floatval($reward['goal']);
    $available_space = $goal - $raised;

    if ($amount > $available_space) {
        $allocated_amount = $available_space;
        $donation_left = $amount - $available_space;
    }

    // --- Update reward totals like Reward 1 ---
    $new_raised = $raised + $allocated_amount;
    $total_left = max($goal - $new_raised, 0);
    $status = $new_raised > 0 ? 'active' : 'inactive';
    $start_date = ($new_raised > 0 && is_null($reward['start_date'])) ? date('Y-m-d H:i:s') : $reward['start_date'];
    $end_date = ($new_raised >= $goal) ? date('Y-m-d H:i:s') : null;

    $update_reward = $conn->prepare("
        UPDATE rewards
        SET raised = ?, total_left = ?, status = ?, start_date = ?, end_date = ?
        WHERE reward_id = ?
    ");
    $update_reward->bind_param("dssssi", $new_raised, $total_left, $status, $start_date, $end_date, $reward_id);
    $update_reward->execute();
    $update_reward->close();
}

// --- 4. INSERT DONATION ---
$insert_donation = $conn->prepare("
    INSERT INTO donations (donor_id, reward_id, amount, allocated_amount, donation_left, method)
    VALUES (?, ?, ?, ?, ?, ?)
");
$insert_donation->bind_param("iiddds", $donor_id, $reward_id, $amount, $allocated_amount, $donation_left, $method);
$insert_donation->execute();
$insert_donation->close();

header("Location: donations.php");
exit();
?>
