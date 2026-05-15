<?php
session_start();
require 'includes/db.php';

$session_id = $_GET['session_id'] ?? null;

if (!$session_id) {
    die("Invalid payment session");
}

// 1. Mark payment as paid
$stmt = $pdo->prepare("
UPDATE payments 
SET payment_status='paid', paid_at=NOW()
WHERE stripe_session_id=?
");
$stmt->execute([$session_id]);

// 2. Get payment row
$stmt = $pdo->prepare("
SELECT * FROM payments WHERE stripe_session_id=?
");
$stmt->execute([$session_id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment not found");
}

// 3. Activate vehicle (still waiting admin approval)
$stmt = $pdo->prepare("
UPDATE vehicles 
SET status='pending'
WHERE vehicle_id=?
");
$stmt->execute([$payment['vehicle_id']]);

// 4. redirect
header("Location: sactive.php");
exit();
?>