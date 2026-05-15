<?php
session_start();
require 'includes/db.php';

/* ===============================
   FETCH ALL VEHICLES
=============================== */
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
");

$stmt->execute();
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Vehicles</title>

    <link rel="stylesheet" href="css/admin_dash1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        .page-title{
            padding:20px 0;
        }

        .page-title h1{
            font-size:28px;
        }

        .table-container{
            background:#fff;
            border-radius:12px;
            padding:20px;
            box-shadow:0 5px 20px rgba(0,0,0,0.05);
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th, td{
            padding:12px;
            border-bottom:1px solid #eee;
            text-align:left;
            font-size:14px;
        }

        th{
            background:#f9fafb;
        }

        .status{
            padding:4px 10px;
            border-radius:8px;
            font-size:12px;
            font-weight:600;
        }

        .active2{ background:#dcfce7; color:#166534; }
        .reserved{ background:#dbeafe; color:#1e40af; }
        .sold{ background:#fee2e2; color:#991b1b; }
        .pending{ background:#fef9c3; color:#854d0e; }
        .status.active1 { background-color: #c0cbf8; color: #1320ce; }

    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-container">

    <div class="brand">
        <img src="assets/logo2.png" class="logo">
    </div>

    <ul class="nav-links">
        <li><a href="admin_dashboard.php">Dashboard</a></li>
        <li><a href="admin_payment.php">Payments</a></li>
        <li><a href="admin_message.php">Messages</a></li>
        <li><a href="#" class="active">Vehicles</a></li>
    </ul>

    <div class="nav-buttons">
        <a href="logout.php" class="sign-out">Sign Out</a>
    </div>

  </div>
</nav>

<!-- PAGE CONTENT -->
<div style="padding:30px;">

    <div class="page-title">
        <h1>All Vehicles</h1>
        <p>Manage all vehicle listings in the system</p>
    </div>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Price</th>
                    <th>Seller</th>
                    <th>City</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($vehicles)): ?>

                <?php foreach ($vehicles as $vehicle): ?>

                <tr>

                    <!-- VEHICLE -->
                    <td>
                        <?= htmlspecialchars($vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model']) ?>
                    </td>

                    <!-- PRICE -->
                    <td>Rs <?= number_format($vehicle['price']) ?></td>

                    <!-- SELLER -->
                    <td><?= htmlspecialchars($vehicle['seller_name'] ?? 'Unknown') ?></td>

                    <!-- CITY -->
                    <td><?= htmlspecialchars($vehicle['city'] ?? 'N/A') ?></td>

                    <!-- PAYMENT -->
                    <td>
                        <?php if ($vehicle['payment_status'] == 'paid'): ?>
                            <span class="status active1">Paid</span>
                        <?php else: ?>
                            <span class="status pending">Unpaid</span>
                        <?php endif; ?>
                    </td>

                    <!-- STATUS LOGIC -->
                    <td>

                        <?php if ($vehicle['approval_status'] === 'pending'): ?>

                            <span class="status pending">Non Approved</span>

                        <?php elseif ($vehicle['reservation_status'] === 'paid'): ?>

                            <span class="status reserved">Reserved</span>

                        <?php elseif ($vehicle['status'] === 'sold'): ?>

                            <span class="status sold">Sold</span>

                        <?php elseif ($vehicle['status'] === 'active'): ?>

                            <span class="status active2">Active</span>

                        <?php else: ?>

                            <span class="status pending">
                                <?= ucfirst($vehicle['status']) ?>
                            </span>

                        <?php endif; ?>

                    </td>

                    <!-- DATE -->
                    <td>
                        <?= date('Y-m-d', strtotime($vehicle['created_at'])) ?>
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

</div>

</body>
</html>