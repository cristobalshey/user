<?php
include("connect.php");
session_start();

if (!isset($_SESSION['user_id'])) {
    exit;
}

$user_id = $_SESSION['user_id'];

$query = $conn->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY sent_at ASC");
$query->bind_param("s", $user_id);
$query->execute();
$result = $query->get_result();

while ($row = $result->fetch_assoc()):
    $isUser = $row['sender'] === 'user';
?>
    <div class="row <?= $isUser ? 'user' : 'admin' ?>">
        <?php if (!$isUser): ?>
            <div class="avatar"><i class="fa-solid fa-leaf"></i></div>
        <?php endif; ?>

        <div>
            <div class="bubble <?= $isUser ? 'user' : 'admin' ?>">
                <?= htmlspecialchars($row['message']) ?>
            </div>
            <div class="meta"><?= $row['sent_at'] ?></div>
        </div>
    </div>
<?php endwhile; ?>
