<?php
/**
 * Seeds the MS Access database with realistic demo accounts, categories, products, and orders.
 * Safe to run from CLI: C:\xampp\php\php.exe database\seed_data.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__) . '/config/db.php';

echo "Connecting to MS Access database...\n";
$pdo = db();

$existingUsers = (int)db_scalar('SELECT COUNT(*) FROM [users]', [], 0);
if ($existingUsers > 0) {
    echo "Database already contains {$existingUsers} users. Skipping seed.\n";
    echo "To reset, run: powershell -File database\\setup_access_db.ps1 -Force\n";
    exit(0);
}

$now = db_now();
$yesterday = db_now(time() - 86400);
$threeDaysAgo = db_now(time() - 86400 * 3);
$weekAgo = db_now(time() - 86400 * 7);

// 1. Seed Users (real bcrypt hashes)
$seller1Id = db_insert(
    'INSERT INTO [users] ([full_name], [email], [password_hash], [role], [store_name], [phone], [address], [city], [created_at]) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [
        'Alex Morgan',
        'seller@bluecart.demo',
        password_hash('Seller@123', PASSWORD_DEFAULT),
        'seller',
        'Azure Tech Store',
        '+1 (555) 234-8910',
        '420 Market Street, Suite 500',
        'San Francisco',
        $weekAgo,
    ]
);

$seller2Id = db_insert(
    'INSERT INTO [users] ([full_name], [email], [password_hash], [role], [store_name], [phone], [address], [city], [created_at]) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [
        'Sophia Patel',
        'studio@bluecart.demo',
        password_hash('Studio@123', PASSWORD_DEFAULT),
        'seller',
        'Cobalt Living Studio',
        '+1 (555) 398-4421',
        '188 Hudson Avenue, Floor 2',
        'New York',
        $weekAgo,
    ]
);

$buyerId = db_insert(
    'INSERT INTO [users] ([full_name], [email], [password_hash], [role], [store_name], [phone], [address], [city], [created_at]) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [
        'Jordan Lee',
        'buyer@bluecart.demo',
        password_hash('Buyer@123', PASSWORD_DEFAULT),
        'buyer',
        '',
        '+1 (555) 812-3094',
        '742 Evergreen Terrace, Apt 4B',
        'Seattle',
        $threeDaysAgo,
    ]
);

echo "Seeded 3 users (2 sellers, 1 buyer).\n";

// 2. Seed Categories
$catMap = [];
$categories = [
    ['Electronics', 'electronics', 'laptop'],
    ['Audio & Wearables', 'audio-wearables', 'watch'],
    ['Home & Office', 'home-office', 'home'],
    ['Apparel & Bags', 'apparel-bags', 'shirt'],
    ['Accessories', 'accessories', 'sparkles'],
];

foreach ($categories as [$name, $slug, $icon]) {
    $catMap[$slug] = db_insert(
        'INSERT INTO [categories] ([cat_name], [cat_slug], [cat_icon]) VALUES (?, ?, ?)',
        [$name, $slug, $icon]
    );
}
echo "Seeded " . count($catMap) . " categories.\n";

// 3. Seed 12 Products
$products = [
    [
        $seller1Id, 'electronics', 'AeroBook 14 Ultrabook', 'AT-ULB-14', 949.00, 14,
        'Featherlight 14-inch aluminum laptop with crisp QHD display and all-day battery.',
        "Engineered for productivity on the move, the AeroBook 14 pairs a CNC-milled aluminum chassis with a vivid 14-inch QHD anti-glare display, backlit keyboard, fast NVMe storage, and dual USB-C Thunderbolt ports.\n\nHighlights:\n- 16 GB RAM & 512 GB PCIe SSD\n- Up to 15 hours battery life\n- Precision glass trackpad & fingerprint unlock",
        'assets/images/products/laptop.svg',
    ],
    [
        $seller1Id, 'audio-wearables', 'CloudWave ANC Headphones', 'AT-ANC-40', 189.00, 26,
        'Adaptive noise-cancelling over-ear headphones with 40-hour playtime.',
        "Block out distractions with hybrid active noise cancellation and custom-tuned 40mm dynamic drivers. Ultra-soft memory foam cushions and multipoint Bluetooth let you switch effortlessly between laptop and phone.\n\nIncludes USB-C fast charging cable, airline adapter, and hardshell travel case.",
        'assets/images/products/headphones.svg',
    ],
    [
        $seller1Id, 'audio-wearables', 'PulseFit Pro Smartwatch', 'AT-SW-PRO', 229.00, 19,
        'Sapphire-glass smartwatch with GPS, heart-rate tracking, and 7-day battery.',
        "Stay connected and on top of your health metrics with a bright AMOLED screen, built-in dual-band GPS, continuous sleep and heart-rate monitoring, and 5ATM water resistance.\n\nCompatible with iOS and Android with interchangeable 22mm quick-release straps.",
        'assets/images/products/smartwatch.svg',
    ],
    [
        $seller1Id, 'electronics', 'KeyCraft Mechanical Keyboard', 'AT-MK-75', 119.00, 32,
        'Compact 75% wireless mechanical keyboard with hot-swappable tactile switches.',
        "Built for typists and developers alike, KeyCraft delivers a dampened gasket mount feel, PBT double-shot keycaps, subtle ice-blue backlighting, and tri-mode connectivity (2.4GHz, Bluetooth, wired USB-C).",
        'assets/images/products/keyboard.svg',
    ],
    [
        $seller1Id, 'electronics', 'VisionSync 27" 4K Monitor', 'AT-MON-27', 379.00, 9,
        'Borderless IPS 4K display with 99% sRGB accuracy and USB-C 65W charging.',
        "Upgrade your desk with razor-sharp 3840x2160 resolution, factory-calibrated color accuracy, ergonomic tilt/pivot/height stand, and single-cable laptop docking via USB-C.",
        'assets/images/products/monitor.svg',
    ],
    [
        $seller1Id, 'accessories', 'GlidePro Ergonomic Mouse', 'AT-MS-200', 64.00, 40,
        'Sculpted wireless mouse with precision optical sensor and silent clicks.',
        "Comfortable all-day palm support, MagSpeed dual-mode scroll wheel, multi-device pairing for up to 3 computers, and fast USB-C rechargeability.",
        'assets/images/products/mouse.svg',
    ],
    [
        $seller2Id, 'home-office', 'Nordic Halo Desk Lamp', 'CL-LMP-01', 79.00, 22,
        'Architectural LED desk lamp with stepless dimming and warm-to-cool tuning.',
        "Designed to reduce eye strain during long work sessions, the Nordic Halo lamp offers 5 color temperatures, smooth touch dimming, an integrated base organizer, and weighted matte finish.",
        'assets/images/products/lamp.svg',
    ],
    [
        $seller2Id, 'home-office', 'Minimal Ceramic Espresso Set', 'CL-ESP-04', 48.00, 35,
        'Hand-glazed stoneware espresso cup set with matching saucers (4 pieces).',
        "Elevate your morning ritual with thick-walled cobalt and frost stoneware cups that retain heat cleanly. Dishwasher and microwave safe, packaged in a recyclable gift box.",
        'assets/images/products/mug.svg',
    ],
    [
        $seller2Id, 'apparel-bags', 'Transit Slim Laptop Backpack', 'CL-BPK-18', 92.00, 18,
        'Weather-resistant 18L commuter pack with padded 16" laptop sleeve.',
        "Constructed from recycled water-repellent twill with breathable mesh straps, luggage pass-through, hidden passport pocket, and organized cable compartments.",
        'assets/images/products/backpack.svg',
    ],
    [
        $seller2Id, 'apparel-bags', 'Cobalt Essential Hoodie', 'CL-HDY-M', 68.00, 4,
        'Heavyweight organic cotton fleece hoodie with relaxed tailored fit.',
        "Brushed interior softness meets clean minimalist tailoring. Pre-shrunk 380gsm organic cotton fleece with reinforced ribbed cuffs and double-lined hood.",
        'assets/images/products/hoodie.svg',
    ],
    [
        $seller2Id, 'accessories', 'Glacier Insulated Flask 750ml', 'CL-FLK-75', 34.00, 50,
        'Triple-wall stainless steel bottle keeping drinks cold 24h or hot 12h.',
        "Sweat-free powder-coated exterior in deep azure blue, wide mouth for easy ice filling, leak-proof loop cap, and BPA-free food-grade steel interior.",
        'assets/images/products/bottle.svg',
    ],
    [
        $seller2Id, 'home-office', 'Studio Acoustic Felt Desk Mat', 'CL-MAT-LG', 39.00, 3,
        'Large merino-blend wool felt desk mat that softens sound and frames your setup.',
        "Measures 900 x 400 mm to comfortably fit a keyboard, mouse, and notebook. Anti-slip underside keeps the mat anchored cleanly on wood or glass desks.",
        'assets/images/products/deskmat.svg',
    ],
];

$prodIds = [];
foreach ($products as $p) {
    [$sid, $slug, $title, $sku, $price, $stock, $shortDesc, $fullDesc, $img] = $p;
    $id = db_insert(
        'INSERT INTO [products] ([seller_id], [category_id], [title], [sku], [price], [stock_qty], [short_desc], [description], [image_path], [is_active], [created_at], [updated_at])
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$sid, $catMap[$slug], $title, $sku, $price, $stock, $shortDesc, $fullDesc, $img, 1, $weekAgo, $now]
    );
    $prodIds[] = ['id' => $id, 'seller_id' => $sid, 'title' => $title, 'price' => $price];
}
echo "Seeded " . count($prodIds) . " products.\n";

// 4. Seed 2 historical orders so dashboards & seller panels have rich demo data
// Order 1: Delivered order (2 items, one from each seller)
$o1Total = round($prodIds[1]['price'] + $prodIds[8]['price'], 2);
$o1Id = db_insert(
    'INSERT INTO [orders] ([order_number], [buyer_id], [total_amount], [shipping_name], [shipping_phone], [shipping_address], [shipping_city], [payment_method], [order_status], [order_notes], [created_at])
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [
        'BC-2026-1001',
        $buyerId,
        $o1Total,
        'Jordan Lee',
        '+1 (555) 812-3094',
        '742 Evergreen Terrace, Apt 4B',
        'Seattle',
        'Demo Card',
        'Delivered',
        'Leave package at the front concierge desk.',
        $threeDaysAgo,
    ]
);
db_insert(
    'INSERT INTO [order_items] ([order_id], [product_id], [seller_id], [product_title], [unit_price], [quantity], [line_total], [item_status]) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [$o1Id, $prodIds[1]['id'], $prodIds[1]['seller_id'], $prodIds[1]['title'], $prodIds[1]['price'], 1, $prodIds[1]['price'], 'Delivered']
);
db_insert(
    'INSERT INTO [order_items] ([order_id], [product_id], [seller_id], [product_title], [unit_price], [quantity], [line_total], [item_status]) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [$o1Id, $prodIds[8]['id'], $prodIds[8]['seller_id'], $prodIds[8]['title'], $prodIds[8]['price'], 1, $prodIds[8]['price'], 'Delivered']
);

// Order 2: Processing order (2 items)
$o2Sub = round($prodIds[3]['price'] + $prodIds[6]['price'], 2);
$o2Id = db_insert(
    'INSERT INTO [orders] ([order_number], [buyer_id], [total_amount], [shipping_name], [shipping_phone], [shipping_address], [shipping_city], [payment_method], [order_status], [order_notes], [created_at])
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [
        'BC-2026-1002',
        $buyerId,
        $o2Sub,
        'Jordan Lee',
        '+1 (555) 812-3094',
        '742 Evergreen Terrace, Apt 4B',
        'Seattle',
        'Cash on Delivery',
        'Processing',
        '',
        $yesterday,
    ]
);
db_insert(
    'INSERT INTO [order_items] ([order_id], [product_id], [seller_id], [product_title], [unit_price], [quantity], [line_total], [item_status]) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [$o2Id, $prodIds[3]['id'], $prodIds[3]['seller_id'], $prodIds[3]['title'], $prodIds[3]['price'], 1, $prodIds[3]['price'], 'Processing']
);
db_insert(
    'INSERT INTO [order_items] ([order_id], [product_id], [seller_id], [product_title], [unit_price], [quantity], [line_total], [item_status]) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [$o2Id, $prodIds[6]['id'], $prodIds[6]['seller_id'], $prodIds[6]['title'], $prodIds[6]['price'], 1, $prodIds[6]['price'], 'Pending']
);

echo "Seeded 2 sample orders.\n";

// 5. Seed 1 item in Buyer's cart to demonstrate cart badge immediately upon login
db_insert(
    'INSERT INTO [cart_items] ([user_id], [product_id], [quantity], [added_at]) VALUES (?, ?, ?, ?)',
    [$buyerId, $prodIds[5]['id'], 1, $now]
);
echo "Seeded 1 cart item for demo buyer.\n";

echo "\nDemo Accounts:\n";
echo "  Buyer  : buyer@bluecart.demo  / Buyer@123\n";
echo "  Seller1: seller@bluecart.demo / Seller@123 (Azure Tech Store)\n";
echo "  Seller2: studio@bluecart.demo / Studio@123 (Cobalt Living Studio)\n";
echo "\nSeeding complete!\n";
