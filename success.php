<?php
session_start();
require 'includes/db.php';
require __DIR__ . '/stripe-php/init.php';

//STRIPE
$stripe_secret = trim(parse_ini_file('.env')['STRIPE_SECRET_KEY']);

// GET DATA
$reservation_id = $_GET['res_id'] ?? null;
$session_id     = $_GET['session_id'] ?? null;

if (!$reservation_id || !$session_id) {
    die("Invalid payment session");
}

// VERIFY STRIPE PAYMENT
try {
    $session = \Stripe\Checkout\Session::retrieve($session_id);

    if ($session->payment_status !== 'paid') {
        die("Payment not completed");
    }

} catch (Exception $e) {
    die("Stripe verification failed: " . $e->getMessage());
}

// GET RESERVATION
$stmt = $pdo->prepare("SELECT * FROM reservation WHERE id=?");
$stmt->execute([$reservation_id]);
$res = $stmt->fetch();

if (!$res) {
    die("Reservation not found");
}

$vehicle_id = $res['vehicle_id'];

// SET EXPIRY DATE (7 days)
$expire_date = date('Y-m-d', strtotime('+7 days'));

// START TRANSACTION (SAFER)
$pdo->beginTransaction();

try {

    // UPDATE RESERVATION
    $stmt = $pdo->prepare("
        UPDATE reservation 
        SET 
            status='paid',
            stripe_session_id=?,
            reserved_at=NOW(),
            expire_at=?
        WHERE id=?
    ");
    $stmt->execute([$session_id, $expire_date, $reservation_id]);

    // MARK VEHICLE RESERVED
    $stmt = $pdo->prepare("
        UPDATE vehicles 
        SET status='reserved' 
        WHERE vehicle_id=?
    ");
    $stmt->execute([$vehicle_id]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Database error: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Success</title>
</head>
<body style="text-align:center; font-family:Arial; padding-top:50px;">

    <h2 style="color:green;">Payment Successful ✅</h2>

    <p>Your vehicle has been reserved successfully.</p>

    <p><b>Reservation ID:</b> <?php echo $reservation_id; ?></p>

    <p><b>Valid Until:</b> <?php echo $expire_date; ?></p>

    <a href="breserve.php">Go to My Reservations</a>

</body>
</html>
