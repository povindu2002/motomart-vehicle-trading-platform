<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$buyer_id = $_SESSION['user_id'];

if (isset($_GET['id'])) {
    $vehicle_id = (int) $_GET['id'];

    $stmt = $pdo->prepare("DELETE FROM saved_vehicles WHERE buyer_id = ? AND vehicle_id = ?");
    $stmt->execute([$buyer_id, $vehicle_id]);
}

// redirect back to saved page (IMPORTANT)
header("Location: bsaved.php");
exit;