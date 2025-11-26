<?php
include('connect.php'); // DB connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $reward_id = $_POST['reward_id'] ?? null;
    $allocate_amount = floatval($_POST['allocate_amount'] ?? 0);

    if (!$reward_id || $allocate_amount <= 0) {
        header("Location: donations.php?msg=invalid");
        exit();
    }

    // 1️⃣ Fetch reward details
    $stmt = $conn->prepare("SELECT goal, raised, spent, status, start_date, end_date 
                            FROM rewards WHERE reward_id=?");
    $stmt->bind_param("i", $reward_id);
    $stmt->execute();
    $reward = $stmt->get_result()->fetch_assoc();

    if (!$reward) {
        header("Location: donations.php?msg=notfound");
        exit();
    }

    $needed = $reward['goal'] - $reward['raised'];

    if ($needed <= 0) {
        header("Location: donations.php?msg=fully-funded");
        exit();
    }

    // Cap allocation
    $to_allocate = min($allocate_amount, $needed);

    // 2️⃣ FIFO allocation
    $donations = $conn->query("SELECT donation_id, donation_left 
                               FROM donations 
                               WHERE donation_left > 0 
                               ORDER BY donated_at ASC");

    $remaining = $to_allocate;

    while($don = $donations->fetch_assoc()) {

        $don_id = $don['donation_id'];
        $don_left = floatval($don['donation_left']);
        if ($don_left <= 0) continue;

        $alloc = min($don_left, $remaining);

        $stmt_upd = $conn->prepare("UPDATE donations 
                                    SET allocated_amount = allocated_amount + ?, 
                                        donation_left = donation_left - ? 
                                    WHERE donation_id=?");
        $stmt_upd->bind_param("ddi", $alloc, $alloc, $don_id);
        $stmt_upd->execute();

        $remaining -= $alloc;
        if ($remaining <= 0) break;
    }

    // 3️⃣ Update reward funds
    $stmt_reward = $conn->prepare("UPDATE rewards SET raised = raised + ? WHERE reward_id=?");
    $stmt_reward->bind_param("di", $to_allocate, $reward_id);
    $stmt_reward->execute();

    // 4️⃣ Recalculate totals
    $stmt = $conn->prepare("SELECT goal, raised, spent, status, start_date, end_date 
                            FROM rewards WHERE reward_id=?");
    $stmt->bind_param("i", $reward_id);
    $stmt->execute();
    $reward = $stmt->get_result()->fetch_assoc();

    $total_left = $reward['raised'] - $reward['spent'];

    // 5️⃣ Auto-status logic
    if ($reward['raised'] >= $reward['goal']) {

        if (empty($reward['start_date'])) {
            $start_date = date('Y-m-d');
        } else {
            $start_date = $reward['start_date'];
        }

        if ($total_left <= 0) {
            $status = "completed";
            $end_date = date('Y-m-d');
        } else {
            $status = "active";
            $end_date = $reward['end_date'];
        }

    } else {
        $status = "inactive";
        $start_date = $reward['start_date'];
        $end_date = $reward['end_date'];
    }

    $upd = $conn->prepare("UPDATE rewards SET status=?, start_date=?, end_date=? WHERE reward_id=?");
    $upd->bind_param("sssi", $status, $start_date, $end_date, $reward_id);
    $upd->execute();

    // ⭐ FINAL REDIRECT
    header("Location: donations.php?msg=allocated");
    exit();
}
?>
