<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$vehicle_id = (int)$_GET['vehicle_id'];
$buyer_id = $_SESSION['user_id'];

// FETCH VEHICLE
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE vehicle_id=?");
$stmt->execute([$vehicle_id]);
$vehicle = $stmt->fetch();

if (!$vehicle) die("Vehicle not found");

// FIX PRICE (still needed for display)
$price = (float) str_replace(',', '', $vehicle['price']);

// VEHICLE TYPE
$type = strtolower(trim($vehicle['type']));

// ADVANCE LOGIC
if ($type === 'bicycle' || $type === 'motorcycle') {
    $advance = 10000;
} else {
    $advance = 30000;
}
// CREATE RESERVATION
$stmt = $pdo->prepare("
    INSERT INTO reservation (vehicle_id, buyer_id, amount, status)
    VALUES (?, ?, ?, 'pending')
");
$stmt->execute([$vehicle_id, $buyer_id, $advance]);

$reservation_id = $pdo->lastInsertId();
?>

<h2>Redirecting to Payment...</h2>



<!DOCTYPE html>
<html>
<head>
    <title>Advance Payment</title>
    <style>
        body { font-family: Arial; background:#f5f5f5; }
        .container {
            width: 400px;
            margin: 80px auto;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .btn {
            background: #6772e5;
            color: white;
            padding: 12px;
            border: none;
            width: 100%;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px;
        }
        .btn:hover { background:#5469d4; }
    </style>
</head>
<body>

<div class="container">
    <h2>Reserve Vehicle</h2>

    <p><strong><?php echo $vehicle['make'].' '.$vehicle['model']; ?></strong></p>

    <p>Total Price: <strong>Rs <?php echo number_format($price); ?></strong></p>

    <p>Advance (1 Week Reservation Fee):  
        <strong style="color:green;">
            Rs <?php echo number_format($advance); ?>
        </strong>
    </p>

    <form method="GET" action="create_checkout.php">
    <input type="hidden" name="res_id" value="<?php echo $reservation_id; ?>">

    <button type="submit" class="btn">
        Pay Advance with Stripe
    </button>
</form>
</div>

</body>
</html>