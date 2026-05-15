<?php
session_start();
require 'includes/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $pdo->prepare("SELECT full_name, email, location FROM private_users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

// Full name
$fullName = trim($user['full_name'] ?? 'User');

// Split name
$nameParts = preg_split('/\s+/', $fullName);

// Initials
$firstInitial = strtoupper(substr($nameParts[0], 0, 1));
$lastInitial  = isset($nameParts[1]) ? strtoupper(substr($nameParts[1], 0, 1)) : '';

$initials = $firstInitial . $lastInitial;
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Delete Account</title>
    <link rel="stylesheet" href="css/bdelete.css">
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
</nav>

    <div class="container">
          <!-- Sidebar -->
        <aside class="sidebar">
            <div class="profile-section">
               <div class="avatar"><?php echo $initials; ?></div>
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($fullName); ?></h3>
                    <p>Buyer Account</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="buyer_dashboard.php" class="nav-item "><i class="fas fa-user"></i> Overview</a>
                <a href="bsaved.php" class="nav-item"><i class="far fa-heart"></i> Saved Vehicles</a>
                <a href="breserve.php" class="nav-item"> <i class="fas fa-calendar-check"></i> Reserved Vehicles  </a>
                <a href="bmessage.php" class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="bdelete.php" class="nav-item active"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="content">
            <div class="breadcrumb">Dashboard > <span>Delete Account</span></div>
            
            <section class="delete-section">
                <h1>Delete Your Account</h1>
                <p class="subtitle">Deleting your MotoMart account will permanently remove your profile, saved vehicles, messages, and purchase history</p>

                <div class="main-grid">
                    <!-- Warning Box -->
                    <div class="warning-box">
                        <div class="warning-header">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Warning: This action is permanent</span>
                        </div>
                        <ul>
                            <li>Your account will be permanently deleted</li>
                            <li>You will lose all saved vehicles</li>
                            <li>All messages and purchase history will be removed</li>
                            <li>This action cannot be undone</li>
                        </ul>
                    </div>

                    <!-- Account Info -->
                    <div class="info-card">
                        <h3>Account information</h3>
                        <div class="info-grid">
                            <label>Name :</label> 
                            <span><?php echo htmlspecialchars($fullName); ?></span>

                            <label>Email :</label> 
                            <span><?php echo htmlspecialchars($user['email']); ?></span>

                            <label>Location :</label> 
                            <span><?php echo htmlspecialchars($user['location']); ?></span>
                            <label>Account Type :</label> <span>Buyer</span>
                        </div>
                    </div>
                </div>

                <!-- Form Section -->
                <div class="reason-section">
                    <h3>Reason for Deleting <small>(optional)</small></h3>
                    <div class="radio-grid">
                        <label><input type="radio" name="reason"> I found a vehicle already</label>
                        <label><input type="radio" name="reason"> I am not using MotoMart anymore</label>
                        <label><input type="radio" name="reason"> Too many emails / notifications</label>
                        <label><input type="radio" name="reason"> Privacy concerns</label>
                        <label><input type="radio" name="reason"> I created another account</label>
                        <label><input type="radio" name="reason"> Other <span class="gray">Tell us more(optional)</span></label>
                    </div>
                    <input type="text" class="full-input" placeholder="Tell us more(optional)">
                </div>

                <div class="confirm-section">
                    <h3>Confirm Your Password</h3>
                    <div class="password-input">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" placeholder="Enter your password">
                    </div>
                    <label class="checkbox-container">
                        <input type="checkbox">
                        <span class="checkmark"></span>
                        I understand that deleting my account is permanent
                    </label>
                </div>

                <div class="actions">
                    <button class="btn-cancel">Cancel</button>
                    <button class="btn-delete">Delete My Account</button>
                </div>
            </section>
        </main>
    </div>

</body>
</html>