<?php
// seed/create_seed.php
require __DIR__ . '/../includes/db.php';

// convenience: create a demo admin, buyer, and seller and some vehicles
try {
    $pdo->beginTransaction();

    // create users
    $users = [
        ['name'=>'Demo Admin','email'=>'admin@example.com','password'=>'password','role'=>'admin','phone'=>'0770000001'],
        ['name'=>'Demo Buyer','email'=>'buyer@example.com','password'=>'password','role'=>'buyer','phone'=>'0770000002'],
        ['name'=>'Demo Seller','email'=>'seller@example.com','password'=>'password','role'=>'seller','seller_kind'=>'person','phone'=>'0770000003'],
    ];

    $insertUser = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,seller_kind,phone) VALUES (?,?,?,?,?,?)");
    foreach ($users as $u) {
        $pw = password_hash($u['password'], PASSWORD_DEFAULT);
        $insertUser->execute([
            $u['name'], $u['email'], $pw, $u['role'], $u['seller_kind'] ?? null, $u['phone']
        ]);
    }
    $sellerId = $pdo->lastInsertId();

    // create vehicles (sellerId = id of last inserted user; adjust if needed)
    $insertVehicle = $pdo->prepare("INSERT INTO vehicles (seller_id, title, vehicle_type, `condition`, location, price, description, is_active) VALUES (?,?,?,?,?,?,?,?)");

    $vehicles = [
        ['Suzuki Wagon R FX 2018','Hybrid','Used','Colombo','Rs 5,600,000','Blue, well maintained',0],
        ['Honda CBR-250 2000','Petrol','Used','Kandy','Rs 1,160,000','Good condition, single owner',0],
        ['KIA Cerato 2004','Petrol','Used','Colombo','Rs 2,600,000','Service records available',0]
    ];

    foreach ($vehicles as $v) {
        $insertVehicle->execute([$sellerId, $v[0], $v[1], $v[2], $v[3], $v[4], $v[5], $v[6]]);
        $vid = $pdo->lastInsertId();
        // add a placeholder image record (point to assets/images)
        $pdo->prepare("INSERT INTO vehicle_images (vehicle_id, file_path, position) VALUES (?,?,?)")
            ->execute([$vid, 'assets/images/car1.jpg', 0]);
    }

    $pdo->commit();
    echo "Seed data inserted. Demo accounts:\n";
    echo "Admin: admin@example.com / password\nBuyer: buyer@example.com / password\nSeller: seller@example.com / password\n";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Failed: " . $e->getMessage();
}
