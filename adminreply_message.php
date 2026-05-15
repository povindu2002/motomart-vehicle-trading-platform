<?php
require 'includes/db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = $_POST['id'];
    $reply = $_POST['reply'];

    $stmt = $pdo->prepare("
        UPDATE admin_messages 
        SET admin_reply = :reply,
            replied_at = NOW(),
            status = 'replied'
        WHERE id = :id
    ");

    $stmt->execute([
        ':reply' => $reply,
        ':id' => $id
    ]);

    header("Location: admin_message.php");
    exit();
}
?>