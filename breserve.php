<?php
session_start();
require 'includes/db.php';

// ===============================
// CHECK LOGIN
// ===============================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ===============================
// FETCH USER DATA
// ===============================
if ($_SESSION['role'] === 'seller') {
    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
} else {
    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
}

$stmt->execute([$user_id]);
$user = $stmt->fetch();

// ===============================
// HANDLE NULL USER (safety)
// ===============================
if (!$user) {
    die("User not found.");
}


// Use the correct column (you are displaying 'name', so use it)
$fullName = trim($user['full_name'] ?? 'User');

// Split name safely (handles multiple spaces)
$nameParts = preg_split('/\s+/', $fullName);

// First letter of first name
$firstInitial = strtoupper(substr($nameParts[0], 0, 1));

// First letter of last name (if exists)
$lastInitial = isset($nameParts[1]) 
    ? strtoupper(substr($nameParts[1], 0, 1)) 
    : '';

// Final initials
$initials = $firstInitial . $lastInitial;
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Reserved Vehicles</title>
    <link rel="stylesheet" href="css/breserve12.css">
    <!-- Using FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="profile-section">
                <div class="avatar"><?php echo $initials; ?></div>
                <div class="user-info">
                    <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <p>Buyer Account</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="buyer_dashboard.php" class="nav-item "><i class="fas fa-user"></i> Overview</a>
                <a href="bsaved.php" class="nav-item"><i class="far fa-heart"></i> Saved Vehicles</a>
                <a href="#" class="nav-item active"> <i class="fas fa-calendar-check"></i> Reserved Vehicles  </a>
                <a href="bmessage.php" class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="bdelete.php" class="nav-item"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </nav>
        </aside>

        <!-- Content Area -->
        <main class="content">

    <div class="breadcrumb">
        Dashboard &gt; <span>Reserved Vehicles</span>
    </div>

    <?php
    // GET RESERVATIONS (PAID ONLY)
    $stmt = $pdo->prepare("
        SELECT r.*, v.make, v.model, v.year, v.main_image, v.price, v.seller_id
        FROM reservation r
        JOIN vehicles v ON r.vehicle_id = v.vehicle_id
        WHERE r.buyer_id = ? AND r.status != 'cancelled'
        ORDER BY r.id DESC
    ");
    $stmt->execute([$user_id]);
    $reservations = $stmt->fetchAll();
    ?>

    <div class="stats-card">
        <p>Total Reserved Vehicles</p>
        <h2><?php echo count($reservations); ?></h2>
    </div>

    <h2 class="section-title">Reserved Vehicles</h2>

    <?php if (count($reservations) == 0): ?>
        <p>No reserved vehicles yet.</p>
    <?php endif; ?>

    <?php foreach ($reservations as $res): ?>

    <?php
        $vehicle_name = $res['year'].' '.$res['make'].' '.$res['model'];

        // days left
        $today = new DateTime();
        $expire = new DateTime($res['expire_at']);
        $diff = $today->diff($expire)->days;

        // seller name
        $sellerName = 'Unknown Seller';

        // check private seller
        $stmt2 = $pdo->prepare("SELECT full_name FROM private_users WHERE user_id=?");
        $stmt2->execute([$res['seller_id']]);
        $private = $stmt2->fetch();

        if (!empty($private['full_name'])) {
            $sellerName = $private['full_name'];
        } else {
            // check company seller
            $stmt2 = $pdo->prepare("SELECT company_name FROM company_users WHERE cuser_id=?");
            $stmt2->execute([$res['seller_id']]);
            $company = $stmt2->fetch();

            if (!empty($company['company_name'])) {
                $sellerName = $company['company_name'];
            }
        }
    ?>

    <!-- Vehicle Card -->
    <div class="vehicle-card">

        <div class="vehicle-image">
            <img src="<?php echo htmlspecialchars($res['main_image']); ?>" alt="Vehicle">
        </div>

        <div class="vehicle-details">

            <div class="card-header">
                <div class="title-group">
                    <h3><?php echo htmlspecialchars($vehicle_name); ?></h3>

                    <p class="price">
                        Rs <?php echo number_format($res['price']); ?>
                    </p>
                </div>

                <span class="badge">
                    <?php echo $diff; ?> Days left
                </span>
            </div>

            <div class="info-grid">

                <div class="info-item">
                    <label>Seller Name</label>
                    <span><?php echo htmlspecialchars($sellerName); ?></span>
                </div>

                <div class="info-item">
                    <label>Reserved Date</label>
                    <span><?php echo date('Y-m-d', strtotime($res['reserved_at'])); ?></span>
                </div>

                <div class="info-item">
                    <label>Expires On</label>
                    <span><?php echo $res['expire_at']; ?></span>
                </div>

                <div class="info-item">
                    <label>Deposit Paid</label>
                    <span1 class="deposit">
                        Rs <?php echo number_format($res['amount']); ?>
                    </span>
                </div>

            </div>

            <div class="card-actions">
                <a href="list.php?id=<?php echo $res['vehicle_id']; ?>" class="btn btn-primary">
                    View Details
                </a>

                <a href="cancel_reservation.php?id=<?php echo $res['id']; ?>" class="btn btn-danger">
                    Cancel Reservation
                </a>
                <div class="action-btn">
                        <a href="chat.php?user=<?php echo $res['seller_id']; ?>&vehicle=<?php echo $res['vehicle_id']; ?>&from=breserve.php" class="btn btn-chat">
                            <i class="fas fa-comment-dots"></i> Contact Seller
                        </a>
                    </div>
            </div>

        </div>
    </div>

    <?php endforeach; ?>

</main>
    </div>

</body>
</html>