<?php
include('connect.php');
session_start();

// ✅ Ensure facilitator is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first.'); window.location.href='login.html';</script>";
    exit;
}

$facil_id = $_SESSION['user_id'];

// ✅ Check facilitator verification status
$verifyQuery = $conn->prepare("SELECT verification_status FROM user_info WHERE user_id = ?");
$verifyQuery->bind_param("i", $facil_id);
$verifyQuery->execute();
$verifyResult = $verifyQuery->get_result();

if ($verifyResult->num_rows > 0) {
    $verifyRow = $verifyResult->fetch_assoc();
    $verification_status = strtolower($verifyRow['verification_status']);
} else {
    $verification_status = 'not verified';
}

// ✅ If not verified, show popup and redirect
if ($verification_status !== 'verified') {
    echo "
    <script>
    alert('Your facilitator account is not verified. Please contact the admin before scanning.');
    window.location.href = 'scan.php';
    </script>";
    exit;
}

// ✅ Ensure a mission is selected
if (!isset($_GET['user_mission_id'])) {
    echo "<script>alert('No mission selected!'); window.location.href='scan.php';</script>";
    exit;
}

$user_mission_id = intval($_GET['user_mission_id']);

$stmt = $conn->prepare("
    SELECT um.user_mission_id, um.user_id, um.mission_id,
           u.first_name, u.last_name,
           m.title AS mission_title, m.description
    FROM user_missions um
    JOIN users u ON um.user_id = u.user_id
    JOIN missions m ON um.mission_id = m.mission_id
    WHERE um.user_mission_id = ?
");
$stmt->bind_param('i', $user_mission_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Mission not found!'); window.location.href='scan.php';</script>";
    exit;
}

$mission = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Facilitator Proof & QR</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:"Poppins", sans-serif; }

body {
    background:#000;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:flex-start;
    min-height:100vh;
    padding:0;
    margin:0;
}

.camera-container {
    width:100vw;
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    position:relative;
    overflow:hidden;
}

video, img {
    width:100%;
    height:100%;
    object-fit:cover;
    display:block;
}

#previewImage {
    display:none;
}

#photoButtons {
    position:absolute;
    bottom:20px;
    width:100%;
    display:flex;
    justify-content:center;
    gap:10px;
    padding:0 10px;
}

.submit-btn {
    padding:15px 20px;
    font-size:16px;
    font-weight:600;
    border:none;
    border-radius:30px;
    cursor:pointer;
    transition:0.25s;
    background: linear-gradient(to right, #4CAF50, #81C784);
    color:#fff;
}
.submit-btn:hover { opacity:0.9; }


#photoButtons { display:flex; flex-direction:column; align-items:center; }
#qrPage {
    display:none;
    flex-direction:column;
    align-items:center;
    justify-content:flex-start;
    width:100%;
    height:100vh; /* full screen */
    padding:10px;
    background:#000;
}

#qrPage .camera-container {
    width:100%;
    height:60%; /* camera takes 60% of screen height */
    position:relative;
    display:flex;
    align-items:center;
    justify-content:center;
}

.scan-frame {
    position: absolute;
    width:60%;        /* relative to camera width */
    max-width:300px;
    aspect-ratio:1;
    border:2px solid #00ff88;
    border-radius:18px;
    box-shadow:0 0 15px rgba(0,255,136,0.2);
    overflow:hidden;
    backdrop-filter: blur(4px);
}

.scan-line {
    position:absolute;
    top:0;
    left:0;
    width:100%;
    height:3px;
    background:#00ff88;
    box-shadow:0 0 8px #00ff88;
    animation:scan 2.2s linear infinite;
}

#qrControls {
    width:100%;
    height:40%; /* controls take remaining 40% */
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:10px;
}

#qrInput {
    width:90%;
    max-width:400px;
    padding:12px;
    font-size:16px;
    border:2px solid #ccc;
    border-radius:10px;
}

#manualSubmitBtn {
    width:90%;
    max-width:400px;
    padding:15px 20px;
    font-size:16px;
    font-weight:600;
    border:none;
    border-radius:30px;
    cursor:pointer;
    background: linear-gradient(to right, #4CAF50, #81C784);
    color:#fff;
}
#manualSubmitBtn:hover { opacity:0.9; }


</style>
</head>
<body>

<div class="header">Mission: <?php echo htmlspecialchars($mission['mission_title']); ?></div>

<!-- Page 1: Proof Photo -->
<div id="page1">
    <div class="camera-container">
        <video id="camera" autoplay playsinline></video>
        <img id="previewImage" alt="Preview">
    </div>
    <div id="photoButtons">
        <button class="submit-btn" id="takePhotoBtn">Take Photo</button>
        <button class="submit-btn" id="retakeBtn" style="display:none; background:#f44336;">Retake</button>
        <button class="submit-btn" id="toQRPage" style="display:none;">Submit Photo</button>
        <button class="submit-btn" id="backPage1" style="background:#777;">Back</button>
    </div>
</div>


<!-- Page 2: QR Scan -->
<div id="qrPage">
    <div class="camera-container">
        <video id="qrCamera" autoplay playsinline></video>
        <div class="scan-frame">
            <div class="scan-line"></div>
        </div>
    </div>

    <div id="qrControls">
        <input type="text" id="qrInput" placeholder="Enter QR code manually">
        <button id="manualSubmitBtn" class="submit-btn">Submit QR</button>
        <button class="submit-btn" id="backPage2" style="background:#777;">Back</button>
    </div>
</div>


<script>
const camera = document.getElementById("camera");
const previewImage = document.getElementById("previewImage");
const takePhotoBtn = document.getElementById("takePhotoBtn");
const retakeBtn = document.getElementById("retakeBtn");
const toQRPage = document.getElementById("toQRPage");
let cameraStream;

// Start main camera
function startCamera() {
    navigator.mediaDevices.getUserMedia({ video: true })
        .then(stream => {
            cameraStream = stream;
            camera.srcObject = stream;
        })
        .catch(err => {
            alert("Cannot access camera.");
            console.error(err);
        });
}
startCamera();

// Take photo
takePhotoBtn.addEventListener("click", () => {
    const canvas = document.createElement("canvas");
    canvas.width = camera.videoWidth;
    canvas.height = camera.videoHeight;
    canvas.getContext("2d").drawImage(camera, 0, 0, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL("image/jpeg", 0.5); // 50% quality


    previewImage.src = dataUrl;
    previewImage.style.display = "block";
    camera.style.display = "none";

    takePhotoBtn.style.display = "none";
    retakeBtn.style.display = "inline-block";
    toQRPage.style.display = "inline-block";

    cameraStream.getTracks().forEach(track => track.stop());
});

// Retake photo
retakeBtn.addEventListener("click", () => {
    previewImage.style.display = "none";
    camera.style.display = "block";
    takePhotoBtn.style.display = "inline-block";
    retakeBtn.style.display = "none";
    toQRPage.style.display = "none";
    startCamera();
});

// Go to QR scanning page
toQRPage.addEventListener("click", () => {
    document.getElementById("page1").style.display = "none";
    document.getElementById("qrPage").style.display = "flex";
    startQRCamera();
});

// QR camera
const qrCamera = document.getElementById("qrCamera");
const qrCanvas = document.createElement("canvas");
const qrCtx = qrCanvas.getContext("2d");
const qrInputField = document.getElementById("qrInput");

function startQRCamera() {
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
        .then(stream => {
            qrCamera.srcObject = stream;
        })
        .catch(err => {
            alert("Cannot access QR camera.");
            console.error(err);
        });

    requestAnimationFrame(scanQR);
}

function scanQR() {
    if (qrCamera.readyState === qrCamera.HAVE_ENOUGH_DATA) {
        qrCanvas.width = qrCamera.videoWidth;
        qrCanvas.height = qrCamera.videoHeight;
        qrCtx.drawImage(qrCamera, 0, 0, qrCanvas.width, qrCanvas.height);

        const imageData = qrCtx.getImageData(0, 0, qrCanvas.width, qrCanvas.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height);

        if (code) {
            qrInputField.value = code.data;
            qrCamera.srcObject.getTracks().forEach(track => track.stop());
        }
    }
    requestAnimationFrame(scanQR);
}

// Submit QR + photo (FINAL FIX)
function submitQRCode() {
    if (!qrInputField.value) {
        alert("QR code required!");
        return;
    }

    // Convert previewed base64 image → Blob (file)
    fetch(previewImage.src)
    .then(res => res.blob())
    .then(blob => {
        const formData = new FormData();
        formData.append("user_mission_id", <?php echo $user_mission_id; ?>);
        formData.append("scanned_qr", qrInputField.value);
        formData.append("proof_image", blob, "proof.jpg"); // real file upload

        return fetch("process_qr.php", {
            method: "POST",
            body: formData
        });
    })
    .then(res => res.text())
    .then(data => {
        alert(data);
        window.location.href = "scan.php";
    })
    .catch(err => {
        alert("Error submitting.");
        console.error(err);
    });
}

document.getElementById("manualSubmitBtn").addEventListener("click", submitQRCode);

// Back buttons
document.getElementById("backPage1").addEventListener("click", () => {
    window.location.href = "facil_dashboard.php";
});
document.getElementById("backPage2").addEventListener("click", () => {
    document.getElementById("qrPage").style.display = "none";
    document.getElementById("page1").style.display = "block";
    if (qrCamera.srcObject) qrCamera.srcObject.getTracks().forEach(track => track.stop());
    startCamera();
});
</script>
</body>
</html>
