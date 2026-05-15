<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: bsaved.php");
    exit;
}

$buyer_id = $_SESSION['user_id'];

/* =======================
   GET USER INFO (NAME + INITIALS)
======================= */
$stmtUser = $pdo->prepare("SELECT full_name FROM private_users WHERE user_id = ?");
$stmtUser->execute([$buyer_id]);
$user = $stmtUser->fetch();

$fullName = trim($user['full_name'] ?? 'User');

// Split name safely
$nameParts = preg_split('/\s+/', $fullName);

// Initials
$firstInitial  = strtoupper(substr($nameParts[0] ?? '', 0, 1));
$secondInitial = isset($nameParts[1]) ? strtoupper(substr($nameParts[1], 0, 1)) : '';

$initials = $firstInitial . $secondInitial;

/* =======================
   GET SAVED VEHICLES
======================= */
$stmt = $pdo->prepare("
    SELECT v.* 
    FROM vehicles v
    INNER JOIN saved_vehicles s 
        ON v.vehicle_id = s.vehicle_id
    WHERE s.buyer_id = ?
    ORDER BY s.saved_at DESC
");
$stmt->execute([$buyer_id]);
$savedVehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =======================
   GET TOTAL SAVED COUNT
======================= */
$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM saved_vehicles 
    WHERE buyer_id = ?
");
$countStmt->execute([$buyer_id]);
$totalSaved = $countStmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Saved Vehicles</title>
    <link rel="stylesheet" href="css/bbsaved1.css">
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
                    <h3><?php echo htmlspecialchars($fullName); ?></h3>
                    <p>Buyer Account</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="buyer_dashboard.php" class="nav-item "><i class="fas fa-user"></i> Overview</a>
                <a href="bsaved.php" class="nav-item active"><i class="far fa-heart"></i> Saved Vehicles</a>
                <a href="breserve.php" class="nav-item"> <i class="fas fa-calendar-check"></i> Reserved Vehicles  </a>
                <a href="bmessage.php" class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="#" class="nav-item"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </nav>
        </aside>

        <!-- Content Area -->
        <main class="content">
            <div class="breadcrumb">Dashboard &rsaquo; Saved Vehicles</div>

            <div class="summary-card">
                <h3>Total Saved Vehicles</h3>
                <div class="count">
                    <?php echo $totalSaved; ?>
                </div>
            </div>

            <h2 class="section-title">Saved Vehicles</h2>

            <div class="vehicle-grid">
                <?php if ($savedVehicles): ?>
                    <?php foreach ($savedVehicles as $vehicle): ?>
                        <div class="card">
                            <img src="<?php echo htmlspecialchars($vehicle['image1']); ?>" class="car-img">

                            <div class="card-details">
                                <h4>
                                    <?php echo htmlspecialchars($vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model']); ?>
                                </h4>

                                <p class="price">
                                    Rs <?php echo number_format($vehicle['price']); ?>
                                </p>

                                <div class="specs">
                                    <span><i class="fa-solid fa-gauge-high"></i>
                                        <?php echo number_format($vehicle['mileage']); ?> mi
                                    </span>

                                    <span><i class="fa-solid fa-gas-pump"></i>
                                        <?php echo htmlspecialchars($vehicle['fuel_type']); ?>
                                    </span>

                                    <span><i class="fa-regular fa-calendar"></i>
                                        <?php echo htmlspecialchars($vehicle['year']); ?>
                                    </span>

                                    <span><i class="fa-solid fa-location-dot"></i>
                                        <?php echo htmlspecialchars($vehicle['city']); ?>
                                    </span>
                                </div>

                                 <div class="card-actions">
                                    <a href="list.php?id=<?php echo $vehicle['vehicle_id']; ?>" class="btn btn-details">
                                        <i class="fa-solid fa-circle-info"></i> Details
                                    </a>

                                    <a href="delete_saved.php?id=<?php echo $vehicle['vehicle_id']; ?>" 
                                    class="btn btn-delete"
                                    onclick="return confirm('Remove from saved?')">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </div>
                                                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No saved vehicles yet.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

</body>
</html>