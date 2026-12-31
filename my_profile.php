
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$message = "";
$message_type = "success";

// UPDATE PROFILE
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["update_profile"])) {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid name and email.";
        $message_type = "error";
    } else {

        $stmt = $conn->prepare("
            UPDATE users
            SET full_name = ?, email = ?, phone = ?
            WHERE id = ?
        ");

        $stmt->bind_param("sssi", $name, $email, $phone, $user_id);

        try {
            if ($stmt->execute()) {
                $message = "Profile updated successfully!";
            } else {
                $message = "Unable to update profile.";
                $message_type = "error";
            }
        } catch (mysqli_sql_exception $e) {
            $message = "Email may already be registered.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// CHANGE PASSWORD
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["change_password"])) {

    $old_password = $_POST["old_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    $stmt = $conn->prepare("
        SELECT password_hash
        FROM users
        WHERE id = ?
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $password_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$password_row ||
        !password_verify($old_password, $password_row["password_hash"])) {

        $message = "Current password is incorrect.";
        $message_type = "error";

    } elseif (strlen($new_password) < 8) {

        $message = "New password must contain at least 8 characters.";
        $message_type = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "New passwords do not match.";
        $message_type = "error";

    } else {

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            UPDATE users
            SET password_hash = ?
            WHERE id = ?
        ");

        $stmt->bind_param("si", $new_hash, $user_id);

        if ($stmt->execute()) {
            $message = "Password changed successfully!";
        } else {
            $message = "Unable to change password.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// FETCH USER PROFILE
$stmt = $conn->prepare("
    SELECT full_name, email, phone, created_at
    FROM users
    WHERE id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User account not found.");
}

// FETCH BOOKING HISTORY
$stmt = $conn->prepare("
    SELECT id, pickup_point, to_city, travel_date,
           travel_time, passengers, booking_status
    FROM bus_bookings
    WHERE user_id = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$bookings = $stmt->get_result();

function safe($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE | My Profile</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #fff5fa;
    color: #493344;
}

.container {
    max-width: 950px;
    margin: 35px auto;
    padding: 20px;
}

.back {
    color: #d63384;
    text-decoration: none;
    font-weight: bold;
}

h1 {
    text-align: center;
    color: #d63384;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #79566b;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 16px;
    box-shadow: 0 5px 20px rgba(214,51,132,0.08);
}

.card h2 {
    color: #d63384;
    margin-top: 0;
}

label {
    display: block;
    margin-top: 16px;
    margin-bottom: 7px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #eac5d9;
    border-radius: 8px;
    font-size: 15px;
}

button {
    margin-top: 20px;
    background: #d63384;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 9px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #b8206d;
}

.message {
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.success {
    background: #e8f8ed;
    color: #16743a;
}

.error {
    background: #ffe9e9;
    color: #b42318;
}

.booking {
    border: 1px solid #f1c9dd;
    padding: 16px;
    margin-top: 14px;
    border-radius: 10px;
}

.status {
    color: #d63384;
    font-weight: bold;
}

.no-bookings {
    color: #79566b;
}

@media(max-width:600px) {
    .container {
        margin: 15px auto;
        padding: 14px;
    }

    .card {
        padding: 18px;
    }
}
</style>

</head>

<body>

<div class="container">

<a href="javascript:history.back()" class="back">
← Go Back
</a>

<h1>👤 My Profile</h1>

<p class="subtitle">
Manage your HERROUTE account and bookings.
</p>

<?php if ($message): ?>
<div class="message <?= safe($message_type) ?>">
    <?= safe($message) ?>
</div>
<?php endif; ?>

<!-- PROFILE DETAILS -->

<div class="card">

<h2>Personal Information</h2>

<form method="POST">

<label>Full Name</label>
<input type="text"
       name="full_name"
       value="<?= safe($user["full_name"]) ?>"
       required>

<label>Email Address</label>
<input type="email"
       name="email"
       value="<?= safe($user["email"]) ?>"
       required>

<label>Phone Number</label>
<input type="tel"
       name="phone"
       value="<?= safe($user["phone"]) ?>">

<label>Account Created</label>
<input type="text"
       value="<?= safe($user["created_at"]) ?>"
       readonly>

<button type="submit" name="update_profile">
Save Profile Changes
</button>

</form>

</div>

<!-- CHANGE PASSWORD -->

<div class="card">

<h2>🔐 Change Password</h2>

<form method="POST">

<label>Current Password</label>
<input type="password"
       name="old_password"
       required>

<label>New Password</label>
<input type="password"
       name="new_password"
       minlength="8"
       required>

<label>Confirm New Password</label>
<input type="password"
       name="confirm_password"
       minlength="8"
       required>

<button type="submit" name="change_password">
Update Password
</button>

</form>

</div>

<!-- BOOKING HISTORY -->

<div class="card">

<h2>🚌 My Booking History</h2>

<?php if ($bookings->num_rows > 0): ?>

<?php while ($booking = $bookings->fetch_assoc()): ?>

<div class="booking">

<h3>Booking #<?= safe($booking["id"]) ?></h3>

<p>
<strong>From:</strong>
<?= safe($booking["pickup_point"]) ?>
</p>

<p>
<strong>To:</strong>
<?= safe($booking["to_city"]) ?>
</p>

<p>
<strong>Date:</strong>
<?= safe($booking["travel_date"]) ?>
</p>

<p>
<strong>Time:</strong>
<?= safe($booking["travel_time"]) ?>
</p>

<p>
<strong>Passengers:</strong>
<?= safe($booking["passengers"]) ?>
</p>

<p class="status">
Status: <?= safe($booking["booking_status"]) ?>
</p>

</div>

<?php endwhile; ?>

<?php else: ?>

<p class="no-bookings">
You haven't made any bus bookings yet.
</p>

<?php endif; ?>

</div>

</div>

</body>
</html>
