
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_bookings.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$booking_id = (int) ($_POST["booking_id"] ?? 0);

if ($booking_id <= 0) {
    header("Location: my_bookings.php");
    exit();
}

$stmt = $conn->prepare(
    "UPDATE bus_bookings
     SET booking_status = 'Cancelled'
     WHERE id = ?
     AND user_id = ?
     AND booking_status = 'Pending'"
);

$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();

$stmt->close();
$conn->close();

header("Location: my_bookings.php");
exit();
?>
