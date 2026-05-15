<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$res_id = (int)$_GET['id'];

// 1. Get reservation
$stmt = $pdo->prepare("SELECT * FROM reservation WHERE id = ?");
$stmt->execute([$res_id]);
$res = $stmt->fetch();

if (!$res) {
    die("Reservation not found");
}

// 2. Update reservation status to cancelled
$stmt = $pdo->prepare("UPDATE reservation SET status = 'cancelled' WHERE id = ?");
$stmt->execute([$res_id]);

// 3. (Optional) make vehicle available again
$stmt = $pdo->prepare("UPDATE vehicles SET status = 'active' WHERE vehicle_id = ?");
$stmt->execute([$res['vehicle_id']]);

// 4. redirect back
header("Location: buyer_dashboard.php");
exit();