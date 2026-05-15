<?php
session_start();
require 'includes/db.php';

if (isset($_SESSION['user_id'])) {

    $stmt = $pdo->prepare("
        UPDATE private_users
        SET last_activity = NOW()
        WHERE user_id = ?
    ");

    $stmt->execute([$_SESSION['user_id']]);
}

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM private_users
    WHERE role = 'seller'
");
$stmt->execute();
$totalPrivateSellers = $stmt->fetchColumn();

/* ===============================
   TOTAL BUYERS
=============================== */
$stmt = $pdo->prepare("SELECT COUNT(*) FROM private_users WHERE role = 'buyer'");
$stmt->execute();
$totalBuyers = $stmt->fetchColumn();

/* ===============================
   TOTAL VEHICLES
=============================== */
$stmt = $pdo->prepare("SELECT COUNT(*) FROM vehicles");
$stmt->execute();
$totalVehicles = $stmt->fetchColumn();

/* ===============================
   ACTIVE LISTINGS
   (exclude reserved vehicles)
=============================== */
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM vehicles v
    WHERE v.status = 'active'
    AND v.vehicle_id NOT IN (
        SELECT vehicle_id 
        FROM reservation 
        WHERE status != 'cancelled'
    )
");
$stmt->execute();
$activeListings = $stmt->fetchColumn();


/* ===============================
   RECENT SELLERS
=============================== */
$stmt = $pdo->prepare("
    SELECT full_name, email, last_activity
    FROM private_users
    WHERE role = 'seller'
    ORDER BY created_at DESC
    LIMIT 4
");
$stmt->execute();
$recentSellers = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===============================
   RECENT BUYERS
=============================== */
$stmt = $pdo->prepare("
    SELECT full_name, email, last_activity
    FROM private_users
    WHERE role = 'buyer'
    ORDER BY created_at DESC
    LIMIT 4
");
$stmt->execute();
$recentBuyers = $stmt->fetchAll(PDO::FETCH_ASSOC);


$stmt = $pdo->prepare("
    SELECT 
        v.*,
        pu.full_name AS seller_name,
        p.payment_status,
        r.status AS reservation_status

    FROM vehicles v

    LEFT JOIN private_users pu 
        ON v.seller_id = pu.user_id

    LEFT JOIN payments p
        ON v.vehicle_id = p.vehicle_id

    LEFT JOIN reservation r
        ON v.vehicle_id = r.vehicle_id

    ORDER BY v.created_at DESC
    LIMIT 6
");

$stmt->execute();
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Admin Dashboard</title>
    <link rel="stylesheet" href="css/admin_dash11.css?v=2">
    <!-- Font Awesome for icons -->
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

      <li><a href="#" class= "active" >Dashboard</a></li>
      <li><a href="admin_payment.php">Payments</a></li>
      <li><a href="admin_message.php">Messages</a></li>
    </ul>

    <div class="nav-buttons">
      <a href="logout.php" class="sign-out">Sign Out</a>
    </div>
    
  </div>
</nav>

   
    <div class="main-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div class="admin-info">
                    <h3>Admin</h3>
                    <p>Admin@motomart.com</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="#" class="active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                <a href="admin_payment.php"><i class="fa-solid fa-credit-card"></i> Payments</a>
                <a href="admin_message.php"><i class="fa-solid fa-message"></i> Messages</a>
            </nav>
        </aside>

        <!-- Content Area -->
        <main class="content">
            <div class="breadcrumb">Dashboard > <span>Overview</span></div>
            
            <header class="content-header">
                <h1>Admin Dashboard</h1>
                <p>Monitor and manage your marketplace</p>
            </header>

           <div class="stats-grid">

                <div class="stat-card blue">
                    <i class="fa-solid fa-users-gear"></i>
                    <h4>Total Sellers</h4>
                    <h2><?php echo $totalPrivateSellers; ?></h2>
                </div>

                <div class="stat-card green">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                    <h4>Total Buyers</h4>
                    <h2><?php echo $totalBuyers; ?></h2>
                </div>

                <div class="stat-card pink">
                    <i class="fa-solid fa-car"></i>
                    <h4>Active Listings</h4>
                    <h2><?php echo $activeListings; ?></h2>
                </div>

                <div class="stat-card orange">
                    <i class="fa-solid fa-truck-pickup"></i>
                    <h4>Total Vehicles</h4>
                    <h2><?php echo $totalVehicles; ?></h2>
                </div>

            </div>
            <!-- Small Tables Row -->
            <div class="tables-row">
                <div class="table-container">
                    <div class="table-header">
                        <div>
                            <h3>Sellers</h3>
                            <p>Recent seller account</p>
                        </div>
                        <a href="admin_sellers.php" class="view-all">
                            <i class="fa-solid fa-eye"></i> View All
                        </a>
                    </div>
                    <table>
                        <thead>
                            <tr><th>Name</th><th>E-mail</th><th>Last Seen</th></tr>
                        </thead>
                       <tbody>

                            <?php if (!empty($recentSellers)): ?>

                                <?php foreach ($recentSellers as $seller): ?>

                                <tr>
                                    <td><?php echo htmlspecialchars($seller['full_name']); ?></td>

                                    <td><?php echo htmlspecialchars($seller['email']); ?></td>

                                    <td>

                                            <?php
                                            $lastActivity = strtotime($seller['last_activity']);
                                            $currentTime  = time();

                                            if (($currentTime - $lastActivity) <= 300):
                                            ?>

                                                <span class="status active">Active</span>

                                            <?php else: ?>

                                                <span class="lastseen">
                                                    <?php echo date('Y-m-d', $lastActivity); ?>
                                                </span>

                                                <p>
                                                    <?php echo date('h:i A', $lastActivity); ?>
                                                </p>

                                            <?php endif; ?>

                                            </td>
                                </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3">No sellers found</td>
                                </tr>

                            <?php endif; ?>

                            </tbody>
                    </table>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <div>
                            <h3>Buyers</h3>
                            <p>Recent buyer account</p>
                        </div>
                        <a href="admin_buyers.php" class="view-all">
                            <i class="fa-solid fa-eye"></i> View All
                        </a>
                    </div>
                    <table>
                        <thead>
                            <tr><th>Name</th><th>E-mail</th><th>Last Seen</th></tr>
                        </thead>
                        <tbody>

                            <?php if (!empty($recentBuyers)): ?>

                                <?php foreach ($recentBuyers as $buyer): ?>

                                <tr>

                                    <td><?php echo htmlspecialchars($buyer['full_name']); ?></td>

                                    <td><?php echo htmlspecialchars($buyer['email']); ?></td>

                                   <td>

                                        <?php
                                        $lastActivity = strtotime($buyer['last_activity']);
                                        $currentTime  = time();

                                        if (($currentTime - $lastActivity) <= 300):
                                        ?>

                                            <span class="status active">Active</span>

                                        <?php else: ?>

                                            <span class="lastseen">
                                                <?php echo date('Y-m-d', $lastActivity); ?>
                                            </span>

                                            <p>
                                                <?php echo date('h:i A', $lastActivity); ?>
                                            </p>

                                        <?php endif; ?>

                                        </td>

                                </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3">No buyers found</td>
                                </tr>

                            <?php endif; ?>

                            </tbody>
                    </table>
                </div>
            </div>

            <!-- Wide Table -->
            <div class="table-container wide">
                <div class="table-header">
                    <div>
                        <h3>Vehicles</h3>
                        <p>Latest vehicle listings on the platform</p>
                    </div>

                    <a href="admin_vehicles.php" class="view-all">
                        <i class="fa-solid fa-eye"></i> View All
                    </a>
                </div>
                <table class="full-table">

                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Price</th>
                                <th>Seller</th>
                                <th>City</th>
                                <th>Listed Date</th>
                                <th>Payment</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($vehicles)): ?>

                            <?php foreach ($vehicles as $vehicle): ?>

                            <tr>

                                <!-- Vehicle -->
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $vehicle['year'] . ' ' .
                                        $vehicle['make'] . ' ' .
                                        $vehicle['model']
                                    );
                                    ?>
                                </td>

                                <!-- Price -->
                                <td>
                                    Rs <?php echo number_format($vehicle['price']); ?>
                                </td>

                                <!-- Seller -->
                                <td>
                                    <?php echo htmlspecialchars($vehicle['seller_name'] ?? 'Unknown'); ?>
                                </td>

                                <!-- City -->
                                <td>
                                    <?php echo htmlspecialchars($vehicle['city'] ?? 'N/A'); ?>
                                </td>

                                <!-- Listed Date -->
                                <td>
                                    <?php echo date('Y-m-d', strtotime($vehicle['created_at'])); ?>
                                </td>

                                <!-- Payment -->
                                <td>

                                    <?php if ($vehicle['payment_status'] == 'paid'): ?>

                                        <span class="status active1">Paid</span>

                                    <?php else: ?>

                                        <span class="status pending1">Unpaid</span>

                                    <?php endif; ?>

                                </td>

                                
                            
                               <!-- Vehicle Status -->
                                <td>

                                    <?php if ($vehicle['approval_status'] === 'pending'): ?>

                                        <span class="status pending">Non Approved</span>

                                    <?php elseif ($vehicle['reservation_status'] === 'paid'): ?>

                                        <span class="status reserved">Reserved</span>

                                    <?php elseif ($vehicle['status'] === 'sold'): ?>

                                        <span class="status sold">Sold</span>

                                    <?php elseif ($vehicle['status'] === 'active'): ?>

                                        <span class="status active">Active</span>

                                    <?php else: ?>

                                        <span class="status inactive">
                                            <?php echo ucfirst($vehicle['status']); ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7">No vehicles found</td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>
            </div>
        </main>
    </div>

</body>
</html>