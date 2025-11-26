<?php
session_start();
include('connect.php');

if(!isset($_SESSION['admin_id'])){
    header("Location: index.html");
    exit();
}

// Get admin name for header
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

// Fetch rewards directly
$reward_sql = "
SELECT r.*, m.title AS mission_title
FROM rewards r
LEFT JOIN missions m ON r.mission_id = m.mission_id
ORDER BY r.reward_id DESC
";
$reward_result = $conn->query($reward_sql);

// Fetch reward redemptions
$redemption_sql = "
SELECT rr.redemption_id, u.first_name, u.last_name, r.name AS reward_name,
       rr.money, rr.gcash_name, rr.gcash_number, rr.status, rr.redeemed_at,
       rr.approved_by, rr.proof_file
FROM reward_redemptions rr
JOIN users u ON rr.user_id = u.user_id
JOIN rewards r ON rr.reward_id = r.reward_id
ORDER BY rr.redeemed_at DESC
";
$redemption_result = $conn->query($redemption_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rewards Management | EcoTrack</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- jsPDF and AutoTable -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    :root {
      --green: #28a745;
      --light-green: #e8f5ee;
      --red: #dc3545;
      --bg: #f7f9f8;
      --text-dark: #1e1e1e;
      --border: #e4e8e7;
      --fab-size:64px;
      --fab-mini:44px;
    }

    * { box-sizing: border-box; font-family:'Segoe UI', Arial, sans-serif; }
    body { margin:0; background:var(--bg); color:var(--text-dark); }

    /* SIDEBAR */
    .sidebar {
      width: 230px; background:#fff; border-right:1px solid #e5f3e9;
      display:flex; flex-direction:column; padding-top:30px;
      position:fixed; height:100vh; box-shadow:2px 0 10px rgba(40,167,69,0.05);
    }
    .sidebar h1 { font-size:1.6em; font-weight:700; color:var(--green); padding-left:30px; margin-bottom:35px; }
    .sidebar nav a { padding:14px 30px; display:flex; align-items:center; text-decoration:none; color:#333; transition:all 0.2s; font-size:1em; border-left:3px solid transparent; }
    .sidebar nav a i { margin-right:15px; font-size:1.2em; }
    .sidebar nav a:hover, .sidebar nav a.active { background:var(--light-green); color:var(--green); font-weight:600; border-left:3px solid var(--green); }
 /* LOGOUT SECTION AT BOTTOM */
    .logout-section {
      margin-top: auto;
      padding-bottom: 20px;
      border-top: 1px solid #e5f3e9;
    }
    .logout-section a {
      padding: 14px 30px;
      display: flex;
      align-items: center;
      text-decoration: none;
      color: #dc3545;
      transition: all 0.2s;
      font-size: 1em;
      font-weight: 600;
    }
    .logout-section a i {
      margin-right: 15px;
      font-size: 1.2em;
    }
    .logout-section a:hover {
      background: #ffe5e5;
      color: #b02a37;
    }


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
/* Action button in Reward Redemptions table */
.table-container tbody tr td button {
    background: var(--green);     /* main button color */
    color: #fff;                  /* text color */
    padding: 6px 12px;            /* spacing inside button */
    border: none;                 /* remove default border */
    border-radius: 6px;           /* rounded corners */
    cursor: pointer;              /* pointer on hover */
    font-weight: 600;             /* bold text */
    transition: background 0.3s, transform 0.2s;
}

.table-container tbody tr td button:hover {
    background: #218838;          /* darker green on hover */
    transform: scale(1.05);       /* slight zoom effect */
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
    .cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:20px; margin-bottom:30px; }
    .card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); display:flex; align-items:center; justify-content:space-between; }
    .card .info h3 { font-size:1.5em; margin-bottom:5px; color:#333; }
    .card i { font-size:2em; color:var(--green); opacity:0.8; }

    /* CHARTS */
    .charts { display:grid; grid-template-columns:1fr 1fr; gap:25px; margin-bottom:40px; }
    .chart-box { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
    .chart-box h3 { font-size:1.2em; margin-bottom:15px; }

    /* TABLE */
    .table-container { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
    table { width:100%; border-collapse:collapse; }
    thead { background:var(--light-green); }
    th, td { padding:12px 15px; text-align:left; font-size:0.95em; }
    th { color:var(--green); font-weight:600; }
    tbody tr:nth-child(even) { background:#f8faf9; }
.export-buttons {
  display: flex;          /* place buttons side by side */
  gap: 10px;              /* space between buttons */
  margin-bottom: 15px;
  margin-left: 30px;
  padding-left: 5px; /* Add extra space */
}

.export-btn {
  background: var(--green);
  color: #fff;
  border: none;
  padding: 8px 12px;      /* size around text */
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  display: inline-flex;    /* only as wide as content */
  align-items: center;
  white-space: nowrap;     /* prevent wrapping */
  transition: 0.3s;
}

.export-btn-secondary {
  background: #6c757d;
}



    /* FAB */
    .fab-wrap { position:fixed; right:26px; bottom:26px; z-index:1300; }
    .fab { width:var(--fab-size); height:var(--fab-size); border-radius:999px; background:var(--green); display:flex; align-items:center; justify-content:center; color:#fff; font-size:28px; box-shadow:0 8px 20px rgba(40,167,69,0.25); cursor:pointer; border:none; transition:transform .18s ease; }
    .fab.rotate { transform:rotate(45deg); }
    .fab-actions { position:absolute; right:0; bottom:0; width:var(--fab-size); height:var(--fab-size); pointer-events:none; }
    .fab-action { position:absolute; right:calc((var(--fab-size)-var(--fab-mini))/2); bottom:calc((var(--fab-size)-var(--fab-mini))/2); width:var(--fab-mini); height:var(--fab-mini); border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; border:none; cursor:pointer; box-shadow:0 6px 18px rgba(0,0,0,0.12); pointer-events:auto; transform:translate(0,0) scale(.01); opacity:0; transition:transform .35s cubic-bezier(.2,.9,.3,1),opacity .18s; }
    .fab-action.reward { background:var(--green); }
    .fab-wrap.open .fab-action.reward { transform:translate(-70px,-10px) scale(1); opacity:1; }
    /* MODAL */
.modal-overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.45);
  display: none;
  justify-content: center;
  align-items: center;
  z-index: 2000;
  backdrop-filter: blur(2px);
}

.modal-box {
  background: #fff;
  padding: 25px;
  width: 380px;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.15);
  animation: popIn .25s ease;
}

.modal-box h2 {
  margin-bottom: 15px;
  color: var(--green);
}

.modal-box label {
  font-weight: 600;
  margin-top: 10px;
  display: block;
}

.modal-box input, 
.modal-box textarea,
.modal-box select {
  width: 100%;
  padding: 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  margin-top: 5px;
  font-size: 0.95em;
}

textarea {
  height: 70px;
  resize: none;
}

.modal-actions {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.cancel-btn {
  background: #bbb;
  padding: 8px 14px;
  border: none;
  color: #fff;
  border-radius: 6px;
  cursor: pointer;
}

.save-btn {
  background: var(--green);
  padding: 8px 14px;
  border: none;
  color: #fff;
  border-radius: 6px;
  cursor: pointer;
}

@keyframes popIn {
  from { transform: scale(.8); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

  </style>
</head>
<body>

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <h1>EcoTrack</h1>
      <nav>
      <a href="admin_dash.php"><i class="fas fa-gauge"></i> <span>Dashboard</span></a>
      <a href="user_management.php" ><i class="fas fa-users"></i> <span>User Management</span></a>
      <a href="admin_management.php"><i class="fas fa-user-shield"></i> <span>Admin Management</span></a>
      <a href="engagement.php"><i class="fas fa-chart-line"></i> <span>Engagement Report</span></a>
      <a href="waste_report.php"><i class="fas fa-recycle"></i> <span>Waste Report</span></a>
      <a href="project_creation.php"><i class="fas fa-leaf"></i> <span>Project Creation</span></a>
      <a href="reward_report.php" class="active"><i class="fas fa-gift"></i> Rewards</a>
       <a href="admin_notif.php"><i class="fas fa-bell"></i> <span>Notifications</span></a>
      <a href="toRep.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
      <a href="donations.php"><i class="fas fa-hand-holding-heart"></i> <span>Donations</span></a>
    </nav>
    <div class="logout-section">
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>


<!-- MAIN CONTENT -->
  <div class="main-content">
    <div class="header">
      <div class="title">Reward Management</div>
      <div class="actions">
        <div class="notification">
          <i class="fas fa-bell"></i>
          <span class="dot"></span>
        </div>
        <div class="profile">
          <img src="https://randomuser.me/api/portraits/men/30.jpg" alt="">
          <span><?php echo htmlspecialchars($admin_name); ?></span>
        </div>
      </div>
    </div>


    <!-- CARDS -->
    <div class="cards">
      <div class="card"><div class="info"><h3></h3><p>Total Rewards</p></div><i class="fas fa-gift"></i></div>
      <div class="card"><div class="info"><h3></h3><p>Active</p></div><i class="fas fa-star"></i></div>
      <div class="card"><div class="info"><h3></h3><p>Redeemed</p></div><i class="fas fa-check-circle"></i></div>
      <div class="card"><div class="info"><h3></h3><p>Upcoming</p></div><i class="fas fa-clock"></i></div>
    </div>

    <!-- CHARTS -->
    <div class="charts">
      <div class="chart-box">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h3>Reward Redemptions Over Time</h3>
          <select id="historyFilter" style="padding:6px 10px;border:1px solid #ccc;border-radius:6px;">
            <option value="7d">7 Days</option>
            <option value="1m">1 Month</option>
            <option value="6m">6 Months</option>
            <option value="1y">1 Year</option>
          </select>
        </div>
        <canvas id="rewardChart"></canvas>
      </div>

      <div class="chart-box">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h3>Total Rewards Given</h3> 
          <select id="moneyFilter" style="padding:6px 10px;border:1px solid #ccc;border-radius:6px;">
            <option value="7d">1 week</option>
            <option value="1m">2 Month</option>
            <option value="6m">6 Months</option>
            <option value="1y">1 Year</option>
          </select>
        </div>
        <canvas id="moneyHistoryChart"></canvas>
      </div>
    </div>




    <!-- REWARDS LIST TABLE -->
  <div class="table-container">
    <h3>Rewards List</h3>
    <table>
      <thead>
        <tr>
          <th>Reward</th>
          <th>Description</th>
            <th>Mission</th> 
          <th>Points</th>
          <th>Money (₱)</th>
          <th>Goal (₱)</th>
          <th>Raised (₱)</th>
<th>Spend (₱)</th>
<th>Total Left (₱)</th>

          <th>Start Date</th>
          <th>End Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="rewardsTableBody"></tbody>
    </table>
  </div>

  <!-- REWARD REDEMPTIONS TABLE (NOW MATCHES STYLE) -->
  <div class="table-container">
    <h3>Reward Redemptions</h3>
    <table>
      <thead>
        <tr>
         <th>ID</th>
<th>User</th>
<th>Reward</th>
<th>Money (₱)</th>
<th>GCash Name</th>
<th>GCash Number</th>
<th>Status</th>
<th>Approved By</th>
<th>Proof</th>
<th>Action</th>

        </tr>
      </thead>
      <tbody>
        <?php if($redemption_result->num_rows > 0): ?>
  <?php while($row = $redemption_result->fetch_assoc()): ?>
    <tr>
      <td><?php echo $row['redemption_id']; ?></td>
      <td><?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></td>
      <td><?php echo htmlspecialchars($row['reward_name']); ?></td>
      <td>₱<?php echo number_format($row['money'],2); ?></td>
      <td><?php echo htmlspecialchars($row['gcash_name']); ?></td>
      <td><?php echo htmlspecialchars($row['gcash_number']); ?></td>
      <td><?php echo $row['status']; ?></td>
      <td><?php echo htmlspecialchars($row['approved_by']); ?></td>
      <td>
        <?php if($row['proof_file']): ?>
          <a href="uploads/proofs/<?php echo $row['proof_file']; ?>" target="_blank">View</a>
        <?php else: ?>-<?php endif; ?>
      </td>
      <td>
  <?php if($row['status']=='pending'): ?>
    <button data-id="<?php echo $row['redemption_id']; ?>" onclick="openApproveModal(<?php echo $row['redemption_id']; ?>)">Approve</button>
  <?php else: ?>✔<?php endif; ?>
</td>

    </tr>
  <?php endwhile; ?>
<?php else: ?>
  <tr><td colspan="10" style="text-align:center;">No redemptions yet.</td></tr>
<?php endif; ?>

      </tbody>
    </table>
  </div>

  </div> <!-- End of main-content -->
 
  <!-- FAB -->
  <div class="fab-wrap">
    <div class="fab-actions">
      <button class="fab-action reward" title="Add Reward"><i class="fas fa-gift"></i></button>
    </div>
    <button class="fab">+</button>
  </div>
<!-- CREATE REWARD MODAL -->
<div id="createRewardModal" class="modal-overlay">
  <div class="modal-box">
    <h2>Create Reward</h2>

    <label>Reward Name</label>
    <input type="text" id="rewardName">

    <label>Description</label>
    <textarea id="rewardDesc"></textarea>

    <label>Points</label>
    <input type="number" id="rewardPoints">

    <label>Money (₱)</label>
    <input type="number" id="rewardMoney">

    <label>Goal (₱)</label>
    <input type="number" id="rewardGoal" value="0">

    <label>Associated Mission</label>
    <select id="rewardMission">
      <option value="">-- Select Active Mission --</option>
      <?php
        $missions_sql = "
            SELECT mission_id, title
            FROM missions
            WHERE CURDATE() BETWEEN launch_date AND end_date
            ORDER BY title ASC
        ";
        $missions_result = $conn->query($missions_sql);
        if ($missions_result && $missions_result->num_rows > 0) {
            while ($m = $missions_result->fetch_assoc()) {
                echo '<option value="'. $m['mission_id'] .'">' . htmlspecialchars($m['title']) . '</option>';
            }
        } else {
            echo '<option value="">No active missions</option>';
        }
      ?>
    </select>

    <div class="modal-actions">
      <button class="cancel-btn" onclick="closeRewardModal()">Cancel</button>
      <button class="save-btn" onclick="saveReward()">Save Reward</button>
    </div>
  </div>
</div>

</div>
<!-- CONFIRM EXPORT MODAL -->
<div id="exportConfirmModal" class="modal-overlay">
  <div class="modal-box" style="max-width:350px;">
    <h2>Confirm Export</h2>
    <p style="margin-bottom:20px; font-size:0.95em;">
      Do you want to export this file?
    </p>

    <div class="modal-actions">
      <button class="cancel-btn" onclick="closeExportModal()">Cancel</button>
      <button class="save-btn" id="confirmExportBtn">Export</button>
    </div>
  </div>
</div>
<!-- DELETE CONFIRM MODAL -->
<div id="deleteConfirmModal" class="modal-overlay">
  <div class="modal-box" style="max-width:350px;">
    <h2>Confirm Delete</h2>
    <p style="margin-bottom:20px; font-size:0.95em;">
      Are you sure you want to delete this reward? This action cannot be undone.
    </p>

    <div class="modal-actions">
      <button class="cancel-btn" onclick="closeDeleteModal()">Cancel</button>
      <button class="save-btn" id="confirmDeleteBtn" style="background:var(--red)">Delete</button>
    </div>
  </div>
</div>

<div id="approveModal" class="modal-overlay">
  <div class="modal-box">
    <h2>Approve Redemption</h2>
    <label>Upload Proof</label>
    <input type="file" id="proofFile" accept="image/*">
    <div class="modal-actions">
      <button class="cancel-btn" onclick="closeApproveModal()">Cancel</button>
      <button class="save-btn" id="approveBtn">Approve</button>
    </div>
  </div>
</div>

  <script>
  
const modal = document.getElementById("createRewardModal");

// Open modal when clicking FAB action
document.querySelector(".fab-action.reward").addEventListener("click", () => {
  modal.style.display = "flex";
});

// Close modal
function closeRewardModal() {
  modal.style.display = "none";
}

// Save Reward
function saveReward() {
  const name = document.getElementById("rewardName").value.trim();
  const desc = document.getElementById("rewardDesc").value.trim();
  const points = Number(document.getElementById("rewardPoints").value);
  const money = Number(document.getElementById("rewardMoney").value);
  const goal = Number(document.getElementById("rewardGoal").value);
  const mission = document.getElementById("rewardMission").value || null; // null if no mission

  if (!name || !desc || isNaN(points) || isNaN(money) || isNaN(goal)) {
    alert("Please complete all fields correctly.");
    return;
  }

  const rewardData = {
    name,
    desc,
    points,
    money,
    goal,
    mission
  };

  fetch("./save_reward.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(rewardData)
  })
  .then(res => res.json())
  .then(res => {
    if(res.status === "success") {
      alert("Reward saved successfully!");
      closeRewardModal();
      loadRewards(); // refresh table
    } else {
      alert("Error saving reward: " + res.message);
    }
  })
  .catch(err => {
    console.error(err);
    alert("An error occurred while saving the reward.");
  });
}


// Table rendering
const rewardsTableBody = document.getElementById('rewardsTableBody');
function renderRewardsFromDB(rewardList) {
  rewardsTableBody.innerHTML = '';
  rewardList.forEach(r => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${r.name}</td>
      <td>${r.description}</td>
      <td>${r.mission_title || '-'}</td>
      <td>${r.points}</td>
      <td>₱${parseFloat(r.money).toFixed(2)}</td>
      <td>₱${parseFloat(r.goal).toFixed(2)}</td>
      <td>₱${parseFloat(r.raised || 0).toFixed(2)}</td>
      <td>₱${parseFloat(r.spend).toFixed(2)}</td>
      <td>₱${parseFloat(r.total_left).toFixed(2)}</td>
      <td>${r.start_date}</td>
      <td>${r.end_date}</td>
      <td>${r.status}</td>

    `;
    rewardsTableBody.appendChild(tr);
  });

  // Attach event listeners dynamically
  document.querySelectorAll('.approve-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      openApproveModal(this.dataset.id);
    });
  });
}

// Load rewards from DB
function loadRewards() {
  fetch("get_rewards.php")
    .then(res => res.json())
    .then(data => {
      if(data.status === "success") {
        renderRewardsFromDB(data.rewards);
      } else {
        console.error("Failed to load rewards:", data.message);
      }
    })
    .catch(err => console.error("Error fetching rewards:", err));
}
function updateRewardCards(counts) {
  document.querySelector('.cards .card:nth-child(1) .info h3').textContent = counts.total;
  document.querySelector('.cards .card:nth-child(2) .info h3').textContent = counts.active;
  document.querySelector('.cards .card:nth-child(3) .info h3').textContent = counts.redeemed;
  document.querySelector('.cards .card:nth-child(4) .info h3').textContent = counts.upcoming;
}


// Modify loadRewards function
function loadRewards() {
  fetch("get_rewards.php")
    .then(res => res.json())
    .then(data => {
      if(data.status === "success") {
        renderRewardsFromDB(data.rewards);
        updateRewardCards(data.counts); // update cards
      } else {
        console.error("Failed to load rewards:", data.message);
      }
    })
    .catch(err => console.error("Error fetching rewards:", err));
}

// Delete reward from DB
function deleteRewardDB(id) {
  fetch("delete_reward.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ reward_id: id })
  })
  .then(res => res.json())
  .then(res => {
    if(res.status === "success") {
      loadRewards(); // Refresh table after deletion
    } else {
      // Show error inside modal instead of alert
      alert("Failed to delete reward: " + res.message); 
    }
  })
  .catch(err => {
    console.error("Error deleting reward:", err);
    alert("An error occurred. Check console for details.");
  });
}

// Modal logic
let pendingDeleteId = null;

function openDeleteModal(rewardId) {
  pendingDeleteId = rewardId;
  document.getElementById("deleteConfirmModal").style.display = "flex";
}

function closeDeleteModal() {
  pendingDeleteId = null;
  document.getElementById("deleteConfirmModal").style.display = "none";
}

// Confirm delete button
document.getElementById("confirmDeleteBtn").addEventListener("click", () => {
  if (pendingDeleteId) {
    deleteRewardDB(pendingDeleteId);
    closeDeleteModal();
  }
});


// Initial load
loadRewards();

// Export functionality
let pendingExport = null;

function confirmExport(type) {
  pendingExport = type;
  document.getElementById("exportConfirmModal").style.display = "flex";
}

function closeExportModal() {
  pendingExport = null;
  document.getElementById("exportConfirmModal").style.display = "none";
}

document.getElementById("confirmExportBtn").addEventListener("click", () => {
  if (pendingExport === "csv") exportRewardsCSV();
  if (pendingExport === "pdf") exportRewardsPDF();
  closeExportModal();
});

// ✅ FAB Toggle
const fabWrap = document.querySelector('.fab-wrap');
const fabBtn = document.querySelector('.fab');
if (fabBtn) {
  fabBtn.addEventListener('click', () => {
    fabWrap.classList.toggle('open');
    fabBtn.classList.toggle('rotate');
  });
}
let currentRedemptionId = null;

// Open modal with redemption ID
function openApproveModal(id){
  currentRedemptionId = id;
  document.getElementById("proofFile").value = ""; // clear previous file
  document.getElementById("approveModal").style.display = "flex";
}

// Close modal
function closeApproveModal(){
  currentRedemptionId = null;
  document.getElementById("approveModal").style.display = "none";
}

// Submit approval
document.getElementById("approveBtn").addEventListener("click", function(){
  const proofInput = document.getElementById("proofFile");

  if(!currentRedemptionId){
    alert("Redemption ID missing!");
    return;
  }
  if(proofInput.files.length === 0){
    alert("Please upload proof before approving.");
    return;
  }

  const formData = new FormData();
  formData.append("redemption_id", currentRedemptionId);
  formData.append("proof_file", proofInput.files[0]);
  formData.append("approved_by", "<?php echo addslashes($admin_name); ?>");

  fetch("approve_redemption.php", {
    method: "POST",
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if(data.status === "success"){
      alert("Redemption approved!");
      closeApproveModal();

      // Update table row dynamically
      const row = document.querySelector(`button[data-id='${currentRedemptionId}']`).closest('tr');
      row.querySelector('td:nth-child(7)').textContent = 'done';
      row.querySelector('td:nth-child(8)').textContent = "<?php echo addslashes($admin_name); ?>";
      row.querySelector('td:nth-child(10)').innerHTML = "✔";

    } else {
      alert("Error: "+data.message);
    }
  })
  .catch(err => console.error(err));
});

</script>

</body>
</html>
