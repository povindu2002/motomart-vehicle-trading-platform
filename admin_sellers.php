<?php
session_start();
require 'includes/db.php';

$stmt = $pdo->prepare("
    SELECT *
    FROM private_users
    WHERE role = 'seller'
    ORDER BY created_at DESC
");

$stmt->execute();
$sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Sellers</title>
    <link rel="stylesheet" href="css/adash12.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="table-container wide">

    <div class="table-header">
        <div>
            <h3>All Sellers</h3>
            <p>Registered seller accounts</p>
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

        <?php foreach ($sellers as $seller): ?>

            <tr>

                <td><?php echo $seller['user_id']; ?></td>

                <td><?php echo htmlspecialchars($seller['full_name']); ?></td>

                <td><?php echo htmlspecialchars($seller['email']); ?></td>

                <td><?php echo htmlspecialchars($seller['phone']); ?></td>

                <td><?php echo htmlspecialchars($seller['location']); ?></td>

                <td>

                    <?php
                    $lastActivity = strtotime($seller['last_activity']);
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