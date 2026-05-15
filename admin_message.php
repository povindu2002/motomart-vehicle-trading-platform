<?php
require 'includes/db.php';

$stmt = $pdo->prepare("SELECT * FROM admin_messages ORDER BY created_at DESC");
$stmt->execute();
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Admin Dashboard</title>
    <link rel="stylesheet" href="css/admin_message.css?v=2">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
   
<!-- Header -->
     <nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo23.png" alt="MotoMart logo" class="logo">
      </div>

      <ul class="nav-links">

      <li><a href="admin_dashboard.php"  >Dashboard</a></li>
      <li><a href="admin_payment.php">Payments</a></li>
      <li><a href="#" class= "active">Messages</a></li>
    </ul>

    <div class="nav-buttons">
      <a href="logout.php" class="sign-out">Sign Out</a>
    </div>
    
  </div>
</nav>

   
    <div class="main-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div class="admin-info">
                    <h3>Admin</h3>
                    <p>Admin@motomart.com</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="admin_dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                <a href="admin_payment.php"><i class="fa-solid fa-credit-card"></i> Payments</a>
                <a href="#" class="active"><i class="fa-solid fa-message"></i> Messages</a>
            </nav>
        </aside>

        <!-- Content Area -->
        <main class="content">
            <div class="breadcrumb">
                Dashboard &gt; <span>Overview</span>
            </div>

            <section class="page-header">
                <h1>Message Center</h1>
                <p>Manage and respond to user inquiries</p>
            </section>

            <!-- Stat Card -->
            <div class="stat-card">
                <div class="stat-header">
                    <span>New Message</span>
                    <i class="far fa-comment-alt"></i>
                </div>
                <div class="stat-value">3</div>
            </div>

            <!-- Table Section -->
            <section class="table-container">
                <div class="table-header">
                    <h2>Seller Listings</h2>
                    <p>Manage and approve paid vehicle listings</p>
                </div>
                <table class="listings-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>E-mail</th>
                            <th>User Type</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                        <tr>
                            <td><?= htmlspecialchars($msg['name']) ?></td>
                            <td><?= htmlspecialchars($msg['email']) ?></td>
                            <td><?= htmlspecialchars($msg['user_type']) ?></td>
                            <td>
                                <?= date('Y-m-d', strtotime($msg['created_at'])) ?>
                                <span class="time"><?= date('h:i A', strtotime($msg['created_at'])) ?></span>
                            </td>
                            <td class="actions">
                                <button class="view-btn" onclick="openChat(
                                    <?= $msg['id'] ?>,
                                    `<?= htmlspecialchars($msg['message']) ?>`,
                                    `<?= htmlspecialchars($msg['admin_reply'] ?? '') ?>`)">
                                    View / Reply
                                </button>

                                <a href="deleteadmin_message.php?id=<?= $msg['id'] ?>">
                                    <button class="delete-btn">Delete</button>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- CHAT BOX -->

    <div id="chatBox" class="chat-modal">
            <div class="chat-card">

                <!-- HEADER -->
                <div class="chat-header">
                    <div class="chat-title">
                        <i class="fa-solid fa-comments"></i>
                        <span>Message Center</span>
                    </div>
                    <button class="close-btn" onclick="closeChat()">✕</button>
                </div>

                <!-- BODY -->
                <div class="chat-body">

                    <!-- USER MESSAGE -->
                    <div class="msg user-msg">
                        <div class="msg-label">User Message</div>
                        <div id="userMsg" class="msg-bubble"></div>
                    </div>

                    <!-- ADMIN REPLY -->
                    <div class="msg admin-msg">
                        <div class="msg-label">Admin Reply</div>

                        <form method="POST" action="adminreply_message.php">
                            <input type="hidden" name="id" id="msgId">

                            <textarea 
                                name="reply" 
                                id="adminReply" 
                                placeholder="Type your reply..."
                                class="chat-input"
                            ></textarea>

                            <button type="submit" class="send-btn">
                                <i class="fa-solid fa-paper-plane"></i> Send Reply
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>

    <!-- CHAT BOX END -->


    <script>
        function openChat(id, userMsg, reply) {
            document.getElementById("chatBox").style.display = "block";
            document.getElementById("msgId").value = id;
            document.getElementById("userMsg").innerText = userMsg;
            document.getElementById("adminReply").value = reply;
        }

        function closeChat() {
            document.getElementById("chatBox").style.display = "none";
        }
    </script>


</body>
</html>