<?php
session_start();
require 'includes/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Session values
$displayName = $_SESSION['display_name'] ?? 'User';
$role        = $_SESSION['role'] ?? 'user';

$user_id = $_SESSION['user_id'];

/* =========================
   GET SOLD VEHICLES (ONLY THIS)
========================= */
$stmt = $pdo->prepare("
    SELECT sv.*, v.image1
    FROM sold_vehicle sv
    LEFT JOIN vehicles v ON sv.vehicle_id = v.vehicle_id
    WHERE sv.seller_id = ?
    ORDER BY sv.sold_date DESC
");
$stmt->execute([$user_id]);

$soldVehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   TOTAL SOLD COUNT
========================= */
$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM sold_vehicle 
    WHERE seller_id = ?
");

$countStmt->execute([$user_id]);
$totalSold = $countStmt->fetchColumn();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Dashboard</title>
    <link rel="stylesheet" href="css/ssold11.css">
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
                <a href="seller_dashboard.php" class="nav-item "><i class="fas fa-user"></i> Overview</a>
                <a href="sactive.php"  class="nav-item"><i class="fa-solid fa-car"></i> Active Vehicles</a>
                <a href="sreserve.php" class="nav-item"> <i class="fa-solid fa-clock"></i> Reserved Vehicles </a>
                <a href="smessage.php"  class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="#"  class="nav-item active"><i class="fa-solid fa-clock-rotate-left"></i> Selling History</a>
                <a href="sdelete.php"  class="nav-item"><i class="fa-solid fa-trash"></i> Delete Account</a>
            </nav>
              
              <a href="addvehicle1.php?new=1" class="btn-add-vehicle">Add My Vehicle </a>
            
        </aside>


        <!-- Main Content -->
        <main class="main-content">
            <div class="breadcrumb">
                Dashboard &nbsp; > &nbsp; <span>Purchased Vehicles</span>
            </div>

            <div class="stats-card">
                <p>Total Sold Vehicles</p>
                <h1><?php echo $totalSold; ?></h1>
            </div>

            <h2 class="section-title">Sold Vehicles</h2>

         <div class="vehicle-grid">

    <?php if (!empty($soldVehicles)): ?>

        <?php foreach ($soldVehicles as $vehicle): ?>

            <div class="card">

                <!-- IMAGE -->
                    <div class="card-img">
                        <?php
                            $image = $vehicle['image'] ?? '';

                            // Use image directly from DB (already has uploads/)
                            if (!empty($image) && file_exists($image)) {
                                $imgPath = $image;
                            } elseif (!empty($image) && file_exists("uploads/" . basename($image))) {
                                $imgPath = "uploads/" . basename($image);
                            } else {
                                $imgPath = "https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?q=80&w=600";
                            }
                        ?>

                        <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="Vehicle">
                    </div>

                <!-- DETAILS -->
                <div class="card-body">

                    <!-- TITLE (FIXED - uses correct column) -->
                    <h3>
                        <?php echo htmlspecialchars($vehicle['title'] ?? 'Unknown Vehicle'); ?>
                    </h3>

                    <!-- PRICE (SAFE) -->
                    <p class="price">
                        Rs <?php echo number_format($vehicle['price'] ?? 0); ?>
                    </p>

                   <p class="sold-status">
                        <strong>Sold on:</strong><br>
                        <span class="sold-date">
                            <?php echo date('Y-m-d', strtotime($vehicle['sold_date'])); ?>
                        </span>
                    </p>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No sold vehicles found.</p>

    <?php endif; ?>

</div>
            
        </main>
    </div>

</body>
</html>