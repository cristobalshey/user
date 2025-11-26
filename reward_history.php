<?php
include('connect.php');
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];


// Fetch reward history for logged-in user
$redeemQuery = $conn->prepare("
    SELECT rr.redemption_id, rr.redeemed_points, rr.money, rr.gcash_name, rr.gcash_number,
           rr.proof_file, rr.redeemed_at, rw.name AS reward_name, rw.description
    FROM reward_redemptions rr
    LEFT JOIN rewards rw ON rr.reward_id = rw.reward_id
    WHERE rr.user_id = ? AND rr.status = 'done'
    ORDER BY rr.redeemed_at DESC
");
$redeemQuery->bind_param("s", $user_id);
$redeemQuery->execute();
$redeemResult = $redeemQuery->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Reward History</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<style>
/* Same CSS from your HTML template for consistency */
* { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
body { background-color:#fff; display:flex; flex-direction:column; align-items:center; padding:20px; min-height:100vh; padding-bottom:80px; }
.header { width:100%; display:flex; justify-content:flex-end; align-items:center; padding:10px; gap:10px; }
.header .greeting { font-size:15px; font-weight:600; color:#000; }
.header .greeting span { color:#e60000; }
.history-container { width:95%; max-width:500px; display:flex; flex-direction:column; gap:12px; }
.history-card { background-color:#f9f9f9; border:1px solid #e0e0e0; border-radius:10px; display:flex; justify-content:space-between; align-items:flex-start; padding:15px 20px; box-shadow:0 2px 5px rgba(0,0,0,0.05); transition:transform 0.2s ease; }
.history-card:hover { transform:scale(1.02); }
.user-info { display:flex; flex-direction:column; gap:4px; font-size:13px; color:#333; }
.user-info strong { font-size:14px; font-weight:600; color:#111; }
.user-info a { color:#0f9d58; text-decoration:none; }
.user-info a:hover { text-decoration:underline; }
.scan-status { margin-top:4px; font-size:13px; color:#0f9d58; font-weight:600; }
    .back-btn {
      position: absolute;
      bottom: 5vh;
      left: 2vw;
      z-index: 7;
      background: #1e7a2a;
      color: white;
      border-radius: 50%;
      width: 45px;
      height: 45px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      text-decoration: none;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.4);
      transition: all 0.2s ease;
    }

    .back-btn:hover {
      background: #32a852;
      transform: scale(1.1);
    }

.plus-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #12eb5a; /* green background */
    border: none;
    color: #fff;
    font-size: 24px;
    font-weight: bold;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.plus-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
}

</style>
</head>
<body>

<!-- Header -->
<div class="header">
    <button class="plus-btn" onclick="window.location.href='redeem.php'">+</button>
</div>


<h3>Reward History</h3>

<div class="history-container">
<?php if ($redeemResult && $redeemResult->num_rows > 0): ?>
    <?php while($row = $redeemResult->fetch_assoc()): ?>
        <div class="history-card">
            <div class="user-info">
                <strong><?php echo htmlspecialchars($row['reward_name']); ?></strong>
                <span><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></span>
                <span><strong>Points Redeemed:</strong> <?php echo htmlspecialchars($row['redeemed_points']); ?></span>
                <span><strong>Cash Value:</strong> ₱<?php echo number_format($row['money'], 2); ?></span>
                <span><strong>GCash Name:</strong> <?php echo htmlspecialchars($row['gcash_name']); ?></span>
                <span><strong>GCash Number:</strong> <?php echo htmlspecialchars($row['gcash_number']); ?></span>
               <?php if($row['proof_file']): ?>
    <span>
        <strong>Proof:</strong> 
        <a href="admin/uploads/proofs/<?php echo htmlspecialchars($row['proof_file']); ?>" target="_blank">View</a>
    </span>
<?php endif; ?>

        
                <span><strong>Redeemed At:</strong> <?php echo date("F j, Y h:i A", strtotime($row['redeemed_at'])); ?></span>
            </div>
            <div class="scan-status">Done</div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="text-align:center; margin-top:20px;">No redeem history yet.</p>
<?php endif; ?>
</div>

</div>
  <a href="trivia.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
</div>

</body>
</html>
