<?php
session_start();
require 'includes/db.php';

$sender_id   = $_SESSION['user_id'];
$sender_type = $_SESSION['role'];

$receiver_id   = $_POST['receiver_id'];
$receiver_type = $_POST['receiver_type'];

$message = trim($_POST['message']);

$stmt = $pdo->prepare("
    INSERT INTO messages 
    (sender_id, sender_type, receiver_id, receiver_type, message)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->execute([
    $sender_id,
    $sender_type,
    $receiver_id,
    $receiver_type,
    $message
]);

header("Location: chat.php?user=$receiver_id&type=$receiver_type");
exit;