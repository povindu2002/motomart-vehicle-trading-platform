<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? 'admin'));

$vehicle_id = $_GET['vehicle_id'] ?? null;
$action = $_GET['action'] ?? 'delete';

if (!$vehicle_id) {
    die("Invalid request");
}

// Get vehicle
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE vehicle_id = ?");
$stmt->execute([$vehicle_id]);
$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    die("Vehicle not found");
}


// =========================
// 🔐 PERMISSION CHECK
// =========================
if ($role !== 'admin' && $vehicle['seller_id'] != $user_id) {
    die("Unauthorized action");
}

// =========================
// CASE 1: SOLD
// =========================
if ($action === "sold") {

    $insert = $pdo->prepare("
        INSERT INTO sold_vehicle 
        (vehicle_id, seller_id, seller_type, title, price, image, sold_date)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");

    $insert->execute([
        $vehicle['vehicle_id'],
        $vehicle['seller_id'],
        $vehicle['seller_type'],
        $vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model'],
        $vehicle['price'],
        $vehicle['image1']
    ]);

    // delete after sold
    $pdo->prepare("DELETE FROM payments WHERE vehicle_id = ?")
        ->execute([$vehicle_id]);

    $pdo->prepare("DELETE FROM vehicles WHERE vehicle_id = ?")
        ->execute([$vehicle_id]);

    // redirect
    $role = strtolower(trim($_SESSION['role'] ?? ''));

    if ($role === 'admin') {
        header("Location: admin_payment.php");
    } else {
        header("Location: sactive.php");
    }

    exit();
}


// =========================
// CASE 2: DELETE
// =========================
if ($action === "delete") {

    $pdo->prepare("DELETE FROM payments WHERE vehicle_id = ?")
        ->execute([$vehicle_id]);

    $pdo->prepare("DELETE FROM vehicles WHERE vehicle_id = ?")
        ->execute([$vehicle_id]);


        
    $role = strtolower(trim($_SESSION['role'] ?? 'admin'));

    if ($role === 'admin') {
        header("Location: admin_payment.php");
    } else {
        header("Location: sactive.php");
    }

    exit();
}
