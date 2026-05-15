<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$seller_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = $pdo->prepare("INSERT INTO vehicles 
    (seller_id, vin, vehicle_type, make, model, year, mileage, vehicle_condition, fuel_type, transmission, description, price, district, city)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $seller_id,
        $_POST['vin'],
        $_POST['vehicle_type'],
        $_POST['make'],
        $_POST['model'],
        $_POST['year'],
        $_POST['mileage'],
        $_POST['condition'],
        $_POST['fuel_type'],
        $_POST['gear'],
        $_POST['description'],
        $_POST['price'],
        $_POST['district'],
        $_POST['city']
    ]);

    $vehicle_id = $pdo->lastInsertId();

    // Redirect to payment page
    header("Location: payment.php?vehicle_id=" . $vehicle_id);
    exit;
}
?>