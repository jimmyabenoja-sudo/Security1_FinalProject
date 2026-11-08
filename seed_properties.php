<?php
/**
 * Seeds demo property listings (once).
 * Can be included from setup.php / reset_db.php where $conn already exists.
 */

if (!isset($conn)) {
    $host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $dbname = 'realstate_db';
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $standalone = true;
} else {
    $standalone = false;
}

$count = (int) $conn->query('SELECT COUNT(*) FROM properties')->fetchColumn();

if ($count === 0) {
    $rows = [
        [
            'seller_id' => 'S-0001', 'seller_name' => 'Anna Reyes',
            'title' => 'The Azure Horizon Ocean Villa',
            'description' => 'A private oceanfront villa with floor-to-ceiling glass, an infinity pool, and direct beach access. Perfect for buyers who want resort-style living all year round.',
            'property_type' => 'villa', 'listing_type' => 'sale', 'price' => 8450000,
            'city' => 'Cebu City', 'address' => 'Mactan Island, Cebu City',
            'beds' => 5, 'baths' => 6, 'area_sqft' => 7200,
            'status' => 'available', 'image' => 'luxury_villa.jpg'
        ],
        [
            'seller_id' => 'S-0002', 'seller_name' => 'Ben Cruz',
            'title' => 'The Skyline Grand Glass Penthouse',
            'description' => 'Top-floor penthouse with 360-degree skyline views, a private elevator lobby, and premium finishes throughout.',
            'property_type' => 'condo', 'listing_type' => 'sale', 'price' => 5200000,
            'city' => 'Makati', 'address' => 'Ayala Avenue, Makati',
            'beds' => 4, 'baths' => 4.5, 'area_sqft' => 5400,
            'status' => 'available', 'image' => 'penthouse.jpg'
        ],
        [
            'seller_id' => 'S-0001', 'seller_name' => 'Anna Reyes',
            'title' => 'The Bel-Air Contemporary Compound',
            'description' => 'A gated contemporary compound with landscaped gardens, a swimming pool, and separate staff quarters.',
            'property_type' => 'house', 'listing_type' => 'sale', 'price' => 12900000,
            'city' => 'Quezon City', 'address' => 'White Plains, Quezon City',
            'beds' => 7, 'baths' => 9, 'area_sqft' => 11800,
            'status' => 'available', 'image' => 'mansion.jpg'
        ],
        [
            'seller_id' => 'S-0001', 'seller_name' => 'Anna Reyes',
            'title' => 'Seaside Villa Monthly Lease',
            'description' => 'Fully furnished seaside villa available for long-term lease, with a private garden and covered parking.',
            'property_type' => 'villa', 'listing_type' => 'rent', 'price' => 65000,
            'city' => 'Cebu City', 'address' => 'Punta Engaño, Cebu City',
            'beds' => 4, 'baths' => 5, 'area_sqft' => 4800,
            'status' => 'available', 'image' => 'luxury_villa.jpg'
        ],
        [
            'seller_id' => 'S-0002', 'seller_name' => 'Ben Cruz',
            'title' => 'Skyline Penthouse Rental',
            'description' => 'Fully furnished penthouse unit with access to a gym, pool, and 24-hour security.',
            'property_type' => 'condo', 'listing_type' => 'rent', 'price' => 42000,
            'city' => 'Makati', 'address' => 'Rockwell, Makati',
            'beds' => 3, 'baths' => 3, 'area_sqft' => 2600,
            'status' => 'available', 'image' => 'penthouse.jpg'
        ],
        [
            'seller_id' => 'S-0001', 'seller_name' => 'Anna Reyes',
            'title' => 'Garden Mansion Suite',
            'description' => 'Semi-furnished garden suite in a quiet gated neighborhood, ideal for small families.',
            'property_type' => 'house', 'listing_type' => 'rent', 'price' => 28000,
            'city' => 'Quezon City', 'address' => 'New Manila, Quezon City',
            'beds' => 2, 'baths' => 2, 'area_sqft' => 1400,
            'status' => 'available', 'image' => 'mansion.jpg'
        ],
        [
            'seller_id' => 'S-0002', 'seller_name' => 'Ben Cruz',
            'title' => 'Butuan Budget Studio Apartment',
            'description' => 'Affordable studio apartment near the city center, ideal for students and young professionals.',
            'property_type' => 'apartment', 'listing_type' => 'rent', 'price' => 3500,
            'city' => 'Butuan City', 'address' => 'Montilla Boulevard, Butuan City',
            'beds' => 1, 'baths' => 1, 'area_sqft' => 280,
            'status' => 'available', 'image' => 'penthouse.jpg'
        ],
        [
            'seller_id' => 'S-0002', 'seller_name' => 'Ben Cruz',
            'title' => 'Davao City Condo Unit',
            'description' => 'Cozy one-bedroom condo near malls and the business district, with building amenities included.',
            'property_type' => 'condo', 'listing_type' => 'rent', 'price' => 9500,
            'city' => 'Davao City', 'address' => 'Lanang, Davao City',
            'beds' => 1, 'baths' => 1, 'area_sqft' => 650,
            'status' => 'available', 'image' => 'penthouse.jpg'
        ],
        [
            'seller_id' => 'S-0001', 'seller_name' => 'Anna Reyes',
            'title' => 'Butuan Family House',
            'description' => 'Family home with a carport and backyard, walking distance to schools and the public market.',
            'property_type' => 'house', 'listing_type' => 'sale', 'price' => 3500000,
            'city' => 'Butuan City', 'address' => 'Libertad, Butuan City',
            'beds' => 3, 'baths' => 2, 'area_sqft' => 1800,
            'status' => 'available', 'image' => 'mansion.jpg'
        ]
    ];

    $stmt = $conn->prepare("INSERT INTO properties
        (seller_id, seller_name, title, description, property_type, listing_type, price,
         city, address, beds, baths, area_sqft, status, image)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($rows as $r) {
        $stmt->execute([
            $r['seller_id'], $r['seller_name'], $r['title'], $r['description'],
            $r['property_type'], $r['listing_type'], $r['price'], $r['city'], $r['address'],
            $r['beds'], $r['baths'], $r['area_sqft'], $r['status'], $r['image']
        ]);

        $image_stmt = $conn->prepare('INSERT INTO property_images (property_id, image, sort_order) VALUES (?, ?, 0)');
        $image_stmt->execute([(int) $conn->lastInsertId(), $r['image']]);
    }

    if ($standalone) {
        echo '<p>Seeded ' . count($rows) . ' demo properties.</p>';
    }
} elseif ($standalone) {
    echo '<p>Properties already exist (' . $count . '). Nothing to seed.</p>';
}

// Ensure every listing has at least one gallery row.
$conn->exec("INSERT INTO property_images (property_id, image, sort_order)
    SELECT p.id, p.image, 0 FROM properties p
    WHERE p.image IS NOT NULL AND p.image <> ''
    AND NOT EXISTS (SELECT 1 FROM property_images pi WHERE pi.property_id = p.id)");
