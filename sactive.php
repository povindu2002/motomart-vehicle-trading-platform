<?php
session_start();
require 'includes/db.php';

// ===============================
// Check Login
// ===============================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'] ?? '';

$displayName = 'User';
$user = [];

// ===============================
// Seller Type (IMPORTANT FIX)
// ===============================
$seller_type = ($role === 'company') ? 'company' : 'private';

// ===============================
// Get Logged-in User Details
// ===============================
if ($role === 'company') {

    $stmt = $pdo->prepare("SELECT * FROM company_users WHERE cuser_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("Company not found.");
    }

    $displayName = $user['company_name'];

} else {

    $stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("User not found.");
    }

    $displayName = $user['full_name'];
}

// ===============================
// Fetch Active Vehicles (FIXED)
// ===============================

$vehiclesStmt = $pdo->prepare("
    SELECT v.*, r.status AS reservation_status
    FROM vehicles v
    LEFT JOIN reservation r 
        ON v.vehicle_id = r.vehicle_id 
        AND r.status = 'paid'
    WHERE v.seller_id = ? 
    AND v.seller_type = ?
    AND v.status = 'active'
    AND v.approval_status = 'approved'
");
$vehiclesStmt->execute([$user_id, $seller_type]);
$vehicles = $vehiclesStmt->fetchAll(PDO::FETCH_ASSOC);



// ===============================
// Pending
// ===============================

$pendingStmt = $pdo->prepare("
    SELECT * FROM vehicles 
    WHERE seller_id = ? 
    AND seller_type = ? 
    AND approval_status = 'pending'
");
$pendingStmt->execute([$user_id, $seller_type]);
$pendingVehicles = $pendingStmt->fetchAll();

// ===============================
// Total Count (FIXED)
// ===============================
$countStmt = $pdo->prepare("
    SELECT COUNT(*) FROM vehicles 
WHERE seller_id = ? 
AND seller_type = ?
AND status = 'active'
");
$countStmt->execute([$user_id, $seller_type]);
$totalVehicles = $countStmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Dashboard</title>
    <link rel="stylesheet" href="css/sactive1.css">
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
                <a href="#"  class="nav-item active"><i class="fa-solid fa-car"></i> Active Vehicles</a>
                <a href="sreserve.php" class="nav-item"> <i class="fa-solid fa-clock"></i> Reserved Vehicles </a>
                <a href="smessage.php"  class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="ssold.php"  class="nav-item"><i class="fa-solid fa-clock-rotate-left"></i> Selling History</a>
                <a href="sdelete.php"  class="nav-item"><i class="fa-solid fa-trash"></i> Delete Account</a>
            </nav>
              
              <a href="addvehicle1.php?new=1" class="btn-add-vehicle">Add My Vehicle </a>
            
        </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="breadcrumb">
            Dashboard &gt; <span>Active Vehicles</span>
        </div>

        <div class="top-stats">
            <div class="stats-card">
                <h4>Total Active Vehicles</h4>
                <p><?php echo $totalVehicles < 10 ? '0'.$totalVehicles : $totalVehicles; ?></p>
            </div>
        </div>

        <h2 class="section-title">Active Vehicles</h2>

        <?php if ($totalVehicles > 0): ?>
             <div class="vehicle-grid">
            <?php foreach ($vehicles as $vehicle): ?>
               <div class="vehicle-card">

                    <!-- Reserved Badge -->
                    <?php if (!empty($vehicle['reservation_status'])): ?>
                        <div class="badge-reserved">Reserved</div>
                    <?php endif; ?>

                    <img src="<?php 
                                    echo htmlspecialchars(
                                        $vehicle['main_image'] ?: 'https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?q=80&w=600&auto=format&fit=crop'
                                    ); 
                                ?>" alt="<?php echo htmlspecialchars($vehicle['make'].' '.$vehicle['model']); ?>">

                    <div class="card-body">
                        <h3><?php echo htmlspecialchars($vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model']); ?></h3>

                        <h2 class="price">
                            Rs <?php echo number_format((float) str_replace(',', '', $vehicle['price'])); ?>
                        </h2>
                        
                        <div class="specs">
                            <div class="spec-item">
                                <i class="fa-solid fa-gauge"></i> 
                                <?php echo number_format((float) str_replace(',', '', $vehicle['mileage'])); ?> mil
                            </div>

                            <div class="spec-item">
                                <i class="fa-solid fa-gas-pump"></i> 
                                <?php echo htmlspecialchars($vehicle['fuel_type']); ?>
                            </div>

                            <div class="spec-item">
                                <i class="fa-regular fa-calendar"></i> 
                                <?php echo htmlspecialchars($vehicle['year']); ?>
                            </div>

                            <div class="spec-item">
                                <i class="fa-solid fa-location-dot"></i> 
                                <?php echo htmlspecialchars($vehicle['city']); ?>
                            </div>
                        </div>

                        <div class="card-footer">

                            <!-- Disable update if reserved -->
                            <a href="<?php echo empty($vehicle['reservation_status']) 
                                ? 'addvehicle1.php?vehicle_id='.$vehicle['vehicle_id'] 
                                : '#'; ?>" 
                            class="btn-update <?php echo !empty($vehicle['reservation_status']) ? 'disabled' : ''; ?>">

                                Update
                            </a>

                            <!-- Delete always allowed -->
                            <a href="#" class="btn-delete" 
                            onclick="handleDelete(<?php echo $vehicle['vehicle_id']; ?>)">
                                Delete
                            </a>



                        </div>
                    </div>
                </div>
                
            <?php endforeach; ?>
             </div>
           <?php else: ?>
            <p>No active vehicles found. <a href="addvehicle1.php">Add your first vehicle</a></p>
        <?php endif; ?>
       <h2 class="section-title">Pending Vehicles</h2>

            <?php if (count($pendingVehicles) > 0): ?>
            <div class="vehicle-grid">

            <?php foreach ($pendingVehicles as $vehicle): ?>
            <div class="vehicle-card pending-card">

                <img src="<?php 
                    echo htmlspecialchars(
                        $vehicle['main_image'] ?: 'https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?q=80&w=600&auto=format&fit=crop'
                    ); 
                ?>">

                <div class="card-body">
                    <h3>
                        <?php echo htmlspecialchars($vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model']); ?>
                    </h3>

                    <h2 class="price">
                        Rs <?php echo number_format((float) str_replace(',', '', $vehicle['price'])); ?>
                    </h2>

                    <div class="specs">
                        <div class="spec-item">
                            <i class="fa-solid fa-gauge"></i> 
                            <?php echo number_format((float) str_replace(',', '', $vehicle['mileage'])); ?> mil
                        </div>

                        <div class="spec-item">
                            <i class="fa-solid fa-gas-pump"></i> 
                            <?php echo htmlspecialchars($vehicle['fuel_type']); ?>
                        </div>

                        <div class="spec-item">
                            <i class="fa-regular fa-calendar"></i> 
                            <?php echo htmlspecialchars($vehicle['year']); ?>
                        </div>

                        <div class="spec-item">
                            <i class="fa-solid fa-location-dot"></i> 
                            <?php echo htmlspecialchars($vehicle['city']); ?>
                        </div>
                    </div>

                    <!-- ✅ Pending Badge -->
                    <div class="card-footer">
                        <span class="status pending">Pending Approval</span>
                    </div>

                </div>
            </div>
            <?php endforeach; ?>

            </div>

            <?php else: ?>
            <p>No pending vehicles.</p>
            <?php endif; ?>
    </main>
</div>


<script>
function handleDelete(vehicleId) {

    let isSold = confirm(
        "Is this vehicle SOLD?\n\nPress OK = Sold\nPress Cancel = Not Sold"
    );

    if (isSold) {

        // Move to sold
        window.location.href =
            "delete_vehicle.php?vehicle_id=" +
            vehicleId +
            "&action=sold";

    } else {

        // Normal delete
        let confirmDelete = confirm(
            "Are you sure you want to delete this vehicle?"
        );

        if (confirmDelete) {

            window.location.href =
                "delete_vehicle.php?vehicle_id=" +
                vehicleId +
                "&action=delete";
        }
    }
}
</script> 

</body>
</html>