<?php
session_start();
include('connect.php');

// -----------------------------------------------------
// ✅ 1. Require Login
// -----------------------------------------------------
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first to take the survey.'); window.location.href='login.html';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// -----------------------------------------------------
// ✅ 2. Validate User Exists
// -----------------------------------------------------
$stmtCheckUser = $conn->prepare("SELECT COUNT(*) FROM users WHERE user_id = ?");
$stmtCheckUser->bind_param("s", $user_id);
$stmtCheckUser->execute();
$stmtCheckUser->bind_result($userExists);
$stmtCheckUser->fetch();
$stmtCheckUser->close();

if ($userExists == 0) {
    echo "<script>alert('Invalid user. Please log in again.'); window.location.href='login.html';</script>";
    exit;
}

// -----------------------------------------------------
// ✅ 3. Handle FORM SUBMIT
// -----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Answers
    $q1 = $_POST['q1'];
    $q2 = $_POST['q2'];
    $q3 = $_POST['q3'];
    $q4 = $_POST['q4'];
    $q5 = $_POST['q5'];

    // Convert to score
    function toScore($ans) {
        return (strtolower($ans) === 'oo') ? 1 : 0;
    }

    $score1 = toScore($q1);
    $score2 = toScore($q2);
    $score3 = toScore($q3);
    $score4 = toScore($q4);
    $score5 = toScore($q5);

    // -----------------------------------------------------
    // ✅ 4. Compute Final Survey Score 0–100
    // -----------------------------------------------------
    $base_survey_score = (($score1 + $score2 + $score3 + $score4 + $score5) / 5) * 100;

    // -----------------------------------------------------
    // ✅ 5. Description Based on Score
    // -----------------------------------------------------
    if ($base_survey_score <= 20) {
        $description = "Has little understanding; needs guidance.";
    } elseif ($base_survey_score <= 40) {
        $description = "Developing awareness; basic knowledge present.";
    } elseif ($base_survey_score <= 60) {
        $description = "Understands key ideas; can apply in some cases.";
    } elseif ($base_survey_score <= 80) {
        $description = "Strong knowledge; consistent understanding.";
    } else {
        $description = "Expert-level knowledge; can lead or teach others.";
    }

    // -----------------------------------------------------
    // ✅ 6. Check if Survey Already Completed
    // -----------------------------------------------------
    $stmtCheckSurvey = $conn->prepare("SELECT COUNT(*) FROM survey_responses WHERE user_id = ?");
    $stmtCheckSurvey->bind_param("s", $user_id);
    $stmtCheckSurvey->execute();
    $stmtCheckSurvey->bind_result($surveyExists);
    $stmtCheckSurvey->fetch();
    $stmtCheckSurvey->close();

    if ($surveyExists > 0) {
        echo "<script>alert('You have already completed the survey.'); window.location.href='home_game.html';</script>";
        exit;
    }

    // -----------------------------------------------------
    // ✅ 7. Insert Survey Response
    // -----------------------------------------------------
    $stmt = $conn->prepare("INSERT INTO survey_responses 
        (user_id, q1, q2, q3, q4, q5, base_survey_score, description)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssds",
        $user_id, $q1, $q2, $q3, $q4, $q5, $base_survey_score, $description
    );
    $stmt->execute();
    $stmt->close();

    // -----------------------------------------------------
    // ✅ 8. Ensure Engagement Report Row Exists
    // -----------------------------------------------------
    $stmtCheckEngage = $conn->prepare("SELECT COUNT(*) FROM engagement_report WHERE user_id = ?");
    $stmtCheckEngage->bind_param("s", $user_id);
    $stmtCheckEngage->execute();
    $stmtCheckEngage->bind_result($engageExists);
    $stmtCheckEngage->fetch();
    $stmtCheckEngage->close();

    if ($engageExists == 0) {
        $stmtInsertEngage = $conn->prepare("INSERT INTO engagement_report (user_id) VALUES (?)");
        $stmtInsertEngage->bind_param("s", $user_id);
        $stmtInsertEngage->execute();
        $stmtInsertEngage->close();
    }

    // -----------------------------------------------------
    // ✅ 9. Save Score → engagement_report.total_score
    // -----------------------------------------------------
    $stmtUpdateScore = $conn->prepare("
        UPDATE engagement_report
        SET total_score = ?, base_survey_completed = 1, last_active = NOW()
        WHERE user_id = ?
    ");
    $stmtUpdateScore->bind_param("ds", $base_survey_score, $user_id);
    $stmtUpdateScore->execute();
    $stmtUpdateScore->close();

    // -----------------------------------------------------
    // ✅ 10. Redirect with success
    // -----------------------------------------------------
    echo "<script>
            alert('Salamat sa iyong pagsagot sa survey!');
            window.location.href='trivia.php';
          </script>";
}

$conn->close();
?>
