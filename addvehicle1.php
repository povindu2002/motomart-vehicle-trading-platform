<?php
session_start();
require 'includes/db.php';

// ================= NEW LISTING (CLEAR OLD SESSION) =================
if (isset($_GET['new'])) {

    unset($_SESSION['edit_vehicle_id']);

    unset($_SESSION['vin']);
    unset($_SESSION['type']);
    unset($_SESSION['make']);
    unset($_SESSION['model']);
    unset($_SESSION['year']);
    unset($_SESSION['mileage']);
    unset($_SESSION['condition']);
    unset($_SESSION['fuel']);
    unset($_SESSION['gear']);
    unset($_SESSION['description']);

    unset($_SESSION['photos']);
    unset($_SESSION['main_image']);

    unset($_SESSION['price']);
    unset($_SESSION['email']);
    unset($_SESSION['contact']);
    unset($_SESSION['district']);
    unset($_SESSION['city']);
    unset($_SESSION['features']);
}

  /* ================= LOAD VEHICLE FOR EDIT ================= */
if (isset($_GET['vehicle_id'])) {

    $vehicle_id = $_GET['vehicle_id'];
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'] ?? '';

    $seller_type = ($role === 'company') ? 'company' : 'private';

    $stmt = $pdo->prepare("
        SELECT * FROM vehicles 
        WHERE vehicle_id = ? 
        AND seller_id = ? 
        AND seller_type = ?
    ");

    $stmt->execute([$vehicle_id, $user_id, $seller_type]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($vehicle) {

        $_SESSION['edit_vehicle_id'] = $vehicle['vehicle_id'];

        $_SESSION['vin']   = $vehicle['vin'] ?? '';
        $_SESSION['type']  = $vehicle['type'] ?? '';
        $_SESSION['make']  = $vehicle['make'] ?? '';
        $_SESSION['model'] = $vehicle['model'] ?? '';
        $_SESSION['year']  = $vehicle['year'] ?? '';

        $_SESSION['mileage']     = $vehicle['mileage'] ?? '';
        $_SESSION['condition']   = $vehicle['condition'] ?? '';
        $_SESSION['fuel']        = $vehicle['fuel_type'] ?? '';
        $_SESSION['gear']        = $vehicle['gear'] ?? '';
        $_SESSION['description'] = $vehicle['description'] ?? '';

        $_SESSION['main_image'] = $vehicle['main_image'] ?? '';

        $_SESSION['photos'] = array_filter([
            $vehicle['image1'],
            $vehicle['image2'],
            $vehicle['image3'],
            $vehicle['image4'],
            
        ]);

        $_SESSION['price']    = $vehicle['price'];
        $_SESSION['district'] = $vehicle['district'];
        $_SESSION['city']     = $vehicle['city'];

        $_SESSION['features'] = json_decode($vehicle['features'], true) ?? [];
    }
}

/* ================= SAVE STEP 1 ================= */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $_SESSION['vin']   = $_POST['vin'];
    $_SESSION['type']  = $_POST['type'];
    $_SESSION['make']  = $_POST['make'];
    $_SESSION['model'] = $_POST['model'];
    $_SESSION['year']  = $_POST['year'];

    header("Location: addvehicle2.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Add Vehicle</title>
    <link rel="stylesheet" href="css/addv1.css">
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
        <!-- Breadcrumbs -->
        <div class="breadcrumbs">
            Dashboard > <span>Add Vehicle</span>
        </div>

        <!-- Headline -->
        <div class="headline-section">
            <h1>List Your Vehicle</h1>
            <p>Fill out the below to create your listing. It only takes a few minutes!</p>
        </div>

        <!-- Multi-Step Progress Bar -->
        <div class="stepper">
            <div class="step active">
                <div class="step-icon"><i class="fa-solid fa-car"></i></div>
                <span>Basic Info</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <div class="step-icon"><i class="fa-solid fa-gear"></i></div>
                <span>Details</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <div class="step-icon"><i class="fa-solid fa-camera"></i></div>
                <span>Photos</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <div class="step-icon"><i class="fa-solid fa-dollar-sign"></i></div>
                <span>Pricing</span>
            </div>
        </div>

        <!-- Form Card -->
        <div class="form-card">
            <h3>Basic Vehicle Information</h3>
            <p class="form-subtitle">Let's start with the basics about your vehicle</p>

            <form method="POST" action="addvehicle1.php" class="add-vehicle-form">
                <div class="full-row">
                    <label>VIN (Vehicle Identification Number)</label>
                    <input type="text" name="vin"
                            value="<?php echo $_SESSION['vin'] ?? ''; ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                    <label>Any Type</label>
                    <select name="type" required>

                        <option value="Car" <?php if(($_SESSION['type'] ?? '') == 'Car') echo 'selected'; ?>>Car</option>

                        <option value="SUV/Jeep" <?php if(($_SESSION['type'] ?? '') == 'SUV/Jeep') echo 'selected'; ?>>SUV/Jeep</option>

                        <option value="Van" <?php if(($_SESSION['type'] ?? '') == 'Van') echo 'selected'; ?>>Van</option>

                        <option value="Crew Cab" <?php if(($_SESSION['type'] ?? '') == 'Crew Cab') echo 'selected'; ?>>Crew Cab</option>

                        <option value="Bus" <?php if(($_SESSION['type'] ?? '') == 'Bus') echo 'selected'; ?>>Bus</option>

                        <option value="Lorry / Tipper" <?php if(($_SESSION['type'] ?? '') == 'Lorry / Tipper') echo 'selected'; ?>>Lorry / Tipper</option>

                        <option value="Three Wheel" <?php if(($_SESSION['type'] ?? '') == 'Three Wheel') echo 'selected'; ?>>Three Wheel</option>

                        <option value="Tractor" <?php if(($_SESSION['type'] ?? '') == 'Tractor') echo 'selected'; ?>>Tractor</option>

                        <option value="Heavy-Duty" <?php if(($_SESSION['type'] ?? '') == 'Heavy-Duty') echo 'selected'; ?>>Heavy-Duty</option>

                        <option value="Motorcycle" <?php if(($_SESSION['type'] ?? '') == 'Motorcycle') echo 'selected'; ?>>Motorcycle</option>

                        <option value="Bicycle" <?php if(($_SESSION['type'] ?? '') == 'Bicycle') echo 'selected'; ?>>Bicycle</option>

                        <option value="Other" <?php if(($_SESSION['type'] ?? '') == 'Other') echo 'selected'; ?>>Other</option>

                    </select>
                </div>
                    <div class="form-group">
                    <label>Any Make</label>
                    <select name="make" required>
                        <option value="">-- Select Make --</option>

                        <?php
                        $makes = [
                            // Japanese
                            "Toyota","Suzuki","Honda","Nissan","Mitsubishi","Mazda","Subaru","Daihatsu","Isuzu","Kawasaki","Yamaha",

                            // Indian
                            "Tata","Mahindra","Bajaj","TVS","Hero","Ashok Leyland",

                            // Korean
                            "Hyundai","Kia",

                            // German
                            "BMW","Mercedes-Benz","Audi","Volkswagen",

                            // American
                            "Ford","Chevrolet","Jeep",

                            // Chinese
                            "BYD","Chery","DFSK",

                            // Sri Lankan
                            "Micro"
                        ];

                        $selectedMake = $_SESSION['make'] ?? '';

                        foreach ($makes as $make) {
                            $selected = ($selectedMake == $make) ? 'selected' : '';
                            echo "<option value=\"$make\" $selected>$make</option>";
                        }
                        ?>
                    </select>
                </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Model</label>
                        <input type="text" name="model"
                           value="<?php echo $_SESSION['model'] ?? ''; ?>" required>
                    </div>
               <div class="form-group">
    <label>Year</label>
    <select name="year" required>
        <option value="">Select Year</option>

        <?php
        for ($y = 2026; $y >= 1980; $y--) {
            $selected = (($_SESSION['year'] ?? '') == $y) ? 'selected' : '';
            echo "<option value='$y' $selected>$y</option>";
        }
        ?>

    </select>
</div>
                </div>

                <div class="form-footer">
                  
                    <button type="submit" class="btn-next">Next Step</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>