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

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Project Creation | EcoTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
:root{
  --green:#28a745;
  --light-green:#e5f3e9;
  --red:#dc3545;
  --gray:#f8faf9;
  --text:#333;
  --fab-size:64px;
  --fab-mini:44px;
}
*{box-sizing:border-box;font-family:'Segoe UI', Tahoma, sans-serif}
body{margin:0;background:var(--gray);display:flex;min-height:100vh;color:var(--text);}
/* SIDEBAR */
.sidebar {
  width: 230px;
  background: #ffffff;
  border-right: 1px solid #e5f3e9;
  display: flex;
  flex-direction: column;
  padding-top: 30px;
  position: fixed;
  height: 100vh;
  box-shadow: 2px 0 10px rgba(40,167,69,0.05);
}
.sidebar h1 {
  font-size: 1.6em;
  font-weight: 700;
  color: #28a745;
  padding-left: 30px;
  margin-bottom: 35px;
}
.sidebar nav {
  display: flex;
  flex-direction: column;
}
.sidebar nav a {
  padding: 14px 30px;
  display: flex;
  align-items: center;
  text-decoration: none;
  color: #333;
  transition: all 0.2s;
  font-size: 1em;
  border-left: 3px solid transparent;
}
.sidebar nav a i {
  margin-right: 15px;
  font-size: 1.2em;
}
.sidebar nav a:hover,
.sidebar nav a.active {
  background: #e5f3e9;
  color: #28a745;
  font-weight: 600;
  border-left: 3px solid #28a745;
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

.main-content {
  margin-left: 230px;
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  padding-left: 20px; /* Add extra space */
}



/* Filters */
.filters{display:flex;gap:10px;margin-bottom:18px}
.filter-btn{
  background:var(--light-green);border:none;padding:8px 16px;cursor:pointer;font-weight:600;color:var(--green);border-radius:6px;transition:.18s;
}
.filter-btn.active,.filter-btn:hover{background:var(--green);color:#fff}
/* Project area */
.projects-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;margin-top:10px}
.project-card{background:#fff;padding:14px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.05);border-left:6px solid var(--green);display:flex;flex-direction:column;gap:8px}
.project-meta{display:flex;justify-content:space-between;align-items:center;gap:10px}
.project-type{font-weight:700;color:#fff;padding:6px 10px;border-radius:999px;font-size:.8rem}
.type-trivia{background:#20a8a0}
.type-mission{background:#ff8c42}
.type-quiz{background:#6f42c1}
.project-title{font-weight:700;color:var(--green);margin:0}
.project-desc{font-size:.95rem;margin:0;color:#444}
.project-dates{font-size:.85rem;color:#666}
.project-actions{display:flex;gap:8px;margin-top:auto}
.btn{padding:8px 10px;border-radius:6px;border:none;cursor:pointer;font-weight:600}
.btn-view{background:var(--light-green);color:var(--green)}
.btn-delete{background:var(--red);color:#fff}
/* Empty state */
.empty { background:#fff;padding:20px;border-radius:8px;text-align:center;color:#666;box-shadow:0 2px 8px rgba(0,0,0,0.03) }
/* Modal */
/* BACKDROP (blur background) */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 1200;
  backdrop-filter: blur(2px); /* BLUR PAGE */
}

.modal-backdrop.active {
  display: flex;
}

/* MODAL WINDOW */
.modal {
  background: #fff;
  padding: 20px;
  border-radius: 10px;
  max-width: 720px;
  width: 95%;
  box-shadow: 0 8px 30px rgba(0,0,0,0.15);
  max-height: 90vh;
  overflow-y: auto;
  position: relative;
}

.modal h3{margin-top:0;color:var(--green)}
.modal form{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.modal form .full{grid-column:1/-1}
.modal label{font-weight:700;font-size:.9rem}
.modal input, .modal textarea, .modal select{padding:8px;border:1px solid #ddd;border-radius:6px;width:100%;background:#fbfbfb}
.modal textarea{min-height:90px;resize:vertical}
.modal .actions{display:flex;gap:10px;justify-content:flex-end;margin-top:12px}
.modal .actions .btn{padding:10px 14px}
/* QR canvas in details modal */
.qr-canvas{margin-top:10px;text-align:center}
/* Floating Action Button (FAB) */
.fab-wrap{position:fixed;right:26px;bottom:26px;z-index:1300}
.fab{
  width:var(--fab-size);height:var(--fab-size);border-radius:999px;background:var(--green);display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;box-shadow:0 8px 20px rgba(40,167,69,0.25);cursor:pointer;border:none;transition:transform .18s ease;
}
.fab.rotate{transform:rotate(45deg)}
/* mini action buttons */
.fab-actions{position:absolute;right:0;bottom:0;width:var(--fab-size);height:var(--fab-size);pointer-events:none}
.fab-action{
  position:absolute;right:calc((var(--fab-size) - var(--fab-mini))/2);bottom:calc((var(--fab-size) - var(--fab-mini))/2);
  width:var(--fab-mini);height:var(--fab-mini);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;border:none;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,0.12);pointer-events:auto;
  transform:translate(0,0) scale(.01);opacity:0;transition:transform .35s cubic-bezier(.2,.9,.3,1),opacity .18s;
}
.fab-action.trivia{background:#20a8a0}
.fab-action.mission{background:#ff8c42}
.fab-action.quiz{background:#6f42c1}
.fab-wrap.open .fab-action.trivia{transform:translate(-70px,-10px) scale(1);opacity:1}
.fab-wrap.open .fab-action.mission{transform:translate(-18px,-82px) scale(1);opacity:1}
.fab-wrap.open .fab-action.quiz{transform:translate(50px,-40px) scale(1);opacity:1}
.question-block input,
.question-block select {
  margin-bottom: 6px;
}
.choice-group {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}
body.modal-open {
  overflow: hidden;
}
@media (max-width:720px){
  .modal form{grid-template-columns:1fr}
  .project-card{padding:12px}
}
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
</style>
</head>
<body>
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <h1>EcoTrack</h1>
      <nav>
      <a href="admin_dash.php"><i class="fas fa-gauge"></i> <span>Dashboard</span></a>
      <a href="user_management.php" class="active"><i class="fas fa-users"></i> <span>User Management</span></a>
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
      <div class="title">Project Management</div>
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

  <div class="filters">
    <button class="filter-btn active" data-filter="all">All</button>
    <button class="filter-btn" data-filter="active">Active</button>
    <button class="filter-btn" data-filter="upcoming">Upcoming</button>
    <button class="filter-btn" data-filter="expired">Expired</button>
  </div>

  <div id="projectsContainer" class="projects-grid"></div>
  <div id="emptyHint" class="empty" style="display:none;margin-top:16px;">
    No projects yet. Click the green + button at the bottom-right to create a Trivia, Mission, or Quiz.
  </div>
</div>

<!-- DETAILS / QR Modal -->
<div id="detailModal" class="modal-backdrop" role="dialog" aria-hidden="true">
  <div class="modal" aria-modal="true">
    <h3 id="detailTitle">Project Details</h3>
    <div id="detailBody"></div>
    <div class="actions" style="display:flex;justify-content:flex-end;margin-top:14px">
      <button class="btn" onclick="closeDetail()">Close</button>
    </div>
  </div>
</div>
<!-- Toast Container -->
<div id="toastContainer" style="position:fixed;bottom:20px;right:20px;z-index:1500"></div>

<!-- FORM MODAL -->
<div id="formModal" class="modal-backdrop" role="dialog" aria-hidden="true">
  <div class="modal" aria-modal="true">
    <h3 id="formModalTitle">Create Project</h3>
    <!-- Trivia form -->
    <form id="formTrivia" style="display:none" onsubmit="submitForm(event,'Trivia')">
      <label class="full">Trivia Title</label>
      <input class="full" id="triviaTitle" required>
      <label class="full">Description</label>
      <textarea class="full" id="triviaDesc" required></textarea>
      <label>Launch Date</label>
      <input type="date" id="triviaStart" required>
      <label>End Date</label>
      <input type="date" id="triviaEnd" required>
      <div class="full actions">
        <button type="button" class="btn" onclick="closeForm()">Cancel</button>
        <button type="submit" class="btn" style="background:var(--green);color:#fff">Create Trivia</button>
      </div>
    </form>

    <!-- Mission form -->
    <form id="formMission" style="display:none" onsubmit="submitForm(event,'Mission')">
      <label class="full">Mission Title</label>
      <input class="full" id="missionTitle" required>
      <label class="full">Description / Tasks</label>
      <textarea class="full" id="missionDesc" required></textarea>
      <label>Waste Type (for points)</label>
      <select id="missionWaste" required>
        <option value="">-- Select Waste Material --</option>
        <option value="80">White (Used) Paper - 80 pts/kg</option>
        <option value="20">Corrugated Cardboard - 20 pts/kg</option>
        <option value="40">Newspaper - 40 pts/kg</option>
        <option value="10">Mixed Paper - 10 pts/kg</option>
        <option value="160">PET Bottles (clean) - 160 pts/kg</option>
        <option value="120">PET Bottles (unclean) - 120 pts/kg</option>
        <option value="50">Aluminum Cans - 50 pts/kg</option>
        <option value="10">HDPE (Sibakin) Plastic - 10 pts/kg</option>
        <option value="50">LDPE Plastic (lids) - 50 pts/kg</option>
        <option value="100">Engineering Plastics - 100 pts/kg</option>
        <option value="1500">Copper Wire - 1500 pts/kg</option>
        <option value="900">Steel (Iron alloys) - 900 pts/kg</option>
        <option value="600">Stainless Steel - 600 pts/kg</option>
        <option value="30">Tin Cans - 30 pts/kg</option>
        <option value="10">Glass Cullets - 10 pts/kg</option>
        <option value="140">Scrap Metal - 140 pts/kg</option>
        <option value="150">Hard Plastic - 150 pts/kg</option>
        <option value="100">Plastic Bottles (informal) - 100 pts/kg</option>
        <option value="40">Cardboard (informal) - 40 pts/kg</option>
        <option value="20">Plastic Sachet - 20 pts/kg</option>
      </select>
      <label>Weight (kg)</label>
      <input type="number" id="missionWeight" min="0" step="0.1" value="0" required>
      <label>Points (auto)</label>
      <input id="missionPoints" readonly value="0">
      <label class="full"><small>Code will be auto-generated</small></label>
      <label>Launch Date</label>
      <input type="date" id="missionStart" required>
      <label>End Date</label>
      <input type="date" id="missionEnd" required>
      <div class="full actions">
        <button type="button" class="btn" onclick="closeForm()">Cancel</button>
        <button type="submit" class="btn" style="background:var(--green);color:#fff">Create Mission</button>
      </div>
    </form>

    <!-- Quiz form -->
    <form id="formQuiz" style="display:none" onsubmit="submitForm(event,'Quiz')">
      <label class="full">Quiz Title</label>
      <input class="full" id="quizTitle" required>
      <label class="full">Description</label>
      <textarea class="full" id="quizDesc" required></textarea>
      <label>Points per correct (number)</label>
      <input type="number" id="quizPoints" min="0" value="10" required>
      <label>Total Points (auto)</label>
      <input id="quizTotalPoints" readonly value="0">
      <label>Launch Date</label>
      <input type="date" id="quizStart" required>
      <label>End Date</label>
      <input type="date" id="quizEnd" required>
      <!-- Quiz Question Section -->
      <div class="full" style="margin-top:12px;">
        <h4>Quiz Questions</h4>
        <div id="questionsContainer"></div>
        <button type="button" class="btn" id="addQBtn" style="background:var(--green);color:#fff;margin-top:8px;" onclick="addQuestion()">
          + Add Question
        </button>
      </div>
      <div class="full actions" style="margin-top:16px;">
        <button type="button" class="btn" onclick="closeForm()">Cancel</button>
        <button type="submit" class="btn" style="background:var(--green);color:#fff">Create Quiz</button>
      </div>
    </form>
  </div>
</div>

  <!-- Floating Action Button -->
  <div class="fab-wrap" id="fabWrap">
    <div class="fab-actions">
      <button class="fab-action trivia" title="Create Trivia" onclick="openForm('Trivia')"><i class="fas fa-puzzle-piece"></i></button>
      <button class="fab-action mission" title="Create Mission" onclick="openForm('Mission')"><i class="fas fa-broom"></i></button>
      <button class="fab-action quiz" title="Create Quiz" onclick="openForm('Quiz')"><i class="fas fa-brain"></i></button>
    </div>
    <button class="fab" id="fabBtn" aria-label="Create project">+</button>
  </div>
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<script>
// ---------------- GLOBALS ----------------
const projects = [];
let currentFilter = 'all';
const container = document.getElementById('projectsContainer');
const emptyHint = document.getElementById('emptyHint');
const modal = document.getElementById('formModal');
const title = document.getElementById('formModalTitle');

// ---------------- FORMAT DATE ----------------
function fmt(dateStr){
  if(!dateStr) return '-';
  const d = new Date(dateStr+'T00:00:00');
  return d.toLocaleDateString();
}

// ---------------- COMPUTE STATUS ----------------
function computeStatus(start,end){
  const now = new Date();
  const s = start ? new Date(start+'T00:00:00') : null;
  const e = end ? new Date(end+'T23:59:59') : null;
  if(s && s > now) return 'upcoming';
  if(e && e < now) return 'expired';
  return 'active';
}

// ---------------- GENERATE RANDOM CODE ----------------
function generateRandomCode(type){
  const prefix = type==='Mission' ? 'MSN' : type==='Trivia' ? 'TRV' : 'QZ';
  const randomNum = Math.floor(10000 + Math.random()*90000);
  return `ET-${prefix}-${randomNum}`;
}

// ---------------- LOAD PROJECTS ----------------
function loadProjects(){
  fetch('get_projects.php')
    .then(res=>res.json())
    .then(data=>{
      projects.length = 0; // clear previous
      data.forEach(p=>{
        projects.push({
          ...p,
          status: computeStatus(p.start, p.end)
        });
      });
      renderProjects();
    });
}

// ---------------- RENDER PROJECTS ----------------
function renderProjects(){
  container.innerHTML='';
  const filtered = projects.filter(p=>currentFilter==='all'?true:p.status===currentFilter);
  emptyHint.style.display = filtered.length===0 ? 'block':'none';
  
  filtered.forEach(p=>{
    const card = document.createElement('div');
    card.className = 'project-card';
    let typeClass = p.type==='Mission'?'type-mission':p.type==='Quiz'?'type-quiz':'type-trivia';
    card.innerHTML=`
      <div class="project-meta">
        <div style="display:flex;flex-direction:column">
          <span style="font-size:.85rem;color:#666">${p.type}</span>
          <h4 class="project-title">${p.title}</h4>
        </div>
        <span class="project-type ${typeClass}">${p.status}</span>
      </div>
      <p class="project-desc">${p.desc}</p>
      ${p.type==='Mission'?`<p>Waste Type: ${p.waste_type}<br>Weight: ${p.weight} kg</p>`:''}
      <div class="project-dates">Code: ${p.code}<br>Start: ${fmt(p.start)}<br>End: ${fmt(p.end)}</div>
      <div class="project-actions">
        <button class="btn btn-view" onclick="viewDetail(${p.id})">View</button>
        <button class="btn btn-delete" onclick="deleteProject(${p.id})">Delete</button>
      </div>`;
    container.appendChild(card);
  });
}

// ---------------- VIEW DETAIL ----------------
function viewDetail(id){
  const p = projects.find(x=>x.id===id); if(!p) return;
  const qrText=`EcoTrack | ${p.type} | ${p.title} | Code:${p.code} | Start:${p.start} | End:${p.end}`;
  const body=document.getElementById('detailBody');
  body.innerHTML=`
    <p><b>Type:</b> ${p.type}</p>
    <p><b>Code:</b> ${p.code}</p>
    <p><b>Description:</b> ${p.desc}</p>
    <p><b>Start:</b> ${fmt(p.start)} | <b>End:</b> ${fmt(p.end)}</p>
    <div class="qr-canvas"><canvas id="detailQR"></canvas></div>`;
  setTimeout(()=>{
    const canvas=document.getElementById('detailQR');
    QRCode.toCanvas(canvas, qrText, {width:220});
    const qrTextEl = document.createElement('div');
    qrTextEl.style.marginTop='8px';
    qrTextEl.style.fontSize='0.85rem';
    qrTextEl.style.color='#444';
    qrTextEl.textContent = qrText;
    canvas.parentElement.appendChild(qrTextEl);
  },30);
  document.getElementById('detailModal').classList.add('active');
}

function closeDetail(){
  document.getElementById('detailModal').classList.remove('active');
}

function deleteProject(id){
  const p = projects.find(p=>p.id===id);
  if(!p) return;

  // Create a small confirmation div
  const confirmDiv = document.createElement('div');
  confirmDiv.style.position = 'fixed';
  confirmDiv.style.top = '50%';
  confirmDiv.style.left = '50%';
  confirmDiv.style.transform = 'translate(-50%,-50%)';
  confirmDiv.style.background = '#fff';
  confirmDiv.style.border = '1px solid #ccc';
  confirmDiv.style.borderRadius = '10px';
  confirmDiv.style.padding = '20px';
  confirmDiv.style.zIndex = '2000';
  confirmDiv.style.boxShadow = '0 8px 20px rgba(0,0,0,0.2)';
  confirmDiv.innerHTML = `
    <p>Are you sure you want to delete this <b>${p.type}</b>?</p>
    <p>"${p.title}"</p>
    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
      <button id="cancelDelete" class="btn" style="background:#ccc;color:#333">Cancel</button>
      <button id="confirmDelete" class="btn" style="background:#dc3545;color:#fff">Delete</button>
    </div>
  `;
  document.body.appendChild(confirmDiv);

  // Cancel
  document.getElementById('cancelDelete').onclick = ()=>{
    confirmDiv.remove();
  };

  // Confirm
  document.getElementById('confirmDelete').onclick = ()=>{
    fetch('delete_project.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({id, type: p.type})
    })
    .then(res=>res.json())
    .then(res=>{
      if(res.success){
        projects.splice(projects.findIndex(x=>x.id===id),1);
        renderProjects();
        showToast(`${p.type} "${p.title}" deleted successfully.`, 'success');
      } else {
        showToast(res.error || 'Error deleting project', 'error');
      }
      confirmDiv.remove();
    });
  };
}

function showToast(message, type='success', duration=3000){
  const toast = document.createElement('div');
  toast.textContent = message;
  toast.style.padding = '12px 18px';
  toast.style.marginTop = '10px';
  toast.style.borderRadius = '6px';
  toast.style.color = '#fff';
  toast.style.background = type==='success' ? '#28a745' : '#dc3545';
  toast.style.boxShadow = '0 4px 10px rgba(0,0,0,0.2)';
  toast.style.opacity = '0';
  toast.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
  document.getElementById('toastContainer').appendChild(toast);

  // Show toast
  setTimeout(()=>{ toast.style.opacity = '1'; toast.style.transform='translateY(-5px)'; }, 50);

  // Hide toast
  setTimeout(()=>{
    toast.style.opacity='0';
    toast.style.transform='translateY(0)';
    setTimeout(()=>toast.remove(), 300);
  }, duration);
}



// ---------------- OPEN / CLOSE FORM MODAL ----------------
function openForm(type){
  modal.classList.add('active');
  document.body.classList.add('modal-open');
  title.textContent=`Create ${type}`;
  document.querySelectorAll('#formModal form').forEach(f=>f.style.display='none');
  document.getElementById('form'+type).style.display='grid';

  if(type==='Quiz'){
    if(questionCount===0) addQuestion();
    updateQuizTotalPoints();
  }
}

function closeForm(){
  modal.classList.remove('active');
  document.body.classList.remove('modal-open');
}

// ---------------- SUBMIT FORM ----------------
function submitForm(e,type){
  e.preventDefault();
  let titleVal, desc, start, end, points=0, waste_type=null, weight=0, questions=[], total_points=0;
  const code = generateRandomCode(type);

  if(type==='Trivia'){
    titleVal = document.getElementById('triviaTitle').value;
    desc = document.getElementById('triviaDesc').value;
    start = document.getElementById('triviaStart').value;
    end = document.getElementById('triviaEnd').value;
  } else if(type==='Mission'){
    titleVal = document.getElementById('missionTitle').value;
    desc = document.getElementById('missionDesc').value;
    start = document.getElementById('missionStart').value;
    end = document.getElementById('missionEnd').value;
    waste_type = document.getElementById('missionWaste').options[document.getElementById('missionWaste').selectedIndex].text;
    weight = parseFloat(document.getElementById('missionWeight').value);
    points = parseFloat(document.getElementById('missionPoints').value);
  } else { // Quiz
    titleVal = document.getElementById('quizTitle').value;
    desc = document.getElementById('quizDesc').value;
    start = document.getElementById('quizStart').value;
    end = document.getElementById('quizEnd').value;
    points = parseFloat(document.getElementById('quizPoints').value);  // points_per_correct
    total_points = parseFloat(document.getElementById('quizTotalPoints').value);  // auto-calculated total

    document.querySelectorAll('.question-block').forEach(b=>{
      questions.push({
        question_text: b.querySelector(`input[name^="question"]`).value,
        A: b.querySelector(`input[name$="_A"]`).value,
        B: b.querySelector(`input[name$="_B"]`).value,
        C: b.querySelector(`input[name$="_C"]`).value,
        D: b.querySelector(`input[name$="_D"]`).value,
        correct: b.querySelector(`select[name$="_correct"]`).value,
        points_per_correct: points
      });
    });
  }

  fetch('create_project.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({
      type,
      title: titleVal,
      desc,
      start,
      end,
      points,
      total_points,  // Added for Quiz
      code,
      waste_type,
      weight,
      questions
    })
  })
  .then(res=>res.json())
  .then(res=>{
    if(res.success){
      alert(type+' created successfully!');
      closeForm();
      loadProjects();
    } else {
      alert('Error: '+(res.error||'Unknown error'));
    }
  })
  .catch(err=>alert('Error: '+err));
}


// ---------------- FILTER BUTTONS ----------------
document.querySelectorAll('.filter-btn').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    document.querySelectorAll('.filter-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    currentFilter = btn.dataset.filter;
    renderProjects();
  });
});

// ---------------- MISSION POINTS CALC ----------------
const waste = document.getElementById('missionWaste');
const weightInput = document.getElementById('missionWeight');
const pts = document.getElementById('missionPoints');
if(waste && weightInput && pts){
  function updatePoints(){
    const wasteVal = parseFloat(waste.value||0);
    const weightVal = parseFloat(weightInput.value||0);
    pts.value = isNaN(wasteVal*weightVal)?0:(wasteVal*weightVal).toFixed(1);
  }
  waste.addEventListener('change', updatePoints);
  weightInput.addEventListener('input', updatePoints);
}

// ---------------- QUIZ TOTAL POINTS CALC ----------------
function updateQuizTotalPoints(){
  const pointsInput = document.getElementById('quizPoints');
  const totalInput = document.getElementById('quizTotalPoints');
  const questionBlocks = document.querySelectorAll('.question-block');
  if(pointsInput && totalInput){
    const pointsPer = parseFloat(pointsInput.value) || 0;
    const numQuestions = questionBlocks.length;
    totalInput.value = (pointsPer * numQuestions).toFixed(1);
  }
}

// ---------------- FAB ----------------
const fabWrap = document.getElementById('fabWrap');
const fabBtn = document.getElementById('fabBtn');
fabBtn.addEventListener('click', ()=>{
  fabWrap.classList.toggle('open');
  fabBtn.classList.toggle('rotate');
});

// ---------------- QUIZ QUESTION BUILDER ----------------
let questionCount = 0;
function addQuestion(){
  questionCount++;
  const container = document.getElementById('questionsContainer');
  const block = document.createElement('div');
  block.className='question-block';
  block.style.border='1px solid #ccc';
  block.style.padding='12px';
  block.style.marginBottom='12px';
  block.style.borderRadius='10px';
  block.style.background='#f9f9f9';
  block.innerHTML=`
    <h5 style="margin-bottom:8px;">Question ${questionCount}</h5>
    <label>Question Text</label>
    <input class="full" name="question${questionCount}" placeholder="Enter your question here..." required>
    <label>Choice A</label>
    <input class="full" name="q${questionCount}_A" required>
    <label>Choice B</label>
    <input class="full" name="q${questionCount}_B" required>
    <label>Choice C</label>
    <input class="full" name="q${questionCount}_C" required>
    <label>Choice D</label>
    <input class="full" name="q${questionCount}_D" required>
    <label>Correct Answer</label>
    <select name="q${questionCount}_correct" required>
      <option value="">-- Select Correct Answer --</option>
      <option value="A">A</option>
      <option value="B">B</option>
      <option value="C">C</option>
      <option value="D">D</option>
    </select>
    <div style="text-align:right;margin-top:8px;">
      <button type="button" class="btn" style="background:#dc3545;color:#fff" onclick="removeQuestion(this)">Remove</button>
    </div>`;
  container.appendChild(block);
  updateQuizTotalPoints();
}

function removeQuestion(btn){
  btn.closest('.question-block').remove();
  questionCount--;
  updateQuizTotalPoints();
}

// ---------------- SIDEBAR ACTIVE LINK ----------------
document.addEventListener('DOMContentLoaded', ()=>{
  loadProjects();
  const links = document.querySelectorAll(".sidebar nav a");
  const currentPage = window.location.pathname.split("/").pop();
  links.forEach(link=>{
    const linkPage = link.getAttribute("href");
    if(linkPage === currentPage) link.classList.add("active");
    else link.classList.remove("active");
  });

  // Add event listener for quiz points input
  const quizPointsInput = document.getElementById('quizPoints');
  if(quizPointsInput){
    quizPointsInput.addEventListener('input', updateQuizTotalPoints);
  }
});
</script>


</body>
</html>
