
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

$user_id = (int)$_SESSION["user_id"];

$stops = [
    "Howrah Station",
    "Esplanade",
    "Park Street",
    "Sealdah Station",
    "Salt Lake Sector V",
    "New Town",
    "Kolkata Airport"
];

$times = [
    "08:00", "09:00", "10:00",
    "11:00", "17:00", "18:00", "19:00"
];

$capacity = 30;

/*
 PRODUCT CATALOGUE
 Prices are illustrative market estimates per pack/item.
 Update them when you obtain actual supplier prices.
*/

$products = [
    "Sanitary Pads" => [
        "Whisper" => 120,
        "Stayfree" => 95,
        "Sofy" => 110
    ],

    "Menstrual Cup" => [
        "Sirona" => 299,
        "Pee Safe" => 349,
        "Carmesi" => 399
    ],

    "Tampons" => [
        "Sirona" => 149,
        "Pee Safe" => 199,
        "Tampax" => 249
    ],

    "Disposable Period Panties" => [
        "Sirona" => 199,
        "Plush" => 249,
        "Nua" => 299
    ]
];

$variants = [
    "Sanitary Pads" => ["Regular", "XL", "XXL"],
    "Menstrual Cup" => ["Small", "Medium", "Large"],
    "Tampons" => ["Light", "Regular", "Super"],
    "Disposable Period Panties" => ["S", "M", "L", "XL", "XXL"]
];

$snacks = [
    "Roasted Makhana" => 40,
    "Roasted Chana" => 30,
    "Dates and Nuts Bar" => 25,
    "Almond Snack Pack" => 50,
    "Roasted Peanuts" => 20
];

$extras = [
    "Drinking Water",
    "Heating Pad",
    "Tissues",
    "Emergency Comfort Kit"
];

// Booking-specific Care Kit table
$conn->query("
CREATE TABLE IF NOT EXISTS booking_care_kit_requests (
    booking_id INT PRIMARY KEY,
    user_id INT NOT NULL,
    selected_items TEXT NOT NULL,
    preparation_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$message = "";
$messageType = "";
$showPeriodNotice = false;

$pickup = "";
$drop = "";
$date = "";
$time = "";
$passengers = 1;

$confirmation = null;

if (isset($_SESSION["booking_confirmation"])) {
    $confirmation = $_SESSION["booking_confirmation"];
    unset($_SESSION["booking_confirmation"]);
}

$selectedProducts = [];
$selectedSnacks = [];
$selectedExtras = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $pickup = $_POST["pickup_point"] ?? "";
    $drop = $_POST["drop_point"] ?? "";
    $date = $_POST["travel_date"] ?? "";
    $time = $_POST["travel_time"] ?? "";
    $passengers = (int)($_POST["passengers"] ?? 1);

    /*
       VALIDATE MENSTRUAL PRODUCTS
    */

    $submittedProducts = $_POST["products"] ?? [];

    if (is_array($submittedProducts)) {

        foreach ($products as $category => $brands) {

            $entry = $submittedProducts[$category] ?? [];

            if (!is_array($entry)) {
                continue;
            }

            $brand = $entry["brand"] ?? "";

            if ($brand === "") {
                continue;
            }

            if (!array_key_exists($brand, $brands)) {
                continue;
            }

            $variant = $entry["variant"] ?? "";

            if (!in_array($variant, $variants[$category], true)) {
                continue;
            }

            $quantity = (int)($entry["quantity"] ?? 1);

            if ($quantity < 1 || $quantity > 10) {
                continue;
            }

            $unitPrice = $brands[$brand];

            $selectedProducts[] = [
                "category" => $category,
                "brand" => $brand,
                "variant" => $variant,
                "quantity" => $quantity,
                "unit_price" => $unitPrice,
                "total" => $unitPrice * $quantity
            ];
        }
    }

    /*
       VALIDATE SNACKS
    */

    $submittedSnacks = $_POST["snacks"] ?? [];

    if (is_array($submittedSnacks)) {

        foreach ($snacks as $snack => $price) {

            $quantity = (int)($submittedSnacks[$snack] ?? 0);

            if ($quantity >= 1 && $quantity <= 10) {

                $selectedSnacks[] = [
                    "name" => $snack,
                    "quantity" => $quantity,
                    "unit_price" => $price,
                    "total" => $price * $quantity
                ];
            }
        }
    }

    /*
       VALIDATE FREE EXTRAS
    */

    $submittedExtras = $_POST["extras"] ?? [];

    if (is_array($submittedExtras)) {

        $selectedExtras = array_values(
            array_unique(
                array_intersect($extras, $submittedExtras)
            )
        );
    }

    /*
       AUTOMATIC COMPLIMENTARY CHOCOLATE
    */

    $chocolate = [
        "name" => "Dark Chocolate",
        "quantity" => 1,
        "market_value" => 10,
        "charged_price" => 0,
        "complimentary" => true
    ];

    /*
       CALCULATE ORDER
    */

    $productTotal = 0;
    $snackTotal = 0;

    foreach ($selectedProducts as $item) {
        $productTotal += $item["total"];
    }

    foreach ($selectedSnacks as $item) {
        $snackTotal += $item["total"];
    }

    $grandTotal = $productTotal + $snackTotal;

    $careOrder = [
        "products" => $selectedProducts,
        "snacks" => $selectedSnacks,
        "extras" => $selectedExtras,
        "complimentary" => $chocolate,
        "product_total" => $productTotal,
        "snack_total" => $snackTotal,
        "grand_total" => $grandTotal
    ];

    $care_kit = (
        count($selectedProducts) +
        count($selectedSnacks) +
        count($selectedExtras)
    ) > 0 ? 1 : 0;

    /*
       VALIDATE BOOKING
    */

    if (
        !in_array($pickup, $stops, true) ||
        !in_array($drop, $stops, true) ||
        $pickup === $drop ||
        !in_array($time, $times, true) ||
        $passengers < 1 ||
        $passengers > 6 ||
        !$date ||
        $date < date("Y-m-d")
    ) {

        $message = "Please check your booking details.";
        $messageType = "error";

    } else {

        /*
           PERIOD REMINDER
        */

        $periodOverlap = false;

        $periodStmt = $conn->prepare(
            "SELECT period_start, cycle_length, period_length
             FROM period_records
             WHERE user_id = ?
             ORDER BY period_start DESC, id DESC
             LIMIT 1"
        );

        if ($periodStmt) {

            $periodStmt->bind_param("i", $user_id);
            $periodStmt->execute();

            $periodRecord = $periodStmt->get_result()->fetch_assoc();

            $periodStmt->close();

            if ($periodRecord) {

                $lastPeriod = new DateTime($periodRecord["period_start"]);
                $travelDate = new DateTime($date);

                $cycleLength = (int)$periodRecord["cycle_length"];
                $periodLength = (int)$periodRecord["period_length"];

                $daysSinceLastPeriod = (int)$lastPeriod
                    ->diff($travelDate)
                    ->format("%r%a");

                if ($daysSinceLastPeriod >= 0 && $cycleLength > 0) {

                    $cyclePosition = $daysSinceLastPeriod % $cycleLength;

                    if ($cyclePosition < $periodLength) {
                        $periodOverlap = true;
                    }
                }
            }
        }

        if (
            $periodOverlap &&
            !isset($_POST["confirm_period_notice"])
        ) {

            $showPeriodNotice = true;

            $message = "Your selected travel date may overlap with your estimated period. Please review the reminder below.";
            $messageType = "error";

        } else {

            /*
               CHECK SHUTTLE CAPACITY
            */

            $city = "Kolkata";

            $check = $conn->prepare(
                "SELECT COALESCE(SUM(passengers), 0) AS booked
                 FROM bus_bookings
                 WHERE pickup_point = ?
                 AND to_city = ?
                 AND travel_date = ?
                 AND travel_time = ?
                 AND booking_status != 'Cancelled'"
            );

            if (!$check) {

                $message = "Unable to process booking.";
                $messageType = "error";

            } else {

                $check->bind_param(
                    "ssss",
                    $pickup,
                    $drop,
                    $date,
                    $time
                );

                $check->execute();

                $row = $check->get_result()->fetch_assoc();

                $booked = (int)$row["booked"];
                $available = max(0, $capacity - $booked);

                $check->close();

                if ($passengers > $available) {

                    $message = "Sorry! Only " . $available . " seats are available.";
                    $messageType = "error";

                } else {

                    /*
                       SAVE BOOKING AND CARE KIT
                    */

                    $conn->begin_transaction();

                    try {

                        $stmt = $conn->prepare(
                            "INSERT INTO bus_bookings
                            (user_id, from_city, to_city, travel_date,
                            travel_time, passengers, pickup_point, care_kit)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new Exception("Unable to prepare booking.");
                        }

                        $stmt->bind_param(
                            "issssisi",
                            $user_id,
                            $city,
                            $drop,
                            $date,
                            $time,
                            $passengers,
                            $pickup,
                            $care_kit
                        );

                        if (!$stmt->execute()) {
                            throw new Exception("Booking could not be saved.");
                        }

                        $booking_id = $stmt->insert_id;
                        $stmt->close();

                        /*
                           SAVE COMPLETE CARE KIT ORDER
                           Chocolate is included even if no other item
                           was selected.
                        */

                        $itemsJson = json_encode(
                            $careOrder,
                            JSON_UNESCAPED_UNICODE
                        );

                        $careStmt = $conn->prepare(
                            "INSERT INTO booking_care_kit_requests
                            (booking_id, user_id, selected_items)
                            VALUES (?, ?, ?)"
                        );

                        if (!$careStmt) {
                            throw new Exception("Unable to save Care Kit request.");
                        }

                        $careStmt->bind_param(
                            "iis",
                            $booking_id,
                            $user_id,
                            $itemsJson
                        );

                        if (!$careStmt->execute()) {
                            throw new Exception("Care Kit request could not be saved.");
                        }

                        $careStmt->close();

                        $conn->commit();

                        $_SESSION["booking_confirmation"] = [
                            "id" => $booking_id,
                            "pickup" => $pickup,
                            "drop" => $drop,
                            "date" => $date,
                            "time" => $time,
                            "passengers" => $passengers,
                            "care_order" => $careOrder
                        ];

                        header("Location: bus_booking.php");
                        exit();

                    } catch (Throwable $e) {

                        $conn->rollback();

                        $message = "Booking failed: " . $e->getMessage();
                        $messageType = "error";
                    }
                }
            }
        }
    }
}

function safe($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE | Shuttle Booking</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff5f8;
    color: #333;
}

.navbar {
    background: white;
    padding: 18px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 12px rgba(0,0,0,0.05);
}

.logo {
    color: #e75480;
    font-size: 25px;
    font-weight: bold;
}

.navbar a {
    color: #e75480;
    text-decoration: none;
    font-weight: bold;
}

.container {
    max-width: 900px;
    margin: 40px auto;
    padding: 20px;
}

.heading {
    text-align: center;
    margin-bottom: 30px;
}

.heading h1 {
    color: #d6336c;
    margin-bottom: 10px;
}

.heading p {
    color: #777;
}

.booking-card,
.confirmation-card {
    background: white;
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(214,51,108,0.09);
}

label {
    display: block;
    font-weight: bold;
    margin: 18px 0 8px;
    color: #444;
}

select,
input[type="date"],
input[type="number"] {
    width: 100%;
    padding: 13px;
    border: 1px solid #f2c5d3;
    border-radius: 10px;
    outline: none;
    font-size: 15px;
    background: #fffafd;
}

select:focus,
input:focus {
    border-color: #e75480;
}

.care-section {
    margin-top: 30px;
    padding: 22px;
    background: #fff5f9;
    border: 1px solid #f2c5d3;
    border-radius: 15px;
}

.care-section h2 {
    color: #d63384;
    margin-bottom: 8px;
}

.intro {
    color: #777;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 18px;
}

.product-card {
    background: white;
    padding: 17px;
    margin-top: 15px;
    border: 1px solid #f2c5d3;
    border-radius: 12px;
}

.product-card h3 {
    color: #c52d76;
    margin-bottom: 5px;
}

.product-card p {
    color: #888;
    font-size: 13px;
}

.product-card label {
    margin-top: 12px;
}

.price-note {
    font-size: 12px;
    color: #888;
    margin-top: 7px;
}

.snack-option,
.extra-option {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 13px;
    margin-top: 10px;
    border: 1px solid #f2c5d3;
    border-radius: 10px;
}

.snack-option input[type="number"] {
    width: 75px;
    margin-left: auto;
}

.snack-option input[type="checkbox"],
.extra-option input {
    width: 18px;
    height: 18px;
    accent-color: #e75480;
    flex-shrink: 0;
}

.snack-option span,
.extra-option span {
    font-weight: 600;
    font-size: 14px;
}

.chocolate {
    background: #fff0f5;
    border: 1px dashed #e75480;
    border-radius: 12px;
    padding: 18px;
    margin-top: 20px;
    color: #a83265;
    line-height: 1.6;
}

.total-box {
    background: white;
    padding: 18px;
    border-radius: 12px;
    margin-top: 20px;
    border: 1px solid #f2c5d3;
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
}

.total-final {
    border-top: 1px solid #f2c5d3;
    margin-top: 8px;
    padding-top: 14px;
    color: #d63384;
    font-size: 19px;
    font-weight: bold;
}

.book-btn,
.new-booking-btn {
    display: block;
    width: 100%;
    margin-top: 25px;
    padding: 16px;
    border: none;
    border-radius: 12px;
    background: #e75480;
    color: white;
    font-size: 17px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    text-align: center;
}

.book-btn:hover,
.new-booking-btn:hover {
    background: #cf3868;
}

.message {
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
    text-align: center;
}

.success {
    background: #e7f8ed;
    color: #18743a;
}

.error {
    background: #ffe8eb;
    color: #b42342;
}

.period-notice {
    background: #fff1f6;
    border: 1px solid #f2bfd2;
    padding: 20px;
    border-radius: 14px;
    margin-top: 20px;
    color: #9d315f;
    line-height: 1.6;
}

.period-confirm {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: 15px;
    font-weight: normal;
}

.period-confirm input {
    width: 18px;
    height: 18px;
    margin-top: 2px;
    accent-color: #e75480;
}

.confirmation-top {
    text-align: center;
    margin-bottom: 25px;
}

.check-icon {
    width: 75px;
    height: 75px;
    background: #e7f8ed;
    color: #269653;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
    margin: 0 auto 20px;
}

.confirmation-top h2 {
    color: #d6336c;
    margin-bottom: 10px;
}

.confirmation-top p {
    color: #777;
    line-height: 1.6;
}

.booking-id {
    background: #fff5f8;
    padding: 18px;
    border-radius: 12px;
    text-align: center;
    margin-bottom: 22px;
}

.booking-id span {
    display: block;
    color: #888;
    font-size: 13px;
    margin-bottom: 8px;
}

.booking-id strong {
    color: #d6336c;
    font-size: 23px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #f5e5eb;
}

.detail-row span {
    color: #777;
}

.detail-row strong {
    text-align: right;
    color: #444;
}

.status {
    color: #b7791f !important;
}

.order-item {
    background: #fff5f9;
    padding: 13px;
    margin-top: 10px;
    border-radius: 9px;
    line-height: 1.6;
}

.note {
    text-align: center;
    color: #888;
    font-size: 12px;
    margin-top: 18px;
}

@media(max-width: 600px) {
    .booking-card,
    .confirmation-card {
        padding: 20px;
    }

    .container {
        margin: 20px auto;
    }

    .snack-option {
        flex-wrap: wrap;
    }
}

</style>

</head>

<body>

<div class="navbar">
    <div class="logo">HERROUTE ♡</div>
    <a href="dashboard.php">← Dashboard</a>
</div>

<div class="container">

<?php if ($confirmation): ?>

<div class="confirmation-card">

    <div class="confirmation-top">

        <div class="check-icon">✓</div>

        <h2>Booking Confirmed!</h2>

        <p>
            Your HERROUTE shuttle booking has been
            successfully submitted.
        </p>

    </div>

    <div class="booking-id">
        <span>YOUR BOOKING ID</span>
        <strong>#<?= safe($confirmation["id"]) ?></strong>
    </div>

    <div class="detail-row">
        <span>Pickup Location</span>
        <strong><?= safe($confirmation["pickup"]) ?></strong>
    </div>

    <div class="detail-row">
        <span>Drop Location</span>
        <strong><?= safe($confirmation["drop"]) ?></strong>
    </div>

    <div class="detail-row">
        <span>Travel Date</span>
        <strong><?= safe($confirmation["date"]) ?></strong>
    </div>

    <div class="detail-row">
        <span>Departure Time</span>
        <strong><?= date("h:i A", strtotime($confirmation["time"])) ?></strong>
    </div>

    <div class="detail-row">
        <span>Passengers</span>
        <strong><?= safe($confirmation["passengers"]) ?></strong>
    </div>

    <h3 style="color:#d63384;margin-top:25px;">
        💗 Your Journey Care Kit
    </h3>

    <?php
    $order = $confirmation["care_order"] ?? [];
    ?>

    <?php if (!empty($order["products"])): ?>

        <h4 style="margin-top:15px;">Menstrual Products</h4>

        <?php foreach ($order["products"] as $item): ?>

            <div class="order-item">
                <strong><?= safe($item["category"]) ?></strong><br>
                Brand: <?= safe($item["brand"]) ?><br>
                Type/Size: <?= safe($item["variant"]) ?><br>
                Quantity: <?= (int)$item["quantity"] ?><br>
                Price: ₹<?= (int)$item["total"] ?>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <?php if (!empty($order["snacks"])): ?>

        <h4 style="margin-top:18px;">Healthy Snacks</h4>

        <?php foreach ($order["snacks"] as $item): ?>

            <div class="order-item">
                <?= safe($item["name"]) ?><br>
                Quantity: <?= (int)$item["quantity"] ?><br>
                Price: ₹<?= (int)$item["total"] ?>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <?php if (!empty($order["extras"])): ?>

        <h4 style="margin-top:18px;">Additional Essentials</h4>

        <?php foreach ($order["extras"] as $item): ?>

            <div class="order-item">
                <?= safe($item) ?>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <div class="chocolate">
        🍫 <strong>Complimentary Dark Chocolate</strong><br>
        Quantity: 1<br>
        Market Value: ₹10<br>
        Your Price: FREE
    </div>

    <div class="total-box">

        <div class="total-row">
            <span>Menstrual Products</span>
            <strong>₹<?= (int)($order["product_total"] ?? 0) ?></strong>
        </div>

        <div class="total-row">
            <span>Healthy Snacks</span>
            <strong>₹<?= (int)($order["snack_total"] ?? 0) ?></strong>
        </div>

        <div class="total-row">
            <span>Complimentary Chocolate</span>
            <strong>₹0</strong>
        </div>

        <div class="total-row total-final">
            <span>Care Kit Total</span>
            <strong>₹<?= (int)($order["grand_total"] ?? 0) ?></strong>
        </div>

    </div>

    <div class="detail-row">
        <span>Booking Status</span>
        <strong class="status">Pending</strong>
    </div>

    <a href="bus_booking.php" class="new-booking-btn">
        Book Another Shuttle
    </a>

    <a href="my_bookings.php" class="new-booking-btn">
        View My Bookings
    </a>

</div>

<?php else: ?>

<div class="heading">
    <h1>Book Your Shuttle</h1>
    <p>Your city journey, with comfort and care.</p>
</div>

<div class="booking-card">

    <?php if ($message): ?>
        <div class="message <?= safe($messageType) ?>">
            <?= safe($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Pickup Location</label>

        <select name="pickup_point" required>
            <option value="">Select pickup stop</option>

            <?php foreach ($stops as $stop): ?>
                <option value="<?= safe($stop) ?>"
                    <?= $pickup === $stop ? "selected" : "" ?>>
                    <?= safe($stop) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label>Drop Location</label>

        <select name="drop_point" required>
            <option value="">Select drop stop</option>

            <?php foreach ($stops as $stop): ?>
                <option value="<?= safe($stop) ?>"
                    <?= $drop === $stop ? "selected" : "" ?>>
                    <?= safe($stop) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label>Travel Date</label>

        <input
            type="date"
            name="travel_date"
            min="<?= date('Y-m-d') ?>"
            value="<?= safe($date) ?>"
            required
        >

        <label>Shuttle Departure Time</label>

        <select name="travel_time" required>
            <option value="">Choose departure time</option>

            <?php foreach ($times as $t): ?>
                <option value="<?= safe($t) ?>"
                    <?= $time === $t ? "selected" : "" ?>>
                    <?= date("h:i A", strtotime($t)) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label>Number of Passengers</label>

        <select name="passengers" required>

            <?php for ($i = 1; $i <= 6; $i++): ?>

                <option value="<?= $i ?>"
                    <?= $passengers === $i ? "selected" : "" ?>>
                    <?= $i ?> Passenger<?= $i > 1 ? "s" : "" ?>
                </option>

            <?php endfor; ?>

        </select>

        <!-- PERSONALIZED CARE KIT -->

        <div class="care-section">

            <h2>💗 Personalise Your Care Kit</h2>

            <p class="intro">
                Choose the menstrual products and healthy snacks
                you would like for this particular journey.
                You can leave any category unselected.
            </p>

            <h3>🌸 Menstrual Products</h3>

            <?php foreach ($products as $category => $brands): ?>

                <div class="product-card">

                    <h3><?= safe($category) ?></h3>

                    <p>Select your preferred company/brand.</p>

                    <label>Brand Preference</label>

                    <select
                        name="products[<?= safe($category) ?>][brand]"
                    >

                        <option value="">Don't include this product</option>

                        <?php foreach ($brands as $brand => $price): ?>

                            <option value="<?= safe($brand) ?>">
                                <?= safe($brand) ?> — ₹<?= (int)$price ?>/pack
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label>Product Size / Type</label>

                    <select
                        name="products[<?= safe($category) ?>][variant]"
                    >

                        <option value="">Select size/type</option>

                        <?php foreach ($variants[$category] as $variant): ?>

                            <option value="<?= safe($variant) ?>">
                                <?= safe($variant) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label>Quantity</label>

                    <input
                        type="number"
                        name="products[<?= safe($category) ?>][quantity]"
                        min="1"
                        max="10"
                        value="1"
                    >

                    <p class="price-note">
                        Indicative market prices per pack are displayed
                        in the brand selection.
                    </p>

                </div>

            <?php endforeach; ?>

            <h3 style="margin-top:25px;color:#d63384;">
                🍎 Healthy Snacks
            </h3>

            <p class="intro">
                Select your preferred snack and quantity.
            </p>

            <?php foreach ($snacks as $snack => $price): ?>

                <div class="snack-option">

                    <span>
                        <?= safe($snack) ?> — ₹<?= (int)$price ?>
                    </span>

                    <input
                        type="number"
                        name="snacks[<?= safe($snack) ?>]"
                        min="0"
                        max="10"
                        value="0"
                        aria-label="Quantity of <?= safe($snack) ?>"
                    >

                </div>

            <?php endforeach; ?>

            <h3 style="margin-top:25px;color:#d63384;">
                🎀 Additional Essentials
            </h3>

            <?php foreach ($extras as $extra): ?>

                <label class="extra-option">

                    <input
                        type="checkbox"
                        name="extras[]"
                        value="<?= safe($extra) ?>"
                    >

                    <span><?= safe($extra) ?></span>

                </label>

            <?php endforeach; ?>

            <div class="chocolate">
                🍫 <strong>One Complimentary Dark Chocolate</strong><br>
                Every booking automatically includes one ₹10
                dark chocolate at no extra charge.
            </div>

            <p class="price-note">
                Prices shown are illustrative estimates, not confirmed
                supplier quotations. Actual prices may vary by brand,
                pack size and supplier.
            </p>

        </div>

        <?php if ($showPeriodNotice): ?>

            <div class="period-notice">

                <strong>🌸 A gentle personal reminder</strong>

                <p>
                    Your selected travel date may fall during
                    your estimated period dates based on your
                    saved tracker information.
                </p>

                <p>
                    You can still continue with your booking
                    if you wish.
                </p>

                <label class="period-confirm">

                    <input
                        type="checkbox"
                        name="confirm_period_notice"
                        value="1"
                        required
                    >

                    I have seen this reminder and want to continue.

                </label>

            </div>

        <?php endif; ?>

        <button type="submit" class="book-btn">
            Confirm Shuttle Booking
        </button>

    </form>

    <p class="note">
        Demo Kolkata shuttle stops and timings.
        Each demo shuttle has a capacity of 30 seats.
    </p>

</div>

<?php endif; ?>

</div>

</body>
</html>
