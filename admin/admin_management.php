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
// Initialize toast variables
$toast_msg = '';
$toast_type = 'success'; // or 'error'

// Handle Add Admin form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fullname']) && !isset($_POST['remove_admin_id'])){
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'] ?? 'Admin';
    $submitted_key = trim($_POST['s_password'] ?? '');

    // Validate key password
    $key_stmt = $conn->prepare("SELECT key_hash FROM admin_keys WHERE is_active=1");
    $key_stmt->execute();
    $key_stmt->bind_result($key_hash);
    $key_valid = false;
    while($key_stmt->fetch()){
        if(password_verify($submitted_key, $key_hash)){
            $key_valid = true;
            break;
        }
    }
    $key_stmt->close();

    if(!$key_valid){
        $toast_msg = "❌ Invalid key password. Cannot add admin.";
        $toast_type = 'error';
    } else {
        // Check if email exists
        $email_check = $conn->prepare("SELECT admin_id FROM admins WHERE email=?");
        $email_check->bind_param("s", $email);
        $email_check->execute();
        $email_check->store_result();

        if($email_check->num_rows > 0){
            $toast_msg = "❌ Email already exists. Choose a different email.";
            $toast_type = 'error';
        } else {
            $name_parts = explode(' ', $fullname, 2);
            $first_name = $name_parts[0];
            $last_name = isset($name_parts[1]) ? $name_parts[1] : '';

            $admin_id = uniqid('ADM_');
           $stmt = $conn->prepare("INSERT INTO admins 
(admin_id, first_name, last_name, email, password, role, created_by) 
VALUES (?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("sssssss", 
    $admin_id, 
    $first_name, 
    $last_name, 
    $email, 
    $password, 
    $role, 
    $_SESSION['admin_id']  // creator ID
);

           
            if($stmt->execute()){
                $toast_msg = "✅ Admin added successfully!";
                $toast_type = 'success';
            } else {
                $toast_msg = "❌ Error adding admin: " . $stmt->error;
                $toast_type = 'error';
            }
            $stmt->close();
        }
        $email_check->close();
    }
}

// Handle Remove Admin request
$remove_msg = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_admin_id'])) {
    $remove_id = $_POST['remove_admin_id'];
    $auth_email = $_POST['auth_email'];
    $auth_password = $_POST['auth_password'];
    $submitted_key = trim($_POST['s_password_remove'] ?? '');

    // Authenticate remover
    $stmt = $conn->prepare("SELECT password, email FROM admins WHERE email=? AND status='active'");
    $stmt->bind_param("s", $auth_email);
    $stmt->execute();
    $stmt->bind_result($hashed_password, $remover_email);
    if($stmt->fetch() && password_verify($auth_password, $hashed_password)) {
        $stmt->close();

        // Validate key
        $key_stmt = $conn->prepare("SELECT key_hash FROM admin_keys WHERE is_active = 1");
        $key_stmt->execute();
        $key_stmt->bind_result($key_hash);
        $key_valid = false;
        while($key_stmt->fetch()) {
            if(password_verify($submitted_key, $key_hash)) {
                $key_valid = true;
                break;
            }
        }
        $key_stmt->close();

        if($key_valid) {
            // Soft delete: update status to 'removed'
            $stmt_update = $conn->prepare("
    UPDATE admins 
    SET status='removed', updated_by=? 
    WHERE admin_id=?
");

$stmt_update->bind_param("ss", 
    $_SESSION['admin_id'], // admin who removed
    $remove_id
);

            if($stmt_update->execute()) {
                $remove_msg = "✅ Admin removed successfully!";
            } else {
                $remove_msg = "❌ Error removing admin: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $remove_msg = "❌ Invalid key password. Cannot remove admin.";
        }
    } else {
        $remove_msg = "❌ Authentication failed! Cannot remove admin.";
        $stmt->close();
    }

    $toast_msg = $remove_msg;
    $toast_type = strpos($remove_msg, '✅') !== false ? 'success' : 'error';
}



// Fetch all admins
$admins = $conn->query("SELECT * FROM admins WHERE status='active' ORDER BY created_at DESC");

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EcoTrack | Admin Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
:root { --green:#28a745; --light-green:#e8f5ee; --bg:#f7f9f8; --text-dark:#1e1e1e; --text-light:#777; --border:#e4e8e7; --red:#dc3545; --toast-success:#28a745; --toast-error:#dc3545; }
* { box-sizing:border-box; } body{margin:0;font-family:'Segoe UI',Arial,sans-serif;background:var(--bg);color:var(--text-dark);}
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

.main-content { margin-left: 230px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
.header { background: #fff; padding: 20px 40px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e5f3e9; position: sticky; top: 0; z-index: 10; }
.header .title { font-size: 1.5em; font-weight: 600; color: #222; }
.header .actions { display: flex; align-items: center; gap: 25px; }
.header .notification { position: relative; font-size: 1.3em; cursor: pointer; }
.header .notification .dot { position: absolute; top: 2px; right: 2px; width: 8px; height: 8px; background: #dc3545; border: 2px solid #fff; border-radius: 50%; }
.header .profile { display: flex; align-items: center; background: #e5f3e9; padding: 6px 14px; border-radius: 20px; gap: 10px; }
.header .profile img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid #28a745; }

.controls{background:#fff;margin:24px 32px;padding:20px;border-radius:12px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,0.02);}
.controls input,.controls select,.controls button{padding:10px 14px;border:1px solid var(--border);border-radius:8px;background:var(--bg);font-size:0.95rem;outline:none;}
.controls input:focus,.controls select:focus{border-color:var(--green);}
.controls button{background:var(--green);color:white;border:none;cursor:pointer;transition:background 0.2s;}
.controls button:hover{background:#218838;}
.table-container{background:#fff;margin:0 32px 32px;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.02);}
table{width:100%;border-collapse:collapse;}
th,td{padding:16px 14px;text-align:left;font-size:0.95rem;}
th{background:var(--bg);font-weight:600;color:var(--text-light);border-bottom:1px solid var(--border);}
tr:not(:last-child) td{border-bottom:1px solid var(--border);}
.admin-info{display:flex;align-items:center;gap:10px;}
.admin-info img{width:38px;height:38px;border-radius:50%;object-fit:cover;}
.actions i{font-size:1.1rem;margin-right:10px;cursor:pointer;transition:transform 0.2s ease;}
.actions i:hover{transform:scale(1.15);}
.modal{display:none;position:fixed;z-index:50;left:0;top:0;width:100%;height:100%;overflow:auto;background:rgba(0,0,0,0.5);backdrop-filter: blur(2px);}
.modal-content{background:#fff;margin:10% auto;padding:30px;border-radius:12px;max-width:500px;position:relative;}
.close{position:absolute;top:10px;right:20px;font-size:1.5rem;cursor:pointer;color:#333;}
.form-group{margin-bottom:16px;}
.form-group label{display:block;margin-bottom:6px;font-weight:600;font-size:0.95rem;}
.form-group input,.form-group select{width:100%;padding:12px;border:1px solid var(--border);border-radius:8px;font-size:0.95rem;background:var(--bg);}
.form-group input:focus{border-color:var(--green);outline:none;}
.form-actions{display:flex;justify-content:space-between;gap:12px;}
.btn{flex:1;padding:12px;border:none;font-size:1rem;cursor:pointer;border-radius:8px;transition:background 0.2s;}
.btn.save{background:var(--green);color:white;}
.btn.save:hover{background:#218838;}
.btn.cancel{background:#ccc;color:#333;}
.btn.cancel:hover{background:#bbb;}
.toggle-eye { position: absolute; right: 12px; top: 38px; color: #666; cursor: pointer; font-size: 1.1rem; transition: color 0.2s; }
.toggle-eye:hover { color: var(--green); }
.actions .removeBtn { background-color: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 0.9rem; transition: background 0.2s; }
.actions .removeBtn:hover { background-color: #b02a37; }

/* Centered Toast */
#toast {
    display:none;
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    padding:16px 24px;
    border-radius:12px;
    color:white;
    font-weight:600;
    font-size:1rem;
    z-index:10000;
}
#toast.success { background: var(--toast-success); }
#toast.error { background: var(--toast-error); }
</style>
</head>
<body>

<aside class="sidebar">
  <h1>EcoTrack</h1>
    <nav>
      <a href="admin_dash.php"><i class="fas fa-gauge"></i> <span>Dashboard</span></a>
      <a href="user_management.php"><i class="fas fa-users"></i> <span>User Management</span></a>
      <a href="admin_management.php" class="active"><i class="fas fa-user-shield"></i> <span>Admin Management</span></a>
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
      <div class="title">Admin Management</div>
      <div class="actions">
        <div class="notification"><i class="fas fa-bell"></i><span class="dot"></span></div>
        <div class="profile"><img src="https://randomuser.me/api/portraits/men/30.jpg" alt=""><span><?php echo htmlspecialchars($admin_name); ?></span></div>
      </div>
    </div>


  <div class="controls">
    <input type="text" placeholder="Search admins..." id="searchInput">
    <button id="openModalBtn"><i class="fas fa-user-plus"></i> Add Admin</button>
  </div>

  <div class="table-container">
    <table id="adminsTable">
      <thead>
        <tr>
          <th>NAME</th>
          <th>EMAIL</th>
          <th>ROLE</th>
          <th>ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $admins->fetch_assoc()): ?>
        <tr data-id="<?php echo $row['admin_id']; ?>">
          <td>
            <div class="admin-info">
              <img src="https://randomuser.me/api/portraits/lego/<?php echo rand(1, 10); ?>.jpg" alt="Admin">
              <span><?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></span>
            </div>
          </td>
          <td><?php echo htmlspecialchars($row['email']); ?></td>
          <td><?php echo isset($row['role']) ? htmlspecialchars($row['role']) : 'Admin'; ?></td>
          <td class="actions">
            <button type="button" class="removeBtn">Remove</button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Admin Modal -->
<div id="adminModal" class="modal">
  <div class="modal-content">
    <span class="close" id="closeModal">&times;</span>
    <h2><i class="fas fa-user-plus"></i> Add New Admin</h2>
    <form method="POST" autocomplete="off" id="addAdminForm">
      <div class="form-group">
        <label for="fullname">Full Name</label>
        <input type="text" id="fullname" name="fullname" required>
      </div>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" required>
      </div>
      <div class="form-group" style="position: relative;">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8">
        <i class="fa-solid fa-eye-slash toggle-eye" data-target="password"></i>
      </div>
      <div class="form-group" style="position: relative;">
        <label for="s_password">Key Password</label>
        <input type="password" id="s_password" name="s_password" required minlength="5">
        <i class="fa-solid fa-eye-slash toggle-eye" data-target="s_password"></i>
      </div>
      <div class="form-actions">
        <button type="button" class="btn cancel" id="cancelBtn">Cancel</button>
        <button type="submit" class="btn save">Save Admin</button>
      </div>
    </form>
  </div>
</div>

<!-- Remove Admin Modal -->
<div id="removeModal" class="modal">
  <div class="modal-content">
    <span class="close" id="closeRemoveModal">&times;</span>
    <h2><i class="fas fa-trash"></i> Confirm Remove Admin</h2>
    <form method="POST" autocomplete="off">
      <input type="hidden" name="remove_admin_id" id="remove_admin_id">
      <div class="form-group password-group">
        <label for="auth_email">Your Email</label>
        <input type="email" id="auth_email" name="auth_email" required>
      </div>
      <div class="form-group password-group" style="position: relative;">
        <label for="auth_password">Your Password</label>
        <input type="password" id="auth_password" name="auth_password" required>
        <i class="fa-solid fa-eye-slash toggle-eye" data-target="auth_password"></i>
      </div>
      <div class="form-group password-group" style="position: relative;" >
        <label for="s_password_remove">Key Password</label>
        <input type="password" id="s_password_remove" name="s_password_remove" required minlength="5">
        <i class="fa-solid fa-eye-slash toggle-eye" data-target="s_password_remove"></i>
      </div>
      <div class="form-actions">
        <button type="button" class="btn cancel" id="cancelRemoveBtn">Cancel</button>
        <button type="submit" class="btn save">Confirm Remove</button>
      </div>
    </form>
  </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="<?php echo $toast_type; ?>"><?php echo $toast_msg; ?></div>

<script>
document.addEventListener("DOMContentLoaded", function(){
  // Highlight sidebar
  const links = document.querySelectorAll(".sidebar nav a");
  const currentPage = window.location.pathname.split("/").pop();
  links.forEach(link => link.classList.toggle("active", link.getAttribute("href") === currentPage));

  // Add Admin Modal
  const adminModal = document.getElementById('adminModal');
  document.getElementById('openModalBtn').onclick = () => adminModal.style.display='block';
  document.getElementById('closeModal').onclick = () => adminModal.style.display='none';
  document.getElementById('cancelBtn').onclick = () => adminModal.style.display='none';

  // Remove Admin Modal
  const removeModal = document.getElementById('removeModal');
  document.querySelectorAll('.removeBtn').forEach(btn=>{
    btn.onclick = function(){
      const tr = btn.closest('tr');
      document.getElementById('remove_admin_id').value = tr.dataset.id;
      removeModal.style.display = 'block';
    };
  });
  document.getElementById('closeRemoveModal').onclick = () => removeModal.style.display='none';
  document.getElementById('cancelRemoveBtn').onclick = () => removeModal.style.display='none';
  window.onclick = e => {
    if(e.target===adminModal) adminModal.style.display='none';
    if(e.target===removeModal) removeModal.style.display='none';
  };

  // Search
  const searchInput = document.getElementById('searchInput');
  searchInput.addEventListener('keyup', function(){
    const filter = searchInput.value.toLowerCase();
    document.querySelectorAll('#adminsTable tbody tr').forEach(row=>{
      row.style.display = row.innerText.toLowerCase().includes(filter)?'':'none';
    });
  });

  // Toggle password visibility
  document.querySelectorAll('.toggle-eye').forEach(icon => {
    icon.addEventListener('click', () => {
      const input = document.getElementById(icon.dataset.target);
      if(input.type==='password'){
        input.type='text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      } else {
        input.type='password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      }
    });
  });

  // Show toast if message exists
  const toast = document.getElementById('toast');
  if(toast.innerText.trim() !== ''){
    toast.style.display = "block";
    setTimeout(()=> toast.style.display = "none", 3000);
  }
});
</script>
</body>
</html>
