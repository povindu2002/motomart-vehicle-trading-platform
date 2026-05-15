<?php
session_start();
require 'includes/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user
$stmt = $pdo->prepare("SELECT full_name FROM private_users WHERE user_id = ?");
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
    <title>MotoMart - Purchased Vehicles</title>
    <link rel="stylesheet" href="css/bpurchase1.css">
    <!-- Using FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <!-- Header -->
     <nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo2.png" alt="MotoMart logo" class="logo">
      </div>

    <ul class="nav-links">
      <li><a href="index.php" class="">Home</a></li>
      <li><a href="contact.php" >Contact</a></li>
      <li><a href="#">About</a></li>
      <a href="#" class="active">Dashboard</a>
    </ul>

    <div class="nav-buttons">
      <button class="sign-out">Sign Out</button>
    </div>
    
  </div>
</nav>

   <div class="container">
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
                <a href="buyer_dashboard.php" class="nav-item "><i class="fas fa-user"></i> Overview</a>
                <a href="bsaved.php" class="nav-item "><i class="far fa-heart"></i> Saved Vehicles</a>
                <a href="breserve.php" class="nav-item"> <i class="fas fa-calendar-check"></i> Reserved Vehicles  </a>
                <a href="bmessage.php" class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="#" class="nav-item active"><i class="fas fa-car"></i> Purchased Vehicles</a>
                <a href="bdelete.php" class="nav-item"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </nav>
        </aside>

        <!-- Content Area -->
        <main class="content">
            <div class="breadcrumb">Dashboard &rsaquo; Purchased Vehicles</div>

            <div class="summary-card">
                <h3>Total Purchased Vehicles</h3>
                <div class="count">01</div>
            </div>

            <h2 class="section-title">Purchased Vehicles</h2>

            <div class="vehicle-grid">
                <!-- Vehicle Card 1 -->
                <div class="card">
                    <img src="assets/wagon1.jpg" alt="Vehicle" class="car-img" style="background:#ddd"> 
                    <div class="card-details">
                        <h4>2018 Suzuki Wagon R FX</h4>
                        <p class="price">Rs 5,500,000</p>
                        <h3>Purchased Date</h3>
                        <p class = "date" >Aug 13,2025</p>
                    
                    </div>
                </div>

              
            </div>
        </main>
    </div>

</body>
</html>