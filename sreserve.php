<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'] ?? '';

// Default values
$displayName = 'User';
$email = $location = $phone = '';

// ============================
// Get User Profile (SAME AS DASHBOARD)
// ============================
if ($role === 'company') {

    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $displayName = $user['company_name'] ?? 'Company';
    }

} else {

    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $displayName = $user['full_name'] ?? 'User';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Reserved Vehicles</title>
    <link rel="stylesheet" href="css/sreserve1.css">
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
                <a href="#" class="nav-item active"> <i class="fa-solid fa-clock"></i> Reserved Vehicles </a>
                <a href="smessage.php"  class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="ssold.php"  class="nav-item"><i class="fa-solid fa-clock-rotate-left"></i> Selling History</a>
                <a href="sdelete.php"  class="nav-item"><i class="fa-solid fa-trash"></i> Delete Account</a>
            </nav>
              
              <a href="addvehicle1.php?new=1" class="btn-add-vehicle">Add My Vehicle </a>
            
        </aside>
        <!-- Main Content -->
       <main class="content">

    <div class="breadcrumb">
        Dashboard > <span>Reserved Vehicles</span>
    </div>

    <?php
    // FETCH SELLER RESERVATIONS
    $stmt = $pdo->prepare("
        SELECT r.*, v.make, v.model, v.year, v.main_image, v.price,
               pu.full_name AS buyer_name,
               pu.email AS buyer_email,
               pu.phone AS buyer_phone
        FROM reservation r
        JOIN vehicles v ON r.vehicle_id = v.vehicle_id
        LEFT JOIN private_users pu ON r.buyer_id = pu.user_id
        WHERE v.seller_id = ? AND r.status = 'paid'
        ORDER BY r.id DESC
    ");
    $stmt->execute([$user_id]);
    $reservations = $stmt->fetchAll();

    $countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM reservation r
    JOIN vehicles v ON r.vehicle_id = v.vehicle_id
    WHERE v.seller_id = ? 
    AND r.status = 'paid'
");
$countStmt->execute([$user_id]);
$totalReserved = $countStmt->fetchColumn();
    ?>

    <div class="summary-card">
        <p>Total Reserved Vehicles</p>
        <h1><?php echo $totalReserved; ?></h1>
    </div>

    <section class="reservation-section">
        <h2>Vehicles Reserved by Buyers</h2>

        <?php if (count($reservations) == 0): ?>
            <p>No reservations yet.</p>
        <?php endif; ?>

        <?php foreach ($reservations as $res): ?>

        <?php
            $vehicle_name = $res['year'].' '.$res['make'].' '.$res['model'];

            $reserved_at = new DateTime($res['reserved_at']);
            $expire_at   = new DateTime($res['expire_at']);
            $today       = new DateTime();

            $days_left = max(0, $today->diff($expire_at)->days);
            $days_elapsed = $reserved_at->diff($today)->days;

            $total_days = 7;
            $progress = min(100, ($days_elapsed / $total_days) * 100);
        ?>

        <div class="reservation-card">

            <div class="card-header">

                <!-- Vehicle -->
                <div class="col-vehicle">
                    <span class="label">Vehicle</span>
                    <div class="vehicle-info">
                        <img src="<?php echo !empty($res['main_image']) ? htmlspecialchars($res['main_image']) : 'assets/default.png'; ?>">
                        <div>
                            <p class="name"><?php echo $vehicle_name; ?></p>
                            <p class="price">Rs <?php echo number_format($res['price']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Buyer -->
                <div class="col-buyer">
                    <span class="label">Buyer Name</span>
                    <p><?php echo htmlspecialchars($res['buyer_name']); ?></p>
                </div>

                <!-- Email -->
                <div class="col-email">
                    <span class="label">E-mail</span>
                    <p><?php echo htmlspecialchars($res['buyer_email']); ?></p>
                </div>

                <!-- Phone -->
                <div class="col-phone">
                    <span class="label">Phone No</span>
                    <p><?php echo htmlspecialchars($res['buyer_phone']); ?></p>
                </div>

                <!-- Payment -->
                <div class="col-payment">
                    <span class="label">Advance Payment</span>
                    <p class="payment-amount">
                        Rs <?php echo number_format($res['amount']); ?>
                    </p>
                </div>

                <!-- Status -->
                <div class="col-status">
                    <span class="badge-green">
                        <?php echo $days_left; ?> Days left
                    </span>
                </div>

            </div>

            <!-- Timeline -->
            <div class="timeline-section">
                <h4>Reservation Timeline</h4>

                <div class="timeline-grid">

                    <div>
                        <p class="label">Reserved On</p>
                        <p><?php echo $reserved_at->format('Y-m-d'); ?></p>
                        <p class="sub-text"><?php echo $reserved_at->format('h:i A'); ?></p>
                    </div>

                    <div>
                        <p class="label">Expires On</p>
                        <p><?php echo $expire_at->format('Y-m-d'); ?></p>
                        <p class="sub-text"><?php echo $expire_at->format('h:i A'); ?></p>
                    </div>

                    <div>
                        <p class="label">Days Elapsed</p>
                        <p><strong><?php echo $days_elapsed; ?> Of 7 Days</strong></p>
                        <p class="sub-text"><?php echo round($progress); ?>% complete</p>
                    </div>

                    <div class="action-btn">
                        <a href="chat.php?user=<?php echo $res['buyer_id']; ?>&from=sreserve">
                            <i class="fas fa-comment-dots"></i> Contact Buyer
                        </a>
                    </div>

                </div>
            </div>

        </div>

        <?php endforeach; ?>

    </section>

</main>
    </div>

</body>
</html>