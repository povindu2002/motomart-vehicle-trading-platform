<?php
session_start();
require 'includes/db.php';

// ===============================
// CHECK LOGIN
// ===============================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'] ?? '';

$displayName = 'User';
$user = [];

// ===============================
// LOAD USER DATA (PRIVATE / COMPANY)
// ===============================

if ($role === 'company') {

    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("Company not found.");
    }

    $displayName = $user['company_name'];

} else {

    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("User not found.");
    }

    $displayName = $user['full_name'];
}
$stmt = $pdo->prepare("
SELECT 
    CASE 
        WHEN m.sender_id = :user_id THEN m.receiver_id
        ELSE m.sender_id
    END AS chat_user_id,

    MAX(m.created_at) AS created_at,

    SUBSTRING_INDEX(
        GROUP_CONCAT(m.message ORDER BY m.created_at DESC SEPARATOR '||'),
        '||', 1
    ) AS message,

    SUM(
        CASE 
            WHEN m.receiver_id = :user_id AND m.is_read = 0 THEN 1 
            ELSE 0 
        END
    ) AS unread_count

FROM messages m
WHERE m.sender_id = :user_id OR m.receiver_id = :user_id
GROUP BY chat_user_id
ORDER BY created_at DESC
");


$stmt->execute(['user_id' => $user_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($messages as &$msg) {

    $chatUserId = $msg['chat_user_id'];

    // 1. Check PRIVATE user first
    $stmt = $pdo->prepare("SELECT full_name FROM private_users WHERE user_id = ?");
    $stmt->execute([$chatUserId]);
    $private = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($private && !empty($private['full_name'])) {
        $msg['sender_name'] = $private['full_name'];
        $msg['user_type'] = 'private';
    } 
    else {

        // 2. Check COMPANY user
        $stmt = $pdo->prepare("SELECT company_name FROM company_users WHERE cuser_id = ?");
        $stmt->execute([$chatUserId]);
        $company = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($company && !empty($company['company_name'])) {
            $msg['sender_name'] = $company['company_name'];
            $msg['user_type'] = 'company';
        } 
        else {
            $msg['sender_name'] = 'Unknown User';
            $msg['user_type'] = 'unknown';
        }
    }
}
unset($msg);

$totalUnread = 0;

foreach ($messages as $msg) {
    $totalUnread += (int)$msg['unread_count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Dashboard</title>
    <link rel="stylesheet" href="css/smessage11.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- Header -->
<nav class="navbar">
    <div class="nav-container">
        <div class="brand">
            <img src="assets/logo2.png" alt="MotoMart logo" class="logo">
        </div>

        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="#">About</a></li>
            <li><a class="active">Dashboard</a></li>
        </ul>

        <div class="nav-buttons">
            <a href="logout.php" class="sign-out">Sign Out</a>
        </div>
    </div>
</nav>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="profile-card">
            <?php
                    $initials = '';

                    if (!empty($displayName)) {
                        $nameParts = explode(' ', trim($displayName));
                        
                        // First letter of first name
                        $initials .= strtoupper(substr($nameParts[0], 0, 1));
                        
                        // First letter of last name (if exists)
                        if (count($nameParts) > 1) {
                            $initials .= strtoupper(substr($nameParts[count($nameParts) - 1], 0, 1));
                        }
                    }
                    ?>

                    <div class="avatar-large"><?php echo $initials; ?></div>
                <div class="profile-meta">
                    <h3><?php echo htmlspecialchars($displayName); ?></h3>
                    <p><?php echo ucfirst($role); ?> Account</p>
                </div>
        </div>

        <nav class="side-nav">
            <a href="seller_dashboard.php" class="nav-item">
                <i class="fas fa-user"></i> Overview
            </a>
            <a href="sactive.php" class="nav-item">
                <i class="fa-solid fa-car"></i> Active Vehicles
            </a>
            <a href="sreserve.php" class="nav-item"> <i class="fa-solid fa-clock"></i> Reserved Vehicles </a>
            <a href="#" class="nav-item active">
                <i class="far fa-comment-alt"></i> Messages
            </a>
            <a href="ssold.php" class="nav-item">
                <i class="fa-solid fa-clock-rotate-left"></i> Selling History
            </a>
            <a href="sdelete.php" class="nav-item">
                <i class="fa-solid fa-trash"></i> Delete Account
            </a>
        </nav>

        <a href="addvehicle1.php?new=1" class="btn-add-vehicle">Add My Vehicle</a>
    </aside>

    <!-- Main Content -->
    <main class="content">

        <div class="breadcrumb">
            Dashboard > <span>Messages</span>
        </div>

        <div class="stats-card">
            <h3>Total Messages</h3>
            <div class="count">
                <?php echo $totalUnread; ?>
            </div>
        </div>

        <div class="message-list">

            <?php if (count($messages) > 0): ?>

                <?php foreach ($messages as $msg): ?>

                    <div class="message-item">

                        <?php
                            $initials = '';
                            $nameParts = explode(' ', trim($msg['sender_name']));

                            // First letter
                            $initials .= strtoupper(substr($nameParts[0], 0, 1));

                            // Last name first letter (if exists)
                            if (count($nameParts) > 1) {
                                $initials .= strtoupper(substr($nameParts[count($nameParts) - 1], 0, 1));
                            }
                            ?>

                            <div class="sender-avatar">
                                <?php echo $initials; ?>
                            </div>

                        <!-- Message -->
                        <div class="message-details">
                            <h4><?php echo htmlspecialchars($msg['sender_name']); ?></h4>
                            <p><?php echo htmlspecialchars($msg['message']); ?></p>
                        </div>

                        <!-- Meta -->
                        <div class="message-meta">
                            <span class="time">
                                <?php echo date("h:i A", strtotime($msg['created_at'])); ?>
                            </span>
                            <?php if (!empty($msg['unread_count'])): ?>
                                <span class="unread-badge">New</span>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex; gap:5px;">

                            <!-- VIEW -->
                          <form method="GET" action="seller_chat.php">
                                <input type="hidden" name="buyer_id" value="<?php echo $msg['chat_user_id']; ?>">
                                <button type="submit" class="view-btn">View</button>
                          </form>

                            <!-- DELETE -->
                            <form method="POST" action="delete_message.php" 
                                onsubmit="return confirm('Delete this conversation?');">
                                <input type="hidden" name="delete_user" value="<?php echo $msg['chat_user_id']; ?>">
                                <button type="submit" class="view-btn btn-delete ">Delete</button>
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