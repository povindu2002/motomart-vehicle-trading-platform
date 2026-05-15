<?php
session_start();

$plan  = $_GET['plan'] ?? '';
$plan_price = $_GET['price'] ?? 0;

// store in session
$_SESSION['selected_plan']  = $plan;
$_SESSION['selected_price'] = $plan_price;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Listing Payment</title>

<style>
body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

/* Card */
.payment-card {
    background: #fff;
    padding: 40px;
    border-radius: 16px;
    width: 400px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    text-align: center;
}

/* Title */
.payment-card h2 {
    margin-bottom: 20px;
    color: #333;
}

/* Info */
.payment-info {
    background: #f5f7fa;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.payment-info p {
    margin: 8px 0;
    font-size: 15px;
    color: #555;
}

.payment-info strong {
    color: #000;
}

/* Button */
.pay-btn {
    width: 100%;
    padding: 12px;
    background: #6772e5;
    color: #fff;
    border: none;
    border-radius: 25px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.pay-btn:hover {
    background: #5469d4;
}

/* Small note */
.note {
    margin-top: 15px;
    font-size: 12px;
    color: #777;
}
</style>

</head>

<body>

<div class="payment-card">

    <h2>Proceed to Payment</h2>

    <div class="payment-info">
        <p>Selected Plan: <strong><?php echo ucfirst($plan); ?></strong></p>
        <p>Amount: <strong>Rs <?php echo number_format($plan_price); ?></strong></p>
    </div>

    <form method="GET" action="checkout_listing.php">
        <button type="submit" class="pay-btn">
            Pay with Stripe
        </button>
    </form>

    <p class="note">Secure payment powered by Stripe</p>

</div>

</body>
</html>