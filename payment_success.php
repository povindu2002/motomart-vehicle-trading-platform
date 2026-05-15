<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

$seller_id = $_SESSION['user_id'];
$vehicle_id = $_POST['vehicle_id'] ?? null;

if (!$vehicle_id) {
    die("Vehicle ID not received");
}

/* 🔍 Check if vehicle exists FIRST */
$check = $pdo->prepare("SELECT vehicle_id FROM vehicles WHERE vehicle_id=?");
$check->execute([$vehicle_id]);

if ($check->rowCount() == 0) {
    die("Vehicle not found in database!");
}

/* Insert payment */
$stmt = $pdo->prepare("INSERT INTO payments 
(vehicle_id, seller_id, plan_type, amount, payment_status)
VALUES (?, ?, ?, ?, ?)");

$stmt->execute([
    $vehicle_id,
    $seller_id,
    "Basic Listing",
    200,
    "success"
]);

/* Update vehicle to active */
$update = $pdo->prepare("UPDATE vehicles SET status='active' WHERE vehicle_id=?");
$update->execute([$vehicle_id]);

header("Location: seller_dashboard.php");
exit;
?>