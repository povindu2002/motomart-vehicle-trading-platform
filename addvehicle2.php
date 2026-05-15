<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $_SESSION['mileage'] = $_POST['mileage'];
    $_SESSION['condition'] = $_POST['condition'];
    $_SESSION['fuel'] = $_POST['fuel'];
    $_SESSION['gear'] = $_POST['gear'];
    $_SESSION['description'] = $_POST['description'];

    // ===============================
    // FEATURES (NEW FIX)
    // ===============================
    $_SESSION['features'] = $_POST['features'] ?? [];

    header("Location: addvehicle3.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - Vehicle Details</title>
    <link rel="stylesheet" href="css/addv2.css">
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
      <li><a href="#">About</a></li>
      <a href="seller_dashboard.php" class="active">Dashboard</a>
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

        <!-- Section Heading -->
        <div class="heading-section">
            <h1>List Your Vehicle</h1>
            <p>Fill out the below to create your listing. It only takes a few minutes!</p>
        </div>

        <!-- Progress Stepper -->
        <div class="stepper">
            <div class="step">
                <div class="step-icon completed"><i class="fa-solid fa-check"></i></div>
                <span>Basic Info</span>
            </div>
            <div class="step-line line-green"></div>
            <div class="step active">
                <div class="step-icon current"><i class="fa-solid fa-gear"></i></div>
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

        <!-- Main Form Card -->
        <div class="form-card">
            <h3>Vehicle Details</h3>
            <p class="form-subtitle">Provide more details about your vehicle's condition and specifications.</p>

            <form method="POST" action="addvehicle2.php" class="details-form">
                <!-- Row 1 -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Mileage</label>
                        <input type="text" name="mileage" value="<?php echo $_SESSION['mileage'] ?? ''; ?>">
                    </div>
                  <div class="form-group">
                    <label>Condition</label>
                       <select name="condition" required>
                          <option value="">Select Condition</option>

                          <option value="New"
                              <?php if(($_SESSION['condition'] ?? '') == 'New') echo 'selected'; ?>>
                                   New
                          </option>

                          <option value="Used - Excellent"
                              <?php if(($_SESSION['condition'] ?? '') == 'Used - Excellent') echo 'selected'; ?>>
                                   Used Excellent
                          </option>

                          <option value="Used - Good"
                              <?php if(($_SESSION['condition'] ?? '') == 'Used - Good') echo 'selected'; ?>>
                                   Used Good
                          </option>

                          <option value="Used - Fair"
                              <?php if(($_SESSION['condition'] ?? '') == 'Used - Fair') echo 'selected'; ?>>
                                   Used Fair
                          </option>

                        <option value="Reconditioned"
                            <?php if(($_SESSION['condition'] ?? '') == 'Reconditioned') echo 'selected'; ?>>
                            Reconditioned
                        </option>

                    </select>
                </div>
                </div>

                <!-- Row 2 -->
                <div class="form-row">
              <div class="form-group">
                    <label>Fuel Type</label>
                    <select name="fuel" required>
                        <option value="">-- Select Fuel Type --</option>

                        <option value="Petrol"
                            <?php if(($_SESSION['fuel'] ?? '') == 'Petrol') echo 'selected'; ?>>
                            Petrol
                        </option>

                        <option value="Diesel"
                            <?php if(($_SESSION['fuel'] ?? '') == 'Diesel') echo 'selected'; ?>>
                            Diesel
                        </option>

                        <option value="Hybrid"
                            <?php if(($_SESSION['fuel'] ?? '') == 'Hybrid') echo 'selected'; ?>>
                            Hybrid
                        </option>

                        <option value="Plug-in Hybrid"
                            <?php if(($_SESSION['fuel'] ?? '') == 'Plug-in Hybrid') echo 'selected'; ?>>
                            Plug-in Hybrid
                        </option>

                        <option value="Electric"
                            <?php if(($_SESSION['fuel'] ?? '') == 'Electric') echo 'selected'; ?>>
                            Electric
                        </option>

                        <option value="CNG"
                            <?php if(($_SESSION['fuel'] ?? '') == 'CNG') echo 'selected'; ?>>
                            CNG
                        </option>

                        <option value="LPG"
                            <?php if(($_SESSION['fuel'] ?? '') == 'LPG') echo 'selected'; ?>>
                            LPG
                        </option>

                    </select>
                </div>
                    <div class="form-group">
                        <label>Gear Type</label>
                        <select name="gear" required>

                            <option value="">-- Select Gear Type --</option>

                            <option value="Any"
                                <?php if(($_SESSION['gear'] ?? '') == 'Any') echo 'selected'; ?>>
                                Any Gear
                            </option>

                            <option value="Automatic"
                                <?php if(($_SESSION['gear'] ?? '') == 'Automatic') echo 'selected'; ?>>
                                Automatic
                            </option>

                            <option value="Manual"
                                <?php if(($_SESSION['gear'] ?? '') == 'Manual') echo 'selected'; ?>>
                                Manual
                            </option>

                            <option value="CVT"
                                <?php if(($_SESSION['gear'] ?? '') == 'CVT') echo 'selected'; ?>>
                                CVT
                            </option>

                            <option value="Semi-Automatic"
                                <?php if(($_SESSION['gear'] ?? '') == 'Semi-Automatic') echo 'selected'; ?>>
                                Semi-Automatic
                            </option>

                            <option value="Dual-Clutch"
                                <?php if(($_SESSION['gear'] ?? '') == 'Dual-Clutch') echo 'selected'; ?>>
                                Dual-Clutch
                            </option>

                        </select>
                    </div>
                </div>

                <!-- Description -->
                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description"><?php echo $_SESSION['description'] ?? ''; ?></textarea>
                </div>

                <!-- Features Section -->
                <div class="features-section">
                    <label>Features & Options</label>
                    <div class="checkbox-grid">
                              <?php $selectedFeatures = $_SESSION['features'] ?? []; ?>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Airbags"
                                            <?php if(in_array("Airbags", $selectedFeatures)) echo "checked"; ?>>
                                            Airbags
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Reverse Camera"
                                            <?php if(in_array("Reverse Camera", $selectedFeatures)) echo "checked"; ?>>
                                            Reverse Camera
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Air Conditioning"
                                            <?php if(in_array("Air Conditioning", $selectedFeatures)) echo "checked"; ?>>
                                            Air Conditioning
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Power Windows"
                                            <?php if(in_array("Power Windows", $selectedFeatures)) echo "checked"; ?>>
                                            Power Windows
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Touchscreen Display"
                                            <?php if(in_array("Touchscreen Display", $selectedFeatures)) echo "checked"; ?>>
                                            Touchscreen Display
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Alloy Wheels"
                                            <?php if(in_array("Alloy Wheels", $selectedFeatures)) echo "checked"; ?>>
                                            Alloy Wheels
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Service Record Available"
                                            <?php if(in_array("Service Record Available", $selectedFeatures)) echo "checked"; ?>>
                                            Service Record Available
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Disc Brakes Front"
                                            <?php if(in_array("Disc Brakes Front", $selectedFeatures)) echo "checked"; ?>>
                                            Disc Brakes (Front)
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Disc Brakes Rear"
                                            <?php if(in_array("Disc Brakes Rear", $selectedFeatures)) echo "checked"; ?>>
                                            Disc Brakes (Rear)
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="ABS"
                                            <?php if(in_array("ABS", $selectedFeatures)) echo "checked"; ?>>
                                            ABS (Anti-lock Braking System)
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="CBS"
                                            <?php if(in_array("CBS", $selectedFeatures)) echo "checked"; ?>>
                                            CBS (Combined Braking System)
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Electric Start"
                                            <?php if(in_array("Electric Start", $selectedFeatures)) echo "checked"; ?>>
                                            Electric Start
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Kick Start"
                                            <?php if(in_array("Kick Start", $selectedFeatures)) echo "checked"; ?>>
                                            Kick Start
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="LED Headlight"
                                            <?php if(in_array("LED Headlight", $selectedFeatures)) echo "checked"; ?>>
                                            LED Headlight
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Digital Speedometer"
                                            <?php if(in_array("Digital Speedometer", $selectedFeatures)) echo "checked"; ?>>
                                            Digital Speedometer
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Bluetooth Connectivity"
                                            <?php if(in_array("Bluetooth Connectivity", $selectedFeatures)) echo "checked"; ?>>
                                            Bluetooth Connectivity
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Navigation GPS"
                                            <?php if(in_array("Navigation GPS", $selectedFeatures)) echo "checked"; ?>>
                                            Navigation (GPS)
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="USB Charging Port"
                                            <?php if(in_array("USB Charging Port", $selectedFeatures)) echo "checked"; ?>>
                                            USB Charging Port
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Tubeless Tyres"
                                            <?php if(in_array("Tubeless Tyres", $selectedFeatures)) echo "checked"; ?>>
                                            Tubeless Tyres
                                        </label>

                                        <label class="cb-container">
                                            <input type="checkbox" name="features[]" value="Single Owner"
                                            <?php if(in_array("Single Owner", $selectedFeatures)) echo "checked"; ?>>
                                            Single Owner
                                        </label>  
                        
                    </div>
                </div>

                <div class="form-footer">
                    <a href="addvehicle1.php" class="prev-link">Previous Page</a>
                    <button type="submit" class="btn-next">Next Step</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>