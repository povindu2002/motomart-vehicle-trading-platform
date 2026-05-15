<?php
session_start();
require 'includes/db.php';

// ===============================
// VALIDATE VEHICLE ID
// ===============================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Vehicle not found.");
}

$vehicle_id = (int) $_GET['id'];

// ===============================
// SAVE RECENTLY VIEWED
// ===============================
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'buyer') {

    $stmt = $pdo->prepare("
        INSERT INTO recently_viewed (buyer_id, vehicle_id, viewed_at)
        VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE viewed_at = NOW()
    ");

    $stmt->execute([$_SESSION['user_id'], $vehicle_id]);
}

// ===============================
// FETCH VEHICLE
// ===============================
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE vehicle_id = ?");
$stmt->execute([$vehicle_id]);
$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    die("Vehicle not found.");
}

// ===============================
// FEATURES (FIXED)
// ===============================
$features = [];

if (!empty($vehicle['features'])) {

    $raw = $vehicle['features'];

    // FIX: remove unwanted escaping
    $raw = stripslashes($raw);

    $decoded = json_decode($raw, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $features = $decoded;
    } else {
        $features = array_filter(array_map('trim', explode(',', $vehicle['features'])));
    }
}

// ===============================
// SELLER NAME (SIMPLIFIED + SAFE)
// ===============================
$sellerName = 'Unknown Seller';

$seller_id   = $vehicle['seller_id'] ?? null;
$seller_type = $vehicle['seller_type'] ?? null;

if ($seller_id && $seller_type === 'private') {

    $stmt = $pdo->prepare("SELECT full_name FROM private_users WHERE user_id = ?");
    $stmt->execute([$seller_id]);
    $sellerName = $stmt->fetchColumn() ?: 'Unknown Seller';

} elseif ($seller_id && $seller_type === 'company') {

    $stmt = $pdo->prepare("SELECT company_name FROM company_users WHERE cuser_id = ?");
    $stmt->execute([$seller_id]);
    $sellerName = $stmt->fetchColumn() ?: 'Unknown Seller';

} elseif ($seller_id) {

    // fallback (auto detect)
    $stmt = $pdo->prepare("
        SELECT full_name AS name FROM private_users WHERE user_id = ?
        UNION
        SELECT company_name AS name FROM company_users WHERE cuser_id = ?
    ");
    $stmt->execute([$seller_id, $seller_id]);

    $sellerName = $stmt->fetchColumn() ?: 'Unknown Seller';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2012 Toyota Aqua S Grade - MotoMart</title>
    <link rel="stylesheet" href="css/list2323.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>


<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-container">
    <div class="brand">
        <img src="assets/logo23.png" alt="MotoMart logo" class="logo">
    </div>

    <ul class="nav-links">
      <li><a href="#" class="active">Home</a></li>
      <li><a href="contact.php">Contact</a></li>
      <li><a href="about.php">About</a></li>

       <?php if (isset($_SESSION['user_id'])): ?>
    <li>
        <a href="<?php echo $_SESSION['role'] === 'buyer' ? 'buyer_dashboard.php' : 'seller_dashboard.php'; ?>">
            Dashboard
        </a>
    </li>
    <?php endif; ?>
    </ul>

    <div class="nav-buttons">
      <?php if (isset($_SESSION['user_id'])): ?>
        <a class="sign-out" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="btn-text" href="login.php">Sign In</a>
      <?php endif; ?>

      <a href="<?php echo isset($_SESSION['user_id']) ? 'addvehicle1.php?new=1' : 'login.php'; ?>" class="postadd">Post Ad</a>
    </div>
  </div>
</nav>

    <div class="page-container">
        <a href="index.php" class="back-link"><i class="fa-solid fa-chevron-left"></i> Back to Listings</a>

        <div class="listing-grid">
            <!-- Left Column: Media & Title -->
            <div class="media-section">
                <div class="main-image-container">
                    <button class="arrow left" onclick="prevImage()">❮</button>

                    <img id="mainImage" 
                        src="<?php echo htmlspecialchars($vehicle['main_image'] ?: $vehicle['image1']); ?>" 
                        class="main-image">

                    <button class="arrow right" onclick="nextImage()">❯</button>
                </div>
                <div class="thumbnail-row">
                    <?php
                        $images = [
                            $vehicle['main_image'],
                            $vehicle['image1'],
                            $vehicle['image2'],
                            $vehicle['image3'],
                            $vehicle['image4'],
                            
                        ];

                        $images = array_unique(array_filter($images)); // remove duplicates

                        foreach ($images as $img) {
                            echo '<img src="' . htmlspecialchars($img) . '" 
                                    class="thumb-img" 
                                    onclick="changeImage(this.src)">';
                        }
                        ?>
                </div>

                <div class="title-card">
                    <div class="title-header">
                            <h1>
                            <?php echo htmlspecialchars($vehicle['year'].' '.$vehicle['make'].' '.$vehicle['model']); ?>
                            </h1>

                            <span class="price">
                            Rs <?php echo number_format((float) str_replace(',', '', $vehicle['price'])); ?>
                            </span>
                    </div>
                    <p class="listed-time"><i class="fa-regular fa-clock"></i> Listed 2 days ago</p>
                    <div class="quick-specs">
                       <div class="spec-item">
                        <i class="fa-solid fa-gauge"></i>
                        <strong>Mileage</strong><br>
                        <?php echo number_format((float) str_replace(',', '', $vehicle['mileage'])); ?> mi
                        </div>

                        <div class="spec-item">
                            <i class="fa-solid fa-calendar"></i>
                            <strong>Year</strong><br>
                            <?php echo !empty($vehicle['year']) 
                                ? htmlspecialchars($vehicle['year']) 
                                : 'N/A'; ?>
                        </div>

                        <div class="spec-item">
                            <i class="fa-solid fa-gas-pump"></i>
                            <strong>Fuel Type</strong><br>
                            <?php echo !empty($vehicle['fuel_type']) 
                                ? htmlspecialchars($vehicle['fuel_type']) 
                                : 'N/A'; ?>
                        </div>

                        <div class="spec-item">
                            <i class="fa-solid fa-location-dot"></i>
                            <strong>Location</strong><br>
                            <?php echo !empty($vehicle['city']) 
                                ? htmlspecialchars($vehicle['city']) 
                                : 'N/A'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Details & Contact -->
            <div class="details-section">
               <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" action="bfavorite.php">
                        <input type="hidden" name="vehicle_id" value="<?php echo $vehicle_id; ?>">
                        <button type="submit" class="save-vehicle-btn">
                            <i class="fa-regular fa-heart"></i> Save Vehicle
                        </button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="save-vehicle-btn">
                        <i class="fa-regular fa-heart"></i> Login to Save
                    </a>
                <?php endif; ?>

                <div class="specs-table-container">
                   <div class="table-header">
    <button class="tab-btn active" data-tab="details">Details</button>
    <button class="tab-btn" data-tab="description">Description</button>

        <button class="tab-btn" data-tab="features">Features</button>
    
</div>
                <div class="tab-content-wrapper">
                    <div class="tab-content active" id="details">
                        <table class="specs-table">
                            <tr>
                                <td>Type</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['type']); ?></strong></td>

                                    <td>Make</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['make']); ?></strong></td>
                            </tr>
                            <tr>
                                    <td>Model</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['model']); ?></strong></td>

                                    <td>Year</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['year']); ?></strong></td>
                            </tr>

                            <tr>
                                    <td>Mileage</td>
                                    <td>
                                        <strong>
                                            <?php echo number_format((float) str_replace(',', '', $vehicle['mileage'])); ?>
                                        </strong>
                                    </td>

                                    <td>Condition</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['condition']); ?></strong></td>
                            </tr>

                            <tr>
                                    <td>Fuel Type</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['fuel_type']); ?></strong></td>

                                    <td>Gear</td>
                                    <td><strong><?php echo htmlspecialchars($vehicle['gear']); ?></strong></td>
                            </tr>
                        </table>
                    </div>

    <div class="tab-content" id="description">
        <p>
          <?php echo nl2br(htmlspecialchars($vehicle['description'])); ?>
        </p>
    </div>

    <div class="tab-content" id="features">
        <?php if (!empty($features)): ?>
            <ul>
                <?php foreach ($features as $f): ?>
                    <li><?php echo htmlspecialchars($f); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No features listed.</p>
        <?php endif; ?>
    </div>
</div>

                <div class="contact-card">
                    <h3>Contact Seller</h3>
                    <div class="seller-info">
                        <strong><?php echo htmlspecialchars($sellerName); ?></strong>
                        <span>Verified Seller</span>
                    </div>

                    <button class="btn btn-reserve"
                        onclick="window.location.href='payment.php?vehicle_id=<?php echo $vehicle_id; ?>'">
                        <i class="fa-solid fa-calendar-check"></i> Reserve Vehicle
                    </button>
                    <button class="btn btn-primary"><i class="fa-solid fa-phone"></i> Call Seller</button>
                  <button class="btn btn-outline"
                        onclick="window.location.href='chat.php?user=<?php echo $vehicle['seller_id']; ?>&type=<?php echo $vehicle['seller_type']; ?>'">
                        <i class="fa-regular fa-comment-dots"></i> Send Message
                    </button>
                    <button class="btn btn-outline"><i class="fa-regular fa-envelope"></i> Email Inquiry</button>
                </div>

                <div class="safety-card">
                    <h3><i class="fa-solid fa-shield-halved"></i> Safety Tips</h3>
                    <ul>
                        <li>Meet in a safe, public location</li>
                        <li>Check vehicle history report</li>
                        <li>Take a test drive</li>
                        <li>Verify seller's identity</li>
                        <li>Check vehicle history report</li>
                        <li>Take a test drive</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
                <div id="msgBox" style="display:none; position:fixed; bottom:20px; right:20px; background:#fff; padding:15px; border:1px solid #ccc; width:300px;">
                    <form method="POST" action="send_message.php">
                        <input type="hidden" name="vehicle_id" value="<?php echo $vehicle_id; ?>">
                        <input type="hidden" name="receiver_id" value= <input type="hidden" name="receiver_type" value="<?php echo $vehicle['seller_type']; ?>">">
 
                        <textarea name="message" placeholder="Type your message..." required style="width:100%; height:100px;"></textarea>

                        <button type="submit">Send</button>
                        <button type="button" onclick="closeMsgBox()">Close</button>
                    </form>
                </div>

                <script>
                function openMsgBox() {
                    document.getElementById("msgBox").style.display = "block";
                }

                function closeMsgBox() {
                    document.getElementById("msgBox").style.display = "none";
                }
                </script>
<!-- Footer -->
<footer class="footer">
  <div class="footer-grid">
    <!-- Brand Column -->
    <div class="footer-col">
      <div class="brand-logo">
        <i class="fas fa-car-side"></i> MotoMart
      </div>
      <p>The most trusted marketplace for buying and selling vehicles. We inspect every car to ensure quality and peace of mind.</p>
      <div class="social-icons">
        <a href="#"><i class="fab fa-facebook-f"></i></a>
        <a href="#"><i class="fab fa-twitter"></i></a>
        <a href="#"><i class="fab fa-instagram"></i></a>
        <a href="#"><i class="fab fa-youtube"></i></a>
      </div>
    </div>

    <!-- Buy Column -->
    <div class="footer-col">
      <h4>Buy</h4>
      <ul>
        <li><a href="#">Used Cars</a></li>
        <li><a href="#">New Cars</a></li>
        <li><a href="#">Certified Pre-Owned</a></li>
        <li><a href="#">Start Your Purchase Online</a></li>
        <li><a href="#">Dealerships Near Me</a></li>
      </ul>
    </div>

    <!-- Sell Column -->
    <div class="footer-col">
      <h4>Sell / Trade</h4>
      <ul>
        <li><a href="#">Sell My Car</a></li>
        <li><a href="#">Car Value Estimator</a></li>
        <li><a href="#">Instant Cash Offer</a></li>
        <li><a href="#">Trade-In Value</a></li>
      </ul>
    </div>

    <!-- Company Column -->
    <div class="footer-col">
      <h4>Company</h4>
      <ul>
        <li><a href="#">About Us</a></li>
        <li><a href="#">Careers</a></li>
        <li><a href="#">Press</a></li>
        <li><a href="#">Contact Support</a></li>
        <li><a href="#">Terms of Service</a></li>
      </ul>
    </div>
  </div>
</footer>


    <script>
const buttons = document.querySelectorAll(".tab-btn");
const contents = document.querySelectorAll(".tab-content");

buttons.forEach(button => {
    button.addEventListener("click", () => {

        // Remove active class from all buttons
        buttons.forEach(btn => btn.classList.remove("active"));
        button.classList.add("active");

        // Hide all content
        contents.forEach(content => content.classList.remove("active"));

        // Show selected content
        const tabId = button.getAttribute("data-tab");
        document.getElementById(tabId).classList.add("active");
    });
});
</script>

<script>
function changeImage(src) {
    document.getElementById("mainImage").src = src;
}
</script>

<script>
let images = <?php echo json_encode(array_values(array_filter([
    $vehicle['main_image'],
    $vehicle['image1'],
    $vehicle['image2'],
    $vehicle['image3'],
    $vehicle['image4'],
    $vehicle['image5']
]))); ?>;

let currentIndex = 0;

function showImage(index) {
    document.getElementById("mainImage").src = images[index];
}

function nextImage() {
    currentIndex = (currentIndex + 1) % images.length;
    showImage(currentIndex);
}

function prevImage() {
    currentIndex = (currentIndex - 1 + images.length) % images.length;
    showImage(currentIndex);
}
</script>
</body>
</html>