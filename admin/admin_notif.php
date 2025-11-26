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


// Handle Add
if(isset($_POST['add_notification'])){
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $active_from = $_POST['active_from'];
    $active_to = $_POST['active_to'];
    $today = date('Y-m-d');
    $status = ($today >= $active_from && $today <= $active_to) ? 'Active' : 'Inactive';

    $conn->query("INSERT INTO push_notifications (title, description, active_from, active_to, status) 
            VALUES ('$title', '$description', '$active_from', '$active_to', '$status')");
}

// Handle Edit
if(isset($_POST['edit_notification'])){
    $id = intval($_POST['id']);
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $active_from = $_POST['active_from'];
    $active_to = $_POST['active_to'];
    $today = date('Y-m-d');
    $status = ($today >= $active_from && $today <= $active_to) ? 'Active' : 'Inactive';

    $conn->query("UPDATE push_notifications 
            SET title='$title', description='$description', active_from='$active_from', active_to='$active_to', status='$status'
            WHERE id=$id");
}

// Handle Delete
if(isset($_GET['delete_id'])){
    $id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM push_notifications WHERE id=$id");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EcoTrack | Push Notifications</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
*{box-sizing:border-box;font-family:'Segoe UI', Tahoma, sans-serif;}
:root {
    --green:#28a745; --light-green:#e8f5ee; --bg:#f7f9f8; --text-dark:#1e1e1e; --text-light:#777; --border:#e4e8e7; --danger:#dc3545;
}
body {margin:0; background:var(--bg); color:var(--text-dark);}
.sidebar { width:230px; background:#fff; border-right:1px solid #e5f3e9; display:flex; flex-direction:column; padding-top:20px; position:fixed; top:0; bottom:0; box-shadow:2px 0 10px rgba(40,167,69,0.05);}
.sidebar h1 { margin-top:27px; font-size:1.6em; font-weight:700; color:#28a745; padding-left:30px; margin-bottom:35px;}
.sidebar nav {display:flex; flex-direction:column;}
.sidebar nav a {padding:14px 30px; display:flex; align-items:center; text-decoration:none; color:#333; transition:all 0.2s; font-size:1em; border-left:3px solid transparent;}
.sidebar nav a i {margin-right:15px; font-size:1.2em;}
.sidebar nav a:hover, .sidebar nav a.active {background:#e5f3e9; color:#28a745; font-weight:600; border-left:3px solid #28a745;}
.logout-section {margin-top:auto; padding-bottom:20px; border-top:1px solid #e5f3e9;}
.logout-section a {padding:14px 30px; display:flex; align-items:center; text-decoration:none; color:#dc3545; transition:all 0.2s; font-size:1em; font-weight:600;}
.logout-section a i {margin-right:15px; font-size:1.2em;}
.logout-section a:hover {background:#ffe5e5; color:#b02a37;}
.main-content {margin-left:230px; display:flex; flex-direction:column; min-height:100vh;}
.header {background:#fff; padding:20px 40px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e5f3e9; position:sticky; top:0; z-index:10;}
.header .title {font-size:1.5em; font-weight:600; color:#222;}
.header .actions {display:flex; align-items:center; gap:25px;}
.header .profile {display:flex; align-items:center; background:#e5f3e9; padding:6px 14px; border-radius:20px; gap:10px;}
.header .profile img {width:34px; height:34px; border-radius:50%; object-fit:cover; border:2px solid #28a745;}
.add-btn {background:var(--green); color:#fff; padding:10px 18px; border:none; border-radius:8px; font-weight:600; font-size:.95rem; cursor:pointer; transition:0.2s;}
.add-btn:hover {background:#218838;}
.content {background:#fff; margin:24px 32px; padding:20px 28px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.02);}
.content-header {display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;}
.content-header h2 {font-size:1.4rem; font-weight:600;}
table {width:100%; border-collapse:collapse;}
th, td {padding:16px 14px; text-align:left; font-size:.95rem;}
th {background:var(--bg); font-weight:600; color:var(--text-light); border-bottom:1px solid var(--border);}
tr:not(:last-child) td {border-bottom:1px solid var(--border);}
.badge {padding:6px 12px; border-radius:14px; font-weight:600; font-size:.85rem;}
.badge.active {background:#d4edda; color:#218838;}
.badge.inactive {background:#f8d7da; color:#c82333;}
.actions i {font-size:1.1rem; margin-right:10px; cursor:pointer; transition:transform 0.2s ease;}
.actions i:hover {transform:scale(1.15);}
.actions .fa-edit {color:#007bff;}
.actions .fa-trash {color:#dc3545;}
@media(max-width:900px){.sidebar{width:70px;} .sidebar h1, .sidebar nav a span{display:none;} .main{margin-left:70px;}}
@media(max-width:600px){.sidebar{display:none;} .main{margin-left:0;}}

/* MODAL STYLE SAME FOR ADD + EDIT */
.modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.45);
    backdrop-filter: blur(2px);
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal > div {
    background: #ffffff;
    width: 520px;
    max-width: 92%;
    padding: 28px 34px;
    border-radius: 14px;
    position: relative;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    animation: pop .25s ease-out;
}

/* Title inside modal */
.modal h3 {
    font-size: 1.45rem;
    font-weight: 700;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal h3 i {
    color: var(--green);
    font-size: 1.3rem;
}

/* Close button (X) */
.modal span {
    position: absolute;
    top: 14px;
    right: 18px;
    font-size: 1.4rem;
    cursor: pointer;
    color: #444;
    font-weight: 700;
    transition: 0.2s;
}

.modal span:hover {
    color: #000;
    transform: scale(1.15);
}

/* Inputs */
.modal input,
.modal textarea {
    width: 100%;
    padding: 12px 14px;
    margin-bottom: 14px;
    border-radius: 10px;
    font-size: 1rem;
    border: 1px solid #d8d8d8;
    background: #f7f9f8;
    transition: 0.3s;
}

.modal input:focus,
.modal textarea:focus {
    border-color: var(--green);
    outline: none;
    background: #fff;
}

/* Textarea height */
.modal textarea {
    resize: none;
    height: 95px;
}

/* Buttons bottom */
.modal .btns {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 10px;
}

.modal .btns button {
    border: none;
    padding: 10px 18px;
    border-radius: 10px;
    font-size: .95rem;
    font-weight: 600;
    cursor: pointer;
}

.modal .btns .cancel {
    background: #e5e5e5;
    color: #444;
}

.modal .btns .cancel:hover {
    background: #d1d1d1;
}

.modal .btns .save {
    background: var(--green);
    color: #fff;
}

.modal .btns .save:hover {
    background: #218838;
}

/* Small pop animation */
@keyframes pop {
    0% { transform: scale(0.95); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}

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
<a href="reward_report.php"><i class="fas fa-gift"></i> <span>Rewards</span></a>
<a href="admin_notif.php" class="active"><i class="fas fa-bell"></i> <span>Notifications</span></a>
<a href="toRep.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
<a href="donations.php"><i class="fas fa-hand-holding-heart"></i> <span>Donations</span></a>
</nav>
<div class="logout-section">
<a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
</aside>

<div class="main-content">
<div class="header">
<div class="title">Notifications</div>
<div class="actions">
<div class="notification"><i class="fas fa-bell"></i><span class="dot"></span></div>
<div class="profile">
<img src="https://randomuser.me/api/portraits/men/30.jpg" alt="">
<span><?php echo htmlspecialchars($admin_name); ?></span>
</div>
</div>
</div>

<section class="content">
<div class="content-header">
<h2>Push Notification List</h2>
<button class="add-btn"><i class="fas fa-plus"></i> Add Push Notification</button>
</div>

<!-- Add Modal -->
<div id="addNotificationModal" class="modal">
<div>
<h3><i class="fas fa-plus-circle"></i> Add Push Notification</h3>
<form method="POST" action="">
<input type="text" name="title" placeholder="Title Name" required>
<textarea name="description" placeholder="Description" required></textarea>
<input type="date" name="active_from" required>
<input type="date" name="active_to" required>
<div class="btns">
<button type="button" class="cancel" onclick="closeAddModal()">Cancel</button>
<button type="submit" class="save" name="add_notification">Add</button>
</div>
</form>
<span onclick="closeAddModal()">&times;</span>
</div>
</div>

<!-- Edit Modal -->
<div id="editNotificationModal" class="modal">
<div>
<h3><i class="fas fa-pen-to-square"></i> Edit Push Notification</h3>
<form method="POST" action="">
<input type="hidden" name="id" id="edit_id">
<input type="text" name="title" id="edit_title" placeholder="Title Name" required>
<textarea name="description" id="edit_description" placeholder="Description" required></textarea>
<input type="date" name="active_from" id="edit_active_from" required>
<input type="date" name="active_to" id="edit_active_to" required>
<div class="btns">
<button type="button" class="cancel" onclick="closeEditModal()">Cancel</button>
<button type="submit" class="save" name="edit_notification">Update</button>
</div>
</form>
<span onclick="closeEditModal()">&times;</span>
</div>
</div>

<!-- Table -->
<table>
<thead>
<tr>
<th>ID</th><th>Title Name</th><th>Description</th><th>Active From</th><th>Active To</th><th>Status</th><th>Actions</th>
</tr>
</thead>
<tbody>
<?php
$query = $conn->query("SELECT * FROM push_notifications ORDER BY id DESC");
if($query->num_rows > 0){
    while($row = $query->fetch_assoc()){
        $badge_class = ($row['status']=='Active')?'active':'inactive';
        echo "<tr>
        <td>#".$row['id']."</td>
        <td>".htmlspecialchars($row['title'])."</td>
        <td>".htmlspecialchars($row['description'])."</td>
        <td>".date('d M, Y', strtotime($row['active_from']))."</td>
        <td>".date('d M, Y', strtotime($row['active_to']))."</td>
        <td><span class='badge $badge_class'>".$row['status']."</span></td>
        <td class='actions'>
        <i class='fas fa-edit' title='Edit' onclick='openEditModal(".json_encode($row).")'></i>
        <i class='fas fa-trash' title='Delete' onclick='confirmDelete(".$row['id'].")'></i>
        </td>
        </tr>";
    }
}else{
    echo "<tr><td colspan='7' style='text-align:center;'>No notifications found</td></tr>";
}
?>
</tbody>
</table>
</section>
</div>

<script>
const addBtn = document.querySelector(".add-btn");
const addModal = document.getElementById("addNotificationModal");
const editModal = document.getElementById("editNotificationModal");

addBtn.addEventListener("click", ()=> addModal.style.display="flex");
function closeAddModal(){ addModal.style.display="none"; }
function closeEditModal(){ editModal.style.display="none"; }

// Edit
function openEditModal(data){
    editModal.style.display="flex";
    document.getElementById("edit_id").value = data.id;
    document.getElementById("edit_title").value = data.title;
    document.getElementById("edit_description").value = data.description;
    document.getElementById("edit_active_from").value = data.active_from;
    document.getElementById("edit_active_to").value = data.active_to;
}

// Delete
function confirmDelete(id){
    if(confirm("Are you sure you want to remove this notification?")){
        window.location="?delete_id="+id;
    }
}

// Highlight current sidebar
document.addEventListener("DOMContentLoaded", function(){
    const links=document.querySelectorAll(".sidebar nav a");
    const currentPage=window.location.pathname.split("/").pop();
    links.forEach(link=>{ if(link.getAttribute("href")===currentPage) link.classList.add("active"); });
});
</script>
</body>
</html>
