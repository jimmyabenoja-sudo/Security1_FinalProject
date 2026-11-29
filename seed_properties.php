<?php
/**
 * Seeds the property listings posted by the sellers (once).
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
            'seller_id' => '2122-9134', 'seller_name' => 'Jimmy Abenoja',
            'title' => 'Lot for lease',
            'description' => "Along national hiway \nGood for commercial business \nFor 5 years contract \nNegotiable for sure client \nPede po I pickleball Kay TaaS Ang tambak",
            'property_type' => 'lot', 'listing_type' => 'rent', 'price' => 15000,
            'city' => 'Cabadbaran City', 'address' => 'Comagascas Near BRGY HALL',
            'beds' => 0, 'baths' => 0, 'area_sqft' => 1000,
            'status' => 'available', 'image' => 'uploads/prop_8441d4a8adac12e2.jpg'
        ],
        [
            'seller_id' => '2122-9134', 'seller_name' => 'Jimmy Abenoja',
            'title' => '🏡 HOUSE AND LOT FOR SALE – PRIME LOCATION IN CABADBARAN CITY! 🏡',
            'description' => "A spacious and well-designed home perfect for big families or investment!\n🔹 PROPERTY DETAILS:\n✅ Lot Area: 322 sqm\n✅ Floor Area: 273.5 sqm per floor\n✅ Clean Titled Property\n🏠 HOUSE FEATURES:\n✔️ 5 Bedrooms\n✔️ 1 Master Bedroom\n✔️ 2 Common Toilet & Bath\n • 1 at the First Floor\n • 1 at the Second Floor\n✔️ Spacious Balcony\n✔️ 2 Living Areas\n • First Floor\n • Second Floor\n✔️ Main Kitchen\n✔️ Dirty Kitchen\n✔️ 1 Carport\n📍 Very accessible location near establishments, schools, and commercial areas.\n💯 Ideal for family living or investment.\n📞 For inquiries and site viewing, contact:\n0917133513",
            'property_type' => 'house', 'listing_type' => 'sale', 'price' => 2500000,
            'city' => 'Cabadbaran City', 'address' => 'Located in the Heart of Cabadbaran City',
            'beds' => 6, 'baths' => 2, 'area_sqft' => 400,
            'status' => 'sold', 'image' => 'uploads/prop_c5bba7a2f24aee06.jpg'
        ],
        [
            'seller_id' => '2122-9134', 'seller_name' => 'Jimmy Abenoja',
            'title' => 'Apartment for rent',
            'description' => "Near BMC\n3 Bedrooms\n3 Toilet/Bath\nParking Area\n1 month advance\n2 months deposit\n25k per Month\nContact Number:09103393834",
            'property_type' => 'apartment', 'listing_type' => 'rent', 'price' => 25000,
            'city' => 'Butuan City', 'address' => 'Tiniwisan',
            'beds' => 3, 'baths' => 3, 'area_sqft' => 450,
            'status' => 'available', 'image' => 'uploads/prop_fd3d4584ac3a5e84.jpg'
        ],
        [
            'seller_id' => '2122-9134', 'seller_name' => 'Jimmy Abenoja',
            'title' => 'House for Rent',
            'description' => "2 BR, 1 T&B\nSingle detached, Empty\nGated With parking\nNear malls, schools, govt offices\n2 months deposit, 1 month advance\nContact Number : 09103393834",
            'property_type' => 'villa', 'listing_type' => 'rent', 'price' => 10000,
            'city' => 'Butuan City', 'address' => 'Villa Kananga',
            'beds' => 2, 'baths' => 1, 'area_sqft' => 250,
            'status' => 'available', 'image' => 'uploads/prop_43ec3825186de2f8.jpg'
        ],
        [
            'seller_id' => '2122-9134', 'seller_name' => 'Jimmy Abenoja',
            'title' => 'Commercial Space for Rent',
            'description' => "along highway front  prince hotel🏢\nRental: ₱45K Monthly rent🏷️\nArea: 75 sqm with mezzanine \nglass already \nwith own toilet\nterms: \n1 month advance\n3 months deposit\nPDC",
            'property_type' => 'commercial', 'listing_type' => 'rent', 'price' => 450000,
            'city' => 'Butuan City', 'address' => 'Along the Highway',
            'beds' => 0, 'baths' => 1, 'area_sqft' => 75,
            'status' => 'available', 'image' => 'uploads/prop_0f13a85cd32cc1c7.jpg'
        ],
        [
            'seller_id' => '3900-5369', 'seller_name' => 'Jimbo Dela Cruz',
            'title' => 'House for Sale',
            'description' => "3 bedrooms\n2 toilet and bath\nFurnished house\nWith bar counter\nAircon tanan room\nWith own water supply\nWalay problema sa water\n\n09454509062",
            'property_type' => 'house', 'listing_type' => 'sale', 'price' => 2000000,
            'city' => 'Butuan City', 'address' => 'miraville',
            'beds' => 3, 'baths' => 2, 'area_sqft' => 400,
            'status' => 'available', 'image' => 'uploads/prop_49fd49d955b44783.jpg'
        ],
        [
            'seller_id' => '3900-5369', 'seller_name' => 'Jimbo Dela Cruz',
            'title' => '3-storey corner commercial building in Cabadbaran',
            'description' => "RUSH 💥💥\nCOMMERCIAL BUILDING FOR SALE 🌆\n📍 Cabadbaran City\n✔️ Corner Lot\n✔️ Along busy road (CBR), near major establishments\n✔️ Accessible and strategic location\n🏢 3- Storey Building with Rooftop\n📐 Lot Area: 110 sqm\n🛏 3 Bedrooms\n🚿 4 Comfort Rooms\n🏗 Built in 2021 – Strong and well-built foundation\n💰 Estimated Daily Sales: ₱60,000 – ₱70,000\n📩 Message for more details and viewing!",
            'property_type' => 'commercial', 'listing_type' => 'sale', 'price' => 4000000,
            'city' => 'Cabadbaran City', 'address' => 'Barangay 4  Near at Flower shop',
            'beds' => 3, 'baths' => 4, 'area_sqft' => 110,
            'status' => 'available', 'image' => 'uploads/prop_2e1069eed7bae3c4.jpg'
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
        echo '<p>Seeded ' . count($rows) . ' seller listings.</p>';
    }
} elseif ($standalone) {
    echo '<p>Properties already exist (' . $count . '). Nothing to seed.</p>';
}

// Ensure every listing has at least one gallery row.
$conn->exec("INSERT INTO property_images (property_id, image, sort_order)
    SELECT p.id, p.image, 0 FROM properties p
    WHERE p.image IS NOT NULL AND p.image <> ''
    AND NOT EXISTS (SELECT 1 FROM property_images pi WHERE pi.property_id = p.id)");
