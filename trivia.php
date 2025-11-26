<?php
session_start();
include('connect.php');

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ---------------------------------------------------------
   GET USER FIRSTNAME & PROFILE PICTURE
--------------------------------------------------------- */
$userInfoQuery = $conn->prepare("
    SELECT u.first_name, ui.profile 
    FROM users u
    LEFT JOIN user_info ui ON u.user_id = ui.user_id
    WHERE u.user_id = ?
");
$userInfoQuery->bind_param("s", $user_id);
$userInfoQuery->execute();
$userInfo = $userInfoQuery->get_result()->fetch_assoc();

$firstname = $userInfo['first_name'] ?? "User";
$profilePic = $userInfo['profile'] ?? "default-profile.png"; // fallback

/* ---------------------------------------------------------
   GET USER ENGAGEMENT (TOTAL MISSIONS & QUIZZES)
--------------------------------------------------------- */
$eng = $conn->prepare("
    SELECT missions_done, quizzes_done 
    FROM engagement_report 
    WHERE user_id = ?
");
$eng->bind_param("s", $user_id);
$eng->execute();
$engData = $eng->get_result()->fetch_assoc();

$total_missions = $engData['missions_done'] ?? 0;
$total_quizzes  = $engData['quizzes_done'] ?? 0;

/* ---------------------------------------------------------
   INSERT OR UPDATE DAILY ENGAGEMENT SNAPSHOT
--------------------------------------------------------- */
$today_total_engagement = $total_missions + $total_quizzes;
$today_date = date('Y-m-d');

$insertHistory = $conn->prepare("
    INSERT INTO user_engagement_history (user_id, date, total_engagement)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE total_engagement = VALUES(total_engagement)
");
$insertHistory->bind_param("ssi", $user_id, $today_date, $today_total_engagement);
$insertHistory->execute();
$insertHistory->close();

/* ---------------------------------------------------------
   GET USER POINTS
--------------------------------------------------------- */
$points = $conn->prepare("
    SELECT total_points 
    FROM user_points 
    WHERE user_id = ?
");
$points->bind_param("s", $user_id);
$points->execute();
$pointsData = $points->get_result()->fetch_assoc();

$total_points = $pointsData['total_points'] ?? 0;

/* ---------------------------------------------------------
   LINE CHART DATA — USER ENGAGEMENT (LAST 7 DAYS, CUMULATIVE, ZERO-FILL)
--------------------------------------------------------- */
$line_labels = [];
$line_values = [];
$cumulative = 0;

// Build last 7 dates array (YYYY-MM-DD)
$last7Dates = [];
for ($i = 6; $i >= 0; $i--) {
    $last7Dates[] = date('Y-m-d', strtotime("-$i days"));
}

// Fetch all historical engagement for the last 7 days
$lineQuery = $conn->prepare("
    SELECT date AS day, total_engagement
    FROM user_engagement_history
    WHERE user_id = ? AND date >= ?
");
$startDate = $last7Dates[0];
$lineQuery->bind_param("ss", $user_id, $startDate);
$lineQuery->execute();
$lineRes = $lineQuery->get_result();

// Map date => total_engagement
$engMap = [];
while ($row = $lineRes->fetch_assoc()) {
    $engMap[$row['day']] = intval($row['total_engagement']);
}

// Build chart data, filling missing days with 0
foreach ($last7Dates as $day) {
    $line_labels[] = $day;
    $dailyEng = $engMap[$day] ?? 0; // 0 if no entry
    $cumulative += $dailyEng;
    $line_values[] = $cumulative;
}



/* ---------------------------------------------------------
   DONUT CHART DATA — WASTE SUBMITTED
--------------------------------------------------------- */
$donutQuery = $conn->prepare("
    SELECT um.mission_id, m.waste_type AS category, m.weight
    FROM user_missions AS um
    INNER JOIN missions AS m ON um.mission_id = m.mission_id
    WHERE um.user_id = ? AND um.status = 'done'
");
$donutQuery->bind_param("s", $user_id);
$donutQuery->execute();
$donutRes = $donutQuery->get_result();

$wasteTotals = [];

while ($row = $donutRes->fetch_assoc()) {
    $cat = $row['category'];
    $weight = floatval($row['weight']);
    if (!isset($wasteTotals[$cat])) $wasteTotals[$cat] = 0;
    $wasteTotals[$cat] += $weight;
}

$donut_labels = array_keys($wasteTotals);
$donut_values = array_values($wasteTotals);
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EcoTrack — Home</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<style>
:root {
    /* MAIN GRADIENT COLORS */
    --eco-grad-1: #B8F1A0;  /* soft mint green */
    --eco-grad-2: #76D36B;  /* fresh eco green */
    --eco-grad-3: #54B948;  /* strong eco green */
    --eco-grad-4: #D9F99D;  /* pale yellow-green */

    /* PRIMARY COLOR (from gradient center) */
    --eco-green: #54B948;

    /* LIGHT variants */
    --eco-green-light: rgba(84, 185, 72, 0.20);
    --eco-green-light-2: rgba(84, 185, 72, 0.35);

    /* MEDIUM variant */
    --eco-green-medium: rgba(84, 185, 72, 0.55);

    /* STRONG (buttons, borders) */
    --eco-green-strong: rgba(84, 185, 72, 0.75);

    /* DARK variants (auto-generated) */
    --eco-green-dark: #3F8F36;     /* darkened 15% */
    --eco-green-darker: #2C6627;   /* darkened 30% */
    --eco-green-deep: #1A3F19;     /* darkened 45% */

    /* GRADIENT (use anywhere as background) */
    --eco-gradient: linear-gradient(135deg, #B8F1A0, #76D36B, #54B948, #D9F99D);

    /* Generic colors */
    --white: #ffffff;
    --text-dark: #1a1a1a;
    --gray: #777777;
}



body {
    background: #f9f9f9;
    font-family: "Poppins", sans-serif;
    margin: 0;
    padding: 20px;
    color: var(--text-dark);
}
.container {
  width: 100%;
  max-width: 500px;
  height: 100vh;  /* full viewport height */
  display: flex;
  flex-direction: column;
  margin: 0 auto;
  padding-bottom: 4vw;
}

/* Content area grows to fill available space */
.content {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: flex-start; /* keep items at top */
}

/* Scroll box fills content and has min-height */
.scroll-box {
  width: 94%;
  flex: 1;
  min-height: 200px;  /* ensures visible area even if few items */
  overflow-y: auto;
  padding-right: 10px;
  display: flex;
  flex-direction: column;
  gap: 3vw;  /* spacing between cards */
}

/* ------------ HEADER ------------- */
.header {
     background: var(  --eco-gradient);
    padding: 18px 20px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
}

.header img {
    width: 40px;
    height: 40px;
}

.header h2 {
    margin: 0;
    font-size: 20px;
}

/* ------------ STAT CARDS ------------- */
.stats-container {
    margin-top: 20px;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.stat-card {
      background: var(  --eco-gradient);
    padding: 15px;
    border-radius: 15px;
    text-align: center;
}

.stat-card h3 {
    margin: 0;
    font-size: 14px;
}

.stat-card .value {
    font-size: 22px;
    font-weight: bold;
}

.redeem-btn {
    background: var(--eco-gradient);
    padding: 15px;
    border-radius: 15px;
    font-size: 20px;
    color: var(--gra);
    text-decoration: none;
    font-weight: bold;

    /* Center horizontally & vertically */
    display: flex;
    align-items: center;    /* vertical center */
    justify-content: center; /* horizontal center */

    box-sizing: border-box;
}

.user-btn {
      background: var(--eco-green-dark);
    border: none;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    transition: 0.2s ease;
    box-shadow: 0 3px 8px rgba(0,0,0,0.2);
}

.user-btn i {
    color: white;
    font-size: 20px;
}

.user-btn:hover {
    transform: scale(1.05);
    background: var(--eco-green-dark);
}


/* ------------ CHART SECTION ------------ */
.section-title {
    margin-top: 30px;
    font-weight: 700;
    font-size: 18px;
}
.chart-box {
    background: var( --white:);
}
.chart-box canvas {
    width: 100% !important;
    height: auto !important;
    padding: 15px 0;
}

/* ------------ WASTE SUBMITTED ------------ */
.waste-list {
    margin: 10px 0;
    padding-left: 20px;
}

.bottom-icon {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    width: 65px;
    height: 65px;
    background: var( --eco-green-dark);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    text-decoration: none; /* REMOVE UNDERLINE */
}

.bottom-icon i {
    font-size: 35px;
    color: white;
    text-decoration: none; /* extra safety */
}

</style>
</head>
<body>
<!-- HEADER -->
<div class="header">
    <button class="user-btn" onclick="window.location.href='profileDash.php'">
        <img src="<?= htmlspecialchars($profilePic) ?>" alt="Profile" style="width:100%; height:100%; border-radius:50%;">
    </button>
    <h2>Welcome, <?= htmlspecialchars($firstname) ?></h2>
</div>



<!-- STATS -->
<div class="stats-container">
    <div class="stat-card">
        <h3>Total Missions</h3>
        <div class="value"><?= $total_missions ?></div>
    </div>

    <div class="stat-card">
        <h3>Total Quizzes</h3>
        <div class="value"><?= $total_quizzes ?></div>
    </div>

    <div class="stat-card">
        <h3>Total Points</h3>
        <div class="value"><?= $total_points ?></div>
    </div>

    <a href="reward_history.php" class="redeem-btn">Redeem →</a>
</div>

<!-- ENGAGEMENT -->
<div class="section-title">Engagement</div>
<div class="chart-box">
    <canvas id="lineChart"></canvas>
</div>

<!-- WASTE SUBMITTED -->
<div class="chart-box">
    <div class="section-title">Waste Submitted</div>


    <canvas id="donutChart"></canvas>
</div>

<!-- BOTTOM BUTTON -->
<a href="home_game.php" class="bottom-icon">
  <i class="fa-solid fa-gamepad"></i>
</a>

<script>
/* ------------ LINE CHART (Dynamic) ------------ */
const lineChart = new Chart(document.getElementById("lineChart"), {
    type: "line",
    data: {
        labels: <?= json_encode($line_labels) ?>,
        datasets: [{
            label: "Engagement",
            data: <?= json_encode($line_values) ?>,
            borderColor: getComputedStyle(document.documentElement).getPropertyValue('--eco-green').trim(),
            backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--eco-green-light-2').trim(),
            borderWidth: 3,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } }
    }
});

/* ------------ DONUT CHART (Dynamic) ------------ */
const donutChart = new Chart(document.getElementById("donutChart"), {
    type: "doughnut",
    data: {
        labels: <?= json_encode($donut_labels) ?>,
        datasets: [{
            data: <?= json_encode($donut_values) ?>,
            backgroundColor: [
                getComputedStyle(document.documentElement).getPropertyValue('--eco-green-strong').trim(),
                getComputedStyle(document.documentElement).getPropertyValue('--eco-green-medium').trim(),
                getComputedStyle(document.documentElement).getPropertyValue('--eco-green-light-2').trim()
            ],
            borderWidth: 0
        }]
    },
    options: {
        cutout: "60%",
        plugins: { legend: { position: "top" } }
    }
});
</script>

</body>
</html>
