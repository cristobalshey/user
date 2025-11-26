<?php
session_start();
include('connect.php');

// ✅ Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
  exit;
}

if (!isset($_GET['mission_id'])) {
  echo "<script>alert('Invalid mission.'); window.location.href='mission.php';</script>";
  exit;
}

$mission_id = intval($_GET['mission_id']);
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Capture Proof</title>
<style>
body {
  margin: 0;
  font-family: 'Press Start 2P', cursive;
  background: #000; /* phone camera background */
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
}

.container {
  width: 100%;
  max-width: 420px; /* typical phone width */
  height: 90vh;
  background: #000;
  border-radius: 30px; /* phone rounded edges */
  overflow: hidden;
  position: relative;
  display: flex;
  flex-direction: column;
}

/* Camera video */
video, canvas {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

/* Overlay for buttons and top header */
.overlay {
  position: absolute;
  width: 100%;
  height: 100%;
  top: 0;
  left: 0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  pointer-events: none; /* let video stream remain active */
}

/* Top header bar */
.top-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px;
  pointer-events: all;
  color: #fff;
  font-size: 1rem;
}

/* Bottom controls */
.btn-container {
  display: flex;
  justify-content: center;
  gap: 15px;
  margin-bottom: 15px;
  pointer-events: all;
}

button {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  border: none;
  font-size: 1rem;
  cursor: pointer;
  font-weight: bold;
  transition: 0.2s;
}

#captureBtn { background: #fff; }
.retake-btn { background: #2962ff; color: #fff; }
#submitBtn { background: #00c853; color: #fff; }
.cancel-btn {
  background: none; /* remove background */
  border: none;     /* remove border */
  color: #fff;      /* keep the "X" white */
  font-size: 1.5rem; 
  cursor: pointer;
  padding: 0;       /* remove default padding */
}
.cancel-btn:hover {
  color: #ff5252;   /* optional hover color */
}
button:hover { transform: scale(1.1); }

/* Hide elements initially */
canvas { display: none; }
.retake-btn, #submitBtn { display: none; }
</style>


</head>
<body>
  <div class="container">
    <!-- Camera Stream -->
    <video id="camera" autoplay playsinline></video>
    <canvas id="snapshot" style="display:none;"></canvas>

    <!-- Overlay: top bar + buttons -->
    <div class="overlay">
      <div class="top-bar">

        <button class="cancel-btn" onclick="cancelCapture()">✕</button>
      </div>

      <div class="btn-container">
        <button id="captureBtn" onclick="takePhoto()"></button>
        <button id="retakeBtn" class="retake-btn" onclick="retakePhoto()" style="display:none;">↻</button>
        <button id="submitBtn" onclick="submitPhoto()" style="display:none;">✔</button>
      </div>
    </div>

    <!-- Hidden Form -->
    <form id="proofForm" method="POST" action="save_missions.php" enctype="multipart/form-data">
      <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id); ?>">
      <input type="hidden" name="mission_id" value="<?= htmlspecialchars($mission_id); ?>">
      <input type="hidden" name="proof_image" id="proof_image">
    </form>
  </div>
</body>


  <script>
    const video = document.getElementById('camera');
    const canvas = document.getElementById('snapshot');
    const proofImage = document.getElementById('proof_image');
    const captureBtn = document.getElementById('captureBtn');
    const retakeBtn = document.getElementById('retakeBtn');
    const submitBtn = document.getElementById('submitBtn');

    // ✅ Open camera
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
      .then(stream => {
        video.srcObject = stream;
      })
      .catch(err => {
        alert('Camera access denied!');
      });

    // ✅ Capture image
    function takePhoto() {
      const context = canvas.getContext('2d');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      context.drawImage(video, 0, 0, canvas.width, canvas.height);

      const imageData = canvas.toDataURL('image/png');
      proofImage.value = imageData;

      video.style.display = 'none';
      canvas.style.display = 'block';

      captureBtn.style.display = 'none';
      retakeBtn.style.display = 'inline-block';
      submitBtn.style.display = 'inline-block';
    }

    // ✅ Retake image
    function retakePhoto() {
      canvas.style.display = 'none';
      video.style.display = 'block';

      captureBtn.style.display = 'inline-block';
      retakeBtn.style.display = 'none';
      submitBtn.style.display = 'none';
    }

    // ✅ Cancel capture
    function cancelCapture() {
      if (confirm('Are you sure you want to cancel?')) {
        window.location.href = 'mission.php';
      }
    }

    // ✅ Submit form
    function submitPhoto() {
  if (!proofImage.value) {
    alert("Please capture a photo first!");
    return;
  }
  document.getElementById('proofForm').submit();
}

  </script>
</body>
</html>
