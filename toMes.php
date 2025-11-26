<?php
include('connect.php');
session_start();

if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
  exit;
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>EcoChat</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>

body{
    margin:0;
    font-family:'Poppins',sans-serif;
    display:flex;
    flex-direction:column;
    height:100vh;
    background:#f5f5f7;
}

/* Top Bar */
.top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:12px 15px;
    background:white;
    border-bottom:1px solid #e5e5e5;
    position:sticky;
    top:0;
    z-index:10;
    height:52px;
}

/* Back button */
.back-icon{
    font-size:20px;
    color:#2ecc71;
    cursor:pointer;
    padding:8px;
    border-radius:10px;
}

/* Center EcoTrack icon */
.logo-center{
    position:absolute;
    left:50%;
    transform:translateX(-50%);
    font-weight:600;
    font-size:18px;
    color:#2ecc71;
    display:flex;
    align-items:center;
    gap:6px;
}

.logo-center i{
    font-size:18px;
    color:#2ecc71;
}

/* Messages Section */
.messages{
    flex:1;
    overflow-y:auto;
    padding:15px 12px;
    display:flex;
    flex-direction:column;
    gap:8px;
}

/* Row */
.row{
    display:flex;
    align-items:flex-end;
    width:100%;
}

/* USER side (right) */
.row.user{
    justify-content:flex-end;
}

/* ADMIN avatar */
.avatar{
    width:32px;
    height:32px;
    border-radius:50%;
    background:#d3f8d3;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#2f9e44;
    margin-right:6px;
    font-size:14px;
}

/* Message bubbles */
.bubble{
    padding:10px 14px;
    border-radius:18px;
    max-width:75%;
    font-size:14px;
    line-height:1.35;
    word-wrap:break-word;
}

/* USER bubble = GREEN */
.bubble.user{
    background:#2ecc71;
    color:white;
    border-bottom-right-radius:5px;
}

/* ADMIN bubble */
.bubble.admin{
    background:white;
    color:#111;
    border:1px solid #e5e5ea;
    border-bottom-left-radius:5px;
}

/* Timestamp */
.meta{
    font-size:11px;
    color:#888;
    margin-top:3px;
    margin-left:5px;
}

/* Composer */
.composer{
    display:flex;
    padding:10px;
    gap:8px;
    border-top:1px solid #ddd;
    background:white;
}

.composer input{
    flex:1;
    padding:10px 14px;
    border-radius:20px;
    border:1px solid #ccc;
    outline:none;
    font-size:14px;
}

/* Send button GREEN */
.composer button{
    background:#2ecc71;
    color:#fff;
    border:none;
    padding:10px 14px;
    border-radius:20px;
    cursor:pointer;
}


</style>
</head>
<body>
<div class="top">

    <!-- Left Icon -->
    <i class="fas fa-arrow-left back-icon" onclick="window.location.href='profileDash.php'"></i>


    <!-- Center EcoTrack Icon -->
    <div class="logo-center">
        <i class="fa-solid fa-recycle"></i>
        EcoTrack
    </div>

    <!-- Right empty -->
    <div style="width:24px;"></div>

</div>


<div class="messages" id="messages"></div>

<div class="composer">
    <input type="text" id="inputMsg" placeholder="Type a message...">
    <button type="button" id="sendBtn"><i class="fa-solid fa-paper-plane"></i></button>
</div>


<script>
// Load all messages on page load
loadMessages();

function loadMessages() {
    fetch("load_messages.php")
    .then(res => res.text())
    .then(html => {
        document.getElementById("messages").innerHTML = html;
        document.getElementById("messages").scrollTop = document.getElementById("messages").scrollHeight;
    });
}

document.getElementById("sendBtn").addEventListener("click", sendMessage);

function sendMessage() {
    const msg = document.getElementById("inputMsg").value.trim();
    if (!msg) return;

    const formData = new FormData();
    formData.append("message", msg);

    fetch("save_message.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.text())
    .then(data => {
        if (data === "OK") {
            document.getElementById("inputMsg").value = "";
            loadMessages();
        } else {
            alert("Failed to send message");
        }
    });
}
</script>

</body>
</html>
