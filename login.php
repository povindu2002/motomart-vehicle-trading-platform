<?php
session_start();

// Database connection
$host = '127.0.0.1';
$db   = 'motomart1';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// ================= LOGIN =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // ==============================
    // 1️⃣ CHECK PRIVATE USERS
    // ==============================
    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {

    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['role'] = $user['role']; // buyer / seller / admin
    $_SESSION['display_name'] = $user['full_name'];

    // 🔐 ADMIN LOGIN
    if ($user['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    }

    // 👤 BUYER
    elseif ($user['role'] === 'buyer') {
        header("Location: buyer_dashboard.php");
    }

    // 🚗 SELLER
    else {
        header("Location: seller_dashboard.php");
    }

    exit;
}

    // ==============================
    // 2️⃣ CHECK COMPANY USERS
    // ==============================
 $stmt = $pdo->prepare("SELECT * FROM company_users WHERE company_email = ?");
$stmt->execute([$email]);
$company = $stmt->fetch();

if ($company) {

    if (password_verify($password, $company['password'])) {

        $_SESSION['user_id'] = $company['cuser_id']; // your real PK name
        $_SESSION['role'] = 'company';
        $_SESSION['display_name'] = $company['company_name'];

        header("Location: seller_dashboard.php");
        exit;
    } else {
        echo "<script>alert('Wrong password for company');</script>";
    }
}
    // ==============================
    // ❌ INVALID LOGIN
    // ==============================
    echo "<script>alert('Email or Password Incorrect');</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Sign In – AutoMarket</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="css/sign12.css">
   <script src="https://unpkg.com/lucide@latest"></script>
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

<!-- MAIN CONTAINER -->
<div class="container">

  <!-- LEFT IMAGE -->
  <div class="left">
    <img src="assets/Sign1.jpg" alt="Sign Image">
    <div class="overlay"></div>

    <div class="left-content">
      <div class="text">
        <h2>Drive your dream car today.</h2>
        <p>
          Buy, sell, and trade with confidence on the most trusted vehicle marketplace.
        </p>
      </div>
      <footer>© 2026 AutoMarket Inc.</footer>
    </div>
  </div>

  <!-- RIGHT FORM -->
  <div class="right">
    <div class="form-box">

      <div class="top-icon">
        <img src="assets/login12.png" alt ="lg">
      </div>

      <h1>Welcome Back</h1>
      <p class="subtitle">Sign in to your account</p>

      <form method="post" action="login.php">
        <div class="field">
          <label>Email</label>
          <div class="input-icon">
            <span>✉</span>
            <input type="email" name="email" placeholder="you@example.com" required>
          </div>
        </div>

        <div class="field">
          <label>Password</label>
          <div class="input-icon">
            <span>🔒</span>
            <input type="password" name="password" placeholder="••••••••" required>
          </div>
        </div>

        <button type="submit" class="primary-btn">Sign In</button>
      </form>

      <p class="signup">
        Don’t have an account?
        <button type="button" id="registerBtn" class="link-btn">Register</button>
      </p>

    </div>
  </div>
</div>

<!-- REGISTER MODAL -->
<div class="modal-overlay" id="registerModal">
  <div class="modal-content">
    <button class="close-btn" id="closeModal">&times;</button>

    <img src="assets/logpop.png" class="modal-img" alt="Register">

    <h3>Register As</h3>

    <div class="modal-buttons">
      <a href="register_person.php" class="modal-btn">Private Person</a>
      <a href="register_company.php" class="modal-btn">Company</a>
    </div>
  </div>
</div>

<!-- MODAL SCRIPT -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  const modal = document.getElementById("registerModal");
  const openBtn = document.getElementById("registerBtn");
  const closeBtn = document.getElementById("closeModal");

  openBtn.onclick = () => modal.classList.add("active");
  closeBtn.onclick = () => modal.classList.remove("active");

  modal.onclick = (e) => {
    if (e.target === modal) modal.classList.remove("active");
  };
});
</script>

</body>
</html>
