
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$message = "";
$messageType = "success";

// PRODUCT CATALOGUE
$catalogue = [
    "Sanitary Pads" => [
        "brands" => [
            "Whisper" => 120,
            "Stayfree" => 95,
            "Sofy" => 110
        ],
        "variants" => ["Regular", "XL", "XXL"]
    ],

    "Menstrual Cup" => [
        "brands" => [
            "Sirona" => 299,
            "Pee Safe" => 349,
            "Carmesi" => 399
        ],
        "variants" => ["Small", "Medium", "Large"]
    ],

    "Tampons" => [
        "brands" => [
            "Sirona" => 149,
            "Pee Safe" => 199,
            "Tampax" => 249
        ],
        "variants" => ["Light", "Regular", "Super"]
    ],

    "Disposable Period Panties" => [
        "brands" => [
            "Sirona" => 199,
            "Plush" => 249,
            "Nua" => 299
        ],
        "variants" => ["S", "M", "L", "XL", "XXL"]
    ]
];

$snackCatalogue = [
    "Roasted Makhana" => 40,
    "Roasted Chana" => 30,
    "Dates and Nuts Bar" => 25,
    "Almond Snack Pack" => 50,
    "Roasted Peanuts" => 20
];

$extraCatalogue = [
    "Drinking Water",
    "Heating Pad",
    "Tissues",
    "Emergency Comfort Kit"
];

// CREATE TABLE
$conn->query("
    CREATE TABLE IF NOT EXISTS user_care_kit (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        selected_items TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
    )
");

// LOAD SAVED PREFERENCES
$saved = [];

$stmt = $conn->prepare("
    SELECT selected_items
    FROM user_care_kit
    WHERE user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $decoded = json_decode($row["selected_items"], true);

    if (is_array($decoded)) {
        $saved = $decoded;
    }
}

$stmt->close();

// SAVE PREFERENCES
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $products = [];
    $snacks = [];
    $extras = [];

    $productTotal = 0;
    $snackTotal = 0;

    // MENSTRUAL PRODUCTS
    foreach ($catalogue as $productName => $details) {

        $brand = $_POST["products"][$productName]["brand"] ?? "";
        $variant = $_POST["products"][$productName]["variant"] ?? "";
        $quantity = (int)($_POST["products"][$productName]["quantity"] ?? 0);

        if ($brand === "" && $quantity === 0) {
            continue;
        }

        if (
            !isset($details["brands"][$brand]) ||
            !in_array($variant, $details["variants"], true) ||
            $quantity < 1 ||
            $quantity > 20
        ) {
            $message = "Please check the brand, size and quantity for " . $productName . ".";
            $messageType = "error";
            break;
        }

        $price = (float)$details["brands"][$brand];
        $subtotal = $price * $quantity;

        $products[] = [
            "name" => $productName,
            "brand" => $brand,
            "variant" => $variant,
            "quantity" => $quantity,
            "unit_price" => $price,
            "subtotal" => $subtotal
        ];

        $productTotal += $subtotal;
    }

    // HEALTHY SNACKS
    if ($messageType === "success") {

        foreach ($snackCatalogue as $snackName => $price) {

            $quantity = (int)($_POST["snacks"][$snackName] ?? 0);

            if ($quantity < 0 || $quantity > 20) {
                $message = "Invalid snack quantity.";
                $messageType = "error";
                break;
            }

            if ($quantity > 0) {

                $subtotal = $price * $quantity;

                $snacks[] = [
                    "name" => $snackName,
                    "quantity" => $quantity,
                    "unit_price" => $price,
                    "subtotal" => $subtotal
                ];

                $snackTotal += $subtotal;
            }
        }
    }

    // ADDITIONAL CARE ITEMS
    if ($messageType === "success") {

        $postedExtras = $_POST["extras"] ?? [];

        if (!is_array($postedExtras)) {
            $postedExtras = [];
        }

        foreach ($postedExtras as $extra) {
            if (in_array($extra, $extraCatalogue, true)) {
                $extras[] = $extra;
            }
        }
    }

    // SAVE DATA
    if ($messageType === "success") {

        $grandTotal = $productTotal + $snackTotal;

        $order = [
            "products" => $products,
            "snacks" => $snacks,
            "extras" => $extras,

            "chocolate" => [
                "name" => "Complimentary Dark Chocolate",
                "quantity" => 1,
                "market_value" => 10,
                "price" => 0
            ],

            "product_total" => $productTotal,
            "snack_total" => $snackTotal,
            "extra_total" => 0,
            "grand_total" => $grandTotal
        ];

        $json = json_encode($order);

        $saveStmt = $conn->prepare("
            INSERT INTO user_care_kit
                (user_id, selected_items)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE
                selected_items = VALUES(selected_items)
        ");

        $saveStmt->bind_param("is", $user_id, $json);

        if ($saveStmt->execute()) {
            $message = "Your personalized care kit preferences have been saved successfully!";
            $messageType = "success";
            $saved = $order;
        } else {
            $message = "Unable to save your preferences. Please try again.";
            $messageType = "error";
        }

        $saveStmt->close();
    }
}

$savedProducts = $saved["products"] ?? [];
$savedSnacks = $saved["snacks"] ?? [];
$savedExtras = $saved["extras"] ?? [];

function h($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function findSavedProduct($products, $name) {
    foreach ($products as $product) {
        if (($product["name"] ?? "") === $name) {
            return $product;
        }
    }
    return [];
}

function findSavedSnack($snacks, $name) {
    foreach ($snacks as $snack) {
        if (($snack["name"] ?? "") === $name) {
            return $snack;
        }
    }
    return [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE | Personalized Care Kit</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #fff5fa;
    color: #333;
}

header {
    background: white;
    padding: 20px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 12px rgba(0,0,0,0.05);
}

.logo {
    font-size: 27px;
    font-weight: bold;
    color: #d63384;
}

header a {
    color: #c22575;
    text-decoration: none;
    font-weight: bold;
}

.container {
    max-width: 1050px;
    margin: 35px auto;
    padding: 0 18px;
}

.hero {
    background: linear-gradient(135deg, #ffe0ef, #fff);
    padding: 35px 25px;
    border-radius: 18px;
    text-align: center;
    margin-bottom: 25px;
}

.hero h1 {
    color: #c22575;
    font-size: 30px;
    margin-bottom: 10px;
}

.hero p {
    color: #666;
    line-height: 1.6;
}

.section {
    background: white;
    padding: 25px;
    border-radius: 15px;
    margin-bottom: 22px;
    box-shadow: 0 3px 14px rgba(0,0,0,0.05);
}

.section h2 {
    color: #c22575;
    margin-top: 0;
    margin-bottom: 8px;
}

.subtitle {
    color: #777;
    font-size: 14px;
    margin-bottom: 20px;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.product {
    border: 1px solid #f2c7db;
    padding: 18px;
    border-radius: 12px;
    background: #fffafd;
}

.product h3 {
    color: #a61e63;
    margin-top: 0;
}

label {
    display: block;
    margin: 12px 0 6px;
    font-weight: bold;
    font-size: 14px;
}

select,
input[type=number] {
    width: 100%;
    padding: 11px;
    border: 1px solid #e6b6cc;
    border-radius: 7px;
    background: white;
    font-size: 14px;
}

.price {
    color: #c22575;
    font-weight: bold;
    margin-top: 12px;
}

.snack-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.snack {
    border: 1px solid #f2c7db;
    border-radius: 10px;
    padding: 15px;
    background: #fffafd;
}

.snack strong {
    display: block;
    color: #a61e63;
    margin-bottom: 7px;
}

.checkbox-list {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.checkbox-item {
    padding: 13px;
    background: #fff5fa;
    border-radius: 8px;
}

.checkbox-item label {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0;
    cursor: pointer;
}

.checkbox-item input {
    accent-color: #d63384;
    width: 17px;
    height: 17px;
}

.chocolate {
    background: #fff0f5;
    border: 1px dashed #d63384;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
}

.chocolate h3 {
    color: #a61e63;
}

.free {
    color: #168344;
    font-weight: bold;
    font-size: 19px;
}

.note {
    background: #fff7e8;
    color: #76521a;
    padding: 14px;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.5;
}

.message {
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.message.success {
    background: #e5f8eb;
    color: #176b35;
}

.message.error {
    background: #ffe8e8;
    color: #a12626;
}

.save-btn {
    width: 100%;
    padding: 16px;
    background: #d63384;
    border: none;
    border-radius: 9px;
    color: white;
    font-size: 17px;
    font-weight: bold;
    cursor: pointer;
}

.save-btn:hover {
    background: #b9256e;
}

footer {
    text-align: center;
    color: #888;
    padding: 25px;
}

@media(max-width: 650px) {

    header {
        padding: 17px;
    }

    .product-grid,
    .snack-grid,
    .checkbox-list {
        grid-template-columns: 1fr;
    }

    .hero h1 {
        font-size: 24px;
    }

    .section {
        padding: 18px;
    }
}

</style>

</head>

<body>

<header>

    <div class="logo">HERROUTE</div>

    <a href="dashboard.php">← Back to Dashboard</a>

</header>


<div class="container">

    <div class="hero">

        <h1>Your Personalized Care Kit</h1>

        <p>
            Your journey, your comfort, your choice.
            Select the menstrual products and snacks you prefer.
        </p>

    </div>


    <?php if ($message): ?>

        <div class="message <?= h($messageType) ?>">
            <?= h($message) ?>
        </div>

    <?php endif; ?>


    <form method="POST">


        <!-- MENSTRUAL PRODUCTS -->

        <div class="section">

            <h2>Menstrual Products</h2>

            <p class="subtitle">
                Choose your preferred product, company, size and quantity.
            </p>

            <div class="product-grid">

                <?php foreach ($catalogue as $name => $details):

                    $existing = findSavedProduct($savedProducts, $name);

                ?>

                <div class="product">

                    <h3><?= h($name) ?></h3>

                    <label>Choose Brand</label>

                    <select name="products[<?= h($name) ?>][brand]">

                        <option value="">Select Brand</option>

                        <?php foreach ($details["brands"] as $brand => $price): ?>

                            <option
                                value="<?= h($brand) ?>"
                                <?= ($existing["brand"] ?? "") === $brand ? "selected" : "" ?>
                            >
                                <?= h($brand) ?> - ₹<?= h($price) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>


                    <label>Choose Size / Type</label>

                    <select name="products[<?= h($name) ?>][variant]">

                        <option value="">Select Size / Type</option>

                        <?php foreach ($details["variants"] as $variant): ?>

                            <option
                                value="<?= h($variant) ?>"
                                <?= ($existing["variant"] ?? "") === $variant ? "selected" : "" ?>
                            >
                                <?= h($variant) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>


                    <label>Quantity</label>

                    <input
                        type="number"
                        name="products[<?= h($name) ?>][quantity]"
                        min="0"
                        max="20"
                        value="<?= h($existing["quantity"] ?? 0) ?>"
                    >

                    <div class="price">
                        Indicative price: ₹<?= h(min($details["brands"])) ?>
                        - ₹<?= h(max($details["brands"])) ?>
                    </div>

                </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- HEALTHY SNACKS -->

        <div class="section">

            <h2>Period-Friendly Healthy Snacks</h2>

            <p class="subtitle">
                Select the snacks you would like in your journey care kit.
            </p>

            <div class="snack-grid">

                <?php foreach ($snackCatalogue as $name => $price):

                    $existingSnack = findSavedSnack($savedSnacks, $name);

                ?>

                <div class="snack">

                    <strong><?= h($name) ?></strong>

                    <span>₹<?= h($price) ?> per pack</span>

                    <label>Quantity</label>

                    <input
                        type="number"
                        name="snacks[<?= h($name) ?>]"
                        min="0"
                        max="20"
                        value="<?= h($existingSnack["quantity"] ?? 0) ?>"
                    >

                </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- ADDITIONAL ITEMS -->

        <div class="section">

            <h2>Additional Care Items</h2>

            <p class="subtitle">
                Select any additional comfort items you prefer.
            </p>

            <div class="checkbox-list">

                <?php foreach ($extraCatalogue as $extra): ?>

                <div class="checkbox-item">

                    <label>

                        <input
                            type="checkbox"
                            name="extras[]"
                            value="<?= h($extra) ?>"
                            <?= in_array($extra, $savedExtras, true) ? "checked" : "" ?>
                        >

                        <?= h($extra) ?>

                    </label>

                </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- COMPLIMENTARY CHOCOLATE -->

        <div class="section">

            <h2>Your Complimentary Gift</h2>

            <div class="chocolate">

                <h3>One Dark Chocolate</h3>

                <p>
                    Every personalized journey care kit includes
                    one complimentary dark chocolate.
                </p>

                <p>
                    Market Value: <strong>₹10</strong>
                </p>

                <p class="free">
                    Your Price: FREE
                </p>

            </div>

        </div>


        <div class="note">

            <strong>Important:</strong>

            The prices shown are indicative demonstration prices and may
            vary by brand, pack size and supplier. Saving these preferences
            does not place a bus booking or charge a payment. Your journey-specific
            care kit is selected separately during bus booking.

        </div>

        <br>

        <button type="submit" class="save-btn">
            Save My Care Kit Preferences
        </button>

    </form>

</div>


<footer>
    HERROUTE | Your Journey, Your Care ❤️
</footer>

</body>

</html>
