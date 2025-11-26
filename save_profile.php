<?php
include('connect.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first.'); window.location.href='/user/login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// 🧩 Collect form data safely
$first_name    = $_POST['first_name'] ?? '';
$last_name     = $_POST['last_name'] ?? '';
$email         = $_POST['email'] ?? '';
$phone         = $_POST['phone'] ?? '';
$date_of_birth = $_POST['date_of_birth'] ?? '';
$gender        = $_POST['gender'] ?? '';
$province      = $_POST['province'] ?? '';
$city          = $_POST['city'] ?? '';
$barangay      = $_POST['barangay'] ?? '';
$street        = $_POST['street'] ?? '';
$id_type       = $_POST['id_type'] ?? '';

// 🖼️ File uploads
$id_front_file = $_FILES['id_front'] ?? null;
$id_back_file  = $_FILES['id_back'] ?? null;

// 🧠 Real-time selfie (base64 image from camera)
$realtime_selfie_data = $_POST['realtime_selfie'] ?? ''; // step 5 selfie

// 📂 Ensure upload directory exists
$uploadDir = "uploads/";
if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

// 🖼️ Handle image uploads
$id_front_path = null;
$id_back_path  = null;
$selfie_path   = null;

// 🪪 Upload ID Front
if ($id_front_file && !empty($id_front_file['name'])) {
    $id_front_path = $uploadDir . uniqid("id_front_") . "_" . basename($id_front_file['name']);
    move_uploaded_file($id_front_file['tmp_name'], $id_front_path);
}

// 🪪 Upload ID Back
if ($id_back_file && !empty($id_back_file['name'])) {
    $id_back_path = $uploadDir . uniqid("id_back_") . "_" . basename($id_back_file['name']);
    move_uploaded_file($id_back_file['tmp_name'], $id_back_path);
}

// 📸 Handle Real-Time Selfie (from base64)
if (!empty($realtime_selfie_data) && strpos($realtime_selfie_data, 'data:image') === 0) {
    $img_data = explode(',', $realtime_selfie_data);
    $decoded = base64_decode($img_data[1]);
    $selfie_path = $uploadDir . uniqid("selfie_") . ".png";
    file_put_contents($selfie_path, $decoded);
}

// ✅ Update USERS table
$updateUser = $conn->prepare("
    UPDATE users 
    SET first_name = ?, last_name = ?, email = ?
    WHERE user_id = ?
");
$updateUser->bind_param("ssss", $first_name, $last_name, $email, $user_id);
$updateUser->execute();

// ✅ Check if record exists in user_info
$check = $conn->prepare("SELECT user_id FROM user_info WHERE user_id = ?");
$check->bind_param("s", $user_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    // 🟢 UPDATE existing record
    $query = "UPDATE user_info SET 
        phone = ?, date_of_birth = ?, gender = ?, province = ?, city = ?, barangay = ?, street = ?, id_type = ?";
    $types = "ssssssss";
    $params = [$phone, $date_of_birth, $gender, $province, $city, $barangay, $street, $id_type];

    if ($id_front_path) {
        $query .= ", id_front = ?";
        $types .= "s";
        $params[] = $id_front_path;
    }
    if ($id_back_path) {
        $query .= ", id_back = ?";
        $types .= "s";
        $params[] = $id_back_path;
    }
    if ($selfie_path) {
        $query .= ", selfie_with_id = ?";
        $types .= "s";
        $params[] = $selfie_path;
    }

    $query .= " WHERE user_id = ?";
    $types .= "s";
    $params[] = $user_id;

    $update = $conn->prepare($query);
    $update->bind_param($types, ...$params);
    $update->execute();

} else {
    // 🟡 INSERT new record if not existing
    $insert = $conn->prepare("
        INSERT INTO user_info 
        (user_id, phone, date_of_birth, gender, province, city, barangay, street, id_type, id_front, id_back, selfie_with_id, verification_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $insert->bind_param(
        "ssssssssssss",
        $user_id, $phone, $date_of_birth, $gender, $province, $city,
        $barangay, $street, $id_type, $id_front_path, $id_back_path, $selfie_path
    );
    $insert->execute();
}

// ✅ Return JSON response
echo json_encode(["status" => "success", "message" => "Profile updated successfully!"]);
?>
