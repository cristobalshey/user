<?php
session_start();
include('connect.php');

if(!isset($_SESSION['admin_id'])){ header("Location: index.html"); exit(); }

// --- Admin Name ---
$admin_name = 'Admin';
if(isset($_SESSION['admin_id'])){
    $stmt = $conn->prepare("SELECT first_name, last_name FROM admins WHERE admin_id=?");
    $stmt->bind_param("s", $_SESSION['admin_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if($r = $res->fetch_assoc()){ $admin_name = $r['first_name'].' '.$r['last_name']; }
    $stmt->close();
}

// --- Stats ---

// --- Total donations, counting only first donation per donor ---
$total_q = $conn->query("
    SELECT SUM(amount) AS total_donation
    FROM donations d
    JOIN (
        SELECT donor_id, MIN(donation_id) AS first_donation
        FROM donations
        GROUP BY donor_id
    ) first_donors
    ON d.donation_id = first_donors.first_donation
");

$total_row = $total_q->fetch_assoc();
$total_donation = floatval($total_row['total_donation']);



// Total donors
$total_donors = $conn->query("SELECT COUNT(DISTINCT donor_id) AS total FROM donors")->fetch_assoc()['total'];

// Total leftover / unallocated donations (sum of donation_left)
$total_left_final = $conn->query("SELECT IFNULL(SUM(donation_left),0) AS total_left FROM donations")->fetch_assoc()['total_left'];

// --- Donation History ---
$history = $conn->query("
    SELECT 
        d.donation_id,
        CONCAT(dn.first_name, ' ', dn.last_name) AS donor_name,
        d.amount,
        d.allocated_amount,
        d.donation_left,
        r.name AS reward_name,
        d.method,
        d.donated_at
    FROM donations d
    LEFT JOIN donors dn ON d.donor_id = dn.donor_id
    LEFT JOIN rewards r ON d.reward_id = r.reward_id
    ORDER BY d.donated_at DESC
");



?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EcoTrack | Donations</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
:root { --green:#28a745; --light-green:#e8f5ee; --bg:#f7f9f8; --text-dark:#1e1e1e; --text-light:#777; --border:#e4e8e7; --danger:#dc3545; --info:#17a2b8; }
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Segoe UI',Arial,sans-serif;background:var(--bg);color:var(--text-dark);}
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

.main-content{margin-left:230px;display:flex;flex-direction:column;min-height:100vh;}
.header{background:#fff;padding:20px 40px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #e5f3e9;position:sticky;top:0;z-index:10;}
.header .title{font-size:1.5em;font-weight:600;color:#222;}
.header .actions{display:flex;align-items:center;gap:25px;}
.header .profile{display:flex;align-items:center;background:#e5f3e9;padding:6px 14px;border-radius:20px;gap:10px;}
.header .profile img{width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid #28a745;}
.add-btn{background:var(--green);color:#fff;padding:10px 18px;border:none;border-radius:8px;font-weight:600;font-size:0.95rem;cursor:pointer;transition:0.2s;}
.add-btn:hover{background:#218838;}
.content{background:#fff;margin:24px 32px;padding:24px 28px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.02);}
.content-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;}
.content-header h2{font-size:1.4rem;font-weight:600;}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px;}
.stat-card{background:var(--light-green);padding:20px;border-radius:12px;display:flex;flex-direction:column;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,0.05);}
.stat-card h3{font-size:1rem;color:var(--text-light);margin-bottom:8px;}
.stat-card p{font-size:1.6rem;font-weight:700;color:var(--green);}
table{width:100%;border-collapse:collapse;}
th,td{padding:16px 14px;text-align:left;font-size:0.95rem;}
th{background:var(--bg);font-weight:600;color:var(--text-light);border-bottom:1px solid var(--border);}
tr:not(:last-child) td{border-bottom:1px solid var(--border);}
.badge{padding:6px 12px;border-radius:14px;font-weight:600;font-size:0.85rem;}
.badge.active{background:#d4edda;color:#218838;}
.badge.completed{background:#d1ecf1;color:#0c5460;}
.modal{display:none;position:fixed;z-index:20;left:0;top:0;width:100%;height:100%;overflow:auto;background-color:rgba(0,0,0,0.5);}
.modal-content{background-color:#fff;margin:10% auto;padding:30px;border-radius:12px;width:450px;box-shadow:0 4px 12px rgba(0,0,0,0.2);position:relative;}
.modal-content h2{margin-bottom:20px;}
.modal-content label{display:block;margin-top:15px;font-weight:600;}
.modal-content input, .modal-content select{width:100%;padding:8px 12px;margin-top:5px;border-radius:8px;border:1px solid #ccc;font-size:0.95rem;}
.modal-content button{margin-top:20px;width:100%;}
.modal-content .close{position:absolute;top:12px;right:16px;font-size:1.5rem;cursor:pointer;}
@media(max-width:900px){.sidebar{width:70px;}.sidebar h1,.sidebar nav a span{display:none;}.main-content{margin-left:70px;}}
@media(max-width:600px){.sidebar{display:none;}.main-content{margin-left:0;}}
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
      <a href="reward_report.php" ><i class="fas fa-gift"></i> Rewards</a>
       <a href="admin_notif.php"><i class="fas fa-bell"></i> <span>Notifications</span></a>
      <a href="chat.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
      <a href="donations.php" class="active"><i class="fas fa-hand-holding-heart"></i> <span>Donations</span></a>
    </nav>
    <div class="logout-section">
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>

<div class="main-content">
  <div class="header">
    <div class="title">Donation Management</div>
    <div class="actions">
      <div class="profile">
        <img src="https://randomuser.me/api/portraits/men/30.jpg" alt="">
        <span><?= htmlspecialchars($admin_name) ?></span>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="content-header">
      <h2>Donation Overview</h2>
      <button class="add-btn">+ New Donation</button>
    </div>
  <div class="stats">
<div class="stat-card"><h3>Total Donations</h3><p>₱<?= number_format($total_donation,2) ?></p></div>
<div class="stat-card" style="cursor:pointer;" onclick="openLeftModal()">
  <h3>Total Left</h3>
  <p>₱<?= number_format($total_left_final,2) ?></p>
</div>

  <div class="stat-card"><h3>Total Donors</h3><p><?= $total_donors ?></p></div>
</div>


    <h3>Donation History</h3>
    <table>
      <thead>
        <tr>
          <th>Donor Name</th>
          <th>Amount</th>
          <th>Reward</th>
          <th>Method</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if($history->num_rows > 0): while($h = $history->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($h['donor_name']) ?></td>
          <td>₱<?= number_format($h['amount'],2) ?></td>
          <td><?= htmlspecialchars($h['reward_name']) ?></td>
          <td><?= htmlspecialchars($h['method']) ?></td>
          <td><?= $h['donated_at'] ?></td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="5">No donations found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

  </section>
</div>
<!-- New Donation Modal -->
<div class="modal" id="newDonationModal">
  <div class="modal-content">
    <span class="close" onclick="closeNewDonationModal()">&times;</span>
    <h2>New Donation</h2>
    <form id="donationForm" action="save_donation.php" method="POST">
      <label>Donor Name</label>
      <input type="text" name="donor_name" required>

      <label>Amount (₱)</label>
      <input type="number" name="donation_amount" step="0.01" min="1" required>

      <label>Method</label>
      <select name="method" required>
        <option value="Cash">Cash</option>
        <option value="Bank Transfer">Bank Transfer</option>
        <option value="GCash">GCash</option>
      </select>

      <label>Reward</label>
      <select name="reward_id">
        <option value="">--Select Reward--</option>
        <?php
        $rewards = $conn->query("SELECT reward_id, name FROM rewards WHERE status='inactive' ORDER BY name ASC");
        while($rw = $rewards->fetch_assoc()): ?>
          <option value="<?= $rw['reward_id'] ?>">
            <?= htmlspecialchars($rw['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>

      <button type="submit" class="add-btn">Save Donation</button>
    </form>
  </div>
</div>

<!-- Allocate Leftover Modal -->
<div class="modal" id="leftModal">
  <div class="modal-content">
    <span class="close" onclick="closeLeftModal()">&times;</span>
    <h2>Allocate Donation Left</h2>
    <form id="allocateForm" action="allocate_left.php" method="POST">
      <label>Total Donation Left</label>
      <input type="text" value="₱<?= number_format($total_left_final,2) ?>" disabled>

      <label>Amount to Allocate</label>
      <input type="number" name="allocate_amount" min="1" max="<?= $total_left_final ?>" required>

      <label>Select Reward</label>
      <select name="reward_id" required>
        <option value="">-- Select Reward --</option>
        <?php
        $re = $conn->query("SELECT reward_id, name FROM rewards WHERE status='inactive' ORDER BY name ASC");
        while($rw = $re->fetch_assoc()):
        ?>
          <option value="<?= $rw['reward_id'] ?>">
            <?= htmlspecialchars($rw['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>

      <button type="submit" class="add-btn">Allocate</button>
    </form>
  </div>
</div>


<script>
// New Donation Modal
function openNewDonationModal() {
  document.getElementById('newDonationModal').style.display = 'block';
}
function closeNewDonationModal() {
  document.getElementById('newDonationModal').style.display = 'none';
}

// Leftover Allocation Modal
function openLeftModal() {
  document.getElementById('leftModal').style.display = 'block';
}
function closeLeftModal() {
  document.getElementById('leftModal').style.display = 'none';
}

// Buttons
document.querySelector('.add-btn').addEventListener('click', openNewDonationModal);
window.addEventListener('click', e => {
  if(e.target.id === 'newDonationModal') closeNewDonationModal();
  if(e.target.id === 'leftModal') closeLeftModal();
});

</script>
</body>
</html>