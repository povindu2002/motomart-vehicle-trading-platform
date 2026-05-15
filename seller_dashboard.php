<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'] ?? '';

$seller_type = ($role === 'company') ? 'company' : 'private';

// ============================
// Default values
// ============================
$email = $location = $phone = '';
$displayName = 'User';
$user = [];

// ============================
// Get User Profile
// ============================
if ($role === 'company') {

    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $displayName = $user['company_name'] ?? 'Company';
        $email       = $user['company_email'] ?? '';
        $location    = $user['company_address'] ?? '';
        $phone       = $user['phone'] ?? '';
    }

} else {

    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $displayName = $user['full_name'] ?? 'User';
        $email       = $user['email'] ?? '';
        $location    = $user['location'] ?? '';
        $phone       = $user['phone'] ?? '';
    }
}

// ============================
// COUNTS (IMPORTANT FIX)
// ============================

// 🔵 Active Vehicles
$vehicleStmt = $pdo->prepare("
    SELECT COUNT(*) FROM vehicles 
    WHERE seller_id = ? 
    AND seller_type = ?
    AND status = 'active'
");
$vehicleStmt->execute([$user_id, $seller_type]);
$totalVehicles = $vehicleStmt->fetchColumn();
// 🟢 Messages
$messageStmt = $pdo->prepare("
    SELECT COUNT(*) FROM messages 
    WHERE receiver_id = ? AND is_read = 0
");
$messageStmt->execute([$user_id]);
$totalMessages = $messageStmt->fetchColumn();

// 🟣 Sold Vehicles
$soldStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM sold_vehicle 
    WHERE seller_id = ?
");
$soldStmt->execute([$user_id]);
$totalSold = $soldStmt->fetchColumn();


// 🟠 Reserved Vehicles (FIXED)
$reservedStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM vehicles 
    WHERE seller_id = ? 
    AND seller_type = ? 
    AND status = 'reserved'
");
$reservedStmt->execute([$user_id, $seller_type]);
$totalReserved = $reservedStmt->fetchColumn();

$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM reservation r
    JOIN vehicles v ON r.vehicle_id = v.vehicle_id
    WHERE v.seller_id = ? 
    AND r.status = 'paid'
");
$countStmt->execute([$user_id]);
$totalReserved = $countStmt->fetchColumn();
// ============================
// UPDATE PROFILE
// ============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $name     = $_POST['name'] ?? '';
    $emailNew = $_POST['email'] ?? '';
    $locationNew = $_POST['location'] ?? '';
    $phoneNew = $_POST['phone'] ?? '';

    try {

        if ($role === 'company') {

            $stmt = $pdo->prepare("
                UPDATE company_users 
                SET company_name=?, company_email=?, company_address=?, phone=? 
                WHERE user_id=?
            ");
            $stmt->execute([$name, $emailNew, $locationNew, $phoneNew, $user_id]);

        } else {

            $stmt = $pdo->prepare("
                UPDATE private_users 
                SET full_name=?, email=?, location=?, phone=? 
                WHERE user_id=?
            ");
            $stmt->execute([$name, $emailNew, $locationNew, $phoneNew, $user_id]);
        }

        // 🔄 Refresh page after update
        header("Location: seller_dashboard.php?updated=1");
        exit();

    } catch (PDOException $e) {
        die("Update Error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Dashboard Overview</title>
    <link rel="stylesheet" href="css/sdash2.css">
    <!-- Font Awesome for Icons -->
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
                <a href="#" class="nav-item active"><i class="fas fa-user"></i> Overview</a>
                <a href="sactive.php"  class="nav-item"><i class="fa-solid fa-car"></i> Active Vehicles</a>
                <a href="sreserve.php" class="nav-item"> <i class="fa-solid fa-clock"></i> Reserved Vehicles </a>
                <a href="smessage.php"  class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="ssold.php"  class="nav-item"><i class="fa-solid fa-clock-rotate-left"></i> Selling History</a>
                <a href="sdelete.php"  class="nav-item"><i class="fa-solid fa-trash"></i> Delete Account</a>
            </nav>
              
              <a href="addvehicle1.php?new=1" class="btn-add-vehicle">Add My Vehicle </a>
            
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="breadcrumbs">Dashboard > <span>Overview</span></div>

            <section class="welcome-box">
                <h2>Welcome back, <?php echo htmlspecialchars($displayName); ?>!</h2>
                <div class="stats-grid">
                    <!-- Blue Card -->
                    <div class="stat-card blue">
                        <div class="stat-icon"><i class="fa-solid fa-car-side"></i></div>
                        <div class="stat-info">
                            <p>Active Vehicles</p>
                            <span><?php echo $totalVehicles < 10 ? '0'.$totalVehicles : $totalVehicles; ?></span>
                        </div>
                    </div>

                    <div class="stat-card green">
                        <div class="stat-icon"><i class="far fa-comment-alt"></i></div>
                        <div class="stat-info">
                            <p>Messages</p>
                            <span><?php echo $totalMessages < 10 ? '0'.$totalMessages : $totalMessages; ?></span>
                        </div>
                    </div>

                    <div class="stat-card pink">
                        <div class="stat-icon"><i class="fa-solid fa-car-rear"></i></div>
                        <div class="stat-info">
                            <p>Sold Vehicles</p>
                            <h1><?php echo $totalSold; ?></h1>
                        </div>
                    </div>

                    <div class="stat-card orange">
                        <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                        <div class="stat-info">
                            <p>Reserved Vehicles</p>
                            <span>
                                <?php echo $totalReserved < 10 ? '0'.$totalReserved : $totalReserved; ?>
                            </span>
                        </div>
                    </div>

                     
                </div>
            </section>

            <!-- Profile Details Form -->
            <section class="details-form-card">
                <div class="card-header">
                    <i class="fa-solid fa-user-gear"></i>
                    <h3>My Details</h3>
                </div>
                
               <!-- SUCCESS MESSAGE -->
                <?php if(isset($_GET['updated'])): ?>
                    <p style="color:green; font-weight:600; margin-bottom:10px;">
                        Profile updated successfully!
                    </p>
                <?php endif; ?>

                <form method="POST" class="profile-form">

                    <div class="form-group">
                        <label>Full Name</label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" name="name"
                                value="<?php echo htmlspecialchars($displayName); ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" name="email"
                                value="<?php echo htmlspecialchars($email); ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Location</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-location-dot"></i>
                            <input type="text" name="location"
                                value="<?php echo htmlspecialchars($location); ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-phone"></i>
                            <input type="text" name="phone"
                                value="<?php echo htmlspecialchars($phone); ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" value="******" disabled>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-edit" onclick="enableEdit()">Edit Profile</button>
                        <button type="submit" name="update_profile" class="btn-update">Update</button>
                    </div>

                </form> 
            </section>
        </main>
    </div>



    <script>
function enableEdit() {
    const inputs = document.querySelectorAll('.profile-form input');

    inputs.forEach(input => {
        if (input.type !== "password") {
            input.removeAttribute('disabled');
        }
    });
}
</script>
</body>
</html>