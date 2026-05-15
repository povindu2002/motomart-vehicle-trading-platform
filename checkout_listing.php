<?php
session_start();
require 'includes/db.php';

/* ================= GET VEHICLE ================= */
$vehicle_id = $_GET['vehicle_id'] ?? null;

// fallback (important)
if (!$vehicle_id && isset($_SESSION['vehicle_id'])) {
    $vehicle_id = $_SESSION['vehicle_id'];
}

if (!$vehicle_id) {
    die("Invalid request: missing vehicle ID");
}
?>

<!-- ================= PLAN UI ================= -->
<h2 class="title">Select Listing Plan</h2>

<div class="plans-container">

    <!-- BASIC PLAN -->
    <form method="POST" class="plan-card">
        <h3>Basic Listing</h3>
        <p class="price">Rs 300 <span>/ 7 days</span></p>

        <ul>
            <li>✔ Standard placement</li>
            <li>✔ Up to 5 photos</li>
            <li>✔ Basic details</li>
        </ul>

        <input type="hidden" name="plan" value="basic">
        <input type="hidden" name="price" value="300">

        <button type="submit" class="btn">Choose Plan</button>
    </form>

    <!-- PREMIUM PLAN -->
    <form method="POST" class="plan-card popular">
        <div class="badge">Most Popular</div>

        <h3>Premium Listing</h3>
        <p class="price">Rs 900 <span>/ 30 days</span></p>

        <ul>
            <li>✔ Featured placement</li>
            <li>✔ Up to 10 photos</li>
            <li>✔ Email & SMS alerts</li>
            <li>✔ Analytics</li>
        </ul>

        <input type="hidden" name="plan" value="premium">
        <input type="hidden" name="price" value="900">

        <button type="submit" class="btn primary">Choose Plan</button>
    </form>

</div>

<?php
/* ================= HANDLE PAYMENT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $plan  = $_POST['plan'];
    $price = $_POST['price'];

    $_SESSION['selected_plan']  = $plan;
    $_SESSION['selected_price'] = $price;

    // 🔍 VERIFY VEHICLE EXISTS
    $check = $pdo->prepare("SELECT vehicle_id FROM vehicles WHERE vehicle_id = ?");
    $check->execute([$vehicle_id]);

    if ($check->rowCount() == 0) {
        die("Error: Vehicle not found.");
    }

    // ================= STRIPE =================
    $stripe_secret = trim(parse_ini_file('.env')['STRIPE_SECRET_KEY']);

    $data = [
        "payment_method_types[]" => "card",
        "line_items[0][price_data][currency]" => "lkr",
        "line_items[0][price_data][product_data][name]" => ucfirst($plan) . " Listing",
        "line_items[0][price_data][unit_amount]" => $price * 100,
        "line_items[0][quantity]" => 1,
        "mode" => "payment",
        "success_url" => "http://localhost/moto-mart/success_listing.php?session_id={CHECKOUT_SESSION_ID}",
        "cancel_url"  => "http://localhost/moto-mart/checkout_listing.php?vehicle_id=$vehicle_id",
    ];

    $ch = curl_init("https://api.stripe.com/v1/checkout/sessions");

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $stripe_secret . ":");
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

    $response = curl_exec($ch);
    $result = json_decode($response, true);

    if (!isset($result['url'])) {
        print_r($result);
        exit();
    }

    // ✅ SAVE STRIPE SESSION ID
    $session_id = $result['id'];

    $stmt = $pdo->prepare("
        INSERT INTO payments (
            vehicle_id, seller_id, plan, amount, payment_status, stripe_session_id
        ) VALUES (?, ?, ?, ?, 'pending', ?)
    ");

    $stmt->execute([
        $vehicle_id,
        $_SESSION['user_id'],
        $plan,
        $price,
        $session_id
    ]);

    $_SESSION['payment_id'] = $pdo->lastInsertId();

    // ✅ REDIRECT TO STRIPE
    header("Location: " . $result['url']);
    exit();
}
?>
<html>
    <head>
        <style>
.title {
    text-align: center;
    margin-bottom: 20px;
}

.plans-container {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.plan-card {
    width: 280px;
    background: #fff;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    text-align: center;
    position: relative;
    transition: 0.3s;
}

.plan-card:hover {
    transform: translateY(-5px);
}

.plan-card h3 {
    margin-bottom: 10px;
}

.price {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 15px;
}

.price span {
    font-size: 14px;
    color: gray;
}

.plan-card ul {
    list-style: none;
    padding: 0;
    margin-bottom: 20px;
}

.plan-card ul li {
    margin: 8px 0;
}

.btn {
    width: 100%;
    padding: 10px;
    border: none;
    background: #333;
    color: #fff;
    border-radius: 8px;
    cursor: pointer;
}

.btn.primary {
    background: #007bff;
}

.badge {
    position: absolute;
    top: -10px;
    right: -10px;
    background: orange;
    color: #fff;
    padding: 5px 10px;
    font-size: 12px;
    border-radius: 8px;
}
</style>
</head>
</html>