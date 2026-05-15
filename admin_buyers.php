<?php
session_start();
require 'includes/db.php';

$stmt = $pdo->prepare("
    SELECT *
    FROM private_users
    WHERE role = 'buyer'
    ORDER BY created_at DESC
");

$stmt->execute();
$buyers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Buyers</title>
    <link rel="stylesheet" href="css/adash12.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="table-container wide">

    <div class="table-header">
        <div>
            <h3>All Buyers</h3>
            <p>Registered buyer accounts</p>
        </div>
    </div>

    <table class="full-table">

        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Location</th>
                <th>Last Seen</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($buyers as $buyer): ?>

            <tr>

                <td><?php echo $buyer['user_id']; ?></td>

                <td><?php echo htmlspecialchars($buyer['full_name']); ?></td>

                <td><?php echo htmlspecialchars($buyer['email']); ?></td>

                <td><?php echo htmlspecialchars($buyer['phone']); ?></td>

                <td><?php echo htmlspecialchars($buyer['location']); ?></td>

                <td>

                    <?php
                    $lastActivity = strtotime($buyer['last_activity']);
                    $currentTime  = time();

                    if (($currentTime - $lastActivity) <= 300):
                    ?>

                        <span class="status active">Active</span>

                    <?php else: ?>

                        <?php echo date('Y-m-d h:i A', $lastActivity); ?>

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>

</body>
</html>