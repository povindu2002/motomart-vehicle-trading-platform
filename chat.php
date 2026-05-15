<?php
session_start();
require 'includes/db.php';

// ===============================
// LOGIN CHECK
// ===============================
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ===============================
// RETURN URL (NEW FIX)
// ===============================
$return = $_GET['from'] ?? ($_SESSION['role'] === 'seller' ? 'smessage.php' : 'bmessage.php');
// default seller inbox, change if needed

// ===============================
// DETERMINE CURRENT USER TYPE
// ===============================
$stmt = $pdo->prepare("
    SELECT 'private' AS type FROM private_users WHERE user_id = ?
    UNION
    SELECT 'company' AS type FROM company_users WHERE cuser_id = ?
");

$stmt->execute([$user_id, $user_id]);
$user_type = $stmt->fetchColumn();

// ===============================
// VALIDATE CHAT USER
// ===============================
if (!isset($_GET['user']) || empty($_GET['user'])) {
    die("Invalid user (missing user id).");
}

$other_user = (int) $_GET['user'];

if ($other_user <= 0) {
    die("Invalid user (bad id).");
}

$other_user = (int) $_GET['user'];

// ===============================
// AUTO DETECT OTHER USER TYPE
// ===============================
$stmt = $pdo->prepare("
    SELECT user_id AS id, full_name AS name, 'private' AS type 
    FROM private_users WHERE user_id = ?

    UNION

    SELECT cuser_id AS id, company_name AS name, 'company' AS type 
    FROM company_users WHERE cuser_id = ?
");

$stmt->execute([$other_user, $other_user]);
$other = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$other) {
    die("User not found.");
}

$other_type   = $other['type'];
$displayName  = $other['name'];

// ===============================
// MARK AS READ
// ===============================
$stmt = $pdo->prepare("
    UPDATE messages 
    SET is_read = 1 
    WHERE receiver_id = ? 
      AND receiver_type = ?
      AND sender_id = ? 
      AND sender_type = ?
");

$stmt->execute([
    $user_id,
    $user_type,
    $other_user,
    $other_type
]);

// ===============================
// SEND MESSAGE
// ===============================
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['message'])) {

    $message = trim($_POST['message']);

    $stmt = $pdo->prepare("
        INSERT INTO messages 
        (sender_id, sender_type, receiver_id, receiver_type, message)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $user_id,
        $user_type,
        $other_user,
        $other_type,
        $message
    ]);

    header("Location: chat.php?user=$other_user&from=$return");
    exit;
}

// ===============================
// LOAD CHAT
// ===============================
$stmt = $pdo->prepare("
    SELECT * FROM messages
    WHERE 
    (sender_id = ? AND sender_type = ? AND receiver_id = ? AND receiver_type = ?)
    OR
    (sender_id = ? AND sender_type = ? AND receiver_id = ? AND receiver_type = ?)
    ORDER BY created_at ASC
");

$stmt->execute([
    $user_id, $user_type, $other_user, $other_type,
    $other_user, $other_type, $user_id, $user_type
]);

$chat = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<title>Chat</title>

<style>
body {
    font-family: 'Segoe UI', sans-serif;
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
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 25px rgba(0,0,0,0.15);
}

/* Header */
.chat-header {
    background: #075e54;
    color: #fff;
    padding: 12px 15px;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-header .close-btn {
    background: #ff4d4d;
    border: none;
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 12px;
}

.chat-header .close-btn:hover {
    background: #e60000;
}

/* Messages */
.messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #efeae2;
    display: flex;
    flex-direction: column;
}

.msg {
    max-width: 65%;
    padding: 10px 14px;
    border-radius: 12px;
    margin-bottom: 10px;
    font-size: 14px;
    word-wrap: break-word;
}

.sent {
    background: #dcf8c6;
    align-self: flex-end;
    border-bottom-right-radius: 4px;
}

.received {
    background: #fff;
    align-self: flex-start;
    border-bottom-left-radius: 4px;
}

.msg small {
    display: block;
    font-size: 11px;
    margin-top: 4px;
    color: #666;
}

/* Input */
.chat-input {
    display: flex;
    padding: 10px;
    background: #f0f0f0;
}

.chat-input textarea {
    flex: 1;
    resize: none;
    border-radius: 20px;
    border: none;
    padding: 10px 15px;
    font-size: 14px;
    outline: none;
}

.chat-input button {
    margin-left: 10px;
    background: #25d366;
    border: none;
    color: #fff;
    padding: 10px 18px;
    border-radius: 20px;
    cursor: pointer;
    font-weight: 600;
}

.chat-input button:hover {
    background: #1ebe5d;
}

.delete-btn {
    background: transparent;
    border: none;
    color: red;
    font-size: 11px;
    cursor: pointer;
    margin-left: 5px;
}
</style>
</head>

<body>

<div class="chat-container">

    <!-- HEADER -->
  <div class="chat-header">
    <span>Chat with <?php echo htmlspecialchars($displayName); ?></span>

    <!-- CLOSE BUTTON -->
    <button class="close-btn" onclick="window.location.href='<?= $return ?>'">
    Close
</button>
</div>
    <!-- MESSAGES -->
    <div class="messages" id="chatBox">
        <?php foreach ($chat as $c): ?>
            
            <div class="msg <?php echo $c['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                
                <?php echo htmlspecialchars($c['message']); ?>
                
                <small>
                    <?php echo date("h:i A", strtotime($c['created_at'])); ?>

                    <?php if ($c['sender_id'] == $user_id): ?>
                        <form method="POST" action="delete_single.php" style="display:inline;">
                            <input type="hidden" name="msg_id" value="<?php echo $c['id']; ?>">
                            <input type="hidden" name="user" value="<?php echo $other_user; ?>">
                            <button class="delete-btn" onclick="return confirm('Delete this message?');">
                                Delete
                            </button>
                        </form>
                    <?php endif; ?>
                </small>

            </div>

        <?php endforeach; ?>
    </div>

    <!-- INPUT -->
       <form action="chat.php?user=<?= $other_user ?>" method="POST" class="chat-input">

    <textarea name="message" required></textarea>

    <button type="submit">Send</button>

</form> 
    
    </div>

<script>
    // Auto scroll to bottom
    const chatBox = document.getElementById("chatBox");
    chatBox.scrollTop = chatBox.scrollHeight;
</script>

</body>
</html>