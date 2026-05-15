<?php
session_start();
require 'includes/db.php';


/* =========================
   PAGINATION
========================= */

$limit = 6;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $limit;



/* =========================
   AI IMAGE SEARCH
========================= */

$aiResults = [];

if (isset($_POST['submit']) && isset($_FILES['vehicle_image'])) {

    $uploadDir = "temp/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . "_" . basename($_FILES["vehicle_image"]["name"]);

    $targetFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES["vehicle_image"]["tmp_name"], $targetFile)) {

        $pythonExe = "C:\\Users\\Administrator\\AppData\\Local\\Programs\\Python\\Python311\\python.exe";

        $pythonScript = __DIR__ . "\\ai\\extract_features.py";

        $absoluteImagePath = __DIR__ . "\\" . str_replace("/", "\\", $targetFile);

        $command = "\"$pythonExe\" "
            . escapeshellarg($pythonScript) . " "
            . escapeshellarg($absoluteImagePath)
            . " 2>&1";

        $output = shell_exec($command);

        $uploadedVector = json_decode($output, true);

        if (is_array($uploadedVector)) {

            $stmt = $pdo->prepare("
                SELECT 
                    image_features.*,
                    vehicles.*
                FROM image_features
                INNER JOIN vehicles
                    ON vehicles.vehicle_id = image_features.vehicle_id
                WHERE vehicles.status = 'active'
                AND vehicles.approval_status = 'approved'
            ");

            $stmt->execute();

            $allVehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $similarities = [];

            foreach ($allVehicles as $vehicle) {

                $dbVector = json_decode($vehicle['feature_vector'], true);

                if (!is_array($dbVector)) {
                    continue;
                }

                $dotProduct = 0;
                $normA = 0;
                $normB = 0;

                $length = min(count($uploadedVector), count($dbVector));

                for ($i = 0; $i < $length; $i++) {

                    $a = (float)$uploadedVector[$i];
                    $b = (float)$dbVector[$i];

                    $dotProduct += $a * $b;

                    $normA += $a * $a;

                    $normB += $b * $b;
                }

                if ($normA > 0 && $normB > 0) {

                    $similarity = $dotProduct / (sqrt($normA) * sqrt($normB));

                    $vehicle['similarity'] = $similarity;

                    $similarities[] = $vehicle;
                }
            }

            usort($similarities, function($a, $b) {
                return $b['similarity'] <=> $a['similarity'];
            });

            /* =========================
              AI SEARCH PAGINATION
            ========================= */

            $totalAiResults = count($similarities);

            $totalPages = ceil($totalAiResults / $limit);

            $start = ($page - 1) * $limit;

            $aiResults = array_slice($similarities, $start, $limit);
                    }
                }
            }


/* =========================
   BASE QUERY
========================= */

$sql = "SELECT * 
        FROM vehicles 
        WHERE status = 'active' 
        AND approval_status = 'approved'";

$params = [];

/* =========================
   FILTERS FROM FORM
========================= */

// Make
if (!empty($_GET['make'])) {
    $sql .= " AND make = :make";
    $params[':make'] = $_GET['make'];
}

// Type
if (!empty($_GET['type'])) {
    $sql .= " AND type = :type";
    $params[':type'] = $_GET['type'];
}

// Condition
if (!empty($_GET['condition'])) {
    $sql .= " AND `condition` = :condition";
    $params[':condition'] = $_GET['condition'];
}

// District
if (!empty($_GET['district'])) {
    $sql .= " AND district = :district";
    $params[':district'] = $_GET['district'];
}

// Price Range
if (!empty($_GET['price_range'])) {

    $range = explode("-", $_GET['price_range']);

    $min = isset($range[0]) ? (float)$range[0] : 0;
    $max = isset($range[1]) ? (float)$range[1] : null;

    if ($max !== null && $max !== 0) {

        $sql .= " AND price BETWEEN :min_price AND :max_price";

        $params[':min_price'] = $min;
        $params[':max_price'] = $max;

    } else {

        $sql .= " AND price >= :min_price";

        $params[':min_price'] = $min;
    }
}

/* =========================
   TOTAL VEHICLE COUNT
========================= */

$countSql = "
    SELECT COUNT(*) 
    FROM vehicles
    WHERE status = 'active'
    AND approval_status = 'approved'
";

$countParams = [];

/* SAME FILTERS FOR COUNT */

// Make
if (!empty($_GET['make'])) {
    $countSql .= " AND make = :make";
    $countParams[':make'] = $_GET['make'];
}

// Type
if (!empty($_GET['type'])) {
    $countSql .= " AND type = :type";
    $countParams[':type'] = $_GET['type'];
}

// Condition
if (!empty($_GET['condition'])) {
    $countSql .= " AND `condition` = :condition";
    $countParams[':condition'] = $_GET['condition'];
}

// District
if (!empty($_GET['district'])) {
    $countSql .= " AND district = :district";
    $countParams[':district'] = $_GET['district'];
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);

$totalVehicles = $countStmt->fetchColumn();

$totalPages = ceil($totalVehicles / $limit);

/* =========================
   FINAL EXECUTION
========================= */

$sql .= " ORDER BY vehicle_id DESC LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

/* Bind filters */
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

/* Bind pagination */
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   SESSION CHECK
========================= */

$userRole = $_SESSION['role'] ?? null;
$userId   = $_SESSION['user_id'] ?? null;

/* =========================
   DELETE MESSAGE FLAG
========================= */

$accountDeleted = isset($_GET['deleted']);

/* =========================
   DISPLAY VEHICLES
========================= */

$displayVehicles = $results;

/* AI SEARCH RESULTS */
if (!empty($aiResults)) {
    $displayVehicles = $aiResults;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>AutoMarket</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="css/index113.css">
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php if (isset($_GET['deleted'])): ?>
<script>
    alert("Your account has been deleted successfully.");
</script>
<?php endif; ?>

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
          <a href="<?php echo $userRole === 'buyer' ? 'buyer_dashboard.php' : 'seller_dashboard.php'; ?>">Dashboard</a>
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

<!-- HERO -->
<section class="hero">
  <div class="hero-overlay"></div>
  <div class="hero-content">
    <h1>Find Your Dream Vehicle</h1>
    <p>Buy, Sell, and discover top-quality vehicles across Sri Lanka.</p>

    <form class="search-bar" role="search" method="GET" action="">
     <select name="type" aria-label="Type">

          <option value="">🚙 Any Type</option>

          <option value="Car">Car</option>
          <option value="SUV/Jeep">SUV/Jeep</option>
          <option value="Van">Van</option>
          <option value="Crew Cab">Crew Cab</option>
          <option value="Bus">Bus</option>
          <option value="Lorry / Tipper">Lorry / Tipper</option>
          <option value="Three Wheel">Three Wheel</option>
          <option value="Tractor">Tractor</option>
          <option value="Heavy-Duty">Heavy-Duty</option>
          <option value="Motorcycle">Motorcycle</option>
          <option value="Bicycle">Bicycle</option>
          <option value="Other">Other</option>

      </select>

      <select name="make" aria-label="Make">

          <option value="">🚗 Any Make</option>

          <!-- Japanese -->
          <optgroup label="Japanese">
            <option value="Toyota">Toyota</option>
            <option value="Suzuki">Suzuki</option>
            <option value="Honda">Honda</option>
            <option value="Nissan">Nissan</option>
            <option value="Mitsubishi">Mitsubishi</option>
            <option value="Mazda">Mazda</option>
            <option value="Subaru">Subaru</option>
            <option value="Daihatsu">Daihatsu</option>
            <option value="Isuzu">Isuzu</option>
            <option value="Kawasaki">Kawasaki</option>
            <option value="Yamaha">Yamaha</option>
          </optgroup>

          <!-- Indian -->
          <optgroup label="Indian">
            <option value="Tata">Tata</option>
            <option value="Mahindra">Mahindra</option>
            <option value="Bajaj">Bajaj</option>
            <option value="TVS">TVS</option>
            <option value="Hero">Hero</option>
            <option value="Ashok Leyland">Ashok Leyland</option>
          </optgroup>

          <!-- Korean -->
          <optgroup label="Korean">
            <option value="Hyundai">Hyundai</option>
            <option value="Kia">Kia</option>
          </optgroup>

          <!-- German -->
          <optgroup label="German">
            <option value="BMW">BMW</option>
            <option value="Mercedes-Benz">Mercedes-Benz</option>
            <option value="Audi">Audi</option>
            <option value="Volkswagen">Volkswagen</option>
          </optgroup>

          <!-- American -->
          <optgroup label="American">
            <option value="Ford">Ford</option>
            <option value="Chevrolet">Chevrolet</option>
            <option value="Jeep">Jeep</option>
          </optgroup>

          <!-- Chinese -->
          <optgroup label="Chinese">
            <option value="BYD">BYD</option>
            <option value="Chery">Chery</option>
            <option value="DFSK">DFSK</option>
          </optgroup>

          <!-- Sri Lankan -->
          <optgroup label="Sri Lankan">
            <option value="Micro">Micro</option>
          </optgroup>

        </select>

      <select name="condition" aria-label="Condition">
        <option value="">🛠️  Condition</option>
        <option value="New">New</option>
        <option value="Used - Excellent">Used - Excellent</option>
        <option value="Used - Good">Used - Good</option>
        <option value="Used - Fair">Used - Fair</option>
        <option value="Reconditioned">Reconditioned</option>
      </select>

      <select name="price_range" class="price-select" aria-label="Price range">
          <option value="">💰 Any Budget</option>

          <option value="0-500000"> Under Rs. 500,000</option>
          <option value="500000-1000000"> Rs. 500K – 1M</option>
          <option value="1000000-2000000"> Rs. 1M – 2M</option>
          <option value="2000000-5000000"> Rs. 2M – 5M</option>
          <option value="5000000-6000000"> Rs. 5M – 6M</option>
           <option value="6000000-8000000"> Rs. 6M – 8M</option>
           <option value="8000000-10000000"> Rs. 8M – 10M</option>
          <option value="10000000-"> Above Rs. 10M</option>
      </select>

      <select name="district" aria-label="District">
        <option value="">📍 Any District</option>

        <option value="Ampara">Ampara</option>
        <option value="Anuradhapura">Anuradhapura</option>
        <option value="Badulla">Badulla</option>
        <option value="Batticaloa">Batticaloa</option>
        <option value="Colombo">Colombo</option>
        <option value="Galle">Galle</option>
        <option value="Gampaha">Gampaha</option>
        <option value="Hambantota">Hambantota</option>
        <option value="Jaffna">Jaffna</option>
        <option value="Kalutara">Kalutara</option>
        <option value="Kandy">Kandy</option>
        <option value="Kegalle">Kegalle</option>
        <option value="Kilinochchi">Kilinochchi</option>
        <option value="Kurunegala">Kurunegala</option>
        <option value="Mannar">Mannar</option>
        <option value="Matale">Matale</option>
        <option value="Matara">Matara</option>
        <option value="Monaragala">Monaragala</option>
        <option value="Mullaitivu">Mullaitivu</option>
        <option value="Nuwara Eliya">Nuwara Eliya</option>
        <option value="Polonnaruwa">Polonnaruwa</option>
        <option value="Puttalam">Puttalam</option>
        <option value="Ratnapura">Ratnapura</option>
        <option value="Trincomalee">Trincomalee</option>
        <option value="Vavuniya">Vavuniya</option>
    </select>

      <button type="submit" class="btn search-btn">Search</button>
    </form>
  </div>
</section>

<!-- MAIN -->
<div class="main layout">

  <!-- LEFT PANEL -->
  <aside class="left-panel">

    <!-- IMAGE UPLOAD FOR AI SEARCH -->
    <!-- IMAGE UPLOAD FOR AI SEARCH -->
<div class="ai-card ai-centered">

    <h3>AI - Search By Photo</h3>

    <form action="" method="POST" enctype="multipart/form-data">

        <div class="upload-stroke" onclick="document.getElementById('vehicleImage').click()">

            <!-- Preview Image -->
            <img
                id="previewImage"
                src="assets/Ai.png"
                alt="AI search"
                class="preview-img"
            >

            <!-- Hidden File Input -->
            <input
                type="file"
                id="vehicleImage"
                name="vehicle_image"
                accept="image/*"
                required
                hidden
            >

            <!-- File Name -->
            <p id="fileText">Choose Vehicle Image</p>

        </div>

        <button type="submit" name="submit" class="btn-primary upload-btn">
            Upload Photo
        </button>

    </form>

    <p class="ai-desc">
        Upload a vehicle photo, AI finds matching vehicles
    </p>


</div>
    <!-- IMAGE UPLOAD FOR AI SEARCH ENDS -->

    <!-- TOP BRANDS -->
    <div class="brand-box">
      <h4 class="brand-title">Top Brands</h4>
      <div class="brand-logos">
        <a href="https://global.toyota/en/" target="_blank">
            <img src="assets/toyota.png" alt="Toyota">
        </a>

        <a href="https://suzuki.com/" target="_blank">
            <img src="assets/suzuki.png" alt="Suzuki">
        </a>

        <a href="https://www.honda.com/" target="_blank">
           <img src="assets/honda.png" alt="Honda">
        </a>

        <a href="https://www.bajajgroup.company/" target="_blank">
            <img src="assets/bajaj.png" alt="Bajaj">
        </a>
        
        
        
      </div>
    </div>

    <!-- WHY CHOOSE -->
    <div class="why-card">
      <h4>Why Choose MotoMart?</h4>
      <ul>
        <li>✔ Verified Sellers</li>
        <li>✔ Wide Selection of Vehicles</li>
        <li>✔ Easy & Secure Transactions</li>
      </ul>
      <a href="#" class="learn-btn">Learn More</a>
    </div>
    
  </aside>

  <!-- RIGHT PANEL: FEATURED LISTINGS -->
  <section class="listings" id="results">
    <div class="listings-header">
    <h1>Featured Listings</h1>

    <a href="index.php" class="reset-btn">
        <i class="fa fa-refresh"></i> Reset
    </a>
</div>


   <div class="cards">

   

                  <?php 
            // =========================
            // AI SEARCH + NORMAL SEARCH
            // =========================


            /* NORMAL FILTER SEARCH */
            if (!empty($_GET)) {
                $displayVehicles = $results;
            }

            $displayVehicles = $results;
            /* AI SEARCH RESULTS */
            if (!empty($aiResults)) {

                $displayVehicles = $aiResults;

            }
            ?>
      

      <?php if (!empty($displayVehicles)): ?>
          <?php foreach ($displayVehicles as $v): ?>
        <div class="card">

            <?php
            $mainPhoto = $v['main_image'] 
                        ?: $v['image1'] 
                        ?: 'https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?q=80&w=600&auto=format&fit=crop';
            ?>

            <img src="<?php echo htmlspecialchars($mainPhoto); ?>" 
                 alt="<?php echo htmlspecialchars($v['make'].' '.$v['model']); ?>">

            <div class="card-body">
                <h4><?php echo htmlspecialchars($v['year'].' '.$v['make'].' '.$v['model']); ?></h4>
                <span class="price">
                    Rs <?php echo number_format((float) str_replace(',', '', $v['price'])); ?>
                </span>

              <div class="specs">
                <span>
                   <i class="fa-solid fa-gauge-high"></i>
                      <?php echo number_format((float) str_replace(',', '', $v['mileage'])); ?> mi
                </span>
                <span><i class="fa-solid fa-gas-pump"></i> <?php echo htmlspecialchars($v['fuel_type']); ?></span>
                <span><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($v['year']); ?></span>
                <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($v['city']); ?></span>
              </div>

              <div class="card-buttons">
                <a href="list.php?id=<?php echo $v['vehicle_id']; ?>" class="btn-details">Details</a>
                <a href="list.php?id=<?php echo $v['vehicle_id']; ?>" class="btn-primary">Contact</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p>No vehicles listed yet. <a href="addvehicle1.php">Post your first vehicle</a></p>
      <?php endif; ?>
    </div>
  </section>
</div>

<!-- PAGINATION -->
<div class="pagination">

    <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-btn">
            Previous
        </a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="page-btn <?= ($i == $page) ? 'active-page' : '' ?>">
            <?= $i ?>
        </a>

    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-btn">
            Next
        </a>
    <?php endif; ?>

</div>

<!-- CTA Section -->
<section class="cta-banner">
  <div class="cta-content">
    <h2>Ready to sell your Vehicle?</h2>
    <h2>Get an instant offer today.</h2>
  </div>
  <a href="<?php echo isset($_SESSION['user_id']) ? 'addvehicle1.php' : 'login.php'; ?>" class="cta-btn">Sell My Vehicle</a>
</section>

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


<!-- IMAGE PREVIEW AI -->
<script>
const fileInput = document.getElementById("vehicleImage");
const previewImage = document.getElementById("previewImage");
const fileText = document.getElementById("fileText");

fileInput.addEventListener("change", function () {

    const file = this.files[0];

    if (file) {

        // Show filename
        fileText.textContent = file.name;

        // Show image preview
        const reader = new FileReader();

        reader.onload = function (e) {
            previewImage.src = e.target.result;
        };

        reader.readAsDataURL(file);
    }
});
</script>

<!-- IMAGE PREVIEW AI END -->

</body>
</html>