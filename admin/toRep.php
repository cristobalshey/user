<?php
session_start();
include('connect.php'); // your DB connection

// Redirect if not logged in
if(!isset($_SESSION['admin_id'])){
    header("Location: index.html");
    exit();
}




// ==============================================
// FETCH ALL VERIFIED USERS (verification_status = 'done')
// ==============================================
$users = [];
$stmt = $conn->prepare("
    SELECT u.user_id, u.first_name, u.last_name
    FROM users u
    INNER JOIN user_info ui ON u.user_id = ui.user_id
    WHERE ui.verification_status = 'verified'
    ORDER BY u.first_name ASC
");

$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $initials = strtoupper($row['first_name'][0] . $row['last_name'][0]);
    $color = sprintf('#%06X', mt_rand(0, 0xFFFFFF));
    $users[] = [
        'id' => $row['user_id'],
        'name' => $row['first_name'] . " " . $row['last_name'],
        'initials' => $initials,
        'color' => $color
    ];
}

// This chat window is for ALL USERS, no selection.
// ==============================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>EcoTrack — Chat</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
:root{
  --green:#28a745;
  --green-600:#2fa64d;
  --light:#f7f9f8;
  --muted:#6b6b6b;
  --card:#fff;
  --shadow:0 6px 22px rgba(40,167,69,0.06);
}
*{box-sizing:border-box;font-family:'Segoe UI',Roboto,Arial,sans-serif}
body{margin:0;background:var(--light);color:#111;min-height:100vh}
/* sidebar */
.sidebar{width:230px;background:#fff;border-right:1px solid #e5f3e9;display:flex;flex-direction:column;padding-top:30px;position:fixed;height:100vh;box-shadow:2px 0 10px rgba(40,167,69,0.05);z-index:10}
.sidebar h1{font-size:1.6em;font-weight:700;color:var(--green);padding-left:30px;margin-bottom:35px}
.sidebar nav{display:flex;flex-direction:column}
.sidebar nav a{padding:14px 30px;display:flex;align-items:center;text-decoration:none;color:#333;transition:all 0.2s;font-size:1em;border-left:3px solid transparent}
.sidebar nav a i{margin-right:15px;font-size:1.2em}
.sidebar nav a:hover,.sidebar nav a.active{background:#e5f3e9;color:var(--green);font-weight:600;border-left:3px solid var(--green)}
.logout-section{margin-top:auto;padding-bottom:20px;border-top:1px solid #e5f3e9}
.logout-section a{padding:14px 30px;display:flex;align-items:center;text-decoration:none;color:#dc3545;transition:all 0.2s;font-size:1em;font-weight:600}
.logout-section a i{margin-right:15px;font-size:1.2em}
.logout-section a:hover{background:#ffe5e5;color:#b02a37}

/* main content */
.main{margin-left:230px;padding:20px;display:flex;gap:20px;align-items:stretch;min-height:calc(100vh - 40px)}
.contacts-col{width:300px;display:flex;flex-direction:column;gap:12px}
.contacts-card{background:var(--card);border-radius:12px;padding:12px;box-shadow:var(--shadow);display:flex;flex-direction:column;overflow:hidden}
.contact-list{overflow:auto;max-height:calc(100vh - 220px);padding-right:6px}
.contact-item{display:flex;gap:12px;align-items:center;padding:10px;border-radius:10px;cursor:pointer;text-decoration:none;color:inherit}
.contact-item:hover{background:#f6fbf6}
.contact-item.active{background:#eaf7ec;border-left:3px solid var(--green);padding-left:8px}
.c-avatar{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-weight:700}
.c-meta{flex:1}
.c-name{font-weight:700}

/* chat */
.chat-col{flex:1;display:flex;flex-direction:column;gap:12px}
.chat-card{background:var(--card);border-radius:12px;padding:12px;box-shadow:var(--shadow);display:flex;flex-direction:column;height:calc(100vh - 56px - 48px)}
.messages{flex:1;padding:18px;overflow:auto;display:flex;flex-direction:column;gap:12px}
.msg-row{display:flex;gap:10px;align-items:flex-end}
.msg-row.left{justify-content:flex-start}
.msg-row.right{justify-content:flex-end}
.msg-bubble{max-width:68%;padding:10px 14px;border-radius:16px;box-shadow:0 6px 12px rgba(0,0,0,0.03);position:relative;font-size:0.95rem}
.msg-bubble.left{background:#f2f7f3;color:#111;border-bottom-left-radius:6px}
.msg-bubble.right{background:linear-gradient(180deg,var(--green),var(--green-600));color:#fff;border-bottom-right-radius:6px}
.msg-meta{font-size:0.78rem;color:#6b6b6b;margin-top:6px}
.msg-avatar{width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700}

/* chat input */
.chat-input{display:flex;flex-direction:column;gap:8px;padding:12px;border-top:1px solid #eef6ef;background:linear-gradient(to top, rgba(255,255,255,0.95), rgba(255,255,255,0.6))}
.chat-input .input-row{display:flex;gap:8px;align-items:center}
.chat-input textarea{flex:1;resize:none;height:44px;padding:10px;border-radius:10px;border:1px solid #e8f3ea;outline:none}
.chat-input .btn{background:var(--green);color:white;border:none;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:700}

/* responsiveness */
@media (max-width:980px){.contacts-col{display:none}.chat-card{height:calc(100vh - 24px)}}

</style>

</head>
<body>

<aside class="sidebar">
  <h1>EcoTrack</h1>
  <nav>
    <a href="admin_dash.php"><i class="fas fa-gauge"></i> Dashboard</a>
    <a href="user_management.php"><i class="fas fa-users"></i> User Management</a>
    <a href="admin_management.php"><i class="fas fa-user-shield"></i> Admin Management</a>
    <a href="engagement.php"><i class="fas fa-chart-line"></i> Engagement Report</a>
    <a href="waste_report.php"><i class="fas fa-recycle"></i> Waste Report</a>
    <a href="project_creation.php"><i class="fas fa-leaf"></i> Project Creation</a>
    <a href="reward_report.php"><i class="fas fa-gift"></i> Rewards</a>
    <a href="admin_notif.php"><i class="fas fa-bell"></i> Notifications</a>
    <a href="chat.php" class="active"><i class="fas fa-comments"></i> Chat</a>
    <a href="donations.php"><i class="fas fa-hand-holding-heart"></i> Donations</a>
  </nav>
  <div class="logout-section"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>

<main class="main">
<!-- CONTACT LIST -->
<div class="contacts-col">
  <div class="contacts-card">
    <strong>Messages</strong>
   <div class="contact-list" id="contactList">
<?php
if (count($users) === 0) {
    echo '<p style="padding:10px;color:#666;font-size:14px;">No verified users found.</p>';
} else {
    foreach ($users as $u) {
        echo '<div class="contact-item" data-userid="'.$u['id'].'">';
        echo '<div class="c-avatar" style="background:'.$u['color'].';">'.$u['initials'].'</div>';
        echo '<div class="c-meta">';
        echo '<div class="c-name">'.htmlspecialchars($u['name']).'</div>';
        echo '<small>'.$u['id'].'</small>';
        echo '</div></div>';
    }
}
?>
</div>

  </div>
</div>

  <!-- CHAT WINDOW -->
  <div class="chat-col">
    <div class="chat-card">

      <div class="messages" id="messages"></div>

      <form class="chat-input" onsubmit="sendMessage(); return false;">
        <div class="input-row">
          <textarea id="inputMsg" placeholder="Type a message..."></textarea>
          <button type="submit" id="sendBtn" class="btn">Send</button>
        </div>
      </form>

    </div>
  </div>

</main>

<script>
let selectedUserId = null;

document.querySelectorAll('.contact-item').forEach(item => {
    item.addEventListener('click', () => {
        document.querySelectorAll('.contact-item').forEach(i => i.classList.remove('active'));
        item.classList.add('active');

        selectedUserId = item.getAttribute('data-userid');
        loadMessages();
    });
});

function loadMessages() {
    if (!selectedUserId) {
        document.getElementById('messages').innerHTML = '<p style="color:#666;">Select a user to view messages.</p>';
        return;
    }

    fetch('load_reply.php?user_id=' + encodeURIComponent(selectedUserId))
    .then(res => res.json())
    .then(data => {
        let html = '';
        data.forEach(msg => {
            const align = msg.sender === 'admin' ? 'right' : 'left';
            html += `
                <div class="msg-row ${align}">
                    <div class="msg-bubble ${align}">
                        ${msg.message}
                        <div class="msg-meta">${msg.sent_at}</div>
                    </div>
                </div>
            `;
        });
        const box = document.getElementById('messages');
        box.innerHTML = html;
        box.scrollTop = box.scrollHeight;
    });
}

function sendMessage() {
    if (!selectedUserId) {
        alert('Select a user first.');
        return;
    }

    const msg = document.getElementById('inputMsg').value.trim();
    if (!msg) return;

    const formData = new FormData();
    formData.append('message', msg);
    formData.append('user_id', selectedUserId);

    fetch('save_reply.php', { method: 'POST', body: formData })
    .then(res => res.text())
    .then(data => {
        if (data === 'OK') {
            document.getElementById('inputMsg').value = '';
            loadMessages();
        } else {
            alert('Failed: ' + data);
        }
    });
}

</script>

</body>
</html>
