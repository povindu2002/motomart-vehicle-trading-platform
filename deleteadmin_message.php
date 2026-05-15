<?php
require 'includes/db.php';

$id = $_GET['id'];

$stmt = $pdo->prepare("DELETE FROM admin_messages WHERE id = :id");
$stmt->execute([':id' => $id]);

header("Location: admin_message.php");
exit();
?>