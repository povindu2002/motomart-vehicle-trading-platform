<?php
require 'includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = $_POST['full_name'];
    $email     = $_POST['email'];
    $location  = $_POST['location'];
    $phone     = $_POST['phone'];
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role      = $_POST['role'];

    $stmt = $pdo->prepare("INSERT INTO private_users 
        (role, full_name, email, phone, location, password) 
        VALUES (?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $role,
        $full_name,
        $email,
        $phone,
        $location,
        $password
    ]);

    echo "<script>alert('Registration Successful!');</script>";
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Create Account</title>
    <link rel="stylesheet" href="css/personal_reg.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-container">

    <!-- LEFT LOGO -->
    <div class="brand">
      <img src="assets/logo23.png" class="logo" alt="Logo">
    </div>

    <!-- CENTER NAVIGATION -->
    <div class="nav-center">
      <ul class="nav-links">
        <li><a href="index.php" class="active">Home</a></li>
        <li><a href="contact.php">Contact</a></li>
        <li><a href="#">About</a></li>
      </ul>
    </div>

  </div>
</nav>

    <main class="container">
        <section class="hero-section">
            <div class="hero-overlay">
                <h1>Start your journey with us.</h1>
                <p>Create an account to save searches, contact sellers directly and list your own vehicles for sale</p>
            </div>
        </section>

        <section class="form-section">
            <div class="card">
                <div class="card-header">
                    <div class="user-plus-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h2>Create Account</h2>
                    <p>Join MotoMart to start Buying and Selling vehicles</p>
                </div>

                <form class="signup-form" method="POST" action="">
                    <div class="input-group">
                        <label>Full Name</label>
                        <div class="input-wrapper">
                            <i class="far fa-user"></i>
                            <input type="text" placeholder="Povindu Pinsara" name="full_name" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Email</label>
                        <div class="input-wrapper">
                            <i class="far fa-envelope"></i>                           
                             <input type="email" placeholder="You@example.com" name="email" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Location</label>
                        <div class="input-wrapper">
                            <i class="fas fa-location-dot"></i>
                            <input type="text" placeholder="Padukka" name="location">
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Phone Number</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="tel" placeholder="07 _ _ _ _ _ _ _ _" name="phone">
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" placeholder="******"  name="password" required>
                        </div>
                    </div>

                    <div class="input-group">
                      <label>Role</label>
                      
                      <div class="input-wrapper">
                        <i class="fas fa-user-tag"></i>
                        <select name="role" class="form-select" required>
                          <option value="" disabled selected>Select the Role</option>
                          <option value="buyer">Buyer</option>
                          <option value="seller">Seller</option>
                        </select>
                      </div>
                    </div>

                    <button type="submit" class="btn-primary">Create Account</button>
                </form>

                <p class="footer-text">Already have an account? <a href="login.php">Sign In</a></p>
            </div>
        </section>
    </main>

</body>
</html>