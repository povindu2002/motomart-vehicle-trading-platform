<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$other_user = $_POST['other_user'];

// Delete full conversation
$stmt = $pdo->prepare("
    DELETE FROM messages
    WHERE (sender_id = ? AND receiver_id = ?)
       OR (sender_id = ? AND receiver_id = ?)
");

$stmt->execute([$user_id, $other_user, $other_user, $user_id]);

// Redirect back based on role
header("Location: " . ($_SESSION['role'] == 'buyer' ? "bmessage.php" : "smessage.php"));
exit;
?>