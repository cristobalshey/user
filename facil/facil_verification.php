<?php
session_start();
include('connect.php');

// ✅ Allow only logged-in users
if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please log in first.'); window.location.href='/user/login.php';</script>";
  exit;
}

$user_id = $_SESSION['user_id'];

// ✅ Basic info from `users` table
$sql_user = "SELECT first_name, last_name, email FROM users WHERE user_id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("s", $user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$main_user = $user_result->fetch_assoc() ?: ['first_name'=>'','last_name'=>'','email'=>''];

// ✅ Extended info from `user_info` table
$sql = "SELECT * FROM user_info WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc() ?: [];

$fields = [
  'date_of_birth','gender','province','city','barangay','street',
  'phone','id_type','id_front','id_back','selfie_with_id'
];
foreach ($fields as $f) if (!isset($user[$f])) $user[$f] = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

<style>
  * {
    margin: 0; padding: 0; box-sizing: border-box;
    font-family: "Poppins", sans-serif;
  }

  /* ===== FULL SCREEN FIX ===== */
  body {
    background: #ffffff;
    min-height: 100vh;
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: flex-start;
  }

  .profile-container {
    width: 100%;
    max-width: 480px;
    min-height: 100vh;
    background: #fff;
    padding: 20px;
    padding-bottom: 5px; /* requested bottom space */
    border-radius: 0; /* full-screen effect */
  }

  /* ==== BUTTON + FORM UI SAME ==== */
  .back-btn {
    position: absolute; top: 15px; left: 15px;
    background: transparent; border: none;
    font-size: 22px; color: #28a745; cursor: pointer;
    transition: 0.2s;
  }
  .back-btn:hover { color: #1e7e34; transform: translateX(-3px); }

  h1 { text-align: center; color: #28a745; font-size: 22px; font-weight: 600; margin-bottom: 8px; }
  p { text-align: center; color: #555; margin-bottom: 25px; font-size: 14px; }

  #stepIndicator { text-align: center; font-size: 12px; color: #777; margin-bottom: 6px; }
  #formTitle { text-align: center; font-size: 14px; font-weight: 500; color: #333; margin-bottom: 10px; }

  .form-group, .input-group {
    display: flex; flex-direction: column;
    margin-bottom: 15px;
  }
  label {
    font-size: 14px; margin-bottom: 5px; color: #333; font-weight: 500;
  }
  input, select {
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 10px;
    font-size: 14px;
    background: #f9f9f9;
    transition: 0.2s;
  }
  input:focus, select:focus {
    border-color: #28a745; background: #fff;
  }

  .upload-box {
    border: 2px dashed #ccc;
    border-radius: 10px;
    text-align: center;
    padding: 20px;
    cursor: pointer;
    background: #fafafa;
    transition: 0.2s;
  }
  .upload-box:hover { border-color: #28a745; background: #f0fff0; }
  .upload-box i { font-size: 30px; color: #28a745; }
  .upload-box p { font-size: 14px; color: #666; margin-top: 8px; }
  .upload-preview {
    margin-top: 10px;
    width: 100%;
    border-radius: 10px;
    display: none;
  }

  .button-group {
    display: flex; justify-content: space-between; margin-top: 20px;
  }
  .btn {
    flex: 1;
    padding: 12px;
    background: #28a745;
    color: white;
    font-weight: 600;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    font-size: 14px;
    transition: 0.2s;
  }
  .btn:hover { background: #1e7e34; }
  .btn.secondary {
    background: #eee; color: #333; margin-right: 10px;
  }
  .btn.secondary:hover { background: #ddd; }

  video, canvas {
    width: 100%; border-radius: 10px; margin-top: 10px;
  }
</style>
</head>
<body>
<div class="profile-container">
  <h1>PROFILE VERIFICATION</h1>
  <p>Complete your personal details</p>

  <form id="profileForm" enctype="multipart/form-data">
    <div id="stepIndicator">Step 1 of 5</div>
    <div id="formTitle">Personal Information</div>

    <!-- Step 1: Personal Info -->
    <div class="form-step" id="step1">
      <div class="input-group"><label>First Name</label><input type="text" name="first_name" value="<?=htmlspecialchars($main_user['first_name'])?>" required></div>
      <div class="input-group"><label>Last Name</label><input type="text" name="last_name" value="<?=htmlspecialchars($main_user['last_name'])?>" required></div>
      <div class="input-group"><label>Date of Birth</label><input type="date" name="date_of_birth" value="<?=htmlspecialchars($user['date_of_birth'])?>" required></div>
      <div class="input-group">
        <label>Gender</label>
        <select name="gender" required>
          <option value="">Select Gender</option>
          <option <?=($user['gender']=='Male')?'selected':''?>>Male</option>
          <option <?=($user['gender']=='Female')?'selected':''?>>Female</option>
        </select>
      </div>
      <div class="button-group">
        <button type="button" class="btn secondary" onclick="window.location.href='facil_profileDash.php'">Back</button>
        <button type="button" class="btn" onclick="validateStep(1,2)">Next</button>
      </div>
    </div>

    <!-- Step 2: Address -->
       <div class="form-step" id="step2" style="display:none;">
      <div class="input-group"><label>Province</label><input type="text" name="province" placeholder="e.g Bulacan "  value="<?=htmlspecialchars($user['province'])?>" required></div>
      <div class="input-group"><label>City/Municipality</label><input type="text" name=" city"  placeholder="e.g Plaridel "  value="<?=htmlspecialchars($user['city'])?>" required></div>
      <div class="input-group"><label>Barangay</label><input type="text" name="barangay" placeholder="e.g lagundi " value="<?=htmlspecialchars($user['barangay'])?>" required></div>
      <div class="input-group"><label>#Purok/Street</label><input type="text" name="street" placeholder="e.g #1 Purok 3, Street " value="<?=htmlspecialchars($user['street'])?>" required></div>
      <div class="button-group">
        <button type="button" class="btn secondary" onclick="prevStep(1)">Back</button>
        <button type="button" class="btn" onclick="validateStep(2,3)">Next</button>
      </div>
    </div>
    <!-- Step 3: Contact -->
    <div class="form-step" id="step3" style="display:none;">
      <div class="input-group"><label>Phone</label><input type="tel" name="phone" pattern="^09\d{9}$" placeholder="09XXXXXXXXX" value="<?=htmlspecialchars($user['phone'])?>" required></div>
      <div class="input-group"><label>Email</label><input type="email" name="email" value="<?=htmlspecialchars($main_user['email'])?>" required></div>
      <div class="button-group">
        <button type="button" class="btn secondary" onclick="prevStep(2)">Back</button>
        <button type="button" class="btn" onclick="validateStep(3,4)">Next</button>
      </div>
    </div>

    <!-- Step 4: ID Upload -->
    <div class="form-step" id="step4" style="display:none;">
      <div class="input-group">
        <label>ID Type</label>
        <select name="id_type" required>
          <option value="">Select ID</option>
          <?php
          $ids = ['Student', 'PhilSys ID', "Driver's License", 'Passport', 'Postal ID', 'UMID'];
          foreach ($ids as $id) {
            $selected = ($user['id_type'] == $id) ? 'selected' : '';
            echo "<option $selected>$id</option>";
          }
          ?>
        </select>
      </div>

      <div class="input-group">
        <label>Upload ID Front</label>
        <label class="upload-box">
          <input type="file" name="id_front" id="idFront" accept="image/*" hidden>
          <i class="fas fa-id-card"></i>
          <p>Tap to upload ID front</p>
          <img id="previewFront" class="upload-preview" src="<?=htmlspecialchars($user['id_front'])?>" style="<?=!empty($user['id_front'])?'display:block;':''?>">
        </label>
      </div>

      <div class="input-group">
        <label>Upload ID Back</label>
        <label class="upload-box">
          <input type="file" name="id_back" id="idBack" accept="image/*" hidden>
          <i class="fas fa-id-card"></i>
          <p>Tap to upload ID back</p>
          <img id="previewBack" class="upload-preview" src="<?=htmlspecialchars($user['id_back'])?>" style="<?=!empty($user['id_back'])?'display:block;':''?>">
        </label>
      </div>

      <div class="button-group">
        <button type="button" class="btn secondary" onclick="prevStep(3)">Back</button>
        <button type="button" class="btn" onclick="goToStep5()">Next</button>
      </div>
    </div>

    <!-- Step 5: Real-time Selfie -->
    <div class="form-step" id="step5" style="display:none;">
      <div class="input-group">
        <label>Take Real-Time Selfie</label>
        <div class="upload-box" id="realtimeBox">
          <i class="fas fa-video"></i>
          <p>Tap to open camera</p>

          <!-- Camera & Preview -->
          <video id="camera" autoplay playsinline style="display:none;"></video>
          <canvas id="snapshot" style="display:none;"></canvas>

          <?php if (!empty($user['selfie_with_id'])): ?>
            <img id="savedSelfiePreview" src="<?= htmlspecialchars($user['selfie_with_id']) ?>" style="display:block; width:100%; border-radius:8px; margin-top:5px;">
          <?php else: ?>
            <img id="savedSelfiePreview" style="display:none; width:100%; border-radius:8px; margin-top:5px;">
          <?php endif; ?>

          <div style="margin-top:5px;">
            <button type="button" id="captureBtn" class="btn" style="display:none;">Capture</button>
            <button type="button" id="retakeBtn" class="btn secondary" style="display:none;">Retake</button>
          </div>
        </div>
        <input type="hidden" name="realtime_selfie" id="realtimeSelfieData">
      </div>

      <div class="button-group">
        <button type="button" class="btn secondary" onclick="prevStep(4)">Back</button>
        <button type="button" class="btn" id="submitBtn">Submit</button>
      </div>
    </div>
  </form>
</div>


<script>
// ✅ Step navigation
function showStep(step) {
  document.querySelectorAll('.form-step').forEach(div => div.style.display = 'none');
  document.getElementById('step' + step).style.display = 'block';
  document.getElementById('stepIndicator').innerText = `Step ${step} of 5`;
  const titles = ["Personal Information", "Address", "Contact Information", "ID Verification", "Final Step"];
  document.getElementById('formTitle').innerText = titles[step - 1];
}
function nextStep(step) { showStep(step); }
function prevStep(step) { showStep(step); }

function validateStep(current, next) {
  const step = document.getElementById('step' + current);
  const inputs = step.querySelectorAll('input,select');
  for (let i of inputs) {
    if (!i.checkValidity() || i.value.trim() === '') {
      alert("Please fill all fields.");
      i.focus();
      return;
    }
  }
  nextStep(next);
}

// ✅ Image preview for ID uploads
['idFront', 'idBack'].forEach(id => {
  const input = document.getElementById(id);
  input.addEventListener('change', () => {
    const file = input.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = e => {
        const img = document.getElementById('preview' + id.replace('id', ''));
        img.src = e.target.result;
        img.style.display = 'block';
      };
      reader.readAsDataURL(file);
    }
  });
});

// ✅ Camera logic
const realtimeBox = document.getElementById('realtimeBox');
const camera = document.getElementById('camera');
const snapshot = document.getElementById('snapshot');
const captureBtn = document.getElementById('captureBtn');
const retakeBtn = document.getElementById('retakeBtn');
const realtimeSelfieData = document.getElementById('realtimeSelfieData');
let stream;

realtimeBox.addEventListener('click', async () => {
  if (camera.style.display === 'none' && snapshot.style.display === 'none') {
    try {
      if (document.getElementById('savedSelfiePreview')) {
        document.getElementById('savedSelfiePreview').style.display = 'none';
      }
      stream = await navigator.mediaDevices.getUserMedia({ video: true });
      camera.srcObject = stream;
      camera.style.display = 'block';
      captureBtn.style.display = 'inline-block';
      retakeBtn.style.display = 'none';
    } catch (e) {
      alert("Camera access denied or unavailable.");
    }
  }
});

// ✅ Capture photo
captureBtn.addEventListener('click', () => {
  const ctx = snapshot.getContext('2d');
  snapshot.width = camera.videoWidth;
  snapshot.height = camera.videoHeight;
  ctx.drawImage(camera, 0, 0, snapshot.width, snapshot.height);

  if (stream) { stream.getTracks().forEach(t => t.stop()); }

  camera.style.display = 'none';
  snapshot.style.display = 'block';
  captureBtn.style.display = 'none';
  retakeBtn.style.display = 'inline-block';

  realtimeSelfieData.value = snapshot.toDataURL('image/png');
});

// ✅ Retake
retakeBtn.addEventListener('click', async () => {
  snapshot.style.display = 'none';
  retakeBtn.style.display = 'none';
  captureBtn.style.display = 'inline-block';
  camera.style.display = 'block';
  try {
    stream = await navigator.mediaDevices.getUserMedia({ video: true });
    camera.srcObject = stream;
  } catch (e) {
    alert("Unable to access camera for retake.");
  }
});

// ✅ Proceed to Step 5
function goToStep5() {
  const step4 = document.getElementById('step4');
  const inputs = step4.querySelectorAll('input, select');
  for (let i of inputs) {
    if (i.type !== "file" && (i.value.trim() === '' || !i.checkValidity())) {
      alert("Please fill all fields before proceeding.");
      i.focus();
      return;
    }
  }

  const idFront = document.getElementById('idFront').files.length > 0 || document.getElementById('previewFront').src;
  const idBack  = document.getElementById('idBack').files.length > 0 || document.getElementById('previewBack').src;
  if (!idFront || !idBack) {
    alert("Please upload both ID front and back images.");
    return;
  }

  showStep(5);
}

// ✅ Submit
document.getElementById('submitBtn').addEventListener('click', () => {
  if (!realtimeSelfieData.value) {
    alert("Please capture a selfie before submitting.");
    return;
  }
  const form = new FormData(document.getElementById('profileForm'));
  fetch('save_profile.php', { method: 'POST', body: form })
    .then(res => res.json())
    .then(d => {
      if (d.status === 'success') {
        alert("Profile submitted successfully!");
        window.location.href = 'facil_dashboard.php';
      } else {
        alert("Error: " + d.message);
      }
    })
    .catch(e => alert("Error submitting profile."));
});
</script>

</body>
</html>
