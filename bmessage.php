<?php
session_start();
require 'includes/db.php';

// ===============================
// LOGIN CHECK
// ===============================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ===============================
// GET BUYER INFO
// ===============================
if ($_SESSION['role'] === 'seller') {
    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
} else {
    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
}

$stmt->execute([$user_id]);
$user = $stmt->fetch();
// ===============================
// INITIALS
// ===============================
$fullName = trim($user['full_name'] ?? 'User');
$nameParts = preg_split('/\s+/', $fullName);

$firstInitial = strtoupper(substr($nameParts[0] ?? '', 0, 1));
$lastInitial  = isset($nameParts[1]) ? strtoupper(substr($nameParts[1], 0, 1)) : '';
$initials = $firstInitial . $lastInitial;

// ===============================
// GET MESSAGES (FIXED)
// ===============================
$stmt = $pdo->prepare("
    SELECT 
        CASE 
            WHEN sender_id = ? THEN receiver_id
            ELSE sender_id
        END AS chat_user,

        CASE 
            WHEN sender_id = ? THEN receiver_type
            ELSE sender_type
        END AS chat_user_type,

        MAX(created_at) AS last_time,

        SUBSTRING_INDEX(
            GROUP_CONCAT(message ORDER BY created_at DESC),
            ',', 1
        ) AS last_message,

        SUM(CASE WHEN is_read = 0 AND receiver_id = ? THEN 1 ELSE 0 END) AS unread_count

    FROM messages
    WHERE sender_id = ? OR receiver_id = ?
    GROUP BY chat_user, chat_user_type
    ORDER BY last_time DESC
");

$stmt->execute([
    $user_id,
    $user_id,
    $user_id,
    $user_id,
    $user_id
]);

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Dashboard</title>
    <link rel="stylesheet" href="css/bmessage12.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<!-- Header -->
     <nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo23.png" alt="MotoMart logo" class="logo">
      </div>

    <ul class="nav-links">
      <li><a href="index.php" class="">Home</a></li>
      <li><a href="contact.php" >Contact</a></li>
      <li><a href="about.php">About</a></li>
      <a href="#" class="active">Dashboard</a>
    </ul>

    <div class="nav-buttons">
      <a href="logout.php" class="sign-out">Sign Out</a>
    </div>
    
  </div>
</nav>

<div class="main-container">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="profile-section">
            <div class="avatar"><?php echo $initials; ?></div>
            <div class="profile-info">
                <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                <p>Buyer Account</p>
            </div>
        </div>

        <nav class="side-nav">
            <a href="buyer_dashboard.php" class="nav-item">
                <i class="fas fa-user"></i> Overview
            </a>
            <a href="bsaved.php" class="nav-item">
                <i class="far fa-heart"></i> Saved Vehicles
            </a>
            <a href="breserve.php" class="nav-item"> <i class="fas fa-calendar-check"></i> Reserved Vehicles  </a>
            <a href="bmessage.php" class="nav-item active">
                <i class="far fa-comment-alt"></i> Messages
            </a>
           
            <a href="bdelete.php" class="nav-item">
                <i class="fas fa-trash-alt"></i> Delete Account
            </a>
        </nav>
    </aside>

    <!-- Content -->
    <main class="content">

        <div class="breadcrumbs">
            Dashboard > <span>Messages</span>
        </div>

        <div class="summary-card">
            <h2>Total Messages</h2>
            <div class="count">
                <?php
                $totalUnread = 0;

                foreach ($messages as $msg) {
                    $totalUnread += $msg['unread_count'];
                }

                echo $totalUnread;
                ?>
            </div>
        </div>

        <div class="message-list">
<?php if (!empty($messages)): ?>

    <?php foreach ($messages as $msg): ?>

        <?php 
        $stmtUser = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
        $stmtUser->execute([$msg['chat_user']]);
        $seller = $stmtUser->fetch();

        $fullName = $seller['full_name'] ?? 'User';

        $nameParts = explode(" ", trim($fullName));

        $initials = strtoupper(
            ($nameParts[0][0] ?? '') . 
            ($nameParts[1][0] ?? '')
        );
        ?>

        <div class="message-item">

            <div class="msg-avatar">
                <?php echo $initials; ?>
            </div>

            <div class="msg-body">
                <h4><?php echo htmlspecialchars($fullName); ?></h4>
                <p><?php echo htmlspecialchars($msg['last_message']); ?></p>
            </div>

            <div class="msg-meta">
                <span class="time">
                    <?php echo $msg['last_time'] ? date("h:i A", strtotime($msg['last_time'])) : ''; ?>
                </span>

                <?php if ($msg['unread_count'] > 0): ?>
                    <span class="badge">
                        New (<?php echo $msg['unread_count']; ?>)
                    </span>
                <?php endif; ?>
            </div>

            <div style="display:flex; gap:6px;">

                <form method="GET" action="chat.php">
                    <input type="hidden" name="user" value="<?php echo $msg['chat_user']; ?>">
                    <button type="submit" class="btn-view">View</button>
                </form>

                <form method="POST" action="delete_conversation.php"
                      onsubmit="return confirm('Delete this conversation?');">
                    <input type="hidden" name="other_user" value="<?php echo $msg['chat_user']; ?>">
                    <button type="submit" class="btn-view" style="background:red;">
                        Delete
                    </button>
                </form>

            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p style="padding:20px;">No messages yet.</p>

<?php endif; ?>
            

</div>

    </main>
</div>

</body>
</html>