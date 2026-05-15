<?php
session_start();
require 'includes/db.php';

// Check if user logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only allow buyers
if ($_SESSION['role'] !== 'buyer') {
    header("Location: login.php");
    exit();
}

// ===============================
// FETCH USER DATA
// ===============================
$stmt = $pdo->prepare("SELECT * FROM private_users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$user_id = $_SESSION['user_id'];

// ===============================
// USER NAME + INITIALS
// ===============================
$fullName = trim($user['full_name'] ?? 'User');

$nameParts = preg_split('/\s+/', $fullName);

$firstInitial  = strtoupper(substr($nameParts[0] ?? '', 0, 1));
$secondInitial = isset($nameParts[1]) 
    ? strtoupper(substr($nameParts[1], 0, 1)) 
    : '';

$initials = $firstInitial . $secondInitial;


// ===============================
// COUNT: SAVED VEHICLES
// ===============================
$stmt = $pdo->prepare("SELECT COUNT(*) FROM saved_vehicles WHERE buyer_id = ?");
$stmt->execute([$user_id]);
$totalSaved = $stmt->fetchColumn();

// ===============================
// COUNT: RESERVED VEHICLES
// ===============================
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM reservation
    WHERE buyer_id = ?
    AND status != 'cancelled'
");

$stmt->execute([$user_id]);
$totalReserved = $stmt->fetchColumn();

// ===============================
// COUNT: PURCHASED VEHICLES
// ===============================
$stmt = $pdo->prepare("SELECT COUNT(*) FROM purchases WHERE buyer_id = ?");
$stmt->execute([$user_id]);
$totalPurchased = $stmt->fetchColumn();

// ===============================
// COUNT: MESSAGES (unique chats)
// ===============================
// ===============================
// COUNT: NEW / UNREAD MESSAGES
// ===============================
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM messages
    WHERE receiver_id = ?
    AND is_read = 0
");

$stmt->execute([$user_id]);

$totalMessages = $stmt->fetchColumn();


// ===============================
// HANDLE PROFILE UPDATE (MOVE HERE)
// ===============================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_profile'])) {

    $user_id = $_SESSION['user_id'];

    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $location = $_POST['location'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];

    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE private_users 
            SET full_name=?, email=?, location=?, phone=?, password=? 
            WHERE user_id=?
        ");
        $stmt->execute([$full_name, $email, $location, $phone, $hashedPassword, $user_id]);

    } else {
        $stmt = $pdo->prepare("
            UPDATE private_users 
            SET full_name=?, email=?, location=?, phone=? 
            WHERE user_id=?
        ");
        $stmt->execute([$full_name, $email, $location, $phone, $user_id]);
    }

    header("Location: buyer_dashboard.php?updated=1");
    exit();
}

// ===============================
// FETCH RECENTLY VIEWED VEHICLES (NO DUPLICATES DISPLAY)
// ===============================
$stmt = $pdo->prepare("
    SELECT v.*,
           COALESCE(pu.full_name, cu.company_name) AS seller_name,
           rv.viewed_at
    FROM recently_viewed rv
    INNER JOIN vehicles v ON rv.vehicle_id = v.vehicle_id
    LEFT JOIN private_users pu ON v.seller_id = pu.user_id
    LEFT JOIN company_users cu ON v.seller_id = cu.cuser_id
    WHERE rv.buyer_id = ?
    GROUP BY rv.vehicle_id
    ORDER BY MAX(rv.viewed_at) DESC
    LIMIT 5
");

$stmt->execute([$user_id]);
$recentVehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart Dashboard</title>
    <link rel="stylesheet" href="css/bdash1.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- Header -->
     <nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo23.png" alt="MotoMart logo" class="logo">
      </div>

    <ul class="nav-links">
      <li><a href="index.php" class="">Home</a></li>
      <li><a href="contact.php" >Contact</a></li>
      <li><a href="about.php">About</a></li>
      <a href="#" class="active">Dashboard</a>
    </ul>

    <div class="nav-buttons">
      <a href="logout.php" class="sign-out">Sign Out</a>
    </div>
    
  </div>
</nav>

    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="profile-section">
                <div class="avatar"><?php echo $initials; ?></div>
                <div class="user-info">
                    <h3><?php echo htmlspecialchars($fullName); ?></h3>
                    <p>Buyer Account</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="#" class="nav-item active"><i class="fas fa-user"></i> Overview</a>
                <a href="bsaved.php" class="nav-item"><i class="far fa-heart"></i> Saved Vehicles</a>
                <a href="breserve.php" class="nav-item"> <i class="fas fa-calendar-check"></i> Reserved Vehicles  </a>
                <a href="bmessage.php" class="nav-item"><i class="far fa-comment-alt"></i> Messages</a>
                <a href="bdelete.php" class="nav-item"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </nav>
        </aside>

  <!-- Main Content -->
        <main class="main-content">
            <div class="breadcrumb">Dashboard > Overview</div>

            <!-- Stats Section -->
            <section class="welcome-card">
                <h2>Welcome back, <?php echo htmlspecialchars($fullName); ?>!</h2>
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <i class="far fa-heart"></i>
                        <p>Saved Vehicles</p>
                        <span><?php echo $totalSaved; ?></span>
                    </div>

                    <div class="stat-card green">
                        <i class="far fa-comment-alt"></i>
                        <p>Messages</p>
                        <span><?php echo $totalMessages; ?></span>
                    </div>

                   

                    <div class="stat-card orange">
                        <i class="fas fa-box"></i>
                        <p>Reserved Vehicles</p>
                        <span><?php echo $totalReserved; ?></span>
                    </div>
                </div>
            </section>

            <!-- Details and Activity -->
            <div class="content-grid">
                <!-- My Details Form -->
                <section class="details-section card">
                    <h3><i class="fas fa-user-circle"></i> My Details</h3>


                     <!-- SUCCESS MESSAGE -->
                        <?php if(isset($_GET['updated'])): ?>
                            <p style="color:green; font-weight:600; margin-bottom:10px;">
                                Profile updated successfully!
                            </p>
                        <?php endif; ?>


                    <form method="POST" >
                        <div class="input-group">
                            <label>Full Name</label>
                            <div class="input-wrapper">
                                <i class="far fa-user"></i>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" disabled>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Email</label>
                            <div class="input-wrapper">
                                <i class="far fa-envelope"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Location</label>
                            <div class="input-wrapper">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" name="location" value="<?php echo htmlspecialchars($user['location']); ?>" disabled>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Phone Number</label>
                            <div class="input-wrapper">
                                <i class="fas fa-phone"></i>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" disabled>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>New Password</label>
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" name="password" placeholder="Enter new password" disabled>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn-edit" onclick="enableEdit()">Edit Profile</button>
                        <button type="submit" name="update_profile" class="btn-update">Update</button>
                        </div>
                    </form>
                </section>

                <!-- Recently Viewed -->
                <section class="activity-section card">
                    <h3>Recently Viewed Vehicles</h3>
                    <p class="subtitle">View and manage vehicles you recently explored</p>
                    <table class="vehicle-table">
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Seller</th>
                                <th>Price</th>
                                <th></th>
                            </tr>
                        </thead>
                    <tbody>
                        <?php if (!empty($recentVehicles)): ?>
                            <?php foreach ($recentVehicles as $vehicle): ?>
                                <tr>
                                    <td class="vehicle-info">
                                        <img src="<?php echo htmlspecialchars($vehicle['image1'] ?? 'https://via.placeholder.com/50'); ?>">
                                        <span>
                                            <?php echo htmlspecialchars($vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model']); ?>
                                        </span>
                                    </td>

                                    <td><?php echo htmlspecialchars($vehicle['seller_name'] ?? 'Unknown'); ?></td>

                                    <td class="price">
                                        Rs <?php echo number_format((float) $vehicle['price']); ?>
                                    </td>

                                    <td class="actions">
                                        <a href="list.php?id=<?php echo $vehicle['vehicle_id']; ?>" class="btn-view">
                                            <i class="far fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No recently viewed vehicles</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </section>
            </div>
        </main>
    </div>


    <script>
    const editBtn = document.querySelector(".btn-edit");
    const updateBtn = document.querySelector(".btn-update");
    const inputs = document.querySelectorAll(".details-section input");

    editBtn.addEventListener("click", () => {
        inputs.forEach(input => {
            input.disabled = false;
        });

        updateBtn.style.display = "inline-block";
    });
</script>
</body>
</html>