<?php
include('connect.php');
session_start();

// ✅ Ensure facilitator is logged in
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='/user/login.html';</script>";
  exit;
}

$facil_id = $_SESSION['user_id'];

// ✅ Fetch facilitator's first name and profile image
$nameQuery = $conn->prepare("
  SELECT u.first_name, ui.profile  FROM users u 
  LEFT JOIN user_info ui ON u.user_id = ui.user_id 
  WHERE u.user_id = ?
");
$nameQuery->bind_param("s", $facil_id);
$nameQuery->execute();
$nameResult = $nameQuery->get_result()->fetch_assoc();

$facilName = $nameResult['first_name'] ?? 'Facilitator';
$facilProfile = !empty($nameResult['profile']) ? $nameResult['profile'] : 'uploads/default.png'; // ✅ FIXED

// ✅ Total scans handled by facilitator
$totalQuery = $conn->prepare("
  SELECT COUNT(*) AS total_scans 
  FROM user_missions 
  WHERE facil_id = ?
");
$totalQuery->bind_param("s", $facil_id);
$totalQuery->execute();
$totalResult = $totalQuery->get_result()->fetch_assoc();
$totalScans = $totalResult['total_scans'] ?? 0;

// ✅ Pending scans handled by facilitator
$pendingQuery = $conn->prepare("
  SELECT COUNT(*) AS pending_scans 
  FROM user_missions 
  WHERE status = 'pending'
");
$pendingQuery->execute();
$pendingResult = $pendingQuery->get_result()->fetch_assoc();
$pendingScans = $pendingResult['pending_scans'] ?? 0;

// ✅ Pending scan details (joined with user_info for address)
$detailsQuery = $conn->prepare("
  SELECT 
    u.first_name, 
    u.last_name, 
    CONCAT(
      COALESCE(ui.street, ''), ', ',
      COALESCE(ui.barangay, ''), ', ',
      COALESCE(ui.city, ''), ', ',
      COALESCE(ui.province, '')
    ) AS address,
    m.title AS mission_title,
    m.points
  FROM user_missions um
  JOIN users u ON um.user_id = u.user_id
  JOIN missions m ON um.mission_id = m.mission_id
  LEFT JOIN user_info ui ON u.user_id = ui.user_id
  WHERE um.status = 'pending'
  ORDER BY um.completed_at DESC
");
$detailsQuery->execute();
$pendingDetails = $detailsQuery->get_result();
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facilitator Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

  <style>
    * {margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif;}
    body {
      background-color: #ffffff;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 20px;
      min-height: 100vh;
      padding-bottom: 80px;
    }
.header {
  width: 100%;
  display: flex;
  justify-content: flex-end; /* ✅ Move content to the right */
  align-items: center;
  padding: 10px;
  gap: 10px; /* small spacing between name and profile */
}

.header .greeting {
  font-size: 15px;
  font-weight: 600;
  color: #000000; /* ✅ Black font */
}

.header .greeting span {
  color: #e60000; /* keep name red if you like contrast */
}

.profile-icon {
  width: 35px;
  height: 35px;
  border-radius: 50%;
  overflow: hidden;
  display: flex;
  justify-content: center;
  align-items: center;
  border: 2px solid #8ee07c;
  transition: 0.2s;
  cursor: pointer;
}

.profile-icon:hover {
  transform: scale(1.05);
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.profile-icon img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

    h2 { align-self: flex-start; margin: 10px 0 15px 10px; }

.scan-summary {
    background-color: #8ee07c;
    width: 90%;
    max-width: 1200px;
    border-radius: 10px;
    padding: 15px 20px;
    display: flex;
    justify-content: center; /* center all child blocks */
    gap: 80px; /* space between Total Scan and Pending Scan */
    align-items: center;
    font-weight: 600;
    color: #000;
    margin-bottom: 20px;
}

.scan-summary > div {
    display: flex;
    flex-direction: column;
    align-items: center; /* center p and h3 vertically */
    text-align: center;
}

.scan-summary p {
    font-size: 16px;
    margin: 0;
}

.scan-summary h3 {
    font-size: 24px;
    margin: 5px 0 0 0;
}

.scan-summary .right h3 {
    color: red; /* Pending Scan number in red */
}


    .pending-scan table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .pending-scan table th, .pending-scan table td {
      padding: 10px; text-align: left; border: 1px solid #e0e0e0;
    }
    .pending-scan table th { background-color: #f8f8f8; font-weight: 600; color: #333; }
    .pending-scan table tr:nth-child(even) { background-color: #fafafa; }

/* Responsive adjustments for smaller screens */
@media (max-width: 768px) {
    .pending-scan table {
        font-size: 0.9rem;
    }
    .pending-scan table th,
    .pending-scan table td {
        padding: 0.6em;
    }
}

@media (max-width: 480px) {
    .pending-scan table {
        font-size: 0.8rem;
    }
    .pending-scan table th,
    .pending-scan table td {
        padding: 0.4em;
    }
}
    .bottom-nav {
      position: fixed; bottom: 0; left: 0; width: 100%;
      background: #8ee07c; display: flex; justify-content: space-around; align-items: center;
      padding: 10px 0; border-top: 1px solid #ccc;
    }
    .bottom-nav a {
      text-decoration: none; color: #555; font-size: 14px;
      display: flex; flex-direction: column; align-items: center;
      padding: 8px 16px; border-radius: 12px; border: 2px solid transparent;
      opacity: 0.9; transition: all 0.25s ease;
    }
    .bottom-nav a i { font-size: 20px; margin-bottom: 5px; }
    .bottom-nav a:hover {
      transform: translateY(-6px); border: 2px solid #feffff;
      box-shadow: 0 6px 14px rgba(0,0,0,0.15);
      opacity: 1; background-color: rgba(93,239,15,0.08);
    }
  </style>
</head>
<body>

  <!-- Header -->
<div class="header">
  <div class="greeting">
     Hello, <span><?php echo htmlspecialchars($facilName); ?>!</span>
  </div>
  <div class="profile-icon" onclick="window.location.href='facil_profileDash.php'">
    <img src="<?php echo htmlspecialchars($facilProfile); ?>" alt="Profile">
  </div>
</div>


  <h2>Dashboard</h2>

  <div class="scan-summary">
    <div>
      <p>Total Scan</p>
      <h3><?php echo $totalScans; ?></h3>
    </div>
    <div class="right">
      <p>Pending Scan</p>
      <h3 style="color:red;"><?php echo $pendingScans; ?></h3>
    </div>
  </div>

 <div class="pending-scan" onclick="window.location.href='scan.php'" style="cursor:pointer;">
  <h3>Pending Scan</h3>
  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Address</th>
        <th>Mission</th>
        <th>Points</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($pendingDetails->num_rows > 0): ?>
        <?php while ($row = $pendingDetails->fetch_assoc()): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
            <td><?php echo htmlspecialchars($row['address']); ?></td>
            <td><?php echo htmlspecialchars($row['mission_title']); ?></td>
            <td><?php echo htmlspecialchars($row['points']); ?></td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="4" style="text-align:center;">No pending scans.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

  <div class="bottom-nav">
    <a href="facil_dashboard.php"><i class="fas fa-home"></i><span>Home</span></a>
    <a href="scan.php"><i class="fas fa-qrcode"></i><span>Scan</span></a>
    <a href="history.php"><i class="fas fa-history"></i><span>History</span></a>
  </div>

</body>
</html>
