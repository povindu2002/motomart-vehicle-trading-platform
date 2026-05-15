<?php

$conn = new mysqli("localhost", "root", "", "your_db");

/* =========================
   STEP 1: Upload Image
========================= */

$image = curl_file_create($_FILES['image']['tmp_name']);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost:5000/embed");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, ["image" => $image]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

$query_embedding = json_decode($response, true)['embedding'];

/* =========================
   STEP 2: Get DB Embeddings
========================= */

$result = $conn->query("SELECT vehicle_id, embedding FROM vehicle_images");

$db_embeddings = [];

while ($row = $result->fetch_assoc()) {
    $db_embeddings[] = [
        "vehicle_id" => $row['vehicle_id'],
        "embedding" => json_decode($row['embedding'])
    ];
}

/* =========================
   STEP 3: Send to Python for comparison
========================= */

$data = [
    "query_embedding" => $query_embedding,
    "db_embeddings" => $db_embeddings
];

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "http://localhost:5000/compare");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);
curl_close($ch);

$matches = json_decode($result, true);

/* =========================
   STEP 4: Show Results
========================= */

echo "<h2>Top Matching Vehicles</h2>";

foreach ($matches as $match) {

    $vehicle_id = $match['vehicle_id'];
    $score = round($match['score'], 3);

    $vehicle = $conn->query("SELECT * FROM vehicles WHERE id=$vehicle_id")->fetch_assoc();

    echo "<div style='border:1px solid #ccc; padding:10px; margin:10px'>";
    echo "<h3>{$vehicle['title']}</h3>";
    echo "<p>Similarity: $score</p>";
    echo "<img src='{$vehicle['image']}' width='150'>";
    echo "</div>";
}

?>