<?php
session_start();
include('connect.php'); // your DB connection

// Redirect if not logged in
if(!isset($_SESSION['admin_id'])){
    header("Location: index.html");
    exit();
}

// Get admin name for header (same approach used previously)
$admin_name = "Admin";
if(isset($_SESSION['admin_id'])){
    $stmt = $conn->prepare("SELECT first_name, last_name FROM admins WHERE admin_id=?");
    $stmt->bind_param("s", $_SESSION['admin_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if($r = $res->fetch_assoc()){
        $admin_name = $r['first_name'] . ' ' . $r['last_name'];
    }
    $stmt->close();
}

/* -------------------------
   1) User & Facilitator counts
   ------------------------- */
$userCount = (int) $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='user'")->fetch_assoc()['total'];
$facilitatorCount = (int) $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='facilitator'")->fetch_assoc()['total'];

/* -------------------------
   2) Total waste collected (sum of missions.weight where user_missions.status='done')
   ------------------------- */
$totalWasteRow = $conn->query("
    SELECT COALESCE(SUM(m.weight),0) AS total_waste
    FROM user_missions um
    JOIN missions m ON um.mission_id = m.mission_id
    WHERE um.status = 'done'
")->fetch_assoc();
$totalWaste = $totalWasteRow ? (float)$totalWasteRow['total_waste'] : 0;

/* -------------------------
   3) Monthly engagement (combine quiz answers + completed missions)
   ------------------------- */
// Initialize 12 zeroed slots (index 1..12)
$monthlyCounts = array_fill(1, 12, 0);

// Fetch unioned dates
$engQ = $conn->query("
    SELECT DATE(answered_at) AS dt FROM user_quiz_answers
    UNION ALL
    SELECT DATE(completed_at) AS dt FROM user_missions
    WHERE completed_at IS NOT NULL
");

while($r = $engQ->fetch_assoc()){
    if(empty($r['dt'])) continue;
    $m = (int) date('n', strtotime($r['dt'])); // month number 1-12
    if($m >= 1 && $m <= 12) $monthlyCounts[$m]++;
}

// Convert to 0-indexed JS array (Jan..Dec)
$engagementForChart = array_values($monthlyCounts);

/* -------------------------
   4) Top Puroks + per-purok waste-type breakdown
   ------------------------- */
// We extract numeric part of street to get Purok N
// Using REGEXP_SUBSTR like your dump; fallback to raw street if no number.
$purokData = [];
$purokQ = $conn->query("
    SELECT 
        CONCAT('Purok ', CAST(REGEXP_SUBSTR(ui.street, '[0-9]+') AS UNSIGNED)) AS purok,
        m.waste_type,
        COALESCE(SUM(m.weight),0) AS total_weight
    FROM user_info ui
    JOIN user_missions um ON ui.user_id = um.user_id
    JOIN missions m ON um.mission_id = m.mission_id
    WHERE um.status = 'done'
    GROUP BY purok, m.waste_type
    ORDER BY CAST(REGEXP_SUBSTR(ui.street, '[0-9]+') AS UNSIGNED) ASC
");
while($r = $purokQ->fetch_assoc()){
    $p = $r['purok'] ? $r['purok'] : $r['waste_type']; // fallback label
    if(!isset($purokData[$p])) $purokData[$p] = ['total' => 0, 'types' => []];
    $wt = (float) $r['total_weight'];
    $purokData[$p]['total'] += $wt;
    $purokData[$p]['types'][$r['waste_type']] = $wt;
}

// Prepare top puroks arrays (descending by total)
$topPuroks = $purokData;
uasort($topPuroks, function($a,$b){ return $b['total'] <=> $a['total']; });
$topPurokLabels = array_keys($topPuroks);
$topPurokValues = array_map(function($x){ return $x['total']; }, $topPuroks);

/* -------------------------
   5) Recent Activity (synthesized from multiple tables)
   Since you don't have a dedicated activity_logs table, we build the feed
   from latest entries across several tables and create readable messages.
   ------------------------- */
$recent = [];

// helper to push events
function push_event(&$arr, $time, $text, $score=0){
    $arr[] = ['time'=>$time, 'text'=>$text, 'score'=>$score];
}

// 5.1 New user registrations (latest 6)
$res = $conn->query("SELECT user_id, first_name, last_name, created_at FROM users ORDER BY created_at DESC LIMIT 6");
while($r = $res->fetch_assoc()){
    $label = trim($r['first_name'] . ' ' . $r['last_name']);
    if($label === '') $label = $r['user_id'];
    push_event($recent, $r['created_at'], "New user registered: <strong>".htmlspecialchars($label)."</strong>");
}

// 5.2 Recent donations
$res = $conn->query("SELECT d.amount, d.donated_at, u.user_id FROM donations d JOIN donors dr ON dr.donor_id = d.donor_id LEFT JOIN users u ON u.id = 0 LIMIT 0"); // placeholder to keep logic, we'll fetch donations separately
// simpler: fetch actual donations
$res = $conn->query("SELECT amount, donated_at FROM donations ORDER BY donated_at DESC LIMIT 5");
while($r = $res->fetch_assoc()){
    push_event($recent, $r['donated_at'], "Donation received: ₱".number_format((float)$r['amount'],2));
}

// 5.3 Recent missions completed
$res = $conn->query("
    SELECT um.completed_at, um.user_id, um.mission_id, um.points_earned, m.weight
    FROM user_missions um
    LEFT JOIN missions m ON um.mission_id = m.mission_id
    WHERE um.status = 'done' AND um.completed_at IS NOT NULL
    ORDER BY um.completed_at DESC
    LIMIT 6
");
while($r = $res->fetch_assoc()){
    $wt = isset($r['weight']) ? ((float)$r['weight']) : 0;
    $user = htmlspecialchars($r['user_id']);
    $text = ($wt > 0)
        ? "<strong>{$user}</strong> completed a mission (".number_format($wt,2)." kg)"
        : "<strong>{$user}</strong> completed a mission";
    push_event($recent, $r['completed_at'], $text);
}

// 5.4 Recent quiz answers
$res = $conn->query("SELECT user_id, answered_at FROM user_quiz_answers ORDER BY answered_at DESC LIMIT 6");
while($r = $res->fetch_assoc()){
    push_event($recent, $r['answered_at'], "<strong>".htmlspecialchars($r['user_id'])."</strong> answered a quiz");
}

// 5.5 Recent messages (user -> admin)
$res = $conn->query("SELECT user_id, sent_at FROM messages ORDER BY sent_at DESC LIMIT 6");
while($r = $res->fetch_assoc()){
    push_event($recent, $r['sent_at'], "Message from <strong>".htmlspecialchars($r['user_id'])."</strong>");
}

// 5.6 Recent reward redemptions
$res = $conn->query("SELECT user_id, money, redeemed_at FROM reward_redemptions ORDER BY redeemed_at DESC LIMIT 6");
while($r = $res->fetch_assoc()){
    push_event($recent, $r['redeemed_at'], "<strong>".htmlspecialchars($r['user_id'])."</strong> redeemed reward (₱".number_format((float)$r['money'],2).")");
}

// Sort all recent events by time desc and limit to 6
usort($recent, function($a,$b){ return strtotime($b['time']) <=> strtotime($a['time']); });
$recent = array_slice($recent, 0, 6);

// time-ago helper
function time_elapsed_string($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . 'y ago';
    if ($diff->m > 0) return $diff->m . 'mo ago';
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>EcoTrack Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* (use the same CSS you provided) */
    :root { --green: #28a745; --light-green: #e8f5ee; --bg: #f7f9f8; --text-dark: #1e1e1e; --text-light: #777; --border: #e4e8e7; }
    * { box-sizing: border-box; } body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; background: var(--bg); color: var(--text-dark); }
    .sidebar { width: 230px; background: #ffffff; border-right: 1px solid #e5f3e9; display: flex; flex-direction: column; padding-top: 30px; position: fixed; height: 100vh; box-shadow: 2px 0 10px rgba(40,167,69,0.05); }
    .sidebar h1 { font-size: 1.6em; font-weight: 700; color: #28a745; padding-left: 30px; margin-bottom: 35px; }
    .sidebar nav { display: flex; flex-direction: column; }
    .sidebar nav a { padding: 14px 30px; display: flex; align-items: center; text-decoration: none; color: #333; transition: all 0.2s; font-size: 1em; border-left: 3px solid transparent; }
    .sidebar nav a i { margin-right: 15px; font-size: 1.2em; }
    .sidebar nav a:hover, .sidebar nav a.active { background: #e5f3e9; color: #28a745; font-weight: 600; border-left: 3px solid #28a745; }
    .logout-section { margin-top: auto; padding-bottom: 20px; border-top: 1px solid #e5f3e9; }
    .logout-section a { padding: 14px 30px; display: flex; align-items: center; text-decoration: none; color: #dc3545; transition: all 0.2s; font-size: 1em; font-weight: 600; }
    .logout-section a i { margin-right: 15px; font-size: 1.2em; }
    .logout-section a:hover { background: #ffe5e5; color: #b02a37; }
    .main-content { margin-left: 230px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
    .header { background: #fff; padding: 20px 40px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e5f3e9; position: sticky; top: 0; z-index: 10; }
    .header .title { font-size: 1.5em; font-weight: 600; color: #222; }
    .header .actions { display: flex; align-items: center; gap: 25px; }
    .header .notification { position: relative; font-size: 1.3em; cursor: pointer; }
    .header .notification .dot { position: absolute; top: 2px; right: 2px; width: 8px; height: 8px; background: #dc3545; border: 2px solid #fff; border-radius: 50%; }
    .header .profile { display: flex; align-items: center; background: #e5f3e9; padding: 6px 14px; border-radius: 20px; gap: 10px; }
    .header .profile img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid #28a745; }
    .dashboard-cards { display: flex; flex-wrap: wrap; gap: 20px; padding: 30px 40px; }
    .dashboard-card { flex: 1; min-width: 220px; background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(40,167,69,0.05); border: 1px solid #e5f3e9; position: relative; }
    .dashboard-card h3 { color: #888; font-size: 0.95em; margin-bottom: 8px; font-weight: 600; }
    .dashboard-card h2 { font-size: 2em; font-weight: 700; margin-bottom: 6px; color: #222; }
    .dashboard-card .growth { background: #e5f3e9; color: #28a745; padding: 3px 10px; font-size: 0.9em; border-radius: 10px; font-weight: 500; }
    .dashboard-card .icon { position: absolute; top: 18px; right: 18px; font-size: 1.8em; opacity: 0.15; color: #28a745; }
    .chart-section { padding: 0 40px 40px; }
    .chart-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-top: 20px; }
    .chart-box { background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(40,167,69,0.05); border: 1px solid #e5f3e9; }
    .chart-box h3 { margin-bottom: 20px; font-size: 1.2em; color: #333; }
    .recent-activity { padding: 0 40px 40px; }
    .activity-box { background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(40,167,69,0.05); border: 1px solid #e5f3e9; margin-top: 25px; }
    .activity-box h3 { margin-bottom: 20px; font-size: 1.2em; color: #333; }
    .activity-list { list-style: none; padding: 0; margin:0; }
    .activity-list li { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e5f3e9; }
    .activity-list li:last-child { border-bottom: none; }
    .activity-list .time { color: #888; font-size: 0.9em; margin-left: 12px; white-space: nowrap; }
    @media (max-width: 900px) { .chart-grid { grid-template-columns: 1fr; } }
    @media (max-width: 800px) { .sidebar { display: none; } .main-content { margin: 0; } }
  </style>
</head>
<body>
  <aside class="sidebar">
    <h1>EcoTrack</h1>
    <nav>
      <a href="admin_dash.php"><i class="fas fa-gauge"></i> <span>Dashboard</span></a>
      <a href="user_management.php"><i class="fas fa-users"></i> <span>User Management</span></a>
      <a href="admin_management.php"><i class="fas fa-user-shield"></i> <span>Admin Management</span></a>
      <a href="engagement.php"><i class="fas fa-chart-line"></i> <span>Engagement Report</span></a>
      <a href="waste_report.php"><i class="fas fa-recycle"></i> <span>Waste Report</span></a>
      <a href="project_creation.php"><i class="fas fa-leaf"></i> <span>Project Creation</span></a>
      <a href="reward_report.php"><i class="fas fa-gift"></i> Rewards</a>
      <a href="admin_notif.php"><i class="fas fa-bell"></i> <span>Notifications</span></a>
      <a href="toRep.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
      <a href="donations.php"><i class="fas fa-hand-holding-heart"></i> <span>Donations</span></a>
    </nav>
    <div class="logout-section">
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>

  <div class="main-content">
    <div class="header">
      <div class="title">Dashboard</div>
      <div class="actions">
        <div class="notification"><i class="fas fa-bell"></i><span class="dot"></span></div>
        <div class="profile"><img src="https://randomuser.me/api/portraits/men/30.jpg" alt=""><span><?php echo htmlspecialchars($admin_name); ?></span></div>
      </div>
    </div>

    <div class="dashboard-cards">
      <div class="dashboard-card">
        <h3>Total Users</h3>
        <h2><?php echo number_format($userCount); ?></h2>
        <span class="growth"><i class="fas fa-arrow-up"></i> live</span>
        <span class="icon"><i class="fas fa-users"></i></span>
      </div>

      <div class="dashboard-card">
        <h3>Total Facilitators</h3>
        <h2><?php echo number_format($facilitatorCount); ?></h2>
        <span class="growth"><i class="fas fa-arrow-up"></i> live</span>
        <span class="icon"><i class="fas fa-user-shield"></i></span>
      </div>

      <div class="dashboard-card">
        <h3>Waste Collected</h3>
        <h2><?php echo number_format($totalWaste,2); ?> kg</h2>
        <span class="growth"><i class="fas fa-arrow-up"></i> live</span>
        <span class="icon"><i class="fas fa-recycle"></i></span>
      </div>

      <div class="dashboard-card">
        <h3>Donations</h3>
        <?php
          $donTotal = $conn->query("SELECT COALESCE(SUM(amount),0) AS s FROM donations")->fetch_assoc()['s'];
        ?>
        <h2>₱<?php echo number_format((float)$donTotal,2); ?></h2>
        <span class="growth"><i class="fas fa-arrow-up"></i> live</span>
        <span class="icon"><i class="fas fa-hand-holding-heart"></i></span>
      </div>
    </div>

    <div class="chart-section">
      <div class="chart-grid">
        <div class="chart-box">
          <h3>Monthly Engagement</h3>
          <canvas id="monthlyEngagementChart"></canvas>
        </div>

        <div class="chart-box">
          <h3>Top Puroks</h3>
          <canvas id="topPuroksChart"></canvas>
        </div>
      </div>
    </div>

    <div class="recent-activity">
      <div class="activity-box">
        <h3>Recent Activity</h3>
        <ul class="activity-list">
          <?php foreach($recent as $ev): ?>
            <li>
              <span><?php echo $ev['text']; ?></span>
              <span class="time"><?php echo time_elapsed_string($ev['time']); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

  </div>

<script>
  // Monthly Engagement Chart
  const monthlyCtx = document.getElementById('monthlyEngagementChart').getContext('2d');
  new Chart(monthlyCtx, {
    type: 'line',
    data: {
      labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
      datasets: [{
        label: 'Activities',
        data: <?php echo json_encode($engagementForChart); ?>,
        borderColor: '#28a745',
        backgroundColor: 'rgba(40,167,69,0.15)',
        fill: true,
        tension: 0.4
      }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });

  // Top Puroks Chart
  const purokCtx = document.getElementById('topPuroksChart').getContext('2d');
  new Chart(purokCtx, {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($topPurokLabels); ?>,
      datasets: [{ label: 'Waste (kg)', data: <?php echo json_encode($topPurokValues); ?>, backgroundColor: '#28a745' }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });

  // Highlight current page in sidebar
  document.addEventListener("DOMContentLoaded", function() {
    const links = document.querySelectorAll(".sidebar nav a");
    const currentPage = window.location.pathname.split("/").pop();
    links.forEach(link => link.classList.toggle("active", link.getAttribute("href") === currentPage));
  });
</script>
</body>
</html>
