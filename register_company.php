<?php
// ================= DATABASE CONNECTION =================
$host = '127.0.0.1';
$db   = 'motomart1';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// ================= FORM PROCESS =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

            $full_name        = trim($_POST['company_name']);
            $email            = trim($_POST['company_email']);
            $address          = trim($_POST['company_address']);
            $country          = trim($_POST['country']);
            $city            = trim($_POST['city']);
            $phone            = trim($_POST['phone']);
            $role             = $_POST['role'];
            $password         = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $user_type        = 'company';

   // =========================
// CHECK DUPLICATE EMAIL (NEW TABLE)
// =========================
$check = $pdo->prepare("SELECT user_id FROM private_users WHERE email = ?");
$check->execute([$email]);

if ($check->fetch()) {
    echo "<script>alert('Email already registered!');</script>";
} else {

    // =========================
    // INSERT INTO private_users
    // =========================
    $stmt = $pdo->prepare("INSERT INTO private_users 
        (full_name, email, address, country, city, phone, role, user_type, password)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $full_name,
            $email,
            $address,
            $country,
            $city,
            $phone,
            $role,
            $user_type,
            $password
        ]);

    echo "<script>
            alert('Company Registration Successful!');
            window.location='login.php';
          </script>";
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Create Company Account</title>
    <link rel="stylesheet" href="css/company_reg12.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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


    <main class="split-container">
        <!-- Left Hero Section -->
        <section class="hero-section">
            <div class="hero-content">
                <h1>Start your journey with us.</h1>
                <p>Create an account to save searches, contact sellers directly and list your own vehicles for sale</p>
            </div>
        </section>

        <section class="form-section">
            <div class="signup-card">
                <div class="card-header">
                    <div class="header-icon">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <h2>Create Company Account</h2>
                    <p>Join MotoMart to start Buying and Selling vehicles</p>
                </div>

                <form class="signup-form" method="POST" action="">
                    <div class="form-group">
                        <label>Company Name</label>
                        <div class="input-container">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" name="company_name" required  placeholder="Company Name">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Company E-mail</label>
                        <div class="input-container">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" name="company_email" required  placeholder="Company E mail">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Company Address</label>
                        <div class="input-container">
                            <i class="fa-solid fa-location-dot"></i>
                            <input type="text" name="company_address"  placeholder="Company Address">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <input type="text"  name="country" placeholder="Country">
                        </div>
                        <div class="form-group">
                            <input type="text" name="city" placeholder="City">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <div class="input-container">
                            <i class="fa-solid fa-phone"></i>
                            <input type="tel" name="phone"  placeholder="07_ _ _ _ _ _ _ _">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-container">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" required placeholder="******">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Role</label>
                        <select class="role-select" name="role" required>
                            <option value="" disabled selected>Select the Role</option>
                            <option value="buyer">Buyer</option>
                            <option value="seller">Seller</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary">Create Account</button>
                </form>

                <p class="footer-text">Already have an account? <a href="login.php">Sign In</a></p>
            </div>
        </section>
    </main>

</body>
</html>