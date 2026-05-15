<?php
session_start();

/* ================= LOGIN CHECK ================= */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

/* ================= STEP PROTECTION ================= */
if (!isset($_SESSION['vin']) || !isset($_SESSION['mileage'])) {
    header("Location: addvehicle2.php");
    exit();
}

/* ================= UNIQUE CODE FUNCTION ================= */
function generateCode($length = 3, $numbers = 4)
{
    $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $digits  = '0123456789';

    $code = '';

    // Add letters
    for ($i = 0; $i < $length; $i++) {
        $code .= $letters[rand(0, strlen($letters) - 1)];
    }

    // Add numbers
    for ($i = 0; $i < $numbers; $i++) {
        $code .= $digits[rand(0, strlen($digits) - 1)];
    }

    return $code;
}

/* ================= HANDLE PHOTO UPLOAD ================= */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_photos'])) {

    $uploadDir = "uploads/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];

    /* ================= MAIN IMAGE ================= */

    if (empty($_FILES['main_photo']['name'])) {
        die("Please upload a main image.");
    }

    $mainType = $_FILES['main_photo']['type'];

    if (!in_array($mainType, $allowedTypes)) {
        die("Main image must be JPG, PNG or WEBP.");
    }

    $mainExtension = pathinfo(
        $_FILES['main_photo']['name'],
        PATHINFO_EXTENSION
    );

    $mainImageName = generateCode() . "." . $mainExtension;

    $mainImagePath = $uploadDir . $mainImageName;

    if (move_uploaded_file($_FILES['main_photo']['tmp_name'], $mainImagePath)) {

        $_SESSION['main_image'] = $mainImagePath;
    }

    /* ================= OTHER IMAGES ================= */

    $photoPaths = [];

    if (!empty($_FILES['photos']['name'][0])) {

        foreach ($_FILES['photos']['tmp_name'] as $key => $tmpName) {

            if (count($photoPaths) >= 4) {
                break;
            }

            if ($_FILES['photos']['error'][$key] === 0) {

                $fileType = $_FILES['photos']['type'][$key];

                if (!in_array($fileType, $allowedTypes)) {
                    continue;
                }

                $extension = pathinfo(
                    $_FILES['photos']['name'][$key],
                    PATHINFO_EXTENSION
                );

                $uniqueName = generateCode() . "." . $extension;

                $targetPath = $uploadDir . $uniqueName;

                if (move_uploaded_file($tmpName, $targetPath)) {

                    $photoPaths[] = $targetPath;
                }
            }
        }
    }

    $_SESSION['photos'] = $photoPaths;

    header("Location: addvehicle4.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoMart - List Your Vehicle</title>

    <link rel="stylesheet" href="css/addv331.css">

    <script src="https://unpkg.com/lucide@latest"></script>
     <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

<!-- Header -->
<nav class="navbar">

    <div class="nav-container">

        <div class="brand">
            <img src="assets/logo23.png"
                 alt="MotoMart logo"
                 class="logo">
        </div>

        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="#">About</a></li>
            <li><a href="seller_dashboard.php" class="active">Dashboard</a></li>
        </ul>

        <div class="nav-buttons">
            <a href="logout.php" class="sign-out">Sign Out</a>
        </div>

    </div>

</nav>

<main class="container">

    <section class="page-header">

        <h1>List Your Vehicle</h1>

        <p>
            Fill out the below to create your listing.
            It only takes a few minutes!
        </p>

    </section>
    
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
                <div class="step-icon current"><i class="fa-solid fa-camera"></i></div>
                <span>Photos</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <div class="step-icon"><i class="fa-solid fa-dollar-sign"></i></div>
                <span>Pricing</span>
            </div>
        </div>

    <div class="upload-card">

        <!-- ===== FORM START ===== -->
        <form method="POST" enctype="multipart/form-data">

            <!-- ================= MAIN IMAGE ================= -->

            <header class="card-header">

                <h2>Upload Main Image</h2>

                <p>
                    Please upload a high-quality main image
                    of your vehicle.
                </p>

            </header>

            <div class="dropzone"
                 onclick="document.getElementById('main_photo').click();">

                <div class="dropzone-content">

                    <i data-lucide="image-plus"
                       class="upload-icon"></i>

                    <p>Click to upload Main Image</p>

                </div>

                <input type="file"
                       id="main_photo"
                       name="main_photo"
                       accept="image/*"
                       hidden
                       onchange="previewMainImage(event)">
            </div>

            <!-- MAIN IMAGE PREVIEW -->
            <div id="main-preview"
                 style="margin-top:15px; margin-bottom:30px;">

                <?php
                if (!empty($_SESSION['main_image'])) {

                    echo "<img src='" . $_SESSION['main_image'] . "'
                               style='width:220px;
                                      height:150px;
                                      object-fit:cover;
                                      border-radius:10px;'>";
                }
                ?>

            </div>

            <!-- ================= OTHER IMAGES ================= -->

            <header class="card-header">

                <h2>Upload Other Images</h2>

                <p>
                    Upload up to 4 additional images
                    of your vehicle.
                </p>

            </header>

            <div class="dropzone"
                 onclick="document.getElementById('other_photos').click();">

                <div class="dropzone-content">

                    <i data-lucide="upload-cloud"
                       class="upload-icon"></i>

                    <p>Click to upload Other Photos</p>

                </div>

                <input type="file"
                       id="other_photos"
                       name="photos[]"
                       accept="image/*"
                       multiple
                       hidden
                       onchange="previewImages(event)">
            </div>

            <!-- OTHER IMAGES PREVIEW -->
            <div id="preview-container"
                 style="margin-top:15px;
                        display:flex;
                        gap:10px;
                        flex-wrap:wrap;">

                <?php
                if (!empty($_SESSION['photos'])) {

                    foreach ($_SESSION['photos'] as $img) {

                        echo "<img src='$img'
                                   style='width:120px;
                                          height:90px;
                                          object-fit:cover;
                                          border-radius:8px;'>";
                    }
                }
                ?>

            </div>

            <!-- FOOTER -->
            <footer class="card-footer">

                <a href="addvehicle2.php"
                   class="prev-link">
                    Previous Page
                </a>

                <button type="submit"
                        name="upload_photos"
                        class="next-btn">

                    Next Step

                </button>

            </footer>

        </form>
        <!-- ===== FORM END ===== -->

    </div>

</main>

<script>

lucide.createIcons();

/* ================= MAIN IMAGE PREVIEW ================= */

function previewMainImage(event)
{
    const container = document.getElementById('main-preview');

    container.innerHTML = "";

    const file = event.target.files[0];

    if (!file) return;

    const reader = new FileReader();

    reader.onload = function(e)
    {
        const img = document.createElement("img");

        img.src = e.target.result;

        img.style.width = "220px";
        img.style.height = "150px";
        img.style.objectFit = "cover";
        img.style.borderRadius = "10px";

        container.appendChild(img);
    }

    reader.readAsDataURL(file);
}

/* ================= OTHER IMAGES PREVIEW ================= */

function previewImages(event)
{
    const previewContainer =
        document.getElementById('preview-container');

    previewContainer.innerHTML = "";

    const files = event.target.files;

    if (files.length > 4) {

        alert("Maximum 4 additional photos allowed.");

        event.target.value = "";

        return;
    }

    for (let i = 0; i < files.length; i++) {

        const reader = new FileReader();

        reader.onload = function(e)
        {
            const img = document.createElement("img");

            img.src = e.target.result;

            img.style.width = "120px";
            img.style.height = "90px";
            img.style.objectFit = "cover";
            img.style.borderRadius = "8px";

            previewContainer.appendChild(img);
        }

        reader.readAsDataURL(files[i]);
    }
}

</script>

</body>
</html>