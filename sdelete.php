<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'user';

/* =====================
   LOAD USER DATA FIRST
===================== */
if ($role === 'company') {
    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $table = "company_users";
    $id_column = "cuser_id";
} else {
    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $table = "private_users";
    $id_column = "user_id";
}

/* =====================
   USER NOT FOUND FIX
===================== */
if (!$user) {

    // FORCE LOGOUT HERE ALSO
    $_SESSION = [];
    session_destroy();

    echo "<div style='text-align:center;margin-top:60px;font-family:Arial;'>
            <h2>User not found or already deleted</h2>
            <p>Your account has been removed.</p>
            <a href='index.php?deleted=1' style='
                display:inline-block;
                margin-top:20px;
                padding:10px 25px;
                background:#ff4d4d;
                color:white;
                text-decoration:none;
                border-radius:5px;
            '>Go to Home</a>
          </div>";
    exit();
}

$displayName = $user['name']
    ?? $user['full_name']
    ?? $user['company_name']
    ?? 'User';

/* =====================
   HANDLE DELETE REQUEST
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $password = $_POST['password'] ?? '';
    $confirm = isset($_POST['confirm']);

    if (!$confirm) {
        die("Please confirm deletion.");
    }

    if (!password_verify($password, $user['password'])) {
        die("Incorrect password.");
    }

    // DELETE USER ACCOUNT
    $stmt = $pdo->prepare("DELETE FROM $table WHERE $id_column = ?");
    $stmt->execute([$user_id]);

    // DELETE VEHICLES (SAFE)
    try {
        $pdo->prepare("DELETE FROM vehicles WHERE user_id = ?")
            ->execute([$user_id]);
    } catch (PDOException $e) {
        try {
            $pdo->prepare("DELETE FROM vehicles WHERE seller_id = ?")
                ->execute([$user_id]);
        } catch (PDOException $e2) {
            // ignore if not exists
        }
    }

    // DELETE MESSAGES (SAFE)
    $pdo->prepare("
        DELETE FROM messages 
        WHERE sender_id = ? OR receiver_id = ?
    ")->execute([$user_id, $user_id]);

// =========================
// FORCE FULL LOGOUT
// =========================
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

    header("Location: index.php?deleted=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Delete Account</title>
    <link rel="stylesheet" href="css/sdelete11.css">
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
      <li><a href="index.php" class="">Home</a></li>
      <li><a href="contact.php" >Contact</a></li>
      <li><a href="#">About</a></li>
      <a href="#" class="active">Dashboard</a>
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
                <a href="seller_dashboard.php" class="nav-item "><i class="fas fa-user"></i> Overview</a>
                <a href="sactive.php"  class="nav-item"><i class="fa-solid fa-car"></i> Active Vehicles</a>
                <a href="sreserve.php" class="nav-item"> <i class="fa-solid fa-clock"></i> Reserved Vehicles </a>
                <a href="smessage.php"  class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="ssold.php"  class="nav-item"><i class="fa-solid fa-clock-rotate-left"></i> Selling History</a>
                <a href="#"  class="nav-item active"><i class="fa-solid fa-trash "></i> Delete Account</a>
            </nav>
              
              <a href="addvehicle1.php?new=1" class="btn-add-vehicle">Add My Vehicle </a>
            
        </aside>

        <main class = "content">
            <section class="top-header">
                <h1>Delete Your Account</h1>
                <p>Deleting your MotoMart account will permanently remove your profile, saved vehicles, messages, and purchase history</p>
            </section>

            <div class="info-grid">
                <!-- Warning Box -->
                <div class="warning-box">
                    <div class="warning-title">
                        <span class="warning-icon">⚠️</span> Warning: This action is permanent
                    </div>
                    <ul>
                        <li>Your account will be permanently deleted</li>
                        <li>You will lose all saved vehicles</li>
                        <li>All messages and purchase history will be removed</li>
                        <li>This action cannot be undone</li>
                    </ul>
                </div>

                <!-- Account Info -->
                <div class="account-card">
                    <h3>Account information</h3>
                    <div class="info-row"><strong>Name :</strong> 
                        <span>
                            <?php echo htmlspecialchars(
                                $user['name'] 
                                ?? $user['full_name'] 
                                ?? $user['company_name'] 
                                ?? 'N/A'
                            ); ?>
                        </span>
                    </div>

                    <div class="info-row"><strong>Email :</strong> 
                        <span><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>

                    <div class="info-row"><strong>Location :</strong> 
                        <span><?php echo htmlspecialchars($user['location'] ?? 'N/A'); ?></span>
                    </div>

                    <div class="info-row"><strong>Account Type :</strong> 
                        <span><?php echo ucfirst($role); ?></span>
                    </div>
                </div>
            </div>

            <!-- Form Section -->
             <form method="POST" >
                <section class="reason-section">
                    <h3>Reason for Deleting <small>(optional)</small></h3>
                    <div class="radio-grid">

                    <label>
                        <input type="radio" name="reason" value="found_vehicle">
                        I found a vehicle already
                    </label>

                    <label>
                        <input type="radio" name="reason" value="not_using">
                        I am not using MotoMart anymore
                    </label>

                    <label>
                        <input type="radio" name="reason" value="emails">
                        Too many emails / notifications
                    </label>

                    <label>
                        <input type="radio" name="reason" value="privacy">
                        Privacy concerns
                    </label>

                    <label>
                        <input type="radio" name="reason" value="another_account">
                        I created another account
                    </label>

                    <label>
                        <input type="radio" name="reason" value="other" id="reason_other_radio">
                        Other
                        <small>Tell us more (optional)</small>
                    </label>

                </div>

                <!-- Optional extra input for "Other" -->
                <div style="margin-top:10px;">
                    <input type="text" name="reason_other" placeholder="If other, please explain..." class="input-full">
                </div>

                    <h3>Confirm Your Password</h3>
                    <div class="password-container">
                        <span class="lock-icon">🔒</span>
                        <input type="password" name="password" placeholder="Enter your password" required>
                    </div>

                    <label class="checkbox-label">
                        <input type="checkbox" name="confirm" value="1" required> I understand that deleting my account is permanent
                    </label>

                    <div class="button-group">
                        <a href="seller_dashboard.php" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn-delete">Delete My Account</button>
                    </div>
                </section>
             </form> 
        </main>
    </div>

</body>
</html>