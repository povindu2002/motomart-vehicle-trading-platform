<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$vehicle_id = $_POST['vehicle_id'];

$stmt = $pdo->prepare("
    INSERT IGNORE INTO saved_vehicles (buyer_id, vehicle_id)
    VALUES (?, ?)
");

$stmt->execute([$user_id, $vehicle_id]);

header("Location: list.php?id=" . $vehicle_id);
exit;
?>