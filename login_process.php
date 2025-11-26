<?php
session_start();
include('connect.php'); // Make sure $conn is defined

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Fetch user by email
    $stmt = $conn->prepare("SELECT user_id, first_name, role, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($user_id, $first_name, $role, $hashed_password);
        $stmt->fetch();

        // Verify password
        if (password_verify($password, $hashed_password)) {

            // Check if user is banned
            $banStmt = $conn->prepare("
                SELECT reason, duration, banned_at 
                FROM user_bans 
                WHERE user_id = ? AND is_active = 1
                ORDER BY banned_at DESC
                LIMIT 1
            ");
            $banStmt->bind_param("s", $user_id);
            $banStmt->execute();
            $banStmt->store_result();

            if ($banStmt->num_rows > 0) {
                $banStmt->bind_result($reason, $duration, $banned_at);
                $banStmt->fetch();

                // Modern HTML message
                echo "
                <!DOCTYPE html>
                <html lang='en'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Access Denied</title>
                    <style>
                        body { 
                            font-family: 'Segoe UI', sans-serif; 
                            display: flex; 
                            justify-content: center; 
                            align-items: center; 
                            height: 100vh; 
                            background: #f8f9fa; 
                        }
                        .card { 
                            background: #fff; 
                            padding: 40px; 
                            border-radius: 12px; 
                            box-shadow: 0 4px 20px rgba(0,0,0,0.1); 
                            text-align: center; 
                            max-width: 400px;
                        }
                        h1 { color: #dc3545; margin-bottom: 20px; }
                        p { color: #333; line-height: 1.5; }
                        a { display:inline-block; margin-top: 20px; text-decoration:none; color:#fff; background:#28a745; padding:10px 20px; border-radius:8px; }
                        a:hover { background:#218838; }
                    </style>
                </head>
                <body>
                    <div class='card'>
                        <h1>Access Denied</h1>
                        <p>You are currently banned from accessing EcoTrack.</p>
                        <p><strong>Reason:</strong> $reason</p>
                        <p><strong>Duration:</strong> $duration</p>
                        <a href='index.html'>Go Back</a>
                    </div>
                </body>
                </html>
                ";
                exit();
            }
            $banStmt->close();

            // Store user session
            $_SESSION['user_id'] = $user_id;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['role'] = $role;

            // Redirect based on role / engagement
            if ($role === 'facilitator') {
                header("Location: facil/facil_dashboard.php");
                exit();
            }

            $checkEngagement = $conn->prepare("SELECT base_survey_completed FROM engagement_report WHERE user_id = ?");
            $checkEngagement->bind_param("s", $user_id);
            $checkEngagement->execute();
            $checkEngagement->bind_result($base_survey_completed);
            $checkEngagement->fetch();
            $checkEngagement->close();

            if ($base_survey_completed) {
                header("Location: trivia.php");
            } else {
                header("Location: survey.html");
            }
            exit();
        } else {
            echo "<script>alert('Incorrect password. Please try again.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('No account found with that email.'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
