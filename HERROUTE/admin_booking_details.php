
<?php
session_start();
require_once "db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ADMIN LOGIN CHECK
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

// GET BOOKING ID
$booking_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$booking_id || $booking_id <= 0) {
    die("Invalid booking ID.");
}

// HELPER FUNCTIONS
function showValue($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function money($value) {
    return "₹" . number_format((float)$value, 2);
}

// CSRF TOKEN
if (empty($_SESSION["booking_csrf"])) {
    $_SESSION["booking_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "error";

// CREATE CARE KIT TABLE IF NOT EXISTS
$conn->query("
    CREATE TABLE IF NOT EXISTS booking_care_kit_requests (
        booking_id INT PRIMARY KEY,
        user_id INT NOT NULL,
        selected_items TEXT,
        preparation_status VARCHAR(30) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// FETCH BOOKING
$stmt = $conn->prepare("
    SELECT 
        b.*,
        u.full_name,
        u.email,
        u.phone
    FROM bus_bookings b
    LEFT JOIN users u ON b.user_id = u.id
    WHERE b.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    die("Booking not found.");
}

$user_id = (int)$booking["user_id"];

// FETCH CARE KIT REQUEST
$careKit = null;

$careStmt = $conn->prepare("
    SELECT selected_items, preparation_status
    FROM booking_care_kit_requests
    WHERE booking_id = ? AND user_id = ?
    LIMIT 1
");

$careStmt->bind_param("ii", $booking_id, $user_id);
$careStmt->execute();
$careKit = $careStmt->get_result()->fetch_assoc();
$careStmt->close();

// UPDATE PREPARATION STATUS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf = $_POST["csrf_token"] ?? "";
    $newStatus = $_POST["preparation_status"] ?? "";

    $allowedStatuses = [
        "Pending",
        "Preparing",
        "Ready",
        "Delivered"
    ];

    if (!hash_equals($_SESSION["booking_csrf"], $csrf)) {
        $message = "Security verification failed. Please try again.";
    } elseif (!$careKit) {
        $message = "No personalized care kit was found for this booking.";
    } elseif (!in_array($newStatus, $allowedStatuses, true)) {
        $message = "Invalid preparation status.";
    } else {

        $updateStmt = $conn->prepare("
            UPDATE booking_care_kit_requests
            SET preparation_status = ?
            WHERE booking_id = ? AND user_id = ?
        ");

        $updateStmt->bind_param(
            "sii",
            $newStatus,
            $booking_id,
            $user_id
        );

        if ($updateStmt->execute()) {
            $message = "Care kit preparation status updated successfully.";
            $messageType = "success";
            $careKit["preparation_status"] = $newStatus;
        } else {
            $message = "Unable to update preparation status.";
        }

        $updateStmt->close();
    }
}

// DECODE CARE KIT JSON
$order = [];

if ($careKit && !empty($careKit["selected_items"])) {
    $decoded = json_decode($careKit["selected_items"], true);

    if (is_array($decoded)) {
        $order = $decoded;
    }
}

$products = $order["products"] ?? [];
$snacks = $order["snacks"] ?? [];
$extras = $order["extras"] ?? [];
$chocolate = $order["chocolate"] ?? [];

$productTotal = (float)($order["product_total"] ?? 0);
$snackTotal = (float)($order["snack_total"] ?? 0);
$extraTotal = (float)($order["extra_total"] ?? 0);
$grandTotal = (float)($order["grand_total"] ?? 0);

$status = $careKit["preparation_status"] ?? "Not Requested";

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE | Booking Details</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #fff5fa;
    color: #333;
}

.container {
    max-width: 950px;
    margin: auto;
}

h1 {
    color: #d63384;
    margin-bottom: 8px;
}

h2 {
    color: #c22575;
    font-size: 21px;
    margin-top: 0;
}

.card {
    background: white;
    padding: 24px;
    margin: 20px 0;
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.06);
}

.details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.detail {
    padding: 12px;
    background: #fff5fa;
    border-radius: 8px;
    overflow-wrap: anywhere;
}

.detail strong {
    display: block;
    color: #a61e63;
    margin-bottom: 6px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #f2d8e5;
    text-align: left;
}

th {
    background: #ffe3f0;
    color: #9d174d;
}

.total {
    font-size: 20px;
    font-weight: bold;
    color: #c22575;
    text-align: right;
    margin-top: 18px;
}

.status {
    display: inline-block;
    padding: 8px 14px;
    background: #ffe3f0;
    color: #a61e63;
    border-radius: 20px;
    font-weight: bold;
}

select {
    padding: 12px;
    border: 1px solid #e5a6c4;
    border-radius: 8px;
    width: 100%;
    max-width: 300px;
    font-size: 15px;
    margin: 10px 0;
}

button {
    padding: 12px 22px;
    border: none;
    border-radius: 8px;
    background: #d63384;
    color: white;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #b9256e;
}

.message {
    padding: 13px;
    border-radius: 8px;
    margin: 15px 0;
}

.message.success {
    background: #e5f8eb;
    color: #176b35;
}

.message.error {
    background: #ffe8e8;
    color: #a12626;
}

.back {
    display: inline-block;
    margin-top: 15px;
    color: #c22575;
    text-decoration: none;
    font-weight: bold;
}

.empty {
    color: #777;
    padding: 12px 0;
}

@media(max-width: 600px) {
    body {
        padding: 12px;
    }

    .details {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 17px;
    }

    table {
        font-size: 13px;
    }

    th, td {
        padding: 8px;
    }
}

</style>
</head>

<body>

<div class="container">

<h1>HERROUTE</h1>
<p>Admin Booking Details and Personalized Care Kit</p>

<?php if ($message): ?>
    <div class="message <?= $messageType === "success" ? "success" : "error" ?>">
        <?= showValue($message) ?>
    </div>
<?php endif; ?>


<!-- BOOKING INFORMATION -->

<div class="card">

<h2>Booking Information</h2>

<div class="details">

    <div class="detail">
        <strong>Booking ID</strong>
        <?= showValue($booking["id"]) ?>
    </div>

    <div class="detail">
        <strong>Passenger Name</strong>
        <?= showValue($booking["full_name"]) ?>
    </div>

    <div class="detail">
        <strong>Email</strong>
        <?= showValue($booking["email"]) ?>
    </div>

    <div class="detail">
        <strong>Phone</strong>
        <?= showValue($booking["phone"]) ?>
    </div>

    <div class="detail">
        <strong>Pickup Point</strong>
        <?= showValue($booking["pickup_point"]) ?>
    </div>

    <div class="detail">
        <strong>Destination</strong>
        <?= showValue($booking["to_city"]) ?>
    </div>

    <div class="detail">
        <strong>Travel Date</strong>
        <?= showValue($booking["travel_date"]) ?>
    </div>

    <div class="detail">
        <strong>Travel Time</strong>
        <?= showValue($booking["travel_time"]) ?>
    </div>

    <div class="detail">
        <strong>Passengers</strong>
        <?= showValue($booking["passengers"]) ?>
    </div>

    <div class="detail">
        <strong>Booking Status</strong>
        <?= showValue($booking["booking_status"]) ?>
    </div>

</div>
</div>


<!-- PERSONALIZED CARE KIT -->

<div class="card">

<h2>Personalized Journey Care Kit</h2>

<?php if (!$careKit): ?>

    <p class="empty">
        No personalized care kit was requested for this booking.
    </p>

<?php else: ?>

    <p>
        Preparation Status:
        <span class="status"><?= showValue($status) ?></span>
    </p>

    <!-- MENSTRUAL PRODUCTS -->

    <h3>Menstrual Products</h3>

    <?php if (!empty($products) && is_array($products)): ?>

    <table>
        <tr>
            <th>Product</th>
            <th>Brand</th>
            <th>Type / Size</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($products as $product): ?>

        <tr>
            <td><?= showValue($product["name"] ?? "") ?></td>
            <td><?= showValue($product["brand"] ?? "") ?></td>
            <td><?= showValue($product["variant"] ?? "") ?></td>
            <td><?= showValue($product["quantity"] ?? 0) ?></td>
            <td><?= money($product["unit_price"] ?? 0) ?></td>
            <td><?= money($product["subtotal"] ?? 0) ?></td>
        </tr>

        <?php endforeach; ?>

    </table>

    <?php else: ?>

        <p class="empty">No menstrual products selected.</p>

    <?php endif; ?>


    <!-- HEALTHY SNACKS -->

    <h3>Period-Friendly Healthy Snacks</h3>

    <?php if (!empty($snacks) && is_array($snacks)): ?>

    <table>
        <tr>
            <th>Snack</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($snacks as $snack): ?>

        <tr>
            <td><?= showValue($snack["name"] ?? "") ?></td>
            <td><?= showValue($snack["quantity"] ?? 0) ?></td>
            <td><?= money($snack["unit_price"] ?? 0) ?></td>
            <td><?= money($snack["subtotal"] ?? 0) ?></td>
        </tr>

        <?php endforeach; ?>

    </table>

    <?php else: ?>

        <p class="empty">No snacks selected.</p>

    <?php endif; ?>


    <!-- EXTRA ITEMS -->

    <h3>Additional Care Items</h3>

    <?php if (!empty($extras) && is_array($extras)): ?>

        <ul>
        <?php foreach ($extras as $extra): ?>
            <li>
                <?= showValue(is_array($extra) ? ($extra["name"] ?? "") : $extra) ?>
            </li>
        <?php endforeach; ?>
        </ul>

    <?php else: ?>

        <p class="empty">No additional items selected.</p>

    <?php endif; ?>


    <!-- COMPLIMENTARY CHOCOLATE -->

    <h3>Complimentary Gift</h3>

    <div class="detail">
        <strong>Dark Chocolate</strong>

        <?php if (is_array($chocolate)): ?>

            Quantity:
            <?= showValue($chocolate["quantity"] ?? 1) ?>

            <br>

            Market Value:
            <?= money($chocolate["market_value"] ?? 10) ?>

            <br>

            Customer Price:
            <strong>FREE - ₹0</strong>

        <?php else: ?>

            One complimentary dark chocolate worth ₹10.

            <br>
            Customer Price: <strong>FREE - ₹0</strong>

        <?php endif; ?>

    </div>


    <!-- ORDER SUMMARY -->

    <h3>Care Kit Price Summary</h3>

    <table>

        <tr>
            <td>Menstrual Products</td>
            <td><?= money($productTotal) ?></td>
        </tr>

        <tr>
            <td>Healthy Snacks</td>
            <td><?= money($snackTotal) ?></td>
        </tr>

        <tr>
            <td>Additional Care Items</td>
            <td><?= money($extraTotal) ?></td>
        </tr>

        <tr>
            <td>Complimentary Dark Chocolate</td>
            <td><strong>₹0.00</strong></td>
        </tr>

    </table>

    <div class="total">
        Total Care Kit Cost: <?= money($grandTotal) ?>
    </div>


    <!-- UPDATE STATUS -->

    <h3>Update Care Kit Preparation</h3>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= showValue($_SESSION["booking_csrf"]) ?>"
        >

        <label for="preparation_status">
            Select Preparation Status:
        </label>

        <br>

        <select
            name="preparation_status"
            id="preparation_status"
            required
        >

            <?php
            $statuses = [
                "Pending",
                "Preparing",
                "Ready",
                "Delivered"
            ];

            foreach ($statuses as $option):
            ?>

                <option
                    value="<?= showValue($option) ?>"
                    <?= $status === $option ? "selected" : "" ?>
                >
                    <?= showValue($option) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <br>

        <button type="submit">
            Update Preparation Status
        </button>

    </form>

<?php endif; ?>

</div>

<a class="back" href="admin_dashboard.php">
    ← Back to Admin Dashboard
</a>

</div>

</body>
</html>
