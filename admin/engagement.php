<?php
session_start();
include('connect.php'); // your DB connection

// Redirect if not logged in
if(!isset($_SESSION['admin_id'])){
    header("Location: index.html");
    exit();
}

// Get admin name
$admin_name = "Admin";
$stmt = $conn->prepare("SELECT first_name, last_name FROM admins WHERE admin_id=?");
$stmt->bind_param("s", $_SESSION['admin_id']);
$stmt->execute();
$res = $stmt->get_result();
if($r = $res->fetch_assoc()){
    $admin_name = $r['first_name'] . ' ' . $r['last_name'];
}
$stmt->close();

error_reporting(E_ALL);
ini_set('display_errors',1);

// --- SUMMARY CARDS ---
$totalUsers = $conn->query("
    SELECT COUNT(u.user_id) AS cnt 
    FROM users u
    INNER JOIN user_info ui ON ui.user_id = u.user_id
    WHERE u.role='user' AND ui.verification_status='verified'
")->fetch_assoc()['cnt'];

$totalFacilitators = $conn->query("
    SELECT COUNT(u.user_id) AS cnt 
    FROM users u
    INNER JOIN user_info ui ON ui.user_id = u.user_id
    WHERE u.role='facilitator' AND ui.verification_status='verified'
")->fetch_assoc()['cnt'];
$activeUsers = $conn->query("SELECT COUNT(DISTINCT user_id) as cnt FROM user_points WHERE last_updated >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['cnt'];
$totalScans = $conn->query("SELECT COUNT(*) as cnt FROM user_missions WHERE status='done'")->fetch_assoc()['cnt'];
$totalProjects = $conn->query("SELECT (SELECT COUNT(*) FROM quizzes) + (SELECT COUNT(*) FROM missions) AS cnt")->fetch_assoc()['cnt'];

// --- DAILY ENGAGEMENT ---
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$engagementData = [];
foreach ($days as $day) {
    $cnt = $conn->query("
        SELECT COUNT(*) AS cnt FROM (
            SELECT answered_at AS date FROM user_quiz_answers
            UNION ALL
            SELECT completed_at AS date FROM user_missions
        ) AS t
        WHERE DAYNAME(date)='$day'
    ")->fetch_assoc()['cnt'];
    $engagementData[] = $cnt;
}

// --- TOP PUROKS ---
$puroks = $conn->query("
    SELECT 
        CONCAT('Purok ', CAST(REGEXP_SUBSTR(street, '[0-9]+') AS UNSIGNED)) AS purok,
        COUNT(*) AS cnt
    FROM user_info
    WHERE street REGEXP '^[Pp]urok[[:space:]]+[0-9]+'
      AND verification_status = 'verified'
    GROUP BY purok
    ORDER BY cnt DESC
")->fetch_all(MYSQLI_ASSOC);

$purokLabels = [];
$purokData = [];
foreach($puroks as $p){
    $purokLabels[] = $p['purok'];
    $purokData[] = (int)$p['cnt'];
}

// --- USER ENGAGEMENT REPORT ---
$usersQuery = "
SELECT 
    u.user_id,
    CONCAT(u.first_name,' ',u.last_name) AS fullname,
    u.email,
    ui.street,
    (SELECT COUNT(*) FROM user_missions um WHERE um.user_id = u.user_id AND um.status='done') AS missions_done,
    (SELECT COUNT(*) FROM user_quiz_answers uq WHERE uq.user_id = u.user_id) AS quizzes_done,
    COALESCE((SELECT SUM(sr.base_survey_score) FROM survey_responses sr WHERE sr.user_id = u.user_id), 0) AS survey_score,
    COALESCE(er.total_score, 0) AS total_score,
    COALESCE(er.level, 1) AS level
FROM users u
INNER JOIN user_info ui ON ui.user_id = u.user_id
LEFT JOIN engagement_report er ON er.user_id = u.user_id
WHERE u.role='user' AND ui.verification_status='verified'
ORDER BY u.user_id ASC
";

$usersResult = $conn->query($usersQuery);
$users = [];

while($row = $usersResult->fetch_assoc()){
    $missions = (int)$row['missions_done'];
    $quizzes = (int)$row['quizzes_done'];
    $survey = (float)$row['survey_score'];
    $total = (int)$row['total_score'];
    $level = (int)$row['level'];

    // --- Average Activity (missions & quizzes) ---
    $activityCount = 0;
    if($missions>0) $activityCount++;
    if($quizzes>0) $activityCount++;
    $avgActivity = $activityCount>0 ? ($missions + $quizzes) / $activityCount : 0;

    // --- Survey baseline conversion 1-5 ---
    if($survey >= 100) $surveyBaseline = 5;
    elseif($survey >= 80) $surveyBaseline = 4;
    elseif($survey >= 60) $surveyBaseline = 3;
    elseif($survey >= 40) $surveyBaseline = 2;
    elseif($survey >= 20) $surveyBaseline = 1;
    else $surveyBaseline = 0;

    // --- % Improvement ---
    $improvementPercent = $surveyBaseline>0 ? round(($avgActivity / $surveyBaseline) * 100, 1) : 0;

    // --- Purok formatting ---
    if(preg_match('/\bPurok\s+\d+\b/i',$row['street'],$matches)){
        $purok = ucwords(strtolower($matches[0]));
    } else { 
        $purok = $row['street']; 
    }

    $users[] = [
        'fullname'=>$row['fullname'],
        'email'=>$row['email'],
        'purok'=>$purok,
        'missions_done'=>$missions,
        'quizzes_done'=>$quizzes,
        'survey_score'=>$survey,
        'total'=>$total,
        'level'=>$level,
        'avg_activity'=>round($avgActivity,2),
        'improvement_percent'=>$improvementPercent
    ];
}
$save = $conn->prepare("
    INSERT INTO engagement_summary (
        user_id, fullname, email, purok, missions_done, quizzes_done,
        survey_score, total, level, avg_activity, improvement_percent
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
        fullname = VALUES(fullname),
        email = VALUES(email),
        purok = VALUES(purok),
        missions_done = VALUES(missions_done),
        quizzes_done = VALUES(quizzes_done),
        survey_score = VALUES(survey_score),
        total = VALUES(total),
        level = VALUES(level),
        avg_activity = VALUES(avg_activity),
        improvement_percent = VALUES(improvement_percent)
");

$save->bind_param(
    "ssssiiididd",
    $row['user_id'],
    $row['fullname'],
    $row['email'],
    $purok,
    $missions,
    $quizzes,
    $survey,
    $total,
    $level,
    $avgActivity,
    $improvementPercent
);

$save->execute();
$save->close();

// --- FACILITATORS ---
$facilitators = $conn->query("
SELECT 
  u.user_id as facil_id,
  CONCAT(u.first_name,' ',u.last_name) as fullname,
  u.email,
  (SELECT COUNT(*) FROM user_missions um WHERE um.facil_id=u.user_id AND um.status='done') as missions_done
FROM users u
INNER JOIN user_info ui ON ui.user_id = u.user_id
WHERE u.role='facilitator' AND ui.verification_status='verified'
")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Engagement Report | EcoTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
:root {
  --green: #28a745;
  --light-green: #e8f5ee;
  --bg: #f7f9f8;
  --text-dark: #1e1e1e;
  --text-light: #777;
  --border: #e4e8e7;
}
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; background: var(--bg); color: var(--text-dark); }

/* SIDEBAR */
.sidebar{width:230px;background:#fff;border-right:1px solid #e5f3e9;display:flex;flex-direction:column;padding-top:30px;position:fixed;height:100vh;box-shadow:2px 0 10px rgba(40,167,69,0.05);}
.sidebar h1{font-size:1.6em;font-weight:700;color:var(--green);padding-left:30px;margin-bottom:35px;}
.sidebar nav{display:flex;flex-direction:column;}
.sidebar nav a{padding:14px 30px;display:flex;align-items:center;text-decoration:none;color:#333;transition:all 0.2s;font-size:1em;border-left:3px solid transparent;}
.sidebar nav a i{margin-right:15px;font-size:1.2em;}
.sidebar nav a:hover,.sidebar nav a.active{background:#e5f3e9;color:var(--green);font-weight:600;border-left:3px solid var(--green);}
.logout-section { margin-top: auto;padding-bottom: 20px;border-top: 1px solid #e5f3e9; }
.logout-section a { padding: 14px 30px; display: flex; align-items: center; text-decoration: none; color: #dc3545; transition: all 0.2s; font-size: 1em; font-weight: 600; }
.logout-section a i { margin-right: 15px; font-size: 1.2em; }
.logout-section a:hover { background: #ffe5e5; color: #b02a37; }


    /* MAIN CONTENT */
    .main-content {
      margin-left: 230px;
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    /* HEADER */
    .header {
      background: #fff;
      padding: 20px 40px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid #e5f3e9;
      position: sticky;
      top: 0;
      z-index: 10;
    }
    .header .title {
      font-size: 1.5em;
      font-weight: 600;
      color: #222;
    }
    .header .actions {
      display: flex;
      align-items: center;
      gap: 25px;
    }
    .header .notification {
      position: relative;
      font-size: 1.3em;
      cursor: pointer;
    }
    .header .notification .dot {
      position: absolute;
      top: 2px;
      right: 2px;
      width: 8px;
      height: 8px;
      background: #dc3545;
      border: 2px solid #fff;
      border-radius: 50%;
    }
    .header .profile {
      display: flex;
      align-items: center;
      background: #e5f3e9;
      padding: 6px 14px;
      border-radius: 20px;
      gap: 10px;
    }
    .header .profile img {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #28a745;
    }

.main-content > .cards,
.main-content > .charts,
.main-content > .table-container {
  margin: 24px 32px 32px; /* same gap as admin management */
}
.table-container {
  background: #fff;
  padding: 20px;
  border-radius: 10px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
  max-height: 350px;
  overflow-y: auto;
  margin: 0 32px 32px;  /* <-- updated */
}
.cards, .charts {
  margin: 24px 32px 32px;  /* same as admin management */
}




/* CARDS */
.cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
  margin-top: 30px;   /* <-- Fix */
  margin-bottom: 30px;
}

.card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; }
.card .info h3 { font-size: 1.5em; margin-bottom: 5px; color: #333; }
.card .info p { font-size: 0.9em; color: #777; }
.card i { font-size: 2em; color: var(--green); opacity: 0.8; }

/* CHARTS */
.charts { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 40px; }
.chart-box { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
.chart-box h3 { font-size: 1.2em; color: #333; margin-bottom: 15px; }
@media (max-width: 900px) { .charts { grid-template-columns: 1fr; } }

/* TABLE */
.table-container { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
.table-container h3 { font-size: 1.2em; color: #333; margin-bottom: 15px; }
.table-container {
  max-height: 350px;      /* You can adjust */
  overflow-y: auto;       /* Enables scroll */
  margin-bottom: 30px;
}
.table-container {
  background: #fff;
  padding: 20px;
  border-radius: 10px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
  max-height: 350px;     /* scroll limit */
  overflow-y: auto;      /* scroll enabled */
}

table { width: 100%; border-collapse: collapse; }
thead { background: #e5f3e9; }
th, td { padding: 12px 15px; text-align: left; font-size: 0.95em; }
th { color: var(--green); font-weight: 600; }
tbody tr:nth-child(even) { background: #f8faf9; }
.progress-bar { background: #e5f3e9; border-radius: 8px; overflow: hidden; height: 10px; width: 100px; }
.progress-fill { background: var(--green); height: 100%; }
</style>
</head>
<body>
<aside class="sidebar">
  <h1>EcoTrack</h1>
  <nav>
    <a href="admin_dash.php"><i class="fas fa-gauge"></i> Dashboard</a>
    <a href="user_management.php"><i class="fas fa-users"></i> User Management</a>
    <a href="admin_management.php"><i class="fas fa-user-shield"></i> Admin Management</a>
    <a href="engagement.php" class="active"><i class="fas fa-chart-line"></i> Engagement Report</a>
    <a href="waste_report.php"><i class="fas fa-recycle"></i> Waste Report</a>
    <a href="project_creation.php"><i class="fas fa-leaf"></i> Project Creation</a>
    <a href="reward_report.php"><i class="fas fa-gift"></i> Rewards</a>
    <a href="admin_notif.php"><i class="fas fa-bell"></i> Notifications</a>
    <a href="toRep.php"><i class="fas fa-comments"></i> Chat</a>
    <a href="donations.php"><i class="fas fa-hand-holding-heart"></i> Donations</a>
  </nav>
  <div class="logout-section">
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>

<div class="main-content">
  <div class="header">
    <div class="title">Engagement Report</div>
    <div class="actions">
      <div class="notification"><i class="fas fa-bell"></i><span class="dot"></span></div>
      <div class="profile"><img src="https://randomuser.me/api/portraits/men/30.jpg" alt=""><span><?= htmlspecialchars($admin_name) ?></span></div>
    </div>
  </div>

  <!-- CARDS -->
  <div class="cards">
    <div class="card"><div class="info"><h3><?= $totalUsers ?></h3><p>Total Users</p></div><i class="fas fa-users"></i></div>
    <div class="card"><div class="info"><h3><?= $totalFacilitators ?></h3><p>Total Facilitators</p></div><i class="fas fa-chalkboard-teacher"></i></div>
    <div class="card"><div class="info"><h3><?= $activeUsers ?></h3><p>Active Users</p></div><i class="fas fa-user-check"></i></div>
    <div class="card"><div class="info"><h3><?= $totalScans ?></h3><p>Total Scans</p></div><i class="fas fa-qrcode"></i></div>
    <div class="card"><div class="info"><h3><?= $totalProjects ?></h3><p>Projects</p></div><i class="fas fa-leaf"></i></div>
  </div>

  <!-- CHARTS -->
  <div class="charts">
    <div class="chart-box"><h3>Daily Engagement</h3><canvas id="dailyEngagementChart"></canvas></div>
    <div class="chart-box"><h3>Top Puroks</h3><canvas id="topPurokChart"></canvas></div>
  </div>

  <!-- USER TABLE -->
  <div class="table-container">
  <h3>User Engagement Report</h3>
  <table>
   <thead>
<tr>
  <th>Name</th>
  <th>Email</th>
  <th>Purok</th>
  <th>Missions</th>
  <th>Quizzes</th>
  <th>Survey</th>
  <th>Total</th>
  <th>Level</th>
  <th>Avg Activity</th>
  <th>% Improvement</th>
</tr>
</thead>
<tbody>
<?php foreach($users as $u): ?>
<tr>
  <td><?= htmlspecialchars($u['fullname']) ?></td>
  <td><?= htmlspecialchars($u['email']) ?></td>
  <td><?= htmlspecialchars($u['purok']) ?></td>
  <td><?= $u['missions_done'] ?></td>
  <td><?= $u['quizzes_done'] ?></td>
  <td><?= $u['survey_score'] ?></td>
  <td><?= $u['total'] ?></td>
  <td><?= $u['level'] ?></td>
  <td><?= $u['avg_activity'] ?></td>
  <td><?= $u['improvement_percent'] ?>%</td>
</tr>
<?php endforeach; ?>
</tbody>
  </table>
  </div>

  <!-- FACILITATOR TABLE -->
  <div class="table-container">
  <h3>Facilitator Engagement Report</h3>
  <table>
    <thead>
      <tr><th>Name</th><th>Email</th><th>Scanned</th></tr>
    </thead>
    <tbody>
      <?php foreach($facilitators as $f): ?>
      <tr>
        <td><?= htmlspecialchars($f['fullname']) ?></td>
        <td><?= htmlspecialchars($f['email']) ?></td>
        <td><?= $f['missions_done'] ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>

<script>
const dailyCounts = <?= json_encode($engagementData) ?>;
const purokLabels = <?= json_encode($purokLabels) ?>;
const purokData = <?= json_encode($purokData) ?>;

// Daily Engagement Chart
new Chart(document.getElementById('dailyEngagementChart'), {
  type: 'line',
  data: { 
    labels:['Mon','Tue','Wed','Thu','Fri','Sat','Sun'], 
    datasets:[{
      label:'Activities', 
      data: dailyCounts, 
      borderColor:'#28a745', 
      backgroundColor:'rgba(40,167,69,0.1)', 
      fill:true, 
      tension:0.4
    }] 
  },
  options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
});

// Top Puroks Chart
new Chart(document.getElementById('topPurokChart'), {
  type:'bar',
  data:{ labels:purokLabels, datasets:[{ label:'Users', data:purokData, backgroundColor:'#28a745'}] },
  options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
});
</script>
</body>
</html>
