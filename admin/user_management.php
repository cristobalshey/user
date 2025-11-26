<?php
session_start();
include('connect.php'); // your DB connection

// Redirect if not logged in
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

// Fetch all users/facilitators
$sql = "
    SELECT 
        u.user_id, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.role, 
        ui.verification_status, 
        ui.phone,
        ui.date_of_birth,
        ui.gender,
        ui.province,
        ui.city,
        ui.barangay,
        ui.street,
        ui.id_type,
        ui.id_front,
        ui.id_back,
        ui.selfie_with_id,
        ui.profile,
        up.total_points
    FROM users u
    LEFT JOIN user_info ui ON u.user_id = ui.user_id
    LEFT JOIN user_points up ON u.user_id = up.user_id
    ORDER BY u.created_at DESC
";

$result = $conn->query($sql);

$users = [];

// Function to check file paths based on role
$checkFile = function($path, $role = 'user') {
    if(empty($path)) return null;

    // Determine base folder based on role
    $folder = $role === 'facilitator' ? '../facil/uploads/' : '../uploads/';

    // Try DB path first
    $fixedPath = "../" . $path;
    if(file_exists($fixedPath)) return $fixedPath;

    // Try role-based folder
    $rolePath = $folder . basename($path);
    if(file_exists($rolePath)) return $rolePath;

    // Default avatar
    return $role === 'facilitator' ? '../facil/default-avatar.png' : '../uploads/default-avatar.png';
};

while($row = $result->fetch_assoc()) {
    // Assign images based on role
    $role = $row['role'] ?? 'user';
    $row['profile'] = $checkFile($row['profile'], $role);
    $row['id_front'] = $checkFile($row['id_front'], $role);
    $row['id_back'] = $checkFile($row['id_back'], $role);
    $row['selfie_with_id'] = $checkFile($row['selfie_with_id'], $role);

    // Fetch active ban info
    $banQuery = $conn->prepare("SELECT reason, duration FROM user_bans WHERE user_id=? AND is_active=1 ORDER BY banned_at DESC LIMIT 1");
    $banQuery->bind_param("s", $row['user_id']);
    $banQuery->execute();
    $banQuery->bind_result($banReason, $banDuration);
    if($banQuery->fetch()){
        $row['ban_status'] = 'banned';
        $row['ban_reason'] = $banReason;
        $row['ban_duration'] = $banDuration;
    } else {
        $row['ban_status'] = '';
        $row['ban_reason'] = '';
        $row['ban_duration'] = '';
    }
    $banQuery->close();

    $users[] = $row;
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EcoTrack | User Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
:root { --green: #28a745; --light-green: #e8f5ee; --bg: #f7f9f8; --text-dark: #1e1e1e; --text-light: #777; --border: #e4e8e7; }
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; background: var(--bg); color: var(--text-dark); }
.sidebar { width: 230px; background: #fff; border-right: 1px solid #e5f3e9; display: flex; flex-direction: column; padding-top: 30px; position: fixed; height: 100vh; box-shadow: 2px 0 10px rgba(40,167,69,0.05);}
.sidebar h1 { font-size: 1.6em; font-weight: 700; color: #28a745; padding-left: 30px; margin-bottom: 35px; }
.sidebar nav { display: flex; flex-direction: column; }
.sidebar nav a { padding: 14px 30px; display: flex; align-items: center; text-decoration: none; color: #333; transition: all 0.2s; font-size: 1em; border-left: 3px solid transparent; }
.sidebar nav a i { margin-right: 15px; font-size: 1.2em; }
.sidebar nav a:hover, .sidebar nav a.active { background: #e5f3e9; color: #28a745; font-weight: 600; border-left: 3px solid #28a745; }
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


.controls { background: #fff; margin: 24px 32px; padding: 20px; border-radius: 12px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
.controls input, .controls select { padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--bg); flex: 1; min-width: 200px; font-size: 0.95rem; outline: none; }
.controls input:focus, .controls select:focus { border-color: var(--green); }

.table-container { background: #fff; margin: 0 32px 32px; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 16px 14px; text-align: left; font-size: 0.95rem; }
th { background: var(--bg); font-weight: 600; color: var(--text-light); border-bottom: 1px solid var(--border); }
tr:not(:last-child) td { border-bottom: 1px solid var(--border); }

.user-info { display: flex; align-items: center; gap: 10px; }
.user-info img { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; }

.badge { padding: 5px 12px; border-radius: 14px; font-weight: 600; font-size: 0.85rem; }
.badge.approved { background: #d4edda; color: #218838; }
.badge.pending { background: #fff3cd; color: #856404; }
.badge.rejected { background: #f8d7da; color: #d9534f; }

/* Modal styles */
.modal {
  display: none;
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.3);
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.modal-content {
  background: #fff;
  padding: 25px 30px;
  border-radius: 12px;
  width: 400px;
  max-width: 90%;
  text-align: center;
  box-shadow: 0 4px 20px rgba(0,0,0,0.15);
}

.modal-content h3 {
  margin-top: 0;
  font-size: 1.3rem;
  color: #333;
}

.modal-content input, .modal-content textarea {
  width: 100%;
  padding: 10px 12px;
  margin: 10px 0;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 0.95rem;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 15px;
}

.btn-cancel {
  padding: 8px 16px;
  border: none;
  background: #ccc;
  border-radius: 8px;
  cursor: pointer;
}

.btn-confirm {
  padding: 8px 16px;
  border: none;
  background: #28a745;
  color: #fff;
  border-radius: 8px;
  cursor: pointer;
}

.modal-content textarea,
.modal-content select {
    width: 100%;
    padding: 10px 12px;
    margin: 10px 0;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 0.95rem;
    outline: none;
    background: #f7f9f8;
}

.modal-content select {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    cursor: pointer;
}

.actions i { font-size: 1.1rem; margin-right: 10px; cursor: pointer; transition: transform 0.2s ease; }
.actions i:hover { transform: scale(1.15); }
.actions .fa-check { color: var(--green); }
.actions .fa-eye { color: #ffc107; }
.actions .fa-ban { color: #d9534f; }

@media (max-width: 900px) { .sidebar { width: 70px; } .sidebar h1 { display: none; } .sidebar nav a span { display: none; } .main { margin-left: 70px; } }
@media (max-width: 600px) { .controls { flex-direction: column; } .sidebar { display: none; } .main { margin-left: 0; } }
</style>
</head>
<body>
<aside class="sidebar">
  <h1>EcoTrack</h1>
    <nav>
      <a href="admin_dash.php"><i class="fas fa-gauge"></i> <span>Dashboard</span></a>
      <a href="user_management.php" class="active"><i class="fas fa-users"></i> <span>User Management</span></a>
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





<!-- MAIN CONTENT -->
  <div class="main-content">
    <div class="header">
      <div class="title">User Management</div>
      <div class="actions">
        <div class="notification"><i class="fas fa-bell"></i><span class="dot"></span></div>
        <div class="profile"><img src="https://randomuser.me/api/portraits/men/30.jpg" alt=""><span><?php echo htmlspecialchars($admin_name); ?></span></div>
      </div>
    </div>


  <div class="controls">
      <input type="text" id="searchInput" placeholder="Search users...">
      <select id="statusFilter">
        <option value="">All Status</option>
        <option value="verified">Verified</option>
        <option value="pending">Pending</option>
         <option value="banned">Banned</option>
      </select>
      <select id="roleFilter">
        <option value="">All Roles</option>
        <option value="user">User</option>
        <option value="facilitator">Facilitator</option>
      </select>
  </div>

  <div class="table-container">
    <table>
      <thead>
        <tr>
          <th>NAME</th>
          <th>EMAIL</th>
          <th>WASTE POINTS</th>
          <th>ROLE</th>
          <th>STATUS</th>
          <th>ACTIONS</th>
        </tr>
      </thead>
      <tbody id="userTable">
      </tbody>
    </table>
  </div>
</div>
<!-- Modal Overlay -->
<div id="actionModal" class="modal">
  <div class="modal-content">
    <h3 id="modalTitle">Title</h3>
    <div id="modalBody"></div>
    <div class="modal-actions">
      <button id="modalCancel" class="btn-cancel">Close</button>
      <button id="modalConfirm" class="btn-confirm">Confirm</button>
    </div>
  </div>
</div>
<div id="imageModal" class="modal">
  <div class="modal-content" style="width:auto; max-width:90%; padding:10px;">
    <span id="closeImageModal" style="float:right; cursor:pointer; font-size:1.5rem;">&times;</span>
    <img id="previewImage" src="" style="width:100%; height:auto; border-radius:8px;">
  </div>
</div>

<script>
const users = <?php echo json_encode($users); ?>;

const tableBody = document.getElementById('userTable');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const roleFilter = document.getElementById('roleFilter');

const modal = document.getElementById('actionModal');
const modalTitle = document.getElementById('modalTitle');
const modalBody = document.getElementById('modalBody');
const modalCancel = document.getElementById('modalCancel');
const modalConfirm = document.getElementById('modalConfirm');

let currentAction = null;
let currentUserId = null;

function renderTable(filteredUsers) {
    tableBody.innerHTML = '';
    filteredUsers.forEach((row, index) => {
        const statusVal = row.ban_status === 'banned' ? 'banned' : (row.verification_status || 'pending');
        let badgeClass = statusVal === 'verified' ? 'approved' 
                      : statusVal === 'pending' ? 'pending' 
                      : 'rejected';
        const statusText = statusVal.charAt(0).toUpperCase() + statusVal.slice(1);
        const profileImg = row.profile || '../uploads/default-avatar.png';

        tableBody.innerHTML += `
        <tr data-index="${index}">
            <td>
              <div class="user-info">
                <img src="${profileImg}" alt="${row.first_name} ${row.last_name}">
                <span>${row.first_name} ${row.last_name}</span>
              </div>
            </td>
            <td>${row.email}</td>
            <td>${row.total_points || 0}</td>
            <td>${row.role.charAt(0).toUpperCase() + row.role.slice(1)}</td>
            <td><span class="badge ${badgeClass}">${statusText}</span></td>
            <td class="actions"> <i class="fas fa-check" title="Approve" ${row.ban_status === 'banned' ? 'style="display:none;"' : ''}></i>
              <i class="fas fa-eye" title="View"></i>
              ${row.ban_status !== 'banned' ? `<i class="fas fa-ban" title="Ban"></i>` 
                                             : `<i class="fas fa-unlock" title="Unban"></i>`}
            
            </td>
        </tr>`;
    });
}

function filterUsers() {
    const search = searchInput.value.toLowerCase();
    const status = statusFilter.value;
    const role = roleFilter.value;

    const filtered = users.filter(user => {
        const fullName = (user.first_name + ' ' + user.last_name).toLowerCase();
        const email = user.email.toLowerCase();
        const userStatus = user.ban_status === 'banned' ? 'banned' : (user.verification_status || 'pending');
        const userRole = user.role;

        return (fullName.includes(search) || email.includes(search)) &&
               (status === '' || userStatus === status) &&
               (role === '' || userRole === role);
    });

    renderTable(filtered);
}

function openModal(title, bodyHTML, action = null, userId = null) {
    modalTitle.textContent = title;
    modalBody.innerHTML = bodyHTML;
    modal.style.display = 'flex';
    currentAction = action;
    currentUserId = userId;

    if(action === null) {
        modalConfirm.style.display = 'none'; // hide button for User Details
    } else {
        modalConfirm.style.display = 'inline-block';
        modalConfirm.textContent = 'Confirm';
    }
}


function closeModal() {
    modal.style.display = 'none';
    modalBody.innerHTML = '';
    currentAction = null;
    currentUserId = null;
}

// Table actions
tableBody.addEventListener('click', function(e){
    const tr = e.target.closest('tr');
    if(!tr) return;
    const index = tr.getAttribute('data-index');
    const user = users[index];

    // Approve
    if(e.target.classList.contains('fa-check')){
        openModal("Approve User", `<p>Are you sure you want to approve this user?</p>`, 'approve', user.user_id);
    }

    // Ban
    if(e.target.classList.contains('fa-ban')){
        openModal("Ban User", `
            <p>Enter reason and duration for the ban:</p>
            <textarea id="banReason" placeholder="Reason" rows="2"></textarea>
            <select id="banDuration">
                <option value="">Select Duration</option>
                <option value="7 days">7 days</option>
                <option value="1 month">1 month</option>
                <option value="3 months">3 months</option>
                <option value="6 months">6 months</option>
                <option value="1 year">1 year</option>
            </select>
        `, 'ban', user.user_id);
    }

    // Unban
    if(e.target.classList.contains('fa-unlock')){
        openModal("Unban User", `<p>Are you sure you want to unban this user?</p>`, 'unban', user.user_id);
    }

    // View details
    if(e.target.classList.contains('fa-eye')){
        const userInfoHTML = `
        <div style="text-align:left; max-height:400px; overflow-y:auto;">
            <p><strong>Full Name:</strong> ${user.first_name} ${user.last_name}</p>
            <p><strong>Email:</strong> ${user.email}</p>
            <p><strong>Phone:</strong> ${user.phone || '-'}</p>
            <p><strong>Date of Birth:</strong> ${user.date_of_birth || '-'}</p>
            <p><strong>Gender:</strong> ${user.gender || '-'}</p>
            <p><strong>Province:</strong> ${user.province || '-'}</p>
            <p><strong>City:</strong> ${user.city || '-'}</p>
            <p><strong>Barangay:</strong> ${user.barangay || '-'}</p>
            <p><strong>Street:</strong> ${user.street || '-'}</p>
            <p><strong>ID Type:</strong> ${user.id_type || '-'}</p>
            <p><strong>Profile:</strong></p>
            <img src="${user.profile}" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:2px solid var(--green)">
            <p><strong>ID Front:</strong></p>
            ${user.id_front ? `<img src="${user.id_front}" style="width:150px;height:auto;border:1px solid #ccc;border-radius:8px">` : '-'}
            <p><strong>ID Back:</strong></p>
            ${user.id_back ? `<img src="${user.id_back}" style="width:150px;height:auto;border:1px solid #ccc;border-radius:8px">` : '-'}
            <p><strong>Selfie with ID:</strong></p>
            ${user.selfie_with_id ? `<img src="${user.selfie_with_id}" style="width:150px;height:auto;border:1px solid #ccc;border-radius:8px">` : '-'}
            <p><strong>Verification Status:</strong> ${user.verification_status || 'pending'}</p>
            ${user.ban_status === 'banned' ? `<p><strong>Ban Reason:</strong> ${user.ban_reason}</p>
            <p><strong>Ban Duration:</strong> ${user.ban_duration}</p>` : ''}
        </div>
        `;
        openModal("User Details", userInfoHTML);
    }
});

// IMAGE MODAL
const imageModal = document.getElementById('imageModal');
const previewImage = document.getElementById('previewImage');
const closeImageModal = document.getElementById('closeImageModal');

function openImageModal(src) {
    previewImage.src = src;
    imageModal.style.display = 'flex';
}

closeImageModal.addEventListener('click', () => {
    imageModal.style.display = 'none';
});

window.addEventListener('click', (e) => {
    if (e.target === imageModal) {
        imageModal.style.display = 'none';
    }
});

// Make images clickable inside user details modal
function makeImagesClickable() {
    const imgs = modalBody.querySelectorAll('img');
    imgs.forEach(img => {
        img.style.cursor = 'pointer';
        img.addEventListener('click', () => {
            openImageModal(img.src);
        });
    });
}

// Call this after opening the user details modal
const observer = new MutationObserver(() => makeImagesClickable());
observer.observe(modalBody, { childList: true, subtree: true });


// Modal actions
modalCancel.addEventListener('click', closeModal);

modalConfirm.addEventListener('click', function(){
    if(!currentAction || !currentUserId) return;
    const userIndex = users.findIndex(u => u.user_id === currentUserId);
    const user = users[userIndex];

    // Ban
    if(currentAction === 'ban'){
        const reason = document.getElementById('banReason').value.trim();
        const duration = document.getElementById('banDuration').value.trim();
        if(!reason || !duration){
            modalBody.innerHTML += `<p style="color:red; margin-top:10px;">Please enter both reason and duration</p>`;
            return;
        }

        const formData = new FormData();
        formData.append('action', 'ban');
        formData.append('user_id', currentUserId);
        formData.append('reason', reason);
        formData.append('duration', duration);

        fetch('user_actions.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            modalBody.innerHTML = `<p style="color:${data.status === 'success' ? 'green' : 'red'}; font-weight:bold; text-align:center;">
                                    ${data.message}</p>`;
            if(data.status === 'success'){
                users[userIndex].ban_status = 'banned';
                users[userIndex].verification_status = 'banned';
                users[userIndex].ban_reason = reason;
                users[userIndex].ban_duration = duration;
                renderTable(users);
                setTimeout(closeModal, 1000);
            }
        });
        return;
    }

    // Unban
    if(currentAction === 'unban'){
        const formData = new FormData();
        formData.append('action', 'unban');
        formData.append('user_id', currentUserId);

        fetch('user_actions.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            modalBody.innerHTML = `<p style="color:${data.status === 'success' ? 'green' : 'red'}; font-weight:bold; text-align:center;">
                                    ${data.message}</p>`;
            if(data.status === 'success'){
                users[userIndex].ban_status = '';
                users[userIndex].ban_reason = '';
                users[userIndex].ban_duration = '';
                renderTable(users);
                setTimeout(closeModal, 1000);
            }
        });
        return;
    }

    // Approve
    if(currentAction === 'approve'){
        const formData = new FormData();
        formData.append('action', 'approve');
        formData.append('user_id', currentUserId);

        fetch('user_actions.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            modalBody.innerHTML = `<p style="color:${data.status === 'success' ? 'green' : 'red'}; font-weight:bold; text-align:center;">
                                    ${data.message}</p>`;
            if(data.status === 'success'){
                users[userIndex].verification_status = 'verified';
                renderTable(users);
                setTimeout(closeModal, 1000);
            }
        });
        return;
    }
});

// Initial render
renderTable(users);

// Filters
searchInput.addEventListener('input', filterUsers);
statusFilter.addEventListener('change', filterUsers);
roleFilter.addEventListener('change', filterUsers);

</script>


</body>
</html>