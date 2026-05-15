<?php
session_start();
require 'includes/db.php';

/* =========================
   ONLY LOGGED IN USERS
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['role']; // buyer or seller

    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];

    $stmt = $pdo->prepare("
        INSERT INTO admin_messages 
        (user_id, name, email, subject, message, user_type)
        VALUES (:user_id, :name, :email, :subject, :message, :user_type)
    ");

    $stmt->execute([
        ':user_id' => $user_id,
        ':name' => $name,
        ':email' => $email,
        ':subject' => $subject,
        ':message' => $message,
        ':user_type' => $user_type
    ]);

    header("Location: contact.php?success=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Contact Us</title>
    <link rel="stylesheet" href="css/contact.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

  <!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo23.png" alt="MotoMart logo" class="logo">
    </div>

    <ul class="nav-links">
      <li><a href="index.php" >Home</a></li>
      <li><a href="#"class="active">Contact</a></li>
      <li><a href="about.php">About</a></li>

      <?php if (isset($_SESSION['user_id'])): ?>
        <li>
          <a href="<?php echo $userRole === 'buyer' ? 'buyer_dashboard.php' : 'seller_dashboard.php'; ?>">Dashboard</a>
        </li>
      <?php endif; ?>
    </ul>

    <div class="nav-buttons">
      <?php if (isset($_SESSION['user_id'])): ?>
        <a class="sign-out" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="btn-text" href="login.php">Sign In</a>
      <?php endif; ?>

      <a href="<?php echo isset($_SESSION['user_id']) ? 'addvehicle1.php?new=1' : 'login.php'; ?>" class="postadd">Post Ad</a>
    </div>
  </div>
</nav>

    <main class="main-content">
        <!-- Back Link -->
        <a href="#" class="back-link"><i class="fas fa-chevron-left"></i> Back</a>

        <!-- Title Section -->
        <div class="title-section">
            <h1>Contact Us</h1>
            <p>We're here to help you with any question or support</p>
        </div>

        <div class="content-grid">
            <!-- Left Side: Contact Form -->
            <div class="form-card">
                <div class="form-header">
                    <i class="far fa-comment-dots"></i>
                    <div>
                        <h3>Send Us Message</h3>
                        <p>Fill Out the form below and we'll get back to you as soon as possible</p>
                    </div>
                </div>

                <form class="contact-form" method="POST" action="">
                    <div class="input-group">
                        <label>Full Name</label>
                        <div class="input-wrapper">
                            <i class="far fa-user"></i>
                            <input type="text" name="name" placeholder="Povindu Pinsara" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Email</label>
                        <div class="input-wrapper">
                            <i class="far fa-envelope"></i>
                            <input type="email" name="email" placeholder="You@example.com" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Subject</label>
                        <input type="text" name="subject" required>
                    </div>

                    <div class="input-group">
                        <label>Message</label>
                        <textarea name="message" required></textarea>
                    </div>

                    <button type="submit" class="send-btn">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>

            <!-- Right Side: FAQ & Illustration -->
            <div class="right-panel">
                <div class="faq-container">
                    <h3 class="faq-title">Frequently Asked Questions</h3>
                    
                    <div class="faq-item">
                        <div class="faq-icon"><i class="fas fa-shopping-cart"></i></div>
                        <span>How to Buy a vehicle ?</span>
                    </div>

                    <div class="faq-item indent">
                        <div class="faq-icon"><i class="fas fa-plus"></i></div>
                        <span>How to post an ad ?</span>
                    </div>

                    <div class="faq-item">
                        <div class="faq-icon"><i class="far fa-credit-card"></i></div>
                        <span>Payment issues ?</span>
                    </div>

                    <div class="faq-item indent">
                        <div class="faq-icon"><i class="far fa-user-circle"></i></div>
                        <span>Account issues ?</span>
                    </div>
                </div>

                <div class="illustration">
                    <img src=" assets/contactus.png" alt="Support Illustration">
                </div>
            </div>
        </div>

        <!-- Social Links Footer -->
        <div class="social-links">
            <div class="social-item">
                <i class="fab fa-facebook" style="color: #1877F2;"></i>
                <span>MotoMart.LK</span>
            </div>
            <div class="social-item">
                <img src="https://img.icons8.com/color/48/instagram-new.png" width="30">
                <span>@MotoMart.LK</span>
            </div>
            <div class="social-item">
                <i class="far fa-comment-dots" style="color: #4CAF50;"></i>
                <span>Contact Admin</span>
            </div>
        </div>
    </main>

</body>
</html>