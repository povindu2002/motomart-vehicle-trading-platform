<?php
require 'includes/db.php';

$stmt = $pdo->prepare("
SELECT 
    p.*,
    v.make,
    v.model,
    v.year,
    v.city,
    v.price,
    v.main_image,
    v.approval_status,

    -- ✅ ADD THIS
    DATE_ADD(p.created_at, 
        INTERVAL 
            CASE 
                WHEN p.plan = 'basic' THEN 7
                WHEN p.plan = 'premium' THEN 30
                ELSE 7
            END DAY
    ) AS end_date

FROM payments p
JOIN vehicles v ON p.vehicle_id = v.vehicle_id
WHERE p.payment_status = 'paid'
ORDER BY p.payment_id DESC
");

// ✅ ADD THIS PART HERE
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

//total revenue

$revenueStmt = $pdo->prepare("
    SELECT SUM(amount) AS total_revenue
    FROM payments
    WHERE payment_status = 'paid'
");
$revenueStmt->execute();
$totalRevenue = $revenueStmt->fetchColumn() ?? 0;

//total paid listing
$paidCountStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM payments 
    WHERE payment_status = 'paid'
");
$paidCountStmt->execute();
$paidListingsCount = $paidCountStmt->fetchColumn();

//TOTAL PENDING COUNT

$pendingApprovalStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM vehicles 
    WHERE approval_status = 'pending'
");
$pendingApprovalStmt->execute();
$pendingApprovalsCount = $pendingApprovalStmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Payment Management</title>
    <link rel="stylesheet" href="css/admin_payment1.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- Header -->
     <nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo23.png" alt="MotoMart logo" class="logo">
      </div>

      <ul class="nav-links">

      <li><a href="admin_dashboard.php"  >Dashboard</a></li>
      <li><a href="" class= "active">Payments</a></li>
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
                <a href="admin_dashboard.php" ><i class="fa-solid fa-gauge"></i> Dashboard</a>
                <a href="#" class="active"><i class="fa-solid fa-credit-card"></i> Payments</a>
                <a href="admin_message.php"><i class="fa-solid fa-message"></i> Messages</a>
            </nav>
        </aside>


        <!-- Main Content -->
        <main class="main-content">
            <div class="breadcrumb">Dashboard > Overview</div>
            
            <section class="page-title">
                <h1>Payment Management</h1>
                <p>Review and approve seller listing and payments</p>
            </section>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="card revenue">
                    <div class="card-header">
                        <span>Total Revenue</span>
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <h2>Rs <?= number_format($totalRevenue, 2) ?></h2>
                </div>
                <div class="card listings">
                    <div class="card-header">
                        <span>Paid Listings</span>
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2><?= $paidListingsCount ?></h2>
                </div>
                <div class="card approvals">
                    <div class="card-header">
                        <span>Pending Approvals</span>
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <h2><?= $pendingApprovalsCount ?></h2>
                </div>
            </div>

            <!-- Table Section -->
            <section class="listings-section">
                <div class="section-header">
                    <h3>Seller Listings</h3>
                    <p>Manage and approve paid vehicle listings</p>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Seller</th>
                                <th>Listing Fee</th>
                                <th>Plan</th>
                                <th>Payment Status</th>
                                 <th>Approval Status</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                                <?php foreach ($payments as $p): ?>
                                <tr>

                                    <!-- VEHICLE -->
                                    <td class="vehicle-cell">
                                        <img src="<?= $p['main_image'] ?>" width="60">
                                        <div>
                                            <strong><?= $p['make'] . ' ' . $p['model'] ?></strong><br>
                                            <small>Rs <?= number_format($p['price']) ?></small>
                                        </div>
                                    </td>

                                    <!-- SELLER -->
                                    <td><?= $p['seller_id'] ?></td>

                                    <!-- LISTING FEE -->
                                    <td>Rs <?= $p['amount'] ?></td>
                                    <!-- PLAN (ADDED FROM YOUR CODE) -->
                                    <td><?= $p['plan'] ?></td>

                                    <!-- PAYMENT STATUS (FIXED) -->
                                    <td>
                                        <?php if ($p['payment_status'] == 'paid'): ?>
                                            <span style="color:green;font-weight:bold;">Paid</span>
                                        <?php else: ?>
                                            <span style="color:red;font-weight:bold;">Pending</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- APPROVAL (MERGED) -->
                                    <td>
                                        <?php if ($p['approval_status'] == 'approved'): ?>
                                            <span class="status approved">Approved</span>
                                        <?php else: ?>
                                            <a href="approve_vehicle.php?vehicle_id=<?= $p['vehicle_id'] ?>"
                                            class="status pending"
                                            onclick="return confirm('Approve this listing?')">
                                                Approve
                                            </a>
                                        <?php endif; ?>
                                    </td>

                                    <td><?= date('Y-m-d', strtotime($p['created_at'])) ?></td>

                                    <td>
                                        <?= date('Y-m-d', strtotime($p['end_date'])) ?>
                                    </td>

                                   <td>
                                        

 <a href="delete_vehicle.php?vehicle_id=<?= $p['vehicle_id']; ?>"
   onclick="return confirm('Are you sure you want to delete this listing?')"
   style="color:red;font-weight:bold;">
   Delete
</a>
                                    </td>

                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>





</body>
</html>