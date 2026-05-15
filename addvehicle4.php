<?php
session_start();
require 'includes/db.php';

/* ================= LOGIN CHECK ================= */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

/* ============== STEP VALIDATION ============== */
$requiredSessionFields = [
    'vin', 'type', 'make', 'model',
    'year', 'mileage', 'condition',
    'fuel', 'gear', 'description'
];

foreach ($requiredSessionFields as $field) {
    if (!isset($_SESSION[$field]) || empty($_SESSION[$field])) {
        die("Error: Please complete all previous steps before submitting.");
    }
}

/* ================= FORM SUBMIT ================= */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $seller_id   = $_SESSION['user_id'];
    $role        = $_SESSION['role'] ?? '';
    $seller_type = ($role === 'company') ? 'company' : 'private';

    // Session data
    $vin         = $_SESSION['vin'];
    $type        = $_SESSION['type'];
    $make        = $_SESSION['make'];
    $model       = $_SESSION['model'];
    $year        = $_SESSION['year'];
    $mileage     = $_SESSION['mileage'];
    $condition   = $_SESSION['condition'];
    $fuel_type   = $_SESSION['fuel'];
    $gear        = $_SESSION['gear'];
    $description = $_SESSION['description'];

    /* ================= FEATURES FIX ================= */
    $features = $_SESSION['features'] ?? [];
    if (!is_array($features)) {
        $features = [];
    }
   $features_json = json_encode(array_values($features), JSON_UNESCAPED_UNICODE);
   
// POST data
$price    = $_POST['price'] ?? null;
$email    = $_POST['email'] ?? null;
$contact  = $_POST['contact'] ?? null;
$district = $_POST['district'] ?? null;
$city     = $_POST['city'] ?? null;

// Validation
if (!$price || !$email || !$contact || !$district || !$city) {
    die("Error: All fields are required.");
}

// ✅ SAVE ALL DATA TO SESSION (IMPORTANT)
$_SESSION['price']    = $price;
$_SESSION['email']    = $email;
$_SESSION['contact']  = $contact;
$_SESSION['district'] = $district;
$_SESSION['city']     = $city;

/* ========= GET MAIN IMAGE ========= */

$mainImage = $_SESSION['main_image'] ?? null;

/* ========= OTHER IMAGES ========= */

$photos = $_SESSION['photos'] ?? [];

$image1 = $photos[0] ?? null;
$image2 = $photos[1] ?? null;
$image3 = $photos[2] ?? null;
$image4 = $photos[3] ?? null;
$image5 = null;





    // Require at least 1 image for NEW insert only
    if (!isset($_SESSION['edit_vehicle_id']) && count($photos) == 0) {
        die("Error: Please upload at least one image.");
    }
 
    try {

    /* ================= UPDATE MODE ================= */
    if (isset($_SESSION['edit_vehicle_id'])) {

        $vehicle_id = $_SESSION['edit_vehicle_id'];

        $stmt = $pdo->prepare("UPDATE vehicles SET
            vin=?, type=?, make=?, model=?, year=?, mileage=?,
            `condition`=?, fuel_type=?, gear=?, description=?,
            price=?, email=?, contact=?, district=?, city=?,
            features=?,
            main_image = COALESCE(?, main_image),
            image1 = COALESCE(?, image1),
            image2 = COALESCE(?, image2),
            image3 = COALESCE(?, image3),
            image4 = COALESCE(?, image4)
            WHERE vehicle_id=? AND seller_id=?");

        $stmt->execute([
            $vin, $type, $make, $model, $year,
            $mileage, $condition, $fuel_type, $gear,
            $description, $price, $email,
            $contact, $district, $city,
            $features_json,
            $mainImage,
            $image1, $image2, $image3, $image4,
            $vehicle_id, $seller_id
        ]);

        unset($_SESSION['edit_vehicle_id']);

        header("Location: sactive.php");
        exit();
    }

    /* ================= INSERT MODE ================= */
    else {

        if (count($photos) == 0) {
            die("Error: Please upload at least one image.");
        }

       $stmt = $pdo->prepare("
INSERT INTO vehicles (
    seller_id, seller_type,
    vin, type, make, model, year, mileage,
    `condition`, fuel_type, gear, description,
    price, email, contact, district, city,
    features, main_image, image1, image2, image3, image4,
    status, approval_status, listing_plan
) VALUES (
    ?, ?, 
    ?, ?, ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?, ?, ?,
    ?, ?, ?, ?, ?, ?, 
    'pending', 'pending', ?
)");
   

     $stmt->execute([
    $seller_id, $seller_type,
    $vin, $type, $make, $model, $year, $mileage,
    $condition, $fuel_type, $gear, $description,
    $price, $email, $contact, $district, $city,
    $features_json,
    $mainImage,
    $image1, $image2, $image3, $image4,
    $_SESSION['selected_plan'] ?? null
]);
        

        $vehicle_id = $pdo->lastInsertId();


       /* ================= AI FEATURE EXTRACTION NEW ================= */

                $allImages = [$mainImage];

                foreach ($allImages as $imgPath) {

                    if (!$imgPath) continue;

                    // FULL IMAGE PATH
                    $absolutePath = __DIR__ . "\\" . str_replace("/", "\\", $imgPath);

                    // FULL PYTHON SCRIPT PATH
                    $pythonScript = __DIR__ . "\\ai\\extract_features.py";

                    // PYTHON EXE
                    $pythonExe = "C:\\Users\\Administrator\\AppData\\Local\\Programs\\Python\\Python311\\python.exe";

                    // COMMAND
                    $command = "\"$pythonExe\" "
                            . escapeshellarg($pythonScript) . " "
                            . escapeshellarg($absolutePath)
                            . " 2>&1";

                    $output = shell_exec($command);

                    if ($output) {

                        $output = trim($output);

                        json_decode($output);

                        if (json_last_error() === JSON_ERROR_NONE) {

                            $stmtFeature = $pdo->prepare("
                                INSERT INTO image_features
                                (vehicle_id, image_path, feature_vector, make, model)
                                VALUES (?, ?, ?, ?, ?)
                            ");

                            $stmtFeature->execute([
                                $vehicle_id,
                                $imgPath,
                                $output,
                                $make,
                                $model,
                            ]);
                        }
                    }
                }

                /*================= AI FEATURE EXTRACTION END NEW ================= */


        $_SESSION['vehicle_id'] = $vehicle_id;

        header("Location: checkout_listing.php?vehicle_id=" . $vehicle_id);
        exit();
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>MotoMart - Pricing & Location</title>
        <link rel="stylesheet" href="css/addv44.css">
        <script src="https://unpkg.com/lucide@latest"></script>
        
           <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <script src="https://js.stripe.com/v3/"></script>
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
                    <li><a href="#">About</a></li>
                    <a href="seller_dashboard.php" class="active">Dashboard</a>
                    </ul>

                    <div class="nav-buttons">
                    <a href="logout.php" class="sign-out">Sign Out</a>
                    </div>
                    
                </div>
            </nav>

                    <main class="page-container">
                         <!-- Progress Stepper -->
        <div class="stepper">
            <div class="step">
                <div class="step-icon completed"><i class="fa-solid fa-check"></i></div>
                <span>Basic Info</span>
            </div>
            <div class="step-line line-green"></div>
            <div class="step active">
                <div class="step-icon completed"><i class="fa-solid fa-gear"></i></div>
                <span>Details</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <div class="step-icon completed"><i class="fa-solid fa-camera"></i></div>
                <span>Photos</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <div class="step-icon current"><i class="fa-solid fa-dollar-sign"></i></div>
                <span>Pricing</span>
            </div>
        </div>


                    <section class="content-card">
                        <h2>Pricing & Location</h2>
                        <p class="subtitle">Set your price and location to complete the listing</p>

                        <form method="POST" id="vehicleForm" class="form-grid">

                           
                            <!-- PRICE -->
                            <div class="input-group full">
                                <label>Asking Price</label>
                                <div class="input-icon">
                                    <span>Rs</span>
                                    <input type="text" name="price" placeholder="Enter price"
                                    value="<?php echo $_SESSION['price'] ?? ''; ?>">
                                </div>
                            </div>

                            <!-- EMAIL -->
                            <div class="input-group">
                                <label>E-mail Address</label>
                                <input type="email" name="email" placeholder="example@gmail.com"
                                value="<?php echo $_SESSION['email'] ?? ''; ?>">
                            </div>

                            <!-- CONTACT -->
                            <div class="input-group">
                                <label>Contact</label>
                                <input type="text" name="contact" placeholder="077xxxxxxx"
                                value="<?php echo $_SESSION['contact'] ?? ''; ?>">
                            </div>

                            <!-- LOCATION -->
                            <h4 class="section-title">Vehicle Location</h4>

                            <div class="input-group">
                                <label>District</label>
                                <select name="district" required>
                                    <option value="">-- Select District --</option>

                                    <option value="Ampara" <?php if(($_SESSION['district'] ?? '') == 'Ampara') echo 'selected'; ?>>Ampara</option>

                                    <option value="Anuradhapura" <?php if(($_SESSION['district'] ?? '') == 'Anuradhapura') echo 'selected'; ?>>Anuradhapura</option>

                                    <option value="Badulla" <?php if(($_SESSION['district'] ?? '') == 'Badulla') echo 'selected'; ?>>Badulla</option>

                                    <option value="Batticaloa" <?php if(($_SESSION['district'] ?? '') == 'Batticaloa') echo 'selected'; ?>>Batticaloa</option>

                                    <option value="Colombo" <?php if(($_SESSION['district'] ?? '') == 'Colombo') echo 'selected'; ?>>Colombo</option>

                                    <option value="Galle" <?php if(($_SESSION['district'] ?? '') == 'Galle') echo 'selected'; ?>>Galle</option>

                                    <option value="Gampaha" <?php if(($_SESSION['district'] ?? '') == 'Gampaha') echo 'selected'; ?>>Gampaha</option>

                                    <option value="Hambantota" <?php if(($_SESSION['district'] ?? '') == 'Hambantota') echo 'selected'; ?>>Hambantota</option>

                                    <option value="Jaffna" <?php if(($_SESSION['district'] ?? '') == 'Jaffna') echo 'selected'; ?>>Jaffna</option>

                                    <option value="Kalutara" <?php if(($_SESSION['district'] ?? '') == 'Kalutara') echo 'selected'; ?>>Kalutara</option>

                                    <option value="Kandy" <?php if(($_SESSION['district'] ?? '') == 'Kandy') echo 'selected'; ?>>Kandy</option>

                                    <option value="Kegalle" <?php if(($_SESSION['district'] ?? '') == 'Kegalle') echo 'selected'; ?>>Kegalle</option>

                                    <option value="Kilinochchi" <?php if(($_SESSION['district'] ?? '') == 'Kilinochchi') echo 'selected'; ?>>Kilinochchi</option>

                                    <option value="Kurunegala" <?php if(($_SESSION['district'] ?? '') == 'Kurunegala') echo 'selected'; ?>>Kurunegala</option>

                                    <option value="Mannar" <?php if(($_SESSION['district'] ?? '') == 'Mannar') echo 'selected'; ?>>Mannar</option>

                                    <option value="Matale" <?php if(($_SESSION['district'] ?? '') == 'Matale') echo 'selected'; ?>>Matale</option>

                                    <option value="Matara" <?php if(($_SESSION['district'] ?? '') == 'Matara') echo 'selected'; ?>>Matara</option>

                                    <option value="Monaragala" <?php if(($_SESSION['district'] ?? '') == 'Monaragala') echo 'selected'; ?>>Monaragala</option>

                                    <option value="Mullaitivu" <?php if(($_SESSION['district'] ?? '') == 'Mullaitivu') echo 'selected'; ?>>Mullaitivu</option>

                                    <option value="Nuwara Eliya" <?php if(($_SESSION['district'] ?? '') == 'Nuwara Eliya') echo 'selected'; ?>>Nuwara Eliya</option>

                                    <option value="Polonnaruwa" <?php if(($_SESSION['district'] ?? '') == 'Polonnaruwa') echo 'selected'; ?>>Polonnaruwa</option>

                                    <option value="Puttalam" <?php if(($_SESSION['district'] ?? '') == 'Puttalam') echo 'selected'; ?>>Puttalam</option>

                                    <option value="Ratnapura" <?php if(($_SESSION['district'] ?? '') == 'Ratnapura') echo 'selected'; ?>>Ratnapura</option>

                                    <option value="Trincomalee" <?php if(($_SESSION['district'] ?? '') == 'Trincomalee') echo 'selected'; ?>>Trincomalee</option>

                                    <option value="Vavuniya" <?php if(($_SESSION['district'] ?? '') == 'Vavuniya') echo 'selected'; ?>>Vavuniya</option>

                                </select>
                            </div>

                            <div class="input-group">
                                <label>City</label>
                                <input type="text" name="city" placeholder="Enter city"
                                value="<?php echo $_SESSION['city'] ?? ''; ?>">
                            </div>

                            <!-- INFO BOX -->
                            <div class="tips-box warning full">
                                <strong>Before you submit :</strong>
                                <ul>
                                    <li>Double check all information is accurate</li>
                                    <li>Ensure photos are clear and well</li>
                                    <li>Your listing will be reviewed before going live</li>
                                </ul>
                            </div>

                            <!-- FOOTER -->
                            <div class="footer-actions full">
                                <a href="addvehicle3.php" class="prev-link">Previous Page</a>
                                <button type="submit" class="next-btn">Submit Listing</button>
                            </div>


                            <div id="pricingModal" class="modal-overlay" style="display:none;">
                           <!-- HTML -->
                                <div class="modal-container">
                                    <div class="pricing-card-wrapper">
                                        <button type="button" class="close-btn" onclick="closeModal()">&times;</button>
                                        <h2 class="title">Choose Your Listing Plan</h2>
                                        <p class="subtitle">Complete your listing for 2012 Toyota Aqua</p>

                                        <div class="plans-grid">
                                            <!-- Basic Plan -->
                                            <div class="plan-card">
                                                <h3 class="plan-name">Basic Listing</h3>
                                                <div class="price">Rs 300 <span class="duration">/ 7 days</span></div>
                                                <ul class="features">
                                                    <li><i class="fas fa-check-circle"></i> Standard listing placement</li>
                                                    <li><i class="fas fa-check-circle"></i> Up to 5 photos</li>
                                                    <li><i class="fas fa-check-circle"></i> Basic vehicle details</li>
                                                    <li><i class="fas fa-check-circle"></i> Email notifications</li>
                                                    <li><i class="fas fa-check-circle"></i> Basic seller profile display</li>
                                                    <li><i class="fas fa-check-circle"></i> In-app message support</li>
                                                    <li><i class="fas fa-check-circle"></i> Editable listing anytime</li>
                                                    <li><i class="fas fa-check-circle"></i> 7 days active listing</li>
                                                </ul>
                                                <button type="button" class="select-btn" onclick="pay('basic')">
                                                    Select Basic Listing
                                                </button>

                                  </div>

                                            <!-- Premium/Popular Plan -->
                                            <div class="plan-card popular">
                                                <div class="popular-badge"><i class="fas fa-star"></i> Most Populer</div>
                                                <h3 class="plan-name">Premium Listing</h3>
                                                <div class="price">Rs 900 <span class="duration">/ 30 days</span></div>
                                                <ul class="features">
                                                    <li><i class="fas fa-check-circle"></i> Feature listing placement</li>
                                                    <li><i class="fas fa-check-circle"></i> Up to 10 photos</li>
                                                    <li><i class="fas fa-check-circle"></i> Basic vehicle details</li>
                                                    <li><i class="fas fa-check-circle"></i> Email & SMS notifications</li>
                                                    <li><i class="fas fa-check-circle"></i> Basic seller profile display</li>
                                                    <li><i class="fas fa-check-circle"></i> In-app message support</li>
                                                    <li><i class="fas fa-check-circle"></i> Editable listing anytime</li>
                                                    <li><i class="fas fa-check-circle"></i> Advance analytics</li>
                                                    <li><i class="fas fa-check-circle"></i> 30 days active listing</li>
                                                </ul>
                                                <button type="button" class="select-btn primary" onclick="pay('premium')">
                                                    Select Premium Listing
                                                </button>
          
                                            </div>
                                        </div>
                                    </div>
                                </div>
                        </div>
                    </div>

                        </form>
                    </section>
                    </main>

<script>
const modal = document.getElementById("pricingModal");
const openBtn = document.getElementById("openModalBtn");

// Open modal
openBtn.addEventListener("click", function () {
    modal.style.display = "flex";
});

// Close modal
function closeModal() {
    modal.style.display = "none";
}

</script>

     </body>

</html>