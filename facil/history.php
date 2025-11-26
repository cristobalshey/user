<?php
include('connect.php');
session_start();

// Ensure facilitator is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /user/login.html");
    exit;
}

$facil_id = $_SESSION['user_id'];

// Fetch facilitator name & profile (from users and user_info)
$nameQuery = $conn->prepare("
    SELECT u.first_name, COALESCE(ui.profile, '') AS profile
    FROM users u
    LEFT JOIN user_info ui ON u.user_id = ui.user_id
    WHERE u.user_id = ?
");
$nameQuery->bind_param("s", $facil_id);
$nameQuery->execute();
$nameResult = $nameQuery->get_result()->fetch_assoc();

$facilName = $nameResult['first_name'] ?? 'Facilitator';
$facilProfile = !empty($nameResult['profile']) ? $nameResult['profile'] : 'uploads/default.png';

// Completed scan details for THIS facilitator (status = 'done')
$detailsQuery = $conn->prepare("
    SELECT 
        u.first_name, 
        u.last_name, 
        CONCAT(
            COALESCE(ui.street, ''), 
            CASE WHEN ui.street IS NOT NULL AND ui.barangay IS NOT NULL THEN ', ' ELSE '' END,
            COALESCE(ui.barangay, ''), 
            CASE WHEN (ui.street IS NOT NULL OR ui.barangay IS NOT NULL) AND ui.city IS NOT NULL THEN ', ' ELSE '' END,
            COALESCE(ui.city, ''), 
            CASE WHEN (ui.street IS NOT NULL OR ui.barangay IS NOT NULL OR ui.city IS NOT NULL) AND ui.province IS NOT NULL THEN ', ' ELSE '' END,
            COALESCE(ui.province, '')
        ) AS address,
        m.title AS mission_title,
        m.description,
        m.points,
        um.completed_at
    FROM user_missions um
    JOIN users u ON um.user_id = u.user_id
    JOIN missions m ON um.mission_id = m.mission_id
    LEFT JOIN user_info ui ON u.user_id = ui.user_id
    WHERE um.status = 'done' AND um.facil_id = ?
    ORDER BY um.completed_at DESC
");
$detailsQuery->bind_param("s", $facil_id);
$detailsQuery->execute();
$completedDetails = $detailsQuery->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Facilitator History</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
<style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
    body {
        background-color: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 20px;
        min-height: 100vh;
        padding-bottom: 80px;
    }

    /* Header */
    .header {
      width: 100%;
      display: flex;
      justify-content: flex-end;
      align-items: center;
      padding: 10px;
      gap: 10px;
    }
    .header .greeting { font-size: 15px; font-weight: 600; color: #000000; }
    .header .greeting span { color: #e60000; }
    .profile-icon { width: 35px; height: 35px; border-radius: 50%; overflow: hidden; display:flex; align-items:center; justify-content:center; border:2px solid #8ee07c; cursor:pointer; transition:0.2s; }
    .profile-icon img { width:100%; height:100%; object-fit:cover; }

    h3 { align-self: flex-start; margin:20px 0 15px 10px; font-size:18px; font-weight:600; color:#12eb5a; }

    .history-container { width: 95%; max-width: 500px; display:flex; flex-direction:column; gap:12px; }

    .history-card {
        background-color:#f9f9f9;
        border:1px solid #e0e0e0;
        border-radius:10px;
        display:flex;
        justify-content:space-between;
        align-items:center;
        padding:15px 20px;
        box-shadow:0 2px 5px rgba(0,0,0,0.05);
        transition: transform 0.2s ease;
    }
    .history-card:hover { transform:scale(1.02); }

    .user-info { display:flex; flex-direction:column; gap:4px; font-size:13px; color:#333; }
    .user-info strong { font-size:14px; font-weight:600; color:#111; }

    .scan-time { text-align:right; font-size:13px; color:#555; }
    .scan-status { margin-top:4px; font-size:13px; color:#0f9d58; font-weight:600; }

    .bottom-nav {
        position:fixed; bottom:0; left:0; width:100%;
        background:#8ee07c; display:flex; justify-content:space-around; align-items:center;
        padding:10px 0; border-top:1px solid #ccc;
    }
    .bottom-nav a {
        text-decoration:none; color:#555; font-size:14px; display:flex; flex-direction:column; align-items:center;
        padding:8px 16px; border-radius:12px; border:2px solid transparent; opacity:0.9; transition:all 0.25s ease;
    }
    .bottom-nav a i { font-size:20px; margin-bottom:5px; }
    .bottom-nav a:hover { transform:translateY(-6px); border:2px solid #feffff; box-shadow:0 6px 14px rgba(0,0,0,0.15); opacity:1; background-color: rgba(93,239,15,0.08); }
    .bottom-nav a.active { border:2px solid #feffff; background-color: rgba(93,239,15,0.08); }
</style>
</head>
<body>

<!-- Header -->
<div class="header">
  <div class="greeting">
     Hello, <span><?php echo htmlspecialchars($facilName); ?></span>
  </div>
  <div class="profile-icon" onclick="window.location.href='facil_profileDash.php'">
    <img src="<?php echo htmlspecialchars($facilProfile); ?>" alt="Profile">
  </div>
</div>

<h3>Scan History</h3>

<!-- History Cards -->
<div class="history-container">
    <?php if ($completedDetails && $completedDetails->num_rows > 0): ?>
        <?php while ($row = $completedDetails->fetch_assoc()): ?>
            <div class="history-card">
                <div class="user-info">
                    <strong><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></strong>
                    <span><strong>Address:</strong> <?php echo htmlspecialchars($row['address'] ?: 'N/A'); ?></span>
                    <span><strong>Mission:</strong> <?php echo htmlspecialchars($row['mission_title']); ?></span>
                    <span><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></span>
                    <span><strong>Points:</strong> <?php echo htmlspecialchars($row['points']); ?></span>
                    <span><strong>Date & Time:</strong> <?php echo htmlspecialchars(date("F j, Y h:i A", strtotime($row['completed_at']))); ?></span>
                </div>
                <div class="scan-status">Done</div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center; margin-top:20px;">No completed scans.</p>
    <?php endif; ?>
</div>

<!-- Bottom Navigation -->
<div class="bottom-nav">
    <a href="facil_dashboard.php">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="scan.php">
        <i class="fas fa-qrcode"></i>
        <span>Scan</span>
    </a>
    <a href="history.php" class="active">
        <i class="fas fa-history"></i>
        <span>History</span>
    </a>
</div>

</body>
</html>
