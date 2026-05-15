<?php
require 'includes/db.php';

$vehicle_id = $_GET['vehicle_id'];

$pdo->prepare("
UPDATE vehicles 
SET approval_status='approved', status='active'
WHERE vehicle_id=?
")->execute([$vehicle_id]);

header("Location: admin_payment.php");
exit();
?>