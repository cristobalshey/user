<?php
session_start();
include('connect.php'); // Your DB connection

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
function getLevelFromScore($score) {
  if ($score >= 1500) return 15;
  if ($score >= 1400) return 14;
  if ($score >= 1200) return 13;
  if ($score >= 1100) return 12;
   if ($score >= 1000) return 11;
    if ($score >= 900) return 10;
    if ($score >= 800) return 9;
    if ($score >= 700) return 8;
    if ($score >= 600) return 7;
    if ($score >= 500) return 6;
    if ($score >= 400) return 5;
    if ($score >= 300) return 4;
    if ($score >= 200) return 3;
    if ($score >= 100) return 2;
    return 1;
}

$showDot = !(!empty($_SESSION['seen_notifications']) || 
            (empty($notifications)) || 
            ($notifications[0]['title'] === 'No new notifications'));


// Fetch user info + engagement info + verification status
$stmt = $conn->prepare("
    SELECT u.first_name, u.last_name, e.total_score, e.level, i.verification_status
    FROM users u
    LEFT JOIN engagement_report e ON u.user_id = e.user_id
    LEFT JOIN user_info i ON u.user_id = i.user_id
    WHERE u.user_id = ?
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();
$stmt->close();

// Fetch waste points (for coin count sync)
$points_stmt = $conn->prepare("SELECT total_points FROM user_points WHERE user_id = ?");
$points_stmt->bind_param("s", $user_id);
$points_stmt->execute();
$points_result = $points_stmt->get_result();
$pointsData = $points_result->fetch_assoc();
$total_points = $pointsData['total_points'] ?? 0;
$points_stmt->close();



// Default values if missing
$first_name = $userData['first_name'] ?? 'Player';
$total_score = $userData['total_score'] ?? 0;
$total_score = $userData['total_score'] ?? 0;

// Calculate current level based on score
$level = getLevelFromScore($total_score);

$verification_status = $userData['verification_status'] ?? 'pending';

// Update level in database if changed
if ($level != ($userData['level'] ?? 1)) {
    $updateStmt = $conn->prepare("UPDATE engagement_report SET level = ? WHERE user_id = ?");
    $updateStmt->bind_param("is", $level, $user_id);
    $updateStmt->execute();
    $updateStmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Eco Game Home</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

  <!-- Pixel Font -->
  <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">

  <style>
    /* --- BODY & BACKGROUND --- */
    body {
      margin: 0;
      font-family: 'Press Start 2P', cursive;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      align-items: center;
      background: url('images/outdoor.png') no-repeat center center;
      background-size: cover;
      position: relative;
      overflow-x: hidden;
    }

    #trash-container {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;

    }

    /* --- TOP BAR --- */
    .top-bar {
      width: 90%;
      max-width: 500px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 8px 15px;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(10px) saturate(180%);
      border-radius: 18px;
      box-shadow: 0 3px 15px rgba(0, 0, 0, 0.25);
      color: #000;
      margin: 15px 0;
      z-index: 10;
      margin-top: 20px;
    }

    .player-info {
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .player-name {
      font-size: 0.9rem;
      font-weight: 600;
      color: #0f4f13;
    }

    .engagement-level {
      font-size: 0.5rem;
      color: #fff;
      background: #45b649;
      padding: 2px 8px;
      border-radius: 8px;
      text-align: center;
      font-weight: 200;
      margin-top: 5px;
    }

    .top-right {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .currency {
      display: flex;
      align-items: center;
      gap: 5px;
      background: rgba(255, 255, 255, 0.2);
      padding: 3px 8px;
      border-radius: 10px;
      transition: transform 0.2s ease, background 0.2s ease;
      cursor: pointer;
      text-decoration: none;
    }

    .currency:hover {
      background: rgba(255, 255, 255, 0.35);
      transform: scale(1.1);
    }

    .coin img {
      width: 18px;
      height: 18px;
    }

    .coin span {
      font-weight: 200;
      color: #000;
      font-size: 0.7rem;
    }

    .notif-btn button {
      background: rgba(255, 255, 255, 0.25);
      border: none;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
      transition: transform 0.2s ease;
    }

    .notif-btn button:hover {
      transform: scale(1.1);
    }

    .notif-btn img {
      width: 18px;
      height: 18px;
    }

    .red-dot {
      position: absolute;
      top: 5px;
      right: 5px;
      width: 10px;
      height: 10px;
      background-color: red;
      border-radius: 50%;
      border: 1px solid white;
      z-index: 10;
    }

    /* --- GAME AREA --- */
    .game-area {
      flex: 1;
      width: 100%;
      display: flex;
      align-items: flex-end;
      justify-content: center;
      position: relative;
      padding-bottom: 100px;
      overflow: hidden;
    }

    .character {
      width: 30vw;
      max-width: 150px;
      position: relative;
       bottom: 15vh;  
      z-index: 5;
      filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.5));
    }

   .trash-bin {
  width: 80px;       /* fixed width */
  height: auto;      /* maintain aspect ratio */
  position: absolute;
  bottom: 15vh;       /* fixed from bottom */
  left: 5vw;         /* fixed from left */
  cursor: pointer;
  z-index: 6;
  filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.5));
  /* Remove transition of transform for scaling with character */
  transition: none;
}

.trash-bin:hover {
  /* optional: tiny hover effect without moving the bin */
  transform: scale(1.05); 
}


    .back-btn {
      position: absolute;
      bottom: 5vh;
      left: 2vw;
      z-index: 7;
      background: #1e7a2a;
      color: white;
      border-radius: 50%;
      width: 45px;
      height: 45px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      text-decoration: none;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.4);
      transition: all 0.2s ease;
    }

    .back-btn:hover {
      background: #32a852;
      transform: scale(1.1);
    }

    /* --- TRASH ITEMS --- */
    .trash-item {
      position: absolute;
      width: 12vw;
      max-width: 50px;
      height: auto;
      z-index: 1;
      opacity: 0.9;
      filter: drop-shadow(0 3px 3px rgba(0,0,0,0.3));
      cursor: grab;
      transition: transform 0.3s ease, opacity 0.3s ease;
    }

    .trash-item:active {
      cursor: grabbing;
      transform: scale(1.1);
    }

    /* --- BOTTOM NAV --- */
    .bottom-nav {
      width: 60%;
      max-width: 300px;
      display: flex;
      align-items: center;
      justify-content: space-around;
      padding: 8px 15px;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(10px) saturate(180%);
      border-radius: 18px;
      box-shadow: 0 3px 15px rgba(0, 0, 0, 0.25);
      color: #000;
      position: fixed;
      bottom: 5vh;
      left: 50%;
      transform: translateX(-50%);
      z-index: 10;
    }

    .nav-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      font-size: 0.75rem;
      opacity: 0.7;
      background: none;
      border: none;
      cursor: pointer;
      transition: all 0.3s ease;
      font-weight: 600;
      color: #083d11;
      text-decoration: none;
    }

    .nav-item img {
      width: 35px;
      height: 35px;
      margin-bottom: 3px;
      filter: drop-shadow(0 2px 2px rgba(0, 0, 0, 0.3));
    }

    .nav-item:hover,
    .nav-item.active {
      opacity: 1;
      transform: translateY(-3px) scale(1.1);
      color: #43b23e;
      filter: drop-shadow(0 0 6px #43b23e);
    }

    /* --- POPUPS --- */
    .popup {
      position: absolute;
      top: 50%;
      left: 50%;
      width: 80vw;
      max-width: 320px;
      transform: translate(-50%, -50%) scale(0);
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      padding: 25px;
      text-align: center;
      box-shadow: 0 5px 20px rgba(0,0,0,0.4);
      z-index: 20;
      transition: all 0.3s ease;
    }

    .popup.active {
      transform: translate(-50%, -50%) scale(1);
    }

    .popup h2 {
      font-size: 0.8rem;
      color: #045c16;
      margin-bottom: 10px;
    }

    .popup p {
      font-size: 0.6rem;
      color: #000;
      margin-bottom: 15px;
    }

    .popup button {
      background: #45b649;
      color: white;
      border: none;
      border-radius: 10px;
      padding: 5px 15px;
      font-size: 0.7rem;
      cursor: pointer;
    }

    .popup button:hover {
      background: #3da341;
    }
  </style>
</head>
<body>
  <div id="trash-container"></div>

  <!-- TOP BAR -->
  <div class="top-bar">
    <div class="player-info">
      <div class="player-name"><?php echo htmlspecialchars($first_name); ?></div>
      <div class="engagement-level">Level <?php echo htmlspecialchars($level); ?></div>
    </div>
    <div class="top-right">
      <a href="redeem.php" class="currency coin">
        <img src="images/icon-gamecoin.png" alt="coin">
        <span id="coin-count"><?php echo htmlspecialchars($total_points); ?></span>
      </a>
      <div class="notif-btn">
        <a href="notif.php">
          <button>
            <img src="images/icon-bell.png" alt="bell">
            <?php if (!empty($notifications) && $notifications[0]['title'] !== 'No new notifications'): ?>
              <span class="red-dot"></span>
            <?php endif; ?>
          </button>
        </a>
      </div>
    </div>
  </div>

  <!-- GAME AREA -->
  <div class="game-area">
    <img src="images/character.png" alt="Character" class="character" id="character">
    <img src="images/closetrash.png" alt="Trash Bin" class="trash-bin" id="trashBin">
    <a href="trivia.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i></a>
  </div>

  <!-- POPUPS -->
  <div class="popup" id="popupVerify">
    <h2>Verify your account first!</h2>
    <p>I-verify ang iyong account bago makalaro.</p>
    <button onclick="window.location.href='verification.php'">OK</button>
  </div>

  <div class="popup" id="popupReward">
    <h2>Salamat sa Paglilinis!</h2>
  </div>

  <!-- BOTTOM NAV -->
  <div class="bottom-nav">
    <a href="mission.php" class="nav-item"><img src="images/3.png" alt="Mission"></a>
    <a href="leaderboard.php" class="nav-item"><img src="images/leaderboard.png" alt="Rank"></a>
  </div>
<script>
const isVerified = "<?php echo htmlspecialchars($verification_status); ?>" === "verified";
const userId = "<?php echo htmlspecialchars($user_id); ?>";
const trashImages = [
  "plastic.png", "bottle.png", "box.png",
  "can.png", "mask.png", "can1.png",
  "bottle.png", "plastic.png", "box.png", "mask.png"
];

const container = document.getElementById("trash-container");
const trashBin = document.getElementById("trashBin");
const popupVerify = document.getElementById("popupVerify");
const popupReward = document.getElementById("popupReward");

// --- 1. Check if trash already appeared today ---
fetch('check_waste_collected.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
  body: 'user_id=' + encodeURIComponent(userId)
})
.then(res => res.json())
.then(data => {
  if (data.status === 'already_collected') {
    console.log('Trash already appeared today.');
    return; // stop spawning
  }
  spawnTrash(); // spawn only if not collected today
  // mark today as collected
  fetch('mark_waste_appeared.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'user_id=' + encodeURIComponent(userId)
  });
});


// --- 2. Trash spawn & drag logic ---
function spawnTrash() {
  const forbiddenAreas = [
    { x: 0, y: 0, width: 375, height: 80 },           // top bar
    { x: 0, y: 667 - 80, width: 375, height: 80 },    // bottom nav
    { x: 100, y: 400, width: 150, height: 200 },      // character
    { x: 40, y: 470, width: 80, height: 120 }         // trash bin
  ];

  function isOverlapping(x, y, size) {
    return forbiddenAreas.some(area => {
      return !(x + size < area.x || x > area.x + area.width ||
               y + size < area.y || y > area.y + area.height);
    });
  }

  let draggingItem = null;
  const trashItems = [];

  trashImages.forEach(imgSrc => {
    const img = document.createElement("img");
    img.src = "images/" + imgSrc;
    img.className = "trash-item";

    const size = 50;
    img.style.width = size + "px";
    img.style.height = size + "px";

    let x, y, attempts = 0;
    do {
      x = Math.random() * (375 - size);
      y = Math.random() * (667 - size);
      attempts++;
      if (attempts > 100) break;
    } while (isOverlapping(x, y, size));

    img.style.left = x + "px";
    img.style.top = y + "px";

    container.appendChild(img);
    trashItems.push(img);
  });

  // --- Drag & drop logic ---
  trashItems.forEach(img => {
    let offsetX = 0, offsetY = 0, dragging = false;

    const startDrag = (clientX, clientY) => {
      const rect = img.getBoundingClientRect();
      offsetX = clientX - rect.left;
      offsetY = clientY - rect.top;
      dragging = true;
      draggingItem = img;
      img.style.zIndex = 100;
      img.style.transition = "none";
      img.style.opacity = "0.7";
    };

    const moveDrag = (clientX, clientY) => {
      if (!dragging) return;
      img.style.left = (clientX - offsetX) + "px";
      img.style.top = (clientY - offsetY) + "px";

      const binRect = trashBin.getBoundingClientRect();
      const itemRect = img.getBoundingClientRect();
      if (
        itemRect.left + itemRect.width/2 > binRect.left &&
        itemRect.left + itemRect.width/2 < binRect.right &&
        itemRect.top + itemRect.height/2 > binRect.top &&
        itemRect.top + itemRect.height/2 < binRect.bottom
      ) {
        trashBin.src = "images/opentrash.png";
      } else {
        trashBin.src = "images/closetrash.png";
      }
    };

    const endDrag = () => {
      if (!dragging) return;
      dragging = false;
      draggingItem = null;
      img.style.opacity = "1";
      img.style.zIndex = 1;
      trashBin.src = "images/closetrash.png";

      const binRect = trashBin.getBoundingClientRect();
      const itemRect = img.getBoundingClientRect();
      const isInBin = (
        itemRect.left + itemRect.width/2 > binRect.left &&
        itemRect.left + itemRect.width/2 < binRect.right &&
        itemRect.top + itemRect.height/2 > binRect.top &&
        itemRect.top + itemRect.height/2 < binRect.bottom
      );

      if (isInBin && !img.classList.contains("collected")) {
        if (!isVerified) {
          popupVerify.classList.add("active");
          return;
        }

        img.classList.add("collected");
        img.style.transition = "all 0.3s ease";
        img.style.transform = "scale(0)";
        img.style.opacity = "0";
        setTimeout(() => img.remove(), 300);

        // If all collected, show generic "Thanks for cleaning!" popup
        const remaining = trashItems.filter(t => !t.classList.contains("collected"));
        if (remaining.length === 0) {
          popupReward.innerHTML = '<h2>Salamat sa Paglilinis!</h2>';
          popupReward.classList.add("active");
          setTimeout(() => popupReward.classList.remove("active"), 3000);
        }
      }
    };

    // Desktop
    img.addEventListener("mousedown", e => startDrag(e.clientX, e.clientY));
    document.addEventListener("mousemove", e => moveDrag(e.clientX, e.clientY));
    document.addEventListener("mouseup", endDrag);

    // Mobile
    img.addEventListener("touchstart", e => {
      const touch = e.touches[0];
      startDrag(touch.clientX, touch.clientY);
    });
    document.addEventListener("touchmove", e => {
      if (!draggingItem) return;
      const touch = e.touches[0];
      moveDrag(touch.clientX, touch.clientY);
    }, { passive: false });
    document.addEventListener("touchend", endDrag);
  });
}
</script>




</body>
</html>
