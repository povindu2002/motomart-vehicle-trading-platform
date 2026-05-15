<?php
session_start();
require 'includes/db.php';
require __DIR__ . '/stripe-php/init.php';

//STRIP
$stripe_secret = trim(parse_ini_file('.env')['STRIPE_SECRET_KEY']);

$res_id = $_GET['res_id'];

// GET reservation
$stmt = $pdo->prepare("SELECT * FROM reservation WHERE id=?");
$stmt->execute([$res_id]);
$res = $stmt->fetch();

if (!$res) die("Invalid reservation");

// GET vehicle
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE vehicle_id=?");
$stmt->execute([$res['vehicle_id']]);
$vehicle = $stmt->fetch();

$amount = $res['amount'];

$session = \Stripe\Checkout\Session::create([
    'payment_method_types' => ['card'],
    'line_items' => [[
        'price_data' => [
            'currency' => 'lkr',
            'product_data' => [
                'name' => $vehicle['make'].' '.$vehicle['model'],
            ],
            'unit_amount' => $amount * 100,
        ],
        'quantity' => 1,
    ]],
    'mode' => 'payment',

    // IMPORTANT: pass reservation ID
    'success_url' => "http://localhost/moto-mart/success.php?res_id={$res_id}&session_id={CHECKOUT_SESSION_ID}",
    'cancel_url' => "http://localhost/moto-mart/cancel.php",
]);

header("Location: " . $session->url);
exit;