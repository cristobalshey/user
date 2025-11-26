<?php
session_start();
include('connect.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// --- 1. GET FORM DATA ---
$donor_name = trim($_POST['donor_name']);
$amount = floatval($_POST['donation_amount']); // full donation amount
$method = $_POST['method'] ?? 'Unknown';
$reward_id = $_POST['reward_id'] ?? null; // selected reward, can be null

// --- 2. VALIDATE INPUT ---
if (empty($donor_name) || $amount <= 0) { // removed reward check
    die("Invalid input");
}

// --- 3. CHECK / INSERT DONOR ---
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

// --- 4. INITIALIZE ALLOCATED & LEFTOVER ---
$allocated_amount = 0;
$donation_left = $amount;

// --- 5. IF REWARD SELECTED, CALCULATE ALLOCATED & LEFTOVER ---
if (!empty($reward_id)) {
    $reward_query = $conn->prepare("SELECT raised, goal FROM rewards WHERE reward_id=?");
    $reward_query->bind_param("i", $reward_id);
    $reward_query->execute();
    $reward_res = $reward_query->get_result();

    if ($rw = $reward_res->fetch_assoc()) {
        $current_raised = floatval($rw['raised']);
        $goal = floatval($rw['goal']);

        $available_space = $goal - $current_raised;

        if ($amount > $available_space) {
            $allocated_amount = $available_space;
            $donation_left = $amount - $available_space;
        } else {
            $allocated_amount = $amount;
            $donation_left = 0;
        }

        // --- 6. UPDATE REWARD'S RAISED ---
        $update_reward = $conn->prepare("UPDATE rewards SET raised = raised + ? WHERE reward_id = ?");
        $update_reward->bind_param("di", $allocated_amount, $reward_id);
        $update_reward->execute();
        $update_reward->close();
    }
} else {
    $reward_id = null; // ensure reward_id is NULL in DB
}

// --- 7. INSERT DONATION ---
$insert_donation = $conn->prepare("
    INSERT INTO donations (donor_id, reward_id, amount, allocated_amount, donation_left, method)
    VALUES (?, ?, ?, ?, ?, ?)
");
$insert_donation->bind_param("iiddds", $donor_id, $reward_id, $amount, $allocated_amount, $donation_left, $method);
$insert_donation->execute();
$insert_donation->close();

// --- 8. REDIRECT BACK TO DONATIONS PAGE ---
header("Location: donations.php");
exit();
?>
