<?php
session_start();
require 'includes/db.php';

$_SESSION['role'] === 'buyer'

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About MotoMart</title>
    <link rel="stylesheet" href="css/about1.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
      <li><a href="contact.php">Contact</a></li>
      <li><a href="#" class ="active">About</a></li>

      <?php if (isset($_SESSION['user_id'])): ?>
    <li>
        <a href="<?php echo $_SESSION['role'] === 'buyer' ? 'buyer_dashboard.php' : 'seller_dashboard.php'; ?>">
            Dashboard
        </a>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>About MotoMart</h1>
            <p>The most trusted online marketplace for buying and selling vehicles.<br>Connecting buyers and sellers since 2025</p>
        </div>
    </section>

    <!-- Mission Section -->
    <section class="mission">
        <div class="container mission-grid">
            <div class="mission-text">
                <h2>Our Mission</h2>
                <p>At MotoMart, our mission is to transform the way people buy and sell motorcycles and vehicles by making the process simple, transparent, and hassle-free.</p>
                <p>We aim to connect trusted buyers with verified sellers through a secure and user-friendly platform. MotoMart provides detailed vehicle information, fair pricing insights, and a safe marketplace experience so every transaction is smooth, reliable, and stress-free.</p>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="icon">🚲</span>
                    <h3>10,000+</h3>
                    <p>Vehicles Sold</p>
                </div>
                <div class="stat-card">
                    <span class="icon">👥</span>
                    <h3>10,000+</h3>
                    <p>Happy Customers</p>
                </div>
                <div class="stat-card">
                    <span class="icon">🛡️</span>
                    <h3>10,000+</h3>
                    <p>Verified Dealers</p>
                </div>
                <div class="stat-card">
                    <span class="icon">⭐</span>
                    <h3>10,000+</h3>
                    <p>Customer Rating</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section class="why-choose">
        <div class="container">
            <div class="section-header">
                <h2>Why Choose AutoMarket?</h2>
                <p>We provide the tools, security, and support you need for a successful vehicle transaction</p>
            </div>
            <div class="features-grid">

                <div class="feature-card">
                    <div class="check-icon">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <h3>Verified Listings</h3>
                    <p>Every vehicle is inspected and verified for quality and authenticity before listing.</p>
                </div>

                <div class="feature-card">
                    <div class="check-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Trusted Community</h3>
                    <p>Join thousands of satisfied buyers and sellers in our trusted marketplace.</p>
                </div>

                <div class="feature-card">
                    <div class="check-icon">
                        <i class="fas fa-gem"></i>
                    </div>
                    <h3>Premium Experience</h3>
                    <p>Enjoy a seamless buying and selling experience with our user-friendly platform.</p>
                </div>

                <div class="feature-card">
                    <div class="check-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Secure Transactions</h3>
                    <p>Safe and secure payment processing with buyer and seller protection.</p>
                </div>

            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="cta">
        <div class="container">
            <h2>Ready to Find Your Perfect Vehicle?</h2>
            <div class="cta-buttons">
                <button class="btn-white">Browse Vehicles</button>
                <button class="btn-white">Sell Vehicles</button>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <h3 class="footer-logo">MotoMart</h3>
                <p>The most trusted marketplace for buying and selling vehicles. We inspect every vehicle to ensure quality and peace of mind.</p>
            </div>
            <div class="footer-col">
                <h4>Buy</h4>
                <ul>
                    <li><a href="#">Used Vehicles</a></li>
                    <li><a href="#">New Vehicles</a></li>
                    <li><a href="#">Certified Pre-Owned</a></li>
                    <li><a href="#">Start Your Purchase Online</a></li>
                    <li><a href="#">Dealerships Near Me</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Sell / Trade</h4>
                <ul>
                    <li><a href="#">Sell My Vehicle</a></li>
                    <li><a href="#">Vehicle Value Estimator</a></li>
                    <li><a href="#">Instant Cash Offer</a></li>
                    <li><a href="#">Trade-In Value</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Company</h4>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Contact</a></li>
                    <li><a href="#">Terms of Service</a></li>
                </ul>
            </div>
        </div>
    </footer>

</body>
</html>