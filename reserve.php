<?php
session_start();
require 'includes/db.php';

require 'stripe-php/init.php';

//STRIPE
$stripe_secret = trim(parse_ini_file('.env')['STRIPE_SECRET_KEY']);

if (!isset($_GET['session_id']) || !isset($_GET['vehicle_id'])) {
    die("Invalid request");
}

$session_id = $_GET['session_id'];
$vehicle_id = $_GET['vehicle_id'];
$buyer_id = $_SESSION['user_id'] ?? null;

if (!$buyer_id) {
    header("Location: login.php");
    exit;
}

// Get Stripe session details
$session = \Stripe\Checkout\Session::retrieve($session_id);

// Check payment success
if ($session->payment_status === 'paid') {

    // Get vehicle price again
    $stmt = $pdo->prepare("SELECT price FROM vehicles WHERE vehicle_id=?");
    $stmt->execute([$vehicle_id]);
    $vehicle = $stmt->fetch();

    $amount = $vehicle['price'] * 0.10;

    // INSERT reservation ONLY AFTER SUCCESS
    $stmt = $pdo->prepare("
        INSERT INTO reservation (
            vehicle_id,
            buyer_id,
            amount,
            status,
            reserved_at,
            expire_at
        ) VALUES (?, ?, ?, 'paid', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY))
    ");

    $stmt->execute([$vehicle_id, $buyer_id, $amount]);

    header("Location: sreserve.php?success=1");
    exit;
}

echo "Payment not completed.";
?>