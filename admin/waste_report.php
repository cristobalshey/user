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


// Fetch Purok Waste Breakdown (grouped by Purok)
$purokData = [];
$query = "
SELECT 
    CONCAT('Purok ', CAST(REGEXP_SUBSTR(ui.street, '[0-9]+') AS UNSIGNED)) AS purok,
    m.waste_type,
    SUM(m.weight) AS total_weight
FROM user_info ui
JOIN user_missions um ON ui.user_id = um.user_id
JOIN missions m ON um.mission_id = m.mission_id
WHERE um.status='done'
GROUP BY purok, m.waste_type
ORDER BY CAST(REGEXP_SUBSTR(ui.street, '[0-9]+') AS UNSIGNED)
";
$result = $conn->query($query);

while($row = $result->fetch_assoc()) {
    $purok = $row['purok'];
    if(!isset($purokData[$purok])) {
        $purokData[$purok] = ['total' => 0, 'types' => []];
    }
    $purokData[$purok]['total'] += $row['total_weight'];
    $purokData[$purok]['types'][$row['waste_type']] = $row['total_weight'];
}


// Prepare Top Puroks Chart (by total waste)
$topPuroks = [];
foreach($purokData as $p => $data){
    $topPuroks[$p] = $data['total'];
}
arsort($topPuroks); // descending
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Waste Report | EcoTrack</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* ==== KEEP YOUR EXISTING STYLES ==== */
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
    .sidebar { width: 230px; background: #fff; border-right:1px solid #e5f3e9; display:flex; flex-direction:column; padding-top:30px; position:fixed; height:100vh; box-shadow: 2px 0 10px rgba(40,167,69,0.05);}
    .sidebar h1 { font-size:1.6em; font-weight:700; color:#28a745; padding-left:30px; margin-bottom:35px; }
    .sidebar nav { display:flex; flex-direction:column; }
    .sidebar nav a { padding:14px 30px; display:flex; align-items:center; text-decoration:none; color:#333; transition:all 0.2s; font-size:1em; border-left:3px solid transparent; }
    .sidebar nav a i { margin-right:15px; font-size:1.2em; }
    .sidebar nav a:hover, .sidebar nav a.active { background:#e5f3e9; color:#28a745; font-weight:600; border-left:3px solid #28a745; }
    .logout-section { margin-top:auto; padding-bottom:20px; border-top:1px solid #e5f3e9; }
    .logout-section a { padding:14px 30px; display:flex; align-items:center; text-decoration:none; color:#dc3545; transition:all 0.2s; font-size:1em; font-weight:600; }
    .logout-section a i { margin-right:15px; font-size:1.2em; }
    .logout-section a:hover { background:#ffe5e5; color:#b02a37; }
    .main-content { margin-left:230px; flex:1; display:flex; flex-direction:column; min-height:100vh; }
    .header { background:#fff; padding:20px 40px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e5f3e9; position:sticky; top:0; z-index:10; }
    .header .title { font-size:1.5em; font-weight:600; color:#222; }
    .header .actions { display:flex; align-items:center; gap:25px; }
    .header .notification { position:relative; font-size:1.3em; cursor:pointer; }
    .header .notification .dot { position:absolute; top:2px; right:2px; width:8px; height:8px; background:#dc3545; border:2px solid #fff; border-radius:50%; }
    .header .profile { display:flex; align-items:center; background:#e5f3e9; padding:6px 14px; border-radius:20px; gap:10px; }
    .header .profile img { width:34px; height:34px; border-radius:50%; object-fit:cover; border:2px solid #28a745; }
    .main-content > .cards, .main-content > .charts, .main-content > .table-container { margin:24px 32px 32px; }
    .table-container { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); max-height:350px; overflow-y:auto; }
    .cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:20px; margin-bottom:30px; }
    .card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); display:flex; align-items:center; justify-content:space-between; }
    .card .info h3 { font-size:1.5em; margin-bottom:5px; color:#333; }
    .card .info p { font-size:0.9em; color:#777; }
    .card i { font-size:2em; color:#28a745; opacity:0.8; }
    .charts { display:grid; grid-template-columns:1fr 1fr; gap:25px; margin-bottom:40px; }
    .chart-box { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
    .chart-box h3 { font-size:1.2em; color:#333; margin-bottom:15px; }
    @media(max-width:900px){ .charts { grid-template-columns:1fr; } }
    .table-container h3 { font-size:1.2em; color:#333; margin-bottom:15px; }
    table { width:100%; border-collapse:collapse; }
    thead { background:#e5f3e9; }
    th,td { padding:12px 15px; text-align:left; font-size:0.95em; }
    th { color:#28a745; font-weight:600; }
    tbody tr:nth-child(even){ background:#f8faf9; }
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
    <a href="waste_report.php" class="active"><i class="fas fa-recycle"></i> <span>Waste Report</span></a>
    <a href="project_creation.php"><i class="fas fa-leaf"></i> <span>Project Creation</span></a>
    <a href="reward_report.php"><i class="fas fa-gift"></i> Rewards</a>
     <a href="admin_notif.php"><i class="fas fa-bell"></i> <span>Notifications</span></a>
     <a href="toRep.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
    <a href="donations.php"><i class="fas fa-hand-holding-heart"></i> <span>Donations</span></a>
  </nav>
  <div class="logout-section">
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
  </div>
</aside>

<div class="main-content">
  <div class="header">
    <div class="title">Waste Report</div>
    <div class="actions">
      <div class="notification"><i class="fas fa-bell"></i><span class="dot"></span></div>
      <div class="profile">
        <img src="https://randomuser.me/api/portraits/men/30.jpg" alt="">
        <span><?php echo htmlspecialchars($admin_name); ?></span>
      </div>
    </div>
  </div>

  <!-- CARDS -->
  <div class="cards">
    <div class="card">
      <div class="info">
        <h3><?php echo array_sum(array_column($purokData,'total')); ?> kg</h3>
        <p>Total Waste Collected</p>
      </div>
      <i class="fas fa-trash"></i>
    </div>
  </div>

  <!-- CHARTS -->
  <div class="charts">
    <div class="chart-box">
      <h3>Monthly Waste Collected</h3>
      <canvas id="wasteChart"></canvas>
    </div>
    <div class="chart-box">
      <h3>Top Puroks</h3>
      <canvas id="topPurokChart"></canvas>
    </div>
  </div>

  <!-- WASTE TABLE -->
<div class="table-container">
  <h3>Purok Waste Breakdown</h3>
  <table>
    <thead>
      <tr>
        <th>Purok</th>
        <th>Total (kg)</th>
        <th>Waste Types</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($purokData as $purok => $data): ?>
        <tr>
          <td><?php echo htmlspecialchars($purok); ?></td>
          <td><?php echo $data['total']; ?></td>
          <td>
            <ul style="padding-left:15px; margin:0;">
              <?php foreach($data['types'] as $type => $weight): ?>
                <li><?php echo htmlspecialchars($type); ?>: <?php echo $weight; ?> kg</li>
              <?php endforeach; ?>
            </ul>
            <canvas id="pie-<?php echo htmlspecialchars($purok); ?>" width="150" height="150"></canvas>
            <script>
              const ctx<?php echo preg_replace('/\s+/','',$purok); ?> = document.getElementById('pie-<?php echo htmlspecialchars($purok); ?>').getContext('2d');
              new Chart(ctx<?php echo preg_replace('/\s+/','',$purok); ?>, {
                  type: 'pie',
                  data: {
                      labels: <?php echo json_encode(array_keys($data['types'])); ?>,
                      datasets: [{
                          data: <?php echo json_encode(array_values($data['types'])); ?>,
                          backgroundColor: ['#28a745','#ffc107','#dc3545','#17a2b8','#6f42c1','#fd7e14','#20c997','#6610f2']
                      }]
                  },
                  options: { responsive:false, plugins:{ legend:{ position:'bottom' } } }
              });
            </script>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
</div>
<script>
  // Monthly Waste Collection Chart
  new Chart(document.getElementById('wasteChart'), {
      type: 'line',
      data: {
          labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
          datasets: [{
              label:'Total Waste (kg)',
              data:[300,350,400,280,500,420,600,550,580,620,700,750],
              borderColor:'#28a745',
              backgroundColor:'rgba(40,167,69,0.1)',
              fill:true,
              tension:0.4
          }]
      },
      options:{responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
  });

  // Top Puroks Chart
  new Chart(document.getElementById('topPurokChart'), {
      type:'bar',
      data:{
          labels: <?php echo json_encode(array_keys($topPuroks)); ?>,
          datasets:[{
              label:'Waste (kg)',
              data: <?php echo json_encode(array_values($topPuroks)); ?>,
              backgroundColor:'#28a745'
          }]
      },
      options:{responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
  });

  // Highlight sidebar active link
  document.addEventListener("DOMContentLoaded", function() {
    const links = document.querySelectorAll(".sidebar nav a");
    const currentPage = window.location.pathname.split("/").pop();
    links.forEach(link => link.classList.toggle("active", link.getAttribute("href") === currentPage));
  });
</script>

</body>
</html>
