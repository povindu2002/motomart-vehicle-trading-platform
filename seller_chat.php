<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$buyer_id = $_GET['buyer_id'] ?? null;

if (!$buyer_id || !is_numeric($buyer_id)) {
    die("Invalid Buyer ID");
}

// verify buyer exists
$stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
$stmt->execute([$buyer_id]);
$buyer = $stmt->fetch();

if (!$buyer) {
    die("Buyer not found");
}
// ===============================
// MARK MESSAGES AS READ
// ===============================
$update = $pdo->prepare("
    UPDATE messages 
    SET is_read = 1 
    WHERE sender_id = ? 
    AND receiver_id = ?
    AND is_read = 0
");

$update->execute([$buyer_id, $user_id]);
//
// ===============================
// SEND MESSAGE (FIX ADDED HERE)
// ===============================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $message = trim($_POST['message'] ?? '');

    if (!empty($message)) {

       $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, message, created_at, is_read)
            VALUES (?, ?, ?, NOW(), 0)
        ");

        $stmt->execute([$user_id, $buyer_id, $message]);

        header("Location: seller_chat.php?buyer_id=" . $buyer_id);
        exit;
    }
}

// ===============================
// GET MESSAGES
// ===============================
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name
    FROM messages m
    JOIN private_users u ON u.user_id = m.sender_id
    WHERE (m.sender_id = ? AND m.receiver_id = ?)
       OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
");



$stmt->execute([$user_id, $buyer_id, $buyer_id, $user_id]);
$chat = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
<title>Chat</title>

<style>
body {
    font-family: Arial;
    background: #e5ddd5;
    margin: 0;
}

.chat-container {
    width: 700px;
    height: 600px;
    margin: 30px auto;
    display: flex;
    flex-direction: column;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
}

.chat-header {
    background: #075e54;
    color: white;
    padding: 10px;
    display: flex;
    justify-content: space-between;
}

.messages {
    flex: 1;
    padding: 10px;
    overflow-y: auto;
    background: #efeae2;
    display: flex;
    flex-direction: column;
}

.msg {
    max-width: 60%;
    padding: 10px;
    margin: 5px;
    border-radius: 10px;
}

.sent {
    background: #dcf8c6;
    align-self: flex-end;
}

.received {
    background: #fff;
    align-self: flex-start;
}

.chat-input {
    display: flex;
    padding: 10px;
    background: #f0f0f0;
}

.chat-input textarea {
    flex: 1;
    padding: 10px;
    border-radius: 20px;
    border: none;
    resize: none;
}

.chat-input button {
    margin-left: 10px;
    background: #25d366;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 20px;
    cursor: pointer;
}

.close-btn {
    background: red;
    color: white;
    padding: 5px 10px;
    text-decoration: none;
    border-radius: 10px;
}
</style>

</head>

<body>

<div class="chat-container">

    <!-- HEADER -->
    <div class="chat-header">
        <div>Chat with <?php echo htmlspecialchars($buyer['full_name']); ?></div>
        <a class="close-btn" href="smessage.php">Close</a>
    </div>

    <!-- MESSAGES -->
    <div class="messages" id="chatBox">

        <?php foreach ($chat as $c): ?>

            <div class="msg <?php echo $c['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                <?php echo htmlspecialchars($c['message']); ?>
            </div>

        <?php endforeach; ?>

    </div>

    <!-- INPUT -->
    <form method="POST" class="chat-input">
        <textarea name="message" required placeholder="Type message..."></textarea>
        <button type="submit">Send</button>
    </form>

</div>

<script>
document.getElementById("chatBox").scrollTop =
document.getElementById("chatBox").scrollHeight;
</script>

</body>
</html>